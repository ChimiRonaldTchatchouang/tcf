<?php

namespace App\Mail;

use App\Models\AdminMessage;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** E-mail écrit par l'équipe : texte brut mis en page Cap7, {prenom} remplacé, bouton facultatif. */
class AdminMessageMail extends Cap7Mail implements ShouldQueue
{
    public function __construct(public AdminMessage $message, public User $user)
    {
        $this->recipient = $user;
        // Envoi groupé : lien de désabonnement « nouvelles » ; message à une seule personne : e-mail de service.
        $this->unsubscribeKind = $message->isBulk() ? 'news' : null;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::personalize($this->message->subject, $this->user), replyTo: $this->replyToAddress());
    }

    public function content(): Content
    {
        $base = rtrim((string) config('app.url'), '/');
        $paths = ['app' => '/app/', 'offer' => '/app/offre', 'exams' => '/app/examens'];
        $cta = $this->message->cta;

        return new Content(view: 'mail.message', with: [
            ...$this->common(),
            'paragraphs' => self::paragraphs(self::personalize($this->message->body, $this->user)),
            'ctaUrl' => isset($paths[$cta]) ? $base.$paths[$cta] : null,
            'ctaLabel' => isset($paths[$cta]) ? __('mail.message.cta.'.$cta) : null,
        ]);
    }

    /** {prenom} (ou {name}) → prénom du destinataire. */
    public static function personalize(string $text, User $user): string
    {
        return str_ireplace(['{prenom}', '{prénom}', '{name}'], (string) $user->first_name, $text);
    }

    /** Paragraphes séparés par une ligne vide ; les retours à la ligne simples sont gardés. @return list<string> */
    public static function paragraphs(string $text): array
    {
        $blocks = preg_split("/\R\s*\R/u", trim(str_replace("\r\n", "\n", $text))) ?: [];

        return array_values(array_filter(array_map('trim', $blocks), fn ($b) => $b !== ''));
    }
}
