<?php

namespace App\Support;

/**
 * Links inside text copied from goeurogolf.com: links to goeurogolf.com pages become site-relative (the old addresses
 * are 301s to the new pages, routes/web.php), and links to raw WordPress files (wp-content) or "#" placeholders are
 * unwrapped (the words stay, the link goes).
 */
class DeadLinks
{
    public static function strip(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }
        $html = preg_replace('~<a\b[^>]*?\bhref="(?:(?:https?://(?:www\.)?goeurogolf\.com)?/wp-content/[^"]*|#)"[^>]*>(.*?)</a>~is', '$1', $html);

        return preg_replace('~(<a\b[^>]*?\bhref=")https?://(?:www\.)?goeurogolf\.com(/[^"]*)?"~i', '$1$2"', $html) ?? $html;
    }
}
