<?php

namespace App\Mail;

use App\Models\User;
use App\Support\Contact;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

/** Base des e-mails Cap7 : expéditeur, réponse, lien de désabonnement (en-tête « un clic » compris). */
abstract class Cap7Mail extends Mailable
{
    /** daily | reminders | null (e-mail de service, sans désabonnement). */
    protected ?string $unsubscribeKind = null;

    protected ?User $recipient = null;

    public function unsubscribeUrl(): ?string
    {
        if (! $this->recipient || ! $this->unsubscribeKind) {
            return null;
        }

        return URL::signedRoute('email.unsubscribe', ['user' => $this->recipient->id, 'kind' => $this->unsubscribeKind]);
    }

    public function headers(): Headers
    {
        $url = $this->unsubscribeUrl();

        return new Headers(text: $url ? [
            'List-Unsubscribe' => '<'.$url.'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ] : []);
    }

    /** @return list<Address> */
    protected function replyToAddress(): array
    {
        $reply = config('cap7.mail.reply_to');

        return $reply ? [new Address($reply)] : [];
    }

    /** @return array<string, mixed> */
    protected function common(): array
    {
        $base = rtrim((string) config('app.url'), '/');

        return [
            'theme' => config('cap7.mail.theme'),
            'appUrl' => $base.'/app/',
            'unsubscribeUrl' => $this->unsubscribeUrl(),
            'signature' => self::signature($base),
        ];
    }

    /** Signature commune : logo, téléphone, WhatsApp, e-mail et un mot d'encouragement (change chaque jour). */
    public static function signature(string $base): array
    {
        $words = __('mail.signature.encouragements');
        $words = is_array($words) && $words !== [] ? $words : [''];

        return [
            'logo' => $base.'/brand/trust-learning-mark-96.png',
            'wordmark' => $base.'/brand/trust-learning-logo-400.png',
            'site' => $base,
            'phone' => Contact::phone(),
            'phone_href' => Contact::phoneHref(),
            'whatsapp' => Contact::whatsapp(),
            'whatsapp_href' => Contact::whatsappUrl(),
            'email' => Contact::email(),
            'encouragement' => $words[now()->dayOfYear % count($words)],
        ];
    }

    /** Conseil du jour : tourne chaque jour, sur l'épreuve travaillée. */
    protected static function tip(string $skill, int $seed): string
    {
        $tips = __('tips.'.$skill);
        if (! is_array($tips) || $tips === []) {
            $tips = __('tips.general');
        }

        return $tips[$seed % count($tips)];
    }
}
