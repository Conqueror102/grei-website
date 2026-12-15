<?php

namespace App\Support;

class ContactLinks
{
    public static function email(): ?string
    {
        $email = trim((string) config('grei.contact.email'));

        return filter_var($email, FILTER_VALIDATE_EMAIL) && ! preg_match('/@(?:.*\.)?example(?:\.[a-z]+)?$/i', $email)
            ? 'mailto:'.$email : null;
    }

    public static function phone(): ?string
    {
        $number = self::digits((string) config('grei.contact.phone'));

        return $number ? 'tel:+'.$number : null;
    }

    public static function whatsapp(string $message = 'Hello GREI, I would like to make an enquiry.'): ?string
    {
        $number = self::digits((string) config('grei.contact.whatsapp'));

        return $number ? 'https://wa.me/'.$number.'?text='.rawurlencode($message) : null;
    }

    public static function socialLinks(): array
    {
        $links = [];
        foreach (['group' => ['GREI Group', 'link-simple'], 'design' => ['GREI Designs', 'link-simple'], 'instagram' => ['GREI on Instagram', 'instagram-logo'], 'linkedin' => ['GREI on LinkedIn', 'linkedin-logo'], 'tiktok' => ['GREI on TikTok', 'tiktok-logo']] as $key => [$label, $icon]) {
            $url = config('grei.socials.'.$key);
            if (is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true)) {
                $links[] = compact('url', 'label', 'icon');
            }
        }

        return $links;
    }

    private static function digits(string $number): ?string
    {
        if (! preg_match('/^\+?[\d\s().-]+$/', trim($number))) {
            return null;
        }
        $number = preg_replace('/\D/', '', $number);

        return preg_match('/^[1-9]\d{6,14}$/', $number) ? $number : null;
    }
}
