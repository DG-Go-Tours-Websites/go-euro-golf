<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laragear\WebAuthn\Contracts\WebAuthnAuthenticatable;
use Laragear\WebAuthn\WebAuthnAuthentication;

class AdminUser extends Authenticatable implements WebAuthnAuthenticatable
{
    use \App\Concerns\LogsActivity;
    use WebAuthnAuthentication;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_EDITOR = 'editor';

    public const ROLES = [self::ROLE_ADMIN => 'Administrator', self::ROLE_EDITOR => 'Editor'];

    /**
     * Admin areas an Editor may use (route name segment after "admin."):
     * Packages, Pages and Posts (travel guides), Media, and the Categories and Tags
     * (tour types and destinations). Everything else is administrators only.
     */
    public const EDITOR_AREAS = ['packages', 'posts', 'pages', 'media', 'tour-types', 'destinations', 'travel-styles', 'golf-courses', 'account', 'history'];

    /** Editors may read the History, but only Administrators restore. */
    private const ADMIN_ONLY_ROUTES = ['admin.history.preview', 'admin.history.restore'];

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', 'last_login_at' => 'datetime', 'password_changed_at' => 'datetime', 'two_factor_confirmed_at' => 'datetime',
            'two_factor_secret' => 'encrypted', 'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && filled($this->two_factor_secret);
    }

    /** Signed in with a second factor available (authenticator app or at least one passkey). */
    public function hasStrongSignIn(): bool
    {
        return $this->hasTwoFactor() || $this->webAuthnCredentials()->whereEnabled()->exists();
    }

    public function isEditor(): bool
    {
        return $this->role === self::ROLE_EDITOR;
    }

    public function isAdministrator(): bool
    {
        return ! $this->isEditor();
    }

    /** Can this user open the given admin route (by route name)? */
    public function canAccessRoute(?string $routeName): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }
        if (in_array($routeName, ['admin.dashboard', 'admin.logout'], true)) {
            return true;
        }
        if (in_array($routeName, self::ADMIN_ONLY_ROUTES, true)) {
            return false;
        }
        $parts = explode('.', (string) $routeName);

        return ($parts[0] ?? '') === 'admin' && in_array($parts[1] ?? '', self::EDITOR_AREAS, true);
    }
}
