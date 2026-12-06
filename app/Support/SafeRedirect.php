<?php

namespace App\Support;

/**
 * Keep post-login redirects on this application. Absolute URLs, protocol
 * relative URLs, and non-string input fall back to a safe route.
 */
final class SafeRedirect
{
    public static function path(mixed $value, string $fallback): string
    {
        if (! is_string($value)
            || ! str_starts_with($value, '/')
            || str_starts_with($value, '//')
            || str_contains($value, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return $fallback;
        }

        return $value;
    }
}
