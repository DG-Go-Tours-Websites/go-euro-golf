<?php

namespace Tests\Feature;

use App\Mail\LoginAlert;
use App\Models\AdminUser;
use App\Models\BlockedIp;
use App\Models\LoginFailure;
use App\Models\Setting;
use App\Services\Security\TwoFactor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Brute-force lockout + alert email, threat network, 2FA, passkey endpoints, custom login URL, strong passwords. */
class AdminSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'Correct-Horse-9-Battery';

    private function admin(string $email = 'boss@example.com', string $role = 'admin'): AdminUser
    {
        return AdminUser::create(['name' => 'Boss', 'email' => $email, 'password' => self::PASSWORD, 'role' => $role]);
    }

    private function failFrom(string $ip, int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/admin/login', ['email' => "try{$i}@example.com", 'password' => 'nope']);
        }
    }

    public function test_repeated_failures_block_the_ip_and_email_the_alert_with_that_ip(): void
    {
        Mail::fake();
        Setting::put('security_alert_email', 'security@example.com');
        $this->failFrom('203.0.113.9', 5);

        $this->assertTrue(BlockedIp::where('ip', '203.0.113.9')->active()->exists());
        Mail::assertSent(LoginAlert::class, fn (LoginAlert $m) => $m->hasTo('security@example.com') && $m->block->ip === '203.0.113.9' && $m->failures === 5
            && str_contains($m->render(), '203.0.113.9'));
        Mail::assertSent(LoginAlert::class, 1);

        // locked out: even the right password is refused, and no second email goes out
        $this->admin();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD])->assertStatus(429);
        $this->assertGuest('admin');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->get('/admin/login')->assertStatus(429);
        Mail::assertSent(LoginAlert::class, 1);

        // other addresses are not affected
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD])->assertRedirect('/admin');
    }

    public function test_alert_falls_back_to_the_notification_address(): void
    {
        Mail::fake();
        Setting::put('notification_emails', 'owner@example.com');
        $this->failFrom('203.0.113.20', 5);
        Mail::assertSent(LoginAlert::class, fn ($m) => $m->hasTo('owner@example.com'));
    }

    public function test_allow_listed_ips_are_never_blocked(): void
    {
        Mail::fake();
        Setting::put('security_allow_ips', '203.0.113.30');
        $this->failFrom('203.0.113.30', 8);
        $this->assertSame(0, BlockedIp::count());
        Mail::assertNothingSent();
    }

    public function test_limits_are_configurable_and_a_good_login_clears_the_count(): void
    {
        Mail::fake();
        Setting::put('security_max_attempts', '3');
        $this->admin();
        $this->failFrom('203.0.113.40', 2);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.40'])->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD])->assertRedirect('/admin');
        $this->assertSame(0, LoginFailure::where('ip', '203.0.113.40')->count());
        auth('admin')->logout();
        $this->failFrom('203.0.113.40', 3);
        $this->assertTrue(BlockedIp::where('ip', '203.0.113.40')->active()->exists());
    }

    public function test_an_administrator_can_unblock_and_block_ips(): void
    {
        $me = $this->admin();
        BlockedIp::create(['ip' => '203.0.113.50', 'reason' => 'test', 'blocked_until' => now()->addHour()]);
        $this->actingAs($me, 'admin')->get('/admin/security')->assertOk()->assertSee('203.0.113.50');
        $this->actingAs($me, 'admin')->delete('/admin/security/blocks/203.0.113.50')->assertRedirect();
        $this->assertSame(0, BlockedIp::count());

        $this->actingAs($me, 'admin')->post('/admin/security/blocks', ['ip' => '203.0.113.51'])->assertRedirect();
        $this->assertTrue(BlockedIp::where('ip', '203.0.113.51')->first()->permanent);
        $this->actingAs($me, 'admin')->post('/admin/security/blocks', ['ip' => '127.0.0.1'])->assertStatus(422); // your own address
    }

    public function test_threat_network_refuses_listed_ips_and_fails_open(): void
    {
        Setting::put('threat_enabled', '1');
        Setting::put('threat_api_key_enc', Crypt::encryptString('test-key'));
        $this->admin();

        $score = 100;
        Http::fake(function () use (&$score) {
            return $score === null ? Http::response('down', 500) : Http::response(['data' => ['abuseConfidenceScore' => $score]]);
        });
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD])->assertStatus(429);
        $this->assertGuest('admin');

        $score = 3;
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.8'])->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD])->assertRedirect('/admin');

        auth('admin')->logout();
        $score = null; // the service is down
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD])->assertRedirect('/admin');
    }

    public function test_locked_out_ips_are_reported_only_when_reporting_is_on(): void
    {
        Mail::fake();
        Setting::put('threat_enabled', '1');
        Setting::put('threat_api_key_enc', Crypt::encryptString('test-key'));
        Http::fake(['api.abuseipdb.com/api/v2/check*' => Http::response(['data' => ['abuseConfidenceScore' => 0]]), 'api.abuseipdb.com/api/v2/report' => Http::response(['data' => []])]);

        $this->failFrom('198.51.100.20', 5);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/report'));

        Setting::put('threat_report', '1');
        $this->failFrom('198.51.100.21', 5);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/report') && $r['ip'] === '198.51.100.21' && $r['categories'] === '18');
    }

    public function test_the_threat_network_key_can_be_tested(): void
    {
        Http::fake(['api.abuseipdb.com/*' => Http::sequence()->push(['data' => ['abuseConfidenceScore' => 0]])->push('no', 401)]);
        $this->actingAs($this->admin(), 'admin')->put('/admin/security/threat-test', ['threat_api_key' => 'abc'])->assertSessionHas('status', 'Connected. The key works.');
        $this->actingAs($this->admin('b@example.com'), 'admin')->put('/admin/security/threat-test', ['threat_api_key' => 'bad'])->assertSessionHas('threat_error');
    }

    public function test_two_factor_login_with_code_and_recovery_code(): void
    {
        $user = $this->admin();
        $secret = (new Google2FA())->generateSecretKey();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $codes = app(TwoFactor::class)->generateRecoveryCodes($user);

        $this->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD])->assertRedirect('/admin/login/verify');
        $this->assertGuest('admin');
        $this->get('/admin/login/verify')->assertOk()->assertSee('Verify and sign in');

        $this->post('/admin/login/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest('admin');
        $this->assertSame(1, LoginFailure::where('kind', 'two_factor')->count());

        $this->post('/admin/login/verify', ['code' => (new Google2FA())->getCurrentOtp($secret)])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user->fresh(), 'admin');

        // recovery code: works once
        auth('admin')->logout();
        $this->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD]);
        $this->post('/admin/login/verify', ['code' => $codes[0]])->assertRedirect('/admin');
        auth('admin')->logout();
        $this->post('/admin/login', ['email' => 'boss@example.com', 'password' => self::PASSWORD]);
        $this->post('/admin/login/verify', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertCount(9, (array) $user->fresh()->two_factor_recovery_codes);
    }

    public function test_the_verify_step_needs_the_password_step_first(): void
    {
        $this->get('/admin/login/verify')->assertRedirect('/admin/login');
        $this->post('/admin/login/verify', ['code' => '123456'])->assertRedirect('/admin/login');
    }

    public function test_user_can_set_up_and_turn_off_two_factor(): void
    {
        $user = $this->admin();
        $this->actingAs($user, 'admin')->post('/admin/account/two-factor')->assertRedirect();
        $page = $this->actingAs($user, 'admin')->get('/admin/account')->assertOk()->assertSee('data:image/svg+xml');
        $secret = session('two_factor_setup');
        $this->assertNotEmpty($secret);

        $this->actingAs($user, 'admin')->post('/admin/account/two-factor/confirm', ['code' => '111111'])->assertSessionHasErrorsIn('twoFactor', 'code');
        $this->actingAs($user, 'admin')->post('/admin/account/two-factor/confirm', ['code' => (new Google2FA())->getCurrentOtp($secret)])->assertRedirect()->assertSessionHas('recovery_codes');
        $user->refresh();
        $this->assertTrue($user->hasTwoFactor());
        $this->assertSame($secret, $user->two_factor_secret);
        $this->assertStringNotContainsString($secret, (string) $user->getRawOriginal('two_factor_secret')); // encrypted at rest
        $this->assertCount(10, (array) $user->two_factor_recovery_codes);

        $this->actingAs($user, 'admin')->delete('/admin/account/two-factor', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertTrue($user->fresh()->hasTwoFactor());
        $this->actingAs($user, 'admin')->delete('/admin/account/two-factor', ['current_password' => self::PASSWORD])->assertRedirect();
        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_administrator_can_reset_someone_elses_two_factor(): void
    {
        $me = $this->admin();
        $other = $this->admin('other@example.com', 'editor');
        $other->forceFill(['two_factor_secret' => 'ABCDEFGHIJKLMNOP', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($me, 'admin')->post("/admin/users/{$other->id}/reset-two-factor")->assertRedirect();
        $this->assertFalse($other->fresh()->hasTwoFactor());
        $this->actingAs($other, 'admin')->post("/admin/users/{$me->id}/reset-two-factor")->assertForbidden();
    }

    public function test_passkey_sign_in_endpoints_work_for_guests_only_and_refuse_garbage(): void
    {
        $this->postJson('/admin/login/passkey/options')->assertOk()->assertJsonStructure(['challenge']);
        $this->postJson('/admin/login/passkey', ['id' => 'x', 'rawId' => 'x', 'type' => 'public-key', 'response' => ['authenticatorData' => 'x', 'clientDataJSON' => 'x', 'signature' => 'x']])->assertStatus(422);
        $this->assertSame(1, LoginFailure::where('kind', 'passkey')->count());
        $this->get('/admin/login')->assertSee('data-passkey-login', false);
    }

    public function test_passkey_registration_needs_a_signed_in_user(): void
    {
        $this->postJson('/admin/account/passkeys/options')->assertUnauthorized();
        $this->actingAs($this->admin(), 'admin')->postJson('/admin/account/passkeys/options')->assertOk()->assertJsonStructure(['challenge', 'user']);
    }

    public function test_strong_passwords_are_required_for_admin_users_and_password_changes(): void
    {
        $me = $this->admin();
        $new = ['name' => 'New', 'email' => 'newbie@example.com', 'role' => 'editor'];
        foreach (['short1!A', 'alllowercase-123!', 'NoSymbolsHere1234', 'NoNumbers-Here-Abc', 'newbie-Pass-2026!'] as $weak) { // last: contains the name from the email
            $this->actingAs($me, 'admin')->post('/admin/users', $new + ['password' => $weak, 'password_confirmation' => $weak])->assertSessionHasErrors('password');
        }
        $this->assertSame(1, AdminUser::count());
        $this->actingAs($me, 'admin')->post('/admin/users', $new + ['password' => 'Tr0ub4dor&3-Horse', 'password_confirmation' => 'Tr0ub4dor&3-Horse'])->assertRedirect('/admin/users');
        $this->assertSame(2, AdminUser::count());

        $this->actingAs($me, 'admin')->put('/admin/account/password', ['current_password' => 'wrong', 'password' => 'Another-Str0ng-One', 'password_confirmation' => 'Another-Str0ng-One'])->assertSessionHasErrors('current_password');
        $this->actingAs($me, 'admin')->put('/admin/account/password', ['current_password' => self::PASSWORD, 'password' => 'weakpassword', 'password_confirmation' => 'weakpassword'])->assertSessionHasErrors('password');
        $this->actingAs($me, 'admin')->put('/admin/account/password', ['current_password' => self::PASSWORD, 'password' => 'Another-Str0ng-One', 'password_confirmation' => 'Another-Str0ng-One'])->assertSessionHasNoErrors();
        $this->assertNotNull($me->fresh()->password_changed_at);
    }

    public function test_custom_login_address_hides_the_default_one(): void
    {
        $me = $this->admin();
        $this->actingAs($me, 'admin')->put('/admin/security', $this->settings(['admin_login_slug' => 'admin']))->assertSessionHasErrors('admin_login_slug');
        $this->actingAs($me, 'admin')->put('/admin/security', $this->settings(['admin_login_slug' => 'Bad Slug']))->assertSessionHasErrors('admin_login_slug');
        $this->actingAs($me, 'admin')->put('/admin/security', $this->settings(['admin_login_slug' => 'team-door-7']))->assertSessionHasNoErrors();
        $this->assertSame('team-door-7', Setting::get('admin_login_slug'));
        auth('admin')->logout();

        // rebuild the route table the way the next request would see it
        $router = $this->app['router'];
        $router->setRoutes(new RouteCollection());
        $router->middleware('web')->group(base_path('routes/web.php'));
        $router->getRoutes()->refreshNameLookups();

        $this->assertSame(url('/team-door-7'), route('admin.login'));
        $this->get('/team-door-7')->assertOk()->assertSee('Welcome');
        $this->get('/admin/login')->assertNotFound();
        $this->get('/admin')->assertNotFound();   // no redirect that would reveal the address
        $this->post('/team-door-7', ['email' => 'boss@example.com', 'password' => self::PASSWORD])->assertRedirect('/admin');
    }

    public function test_requiring_two_step_sends_unprotected_users_to_my_security(): void
    {
        $me = $this->admin();
        Setting::put('security_require_2fa', '1');
        $this->actingAs($me, 'admin')->get('/admin')->assertRedirect('/admin/account');
        $this->actingAs($me, 'admin')->get('/admin/account')->assertOk();
        $me->forceFill(['two_factor_secret' => 'ABCDEFGHIJKLMNOP', 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($me, 'admin')->get('/admin')->assertOk();
    }

    public function test_editors_reach_my_security_but_not_the_security_settings(): void
    {
        $editor = $this->admin('ed@example.com', 'editor');
        $this->actingAs($editor, 'admin')->get('/admin/account')->assertOk();
        $this->actingAs($editor, 'admin')->get('/admin/security')->assertForbidden();
        $this->actingAs($editor, 'admin')->get('/admin/packages')->assertOk();
    }

    private function settings(array $over = []): array
    {
        return $over + ['security_max_attempts' => 5, 'security_window_minutes' => 15, 'security_block_minutes' => 60, 'threat_threshold' => 75];
    }
}
