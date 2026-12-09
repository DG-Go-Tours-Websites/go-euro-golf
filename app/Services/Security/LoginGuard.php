<?php

namespace App\Services\Security;

use App\Mail\LoginAlert;
use App\Models\ActivityLog;
use App\Models\BlockedIp;
use App\Models\LoginFailure;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

/**
 * Brute-force protection for the admin sign-in. Every failed attempt (password, 2FA code, passkey) is stored; when one IP reaches the limit
 * inside the time window it is blocked for a while, the security address gets an email with the IP, and (optional) the threat network is told.
 * The numbers live in Admin > Security. Addresses on the allow-list are never blocked.
 */
class LoginGuard
{
    public function __construct(private ThreatNetwork $threats) {}

    public function maxAttempts(): int
    {
        return max(2, min(50, (int) Setting::get('security_max_attempts', 5)));
    }

    public function windowMinutes(): int
    {
        return max(1, min(1440, (int) Setting::get('security_window_minutes', 15)));
    }

    public function blockMinutes(): int
    {
        return max(1, min(10080, (int) Setting::get('security_block_minutes', 60)));
    }

    public function allowed(string $ip): bool
    {
        return in_array($ip, preg_split('/[\s,;]+/', (string) Setting::get('security_allow_ips'), -1, PREG_SPLIT_NO_EMPTY) ?: [], true);
    }

    /** Locked out locally, or listed by the shared threat network. */
    public function isBlocked(string $ip): bool
    {
        if ($this->allowed($ip)) {
            return false;
        }
        if (BlockedIp::where('ip', $ip)->active()->exists()) {
            return true;
        }
        if ($this->threats->isMalicious($ip)) {
            $this->block($ip, 'Listed by the shared threat network', $this->blockMinutes(), 0, notify: false);

            return true;
        }

        return false;
    }

    public function recordFailure(string $ip, ?string $email, ?string $userAgent, string $kind = 'password'): void
    {
        try {
            LoginFailure::create(['ip' => $ip, 'email' => $email ? mb_substr($email, 0, 150) : null, 'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null, 'kind' => $kind, 'created_at' => now()]);
            LoginFailure::where('created_at', '<', now()->subDays(30))->delete();

            if ($this->allowed($ip) || BlockedIp::where('ip', $ip)->active()->exists()) {
                return;
            }
            $recent = LoginFailure::where('ip', $ip)->where('created_at', '>=', now()->subMinutes($this->windowMinutes()))->get();
            if ($recent->count() >= $this->maxAttempts()) {
                $block = $this->block($ip, 'Repeated failed logins', $this->blockMinutes(), $recent->count());
                $this->threats->report($ip, $recent->count());
                $this->notify($block, $recent->count(), $recent->pluck('email')->filter()->unique()->values()->all(), $userAgent);
            }
        } catch (\Throwable $e) {
            report($e); // protection must never break the login page
        }
    }

    public function clearFailures(string $ip): void
    {
        LoginFailure::where('ip', $ip)->delete();
    }

    public function block(string $ip, string $reason, ?int $minutes, int $failures = 0, bool $notify = true, bool $permanent = false): BlockedIp
    {
        $block = BlockedIp::updateOrCreate(['ip' => $ip], [
            'reason' => $reason, 'failures' => $failures, 'permanent' => $permanent, 'blocked_until' => $permanent ? null : now()->addMinutes($minutes ?? $this->blockMinutes()),
            'notified_at' => null, 'threat_score' => $this->threats->score($ip),
        ]);
        ActivityLog::record('login_failed', null, null, 'Blocked IP '.$ip.' ('.$reason.')', actor: null);

        return $block;
    }

    public function unblock(string $ip): void
    {
        BlockedIp::where('ip', $ip)->delete();
        $this->clearFailures($ip);
    }

    /** One email per block to the security address (falls back to the enquiry notification address, then the site email). */
    private function notify(BlockedIp $block, int $failures, array $emails, ?string $userAgent): void
    {
        if ($block->notified_at) {
            return;
        }
        $to = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', (string) (Setting::get('security_alert_email') ?: Setting::get('notification_emails') ?: Setting::get('email'))))));
        $to = array_values(array_filter($to, fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL)));
        if (! $to) {
            return;
        }
        try {
            Mail::to($to)->send(new LoginAlert($block, $failures, $emails, $this->windowMinutes(), $userAgent));
            $block->forceFill(['notified_at' => now()])->save();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
