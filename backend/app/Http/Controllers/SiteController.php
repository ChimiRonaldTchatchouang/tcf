<?php

namespace App\Http\Controllers;

use App\Mail\ContactAckMail;
use App\Mail\ContactTeamMail;
use App\Models\ContactRequest;
use App\Models\NclcBand;
use App\Models\User;
use App\Support\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Pages publiques (Blade, sans JS) : accueil, conseils et FAQ, contact et paiement, assistant WhatsApp. */
class SiteController extends Controller
{
    public function home(): View
    {
        // Vrais résultats d'élèves (anonymisés) : NCLC calculé avec le barème en base, jamais en dur.
        $results = collect(__('site.results'))->map(function (array $r) {
            $skills = [];
            foreach (['co', 'ce', 'ee', 'eo'] as $skill) {
                $skills[$skill] = $r[$skill] === null ? null : [
                    'score' => $r[$skill],
                    'max' => in_array($skill, ['ee', 'eo'], true) ? 20 : (int) config('cap7.max_score'),
                    'nclc' => NclcBand::nclcFor('tcf', $skill, $r[$skill]),
                ];
            }

            return [...$r, 'skills' => $skills];
        });

        return view('site.home', ['results' => $results, 'faq' => $this->faq()]);
    }

    public function tips(): View
    {
        $bands = NclcBand::query()->where('exam', 'tcf')->where('nclc', 7)->get()->keyBy('skill_code');

        return view('site.tips', ['bands' => $bands, 'faq' => $this->faq()]);
    }

    /** FAQ avec le prix, la durée et le numéro Orange Money tirés de la configuration. @return list<array{q: string, a: string}> */
    private function faq(): array
    {
        $vars = ['price' => Contact::price(), 'period' => self::period(), 'om' => Contact::orangeMoney()];

        return array_map(fn (array $item) => ['q' => $item['q'], 'a' => strtr($item['a'], [':price' => $vars['price'], ':period' => $vars['period'], ':om' => $vars['om']])], __('site.faq'));
    }

    /** « 1 mois », « 30 jours » ou « sans limite de durée », selon cap7.offer.days. */
    public static function period(): string
    {
        $days = (int) config('cap7.offer.days');

        return match (true) {
            $days <= 0 => __('site.period.unlimited'),
            $days % 30 === 0 => trans_choice('site.period.months', intdiv($days, 30), ['count' => intdiv($days, 30)]),
            default => trans_choice('site.period.days', $days, ['count' => $days]),
        };
    }

    public function contact(Request $request): View
    {
        return view('site.contact', [
            'period' => self::period(),
            'kind' => $request->query('sujet') === 'question' ? 'question' : 'payment',
            'sent' => session('sent'),
            // Questions de paiement et d'activation en tête : c'est ce qu'on vient chercher ici.
            'faq' => array_values(array_intersect_key($this->faq(), array_flip([3, 2, 1, 4, 6]))),
        ]);
    }

    /** POST /contact : question ou preuve de paiement Orange Money (capture facultative). */
    public function send(Request $request): RedirectResponse
    {
        // Pot de miel : un robot remplit ce champ invisible ; on fait comme si tout allait bien.
        if (filled($request->input('website'))) {
            return redirect()->route('site.contact')->with('sent', 'question');
        }

        $payment = $request->input('kind') === 'payment';
        $data = $request->validate([
            'kind' => ['required', 'in:payment,question'],
            'name' => ['required', 'string', 'max:120'],
            'email' => [$payment ? 'required' : 'nullable', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9 +().-]{6,32}$/'],
            'payer_phone' => [$payment ? 'required' : 'nullable', 'string', 'max:32', 'regex:/^[0-9 +().-]{6,32}$/'],
            'transaction_ref' => ['nullable', 'string', 'max:64'],
            'message' => [$payment ? 'nullable' : 'required', 'string', 'max:2000'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.config('cap7.contact.proof_max_kb')],
        ], [], __('site.contact.form.attributes'));

        $email = isset($data['email']) ? mb_strtolower(trim($data['email'])) : null;
        $contact = ContactRequest::query()->create([
            'kind' => $data['kind'],
            'name' => trim($data['name']),
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'payer_phone' => $payment ? $data['payer_phone'] : null,
            'transaction_ref' => $payment ? ($data['transaction_ref'] ?? null) : null,
            'amount_xaf' => $payment ? (int) config('cap7.offer.price_xaf') : null,
            'message' => $data['message'] ?? null,
            'proof_path' => $request->file('proof')?->store('proofs', 'local'),
            'user_id' => $email ? User::query()->where('email', $email)->value('id') : null,
            'ip' => $request->ip(),
        ]);

        $this->notify($contact);

        return redirect()->route('site.contact')->with('sent', $contact->kind);
    }

    /**
     * POST /whatsapp : l'assistant note le contact (prénom, numéro, besoin), puis ouvre WhatsApp
     * vers notre numéro avec un message prérempli. Fonctionne sans JavaScript.
     */
    public function whatsapp(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()->away(Contact::whatsappUrl());
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^[0-9 +().-]{6,32}$/'],
            'need' => ['required', 'in:'.implode(',', array_keys(__('site.whatsapp.needs')))],
        ], [], __('site.whatsapp.attributes'));

        $need = __('site.whatsapp.needs.'.$data['need']);
        $contact = ContactRequest::query()->create([
            'kind' => 'whatsapp',
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'message' => $need,
            'ip' => $request->ip(),
        ]);
        $this->notify($contact, ack: false);

        return redirect()->away(Contact::whatsappUrl(__('site.whatsapp.prefill', [
            'name' => Str::limit($contact->name, 60, ''),
            'need' => mb_strtolower($need),
        ])));
    }

    private function notify(ContactRequest $contact, bool $ack = true): void
    {
        if ($to = config('cap7.contact.notify')) {
            Mail::to($to)->locale('fr')->queue(new ContactTeamMail($contact));
        }
        if ($ack && $contact->email) {
            Mail::to($contact->email)->locale(app()->getLocale())->queue(new ContactAckMail($contact));
        }
    }
}
