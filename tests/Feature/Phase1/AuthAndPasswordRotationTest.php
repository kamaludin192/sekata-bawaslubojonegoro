<?php

namespace Tests\Feature\Phase1;

use App\Actions\Auth\LogoutOtherDevicesAction;
use App\Data\Auth\LogoutOtherDevicesData;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthAndPasswordRotationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_and_password_reset_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'intruder@example.com'])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', ['email' => 'intruder@example.com'])->assertNotFound();
    }

    public function test_remember_me_is_absent_and_explicitly_rejected(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'remember_token'));

        $user = User::factory()->master()->create([
            'email' => 'master@bojonegoro.bawaslu.go.id',
            'password' => Hash::make('TempSecret#2026'),
            'must_change_password' => true,
        ]);

        // Submitting remember=true is explicitly rejected
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'TempSecret#2026',
            'remember' => true,
        ])->assertSessionHasErrors('remember');

        $this->assertGuest();

        // Standard login succeeds without issuing any remember_web_* recaller cookie
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'TempSecret#2026',
        ]);

        $response->assertRedirect('/password/change');
        $this->assertAuthenticatedAs($user);

        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertStringNotContainsString('remember_web', $cookie->getName());
        }
    }

    public function test_guests_and_incomplete_auth_gates_are_blocked_from_dashboard_and_api(): void
    {
        // Unauthenticated
        $this->get('/')->assertRedirect('/login');
        $this->getJson('/api/v1/ping')->assertUnauthorized();

        // Authenticated but must_change_password = true
        $user = User::factory()->master()->create([
            'password' => Hash::make('TempSecret#2026'),
            'must_change_password' => true,
        ]);

        $this->actingAs($user);

        $this->get('/')->assertRedirect('/password/change');
        $this->get('/2fa/setup')->assertRedirect('/password/change');
        $this->getJson('/api/v1/ping')
            ->assertStatus(403)
            ->assertJsonPath('code', 'PASSWORD_CHANGE_REQUIRED');

        // After rotating password, still blocked until 2FA is configured/verified
        $user->forceFill([
            'must_change_password' => false,
            'password_changed_at' => now(),
        ])->save();

        $this->get('/')->assertRedirect('/2fa/setup');
        $this->getJson('/api/v1/ping')
            ->assertStatus(403)
            ->assertJsonPath('code', 'TWO_FACTOR_REQUIRED');
    }

    public function test_inactive_user_cannot_login_and_mid_session_deactivation_is_revoked(): void
    {
        $inactive = User::factory()->create([
            'email' => 'nonaktif@bojonegoro.bawaslu.go.id',
            'password' => Hash::make('StrongPass#2026'),
            'is_active' => false,
            'must_change_password' => false,
        ]);

        $this->post('/login', [
            'email' => $inactive->email,
            'password' => 'StrongPass#2026',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // User starts active, gets deactivated mid-session
        $active = User::factory()->create([
            'email' => 'aktif@bojonegoro.bawaslu.go.id',
            'password' => Hash::make('StrongPass#2026'),
            'is_active' => true,
            'must_change_password' => false,
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($active)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $active->id])
            ->get('/')
            ->assertOk();

        $active->update(['is_active' => false]);

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();

        // Re-verify JSON API 403 USER_INACTIVE path
        $this->actingAs($active)
            ->getJson('/api/v1/ping')
            ->assertStatus(403)
            ->assertJsonPath('code', 'USER_INACTIVE');
    }

    public function test_login_rate_limiter_locks_email_plus_ip_without_locking_master_from_legitimate_ip(): void
    {
        $master = User::factory()->master()->create([
            'email' => 'master@bojonegoro.bawaslu.go.id',
            'password' => Hash::make('TempSecret#2026'),
            'must_change_password' => true,
        ]);

        // 5 failed attempts from attacker IP 10.10.0.50
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.50'])
                ->post('/login', [
                    'email' => $master->email,
                    'password' => 'WrongPassword#99',
                ])
                ->assertSessionHasErrors('email');
        }

        // 6th attempt from same attacker IP gets 429 throttled
        $throttled = $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.50'])
            ->post('/login', [
                'email' => $master->email,
                'password' => 'TempSecret#2026',
            ]);
        $throttled->assertStatus(429);
        $this->assertTrue($throttled->headers->has('Retry-After'));

        // Legitimate Master on office IP 10.10.0.2 can still sign in cleanly
        $this->withServerVariables(['REMOTE_ADDR' => '10.10.0.2'])
            ->post('/login', [
                'email' => $master->email,
                'password' => 'TempSecret#2026',
            ])
            ->assertRedirect('/password/change');

        $this->assertAuthenticatedAs($master);
    }

    public function test_password_rotation_enforces_complexity_uniqueness_and_revokes_other_sessions(): void
    {
        $user = User::factory()->master()->create([
            'password' => Hash::make('InitTemp#2026Ab'),
            'must_change_password' => true,
        ]);

        DB::table('sessions')->insert([
            'id' => 'other-device-session',
            'user_id' => $user->id,
            'ip_address' => '192.168.1.99',
            'user_agent' => 'OtherDevice',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $this->actingAs($user);

        // Weak password (< 12 chars / missing symbol) rejected
        $this->post('/password/change', [
            'current_password' => 'InitTemp#2026Ab',
            'password' => 'weakpass1',
            'password_confirmation' => 'weakpass1',
        ])->assertSessionHasErrors('password');

        // Reusing old password rejected
        $this->post('/password/change', [
            'current_password' => 'InitTemp#2026Ab',
            'password' => 'InitTemp#2026Ab',
            'password_confirmation' => 'InitTemp#2026Ab',
        ])->assertSessionHasErrors('password');

        // Valid 12+ char strong password succeeds, clears must_change_password, and routes to 2FA setup
        $this->post('/password/change', [
            'current_password' => 'InitTemp#2026Ab',
            'password' => 'BawasluBojonegoro#2026!',
            'password_confirmation' => 'BawasluBojonegoro#2026!',
        ])->assertRedirect('/2fa/setup');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->password_changed_at);
        $this->assertTrue(Hash::check('BawasluBojonegoro#2026!', $user->password));
        $this->assertSame(0, DB::table('sessions')->where('id', 'other-device-session')->count());
        $this->assertNotNull(AuditLog::query()->action('auth.password_rotated')->where('entity_id', $user->id)->first());
    }

    public function test_logout_other_devices_action_requires_valid_password_and_revokes_other_sessions(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('MySecretPass#2026'),
        ]);

        DB::table('sessions')->insert([
            [
                'id' => 'current-sess-1',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Current',
                'payload' => 'x',
                'last_activity' => time(),
            ],
            [
                'id' => 'stale-sess-2',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.2',
                'user_agent' => 'Stale',
                'payload' => 'y',
                'last_activity' => time(),
            ],
        ]);

        $action = app(LogoutOtherDevicesAction::class);

        $rejected = false;
        try {
            $action->execute(new LogoutOtherDevicesData(
                user: $user,
                currentPassword: 'WrongPassword',
                currentSessionId: 'current-sess-1',
            ));
        } catch (ValidationException) {
            $rejected = true;
        }
        $this->assertTrue($rejected);
        $this->assertSame(2, DB::table('sessions')->where('user_id', $user->id)->count());

        $revoked = $action->execute(new LogoutOtherDevicesData(
            user: $user,
            currentPassword: 'MySecretPass#2026',
            currentSessionId: 'current-sess-1',
        ));

        $this->assertSame(1, $revoked);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertDatabaseHas('sessions', ['id' => 'current-sess-1']);
        $this->assertDatabaseMissing('sessions', ['id' => 'stale-sess-2']);
    }
}
