<?php

namespace App\Services\Security;

use App\Models\AdminUser;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Authenticator-app (TOTP) two-factor sign-in plus one-time recovery codes. */
class TwoFactor
{
    private Google2FA $g;

    public function __construct()
    {
        $this->g = new Google2FA();
    }

    public function newSecret(): string
    {
        return $this->g->generateSecretKey(32);
    }

    public function uri(AdminUser $user, string $secret): string
    {
        return $this->g->getQRCodeUrl(config('app.name'), $user->email, $secret);
    }

    /** The otpauth:// address as a QR code (inline SVG data URI). */
    public function qr(string $uri): string
    {
        return (new QRCode(new QROptions(['outputInterface' => QRMarkupSVG::class, 'eccLevel' => EccLevel::M, 'outputBase64' => true, 'scale' => 6])))->render($uri);
    }

    /** A code is accepted once: replays inside the same 30-second window are refused. */
    public function verify(string $secret, string $code, ?int $userId = null): bool
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return false;
        }
        $key = '2fa.used.'.($userId ?? 0).'.'.$code;
        if (Cache::has($key)) {
            return false;
        }
        try {
            $ok = $this->g->verifyKey($secret, $code, 1);
        } catch (\Throwable) {
            return false;
        }
        if ($ok) {
            Cache::put($key, 1, 120);
        }

        return (bool) $ok;
    }

    /** @return string[] ten plain codes (shown once) */
    public function generateRecoveryCodes(AdminUser $user): array
    {
        $plain = collect(range(1, 10))->map(fn () => strtolower(Str::random(5).'-'.Str::random(5)))->all();
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $plain)])->save();

        return $plain;
    }

    /** Uses up a recovery code if it matches. */
    public function useRecoveryCode(AdminUser $user, string $input): bool
    {
        $hash = hash('sha256', strtolower(trim($input)));
        $codes = (array) $user->two_factor_recovery_codes;
        foreach ($codes as $i => $h) {
            if (hash_equals($h, $hash)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
