<?php

namespace App\Support;

/** Small text helpers for the goeurogolf.com look. */
class Text
{
    /**
     * Split a heading into [main, accent]: the accent part is shown gold italic (goeurogolf.com headings end in a gold
     * phrase). Text after a "|" is the accent; without one, the last $words words are.
     */
    public static function accent(?string $heading, int $words = 2): array
    {
        $heading = trim((string) $heading);
        if ($heading === '') {
            return ['', ''];
        }
        if (str_contains($heading, '|')) {
            [$a, $b] = array_map('trim', explode('|', $heading, 2));

            return [$a, $b];
        }
        $parts = preg_split('/\s+/', $heading);
        if (count($parts) <= $words) {
            return [$heading, ''];
        }

        return [implode(' ', array_slice($parts, 0, -$words)), implode(' ', array_slice($parts, -$words))];
    }

    /** Heading without the "|" marker (for SEO titles, alt text, breadcrumbs). */
    public static function plain(?string $heading): string
    {
        return trim(preg_replace('/\s*\|\s*/', ' ', (string) $heading));
    }

    /** One item per non-empty line. */
    public static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)), fn ($l) => $l !== ''));
    }
}
