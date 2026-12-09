<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/** The one password policy for admin accounts: 12+ characters with upper and lower case, a number and a symbol, not containing the email name. */
class StrongPassword
{
    public static function rules(?string $email = null, bool $required = true): array
    {
        $rule = Password::min(12)->mixedCase()->numbers()->symbols();
        if (! app()->runningUnitTests()) {
            $rule->uncompromised(3); // checked against known breaches (Have I Been Pwned, only a hash prefix is sent); an unreachable service never blocks
        }

        return [
            $required ? 'required' : 'nullable', 'string', 'max:200', $rule,
            function ($attribute, $value, $fail) use ($email) {
                $name = strtolower(strstr((string) $email, '@', true) ?: '');
                if ($value && strlen($name) >= 4 && str_contains(strtolower($value), $name)) {
                    $fail('The password must not contain the name from your email address.');
                }
            },
        ];
    }

    public const HELP = 'At least 12 characters with upper and lower case letters, a number and a symbol.';
}
