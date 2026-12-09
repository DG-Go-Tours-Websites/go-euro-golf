<?php

namespace App\Services\Security;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Shared threat network = AbuseIPDB (community-reported abusive IPs). Off until an administrator turns it on in Admin > Security and pastes an API key.
 *  - check(): before a sign-in, the visitor's IP is looked up (cached an hour); a confidence score at or above the threshold is refused.
 *  - report(): only when "Report attackers back" is ticked, an IP that got locked out is reported (category 18, brute force) so others are warned too.
 * The service being unreachable never blocks a sign-in (fail open) and the key is never logged.
 */
class ThreatNetwork
{
    private const API = 'https://api.abuseipdb.com/api/v2';

    public function enabled(): bool
    {
        return Setting::get('threat_enabled') === '1' && $this->key() !== '';
    }

    public function reporting(): bool
    {
        return $this->enabled() && Setting::get('threat_report') === '1';
    }

    public function threshold(): int
    {
        return max(10, min(100, (int) Setting::get('threat_threshold', 75)));
    }

    public function key(): string
    {
        $stored = Setting::get('threat_api_key_enc');
        if (filled($stored)) {
            try {
                return Crypt::decryptString($stored);
            } catch (\Throwable) {
            }
        }

        return '';
    }

    /** Abuse confidence score 0-100, or null when unknown (disabled, private address, service down). */
    public function score(string $ip, ?string $key = null): ?int
    {
        if (($key === null && ! $this->enabled()) || ! $this->isPublic($ip)) {
            return null;
        }
        $key ??= $this->key();

        return Cache::remember('threat.score.'.sha1($ip.($key === $this->key() ? '' : $key)), 3600, function () use ($ip, $key) {
            try {
                $response = Http::withHeaders(['Key' => $key, 'Accept' => 'application/json'])->timeout(3)
                    ->get(self::API.'/check', ['ipAddress' => $ip, 'maxAgeInDays' => 90]);

                return $response->successful() ? (int) $response->json('data.abuseConfidenceScore') : null;
            } catch (\Throwable) {
                return null;
            }
        });
    }

    public function isMalicious(string $ip): bool
    {
        $score = $this->score($ip);

        return $score !== null && $score >= $this->threshold();
    }

    public function report(string $ip, int $failures): void
    {
        if (! $this->reporting() || ! $this->isPublic($ip)) {
            return;
        }
        try {
            Http::withHeaders(['Key' => $this->key(), 'Accept' => 'application/json'])->timeout(3)->asForm()->post(self::API.'/report', [
                'ip' => $ip, 'categories' => '18',
                'comment' => 'Repeated failed admin logins ('.$failures.' attempts) blocked by the website.',
            ]);
        } catch (\Throwable) {
            // reporting is best effort
        }
    }

    /** Test button: asks about a well-known address with the pasted key. Returns [ok, message]. */
    public function test(string $key): array
    {
        try {
            $r = Http::withHeaders(['Key' => $key, 'Accept' => 'application/json'])->timeout(5)->get(self::API.'/check', ['ipAddress' => '8.8.8.8']);
        } catch (\Throwable) {
            return [false, 'Could not reach AbuseIPDB. Try again in a moment.'];
        }

        return $r->successful() ? [true, 'Connected. The key works.'] : [false, $r->status() === 401 || $r->status() === 403 ? 'AbuseIPDB refused the key.' : 'AbuseIPDB answered with an error ('.$r->status().').'];
    }

    private function isPublic(string $ip): bool
    {
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
}
