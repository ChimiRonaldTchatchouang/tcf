<?php

namespace App\Support;

/** Coordonnées publiques (config cap7.contact et cap7.offer), formatées pour le site et les e-mails. */
class Contact
{
    /** 688862707 → 6 88 86 27 07 (lecture camerounaise). */
    public static function spaced(string $digits): string
    {
        return strlen($digits) === 9 ? (string) preg_replace('/^(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', '$1 $2 $3 $4 $5', $digits) : $digits;
    }

    public static function phone(): string
    {
        return self::spaced((string) config('cap7.contact.phone'));
    }

    public static function phoneHref(): string
    {
        return 'tel:+'.config('cap7.contact.country_code').config('cap7.contact.phone');
    }

    public static function whatsapp(): string
    {
        return self::spaced((string) config('cap7.contact.whatsapp'));
    }

    /** Lien wa.me vers notre numéro uniquement, avec un message prérempli. */
    public static function whatsappUrl(?string $text = null): string
    {
        $url = 'https://wa.me/'.config('cap7.contact.country_code').config('cap7.contact.whatsapp');

        return $text ? $url.'?text='.rawurlencode($text) : $url;
    }

    public static function orangeMoney(): string
    {
        return self::spaced((string) config('cap7.offer.orange_money'));
    }

    public static function price(): string
    {
        return number_format((int) config('cap7.offer.price_xaf'), 0, ',', "\u{202F}").' FCFA';
    }

    public static function email(): string
    {
        return (string) config('cap7.contact.email');
    }
}
