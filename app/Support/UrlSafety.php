<?php

namespace App\Support;

class UrlSafety
{
    /**
     * Only absolute http(s) URLs with a real host, or a site-relative path ("/menu").
     * Rejects javascript:, data:, protocol-relative "//evil.com", credentials in URLs, etc.
     */
    public static function isSafe(?string $url): bool
    {
        $url = trim((string) $url);
        if ($url === '' || preg_match('/[\s\x00-\x1F\x7F\\\\]/', $url)) {
            return false;
        }

        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');

        return in_array($scheme, ['http', 'https'], true)
            && ! empty($parts['host'])
            && ! isset($parts['user'])
            && ! isset($parts['pass']);
    }

    /** The configured destination if safe, otherwise the public registration page. */
    public static function resolve(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '' || ! self::isSafe($url)) {
            return route('register');
        }

        return str_starts_with($url, '/') ? url($url) : $url;
    }
}
