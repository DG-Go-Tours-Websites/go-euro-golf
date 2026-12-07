<?php

namespace App\Support;

/**
 * Turns a video link into what a muted, looping background player needs (golf course heroes, as on goeurogolf.com).
 * YouTube (watch, youtu.be, embed, shorts) -> youtube-nocookie embed; Vimeo -> background player; a direct
 * https .mp4 / .webm / .mov file -> <video>. Anything else -> null (the hero keeps its photo).
 */
class VideoEmbed
{
    /** @return array{type: string, src: string}|null */
    public static function background(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '' || ! preg_match('~^https://~i', $url)) {
            return null;
        }
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~i', $url, $m)) {
            $q = http_build_query(['autoplay' => 1, 'mute' => 1, 'loop' => 1, 'playlist' => $m[1], 'controls' => 0, 'rel' => 0,
                'playsinline' => 1, 'disablekb' => 1, 'iv_load_policy' => 3, 'modestbranding' => 1, 'enablejsapi' => 1]);

            return ['type' => 'youtube', 'src' => 'https://www.youtube-nocookie.com/embed/'.$m[1].'?'.$q];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $url, $m)) {
            return ['type' => 'vimeo', 'src' => 'https://player.vimeo.com/video/'.$m[1].'?background=1&autoplay=1&loop=1&muted=1&dnt=1'];
        }
        if (preg_match('~\.(mp4|webm|mov)$~i', (string) parse_url($url, PHP_URL_PATH))) {
            return ['type' => 'file', 'src' => $url];
        }

        return null;
    }
}
