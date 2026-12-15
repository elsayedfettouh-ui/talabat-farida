<?php

namespace App\Support;

use App\Models\Setting;

/**
 * The store's accounts in the footer (docs/15-pre-launch.md, part 16.7; D-362, D-365, D-366):
 * WhatsApp from the contact number, then Facebook, Instagram and TikTok. Empty ones do not show.
 */
final class SocialLinks
{
    /** Setting key => the sites its link may point at. */
    public const ACCOUNTS = [
        'social_facebook' => ['facebook.com', 'fb.com'],
        'social_instagram' => ['instagram.com'],
        'social_tiktok' => ['tiktok.com'],
    ];

    /** True for an https link on one of the sites, with or without www. or m. */
    public static function allowed(string $key, string $url): bool
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            return false;
        }
        $host = (string) preg_replace('/^(www|m)\./', '', mb_strtolower($parts['host']));

        return in_array($host, self::ACCOUNTS[$key], true);
    }

    /**
     * The links to show, in footer order.
     *
     * @return list<array{name: string, url: string}>
     */
    public static function footer(): array
    {
        $values = Setting::query()->whereIn('key', ['contact_whatsapp', ...array_keys(self::ACCOUNTS)])->pluck('value', 'key');
        $links = [];
        if ($whatsapp = WhatsApp::link($values['contact_whatsapp'] ?? null)) {
            $links[] = ['name' => 'whatsapp', 'url' => $whatsapp];
        }
        foreach (array_keys(self::ACCOUNTS) as $key) {
            if ($url = $values[$key] ?? null) {
                $links[] = ['name' => substr($key, 7), 'url' => $url];
            }
        }

        return $links;
    }
}
