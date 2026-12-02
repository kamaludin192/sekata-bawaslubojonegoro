<?php

namespace Tests\Feature\Phase1;

use App\Contracts\ClockInterface;
use App\Contracts\QrRendererInterface;
use App\Infrastructure\Qr\BaconQrRenderer;
use App\Infrastructure\Security\TotpAuthenticator;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TwoFactorTotpSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function bindFakeClock(CarbonImmutable $initialTime): object
    {
        $clock = new class($initialTime) implements ClockInterface
        {
            public function __construct(private CarbonImmutable $now) {}

            public function now(): CarbonImmutable
            {
                return $this->now;
            }

            public function setNow(CarbonImmutable $now): void
            {
                $this->now = $now;
            }

            public function advanceSeconds(int $seconds): void
            {
                $this->now = $this->now->addSeconds($seconds);
            }
        };

        $this->app->instance(ClockInterface::class, $clock);

        return $clock;
    }

    public function test_qr_renderer_interface_produces_local_svg_and_png_base64(): void
    {
        $renderer = $this->app->make(QrRendererInterface::class);
        $this->assertInstanceOf(BaconQrRenderer::class, $renderer);

        $svg = $renderer->renderSvg('otpauth://totp/SEKATA:test?secret=JBSWY3DPEHPK3PXP');
        $pngBase64 = $renderer->renderPngBase64('https://sekata.bojonegoro.bawaslu.go.id/verifikasi?code=BWS-BJN-TEST123');

        $this->assertStringContainsString('<svg', $svg);
        $decodedPng = base64_decode($pngBase64, true);
        $this->assertNotFalse($decodedPng);
        $this->assertStringStartsWith("\x89PNG", $decodedPng);
    }

    public function test_forced_2fa_enrollment_generates_encrypted_secret_local_svg_and_one_time_recovery_codes(): void
    {
        $clock = $this->bindFakeClock(CarbonImmutable::parse('2026-12-02 09:00:05', 'Asia/Jakarta'));

        $user = User::factory()->master()->create([
            'password' => Hash::make('StrongPass#2026!'),
            'must_change_password' => false,
            'password_changed_at' => $clock->now(),
        ]);

        $this->actingAs($user);

        // Visiting /2fa/setup generates pending encrypted secret & local SVG QR
        $setupResponse = $this->get('/2fa/setup');
        $setupResponse->assertOk();
        $setupResponse->assertSee('Auth\/TwoFactorSetup', false);

        $user->refresh();
        $secret = $user->two_factor_secret;
        $this->assertNotNull($secret);
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secret);

        // Raw SQLite database value must be encrypted, never plaintext Base32 secret
        $rawSecret = DB::table('users')->where('id', $user->id)->value('two_factor_secret');
        $this->assertIsString($rawSecret);
        $this->assertNotSame($secret, $rawSecret);

        // Invalid 6-digit code rejected
        $this->post('/2fa/setup/confirm', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        // Compute valid TOTP code via deterministic ClockInterface
        $totp = $this->app->make(TotpAuthenticator::class);
        $validCode = $totp->codeForStep($secret, $totp->currentStep());

        $confirmResponse = $this->post('/2fa/setup/confirm', ['code' => $validCode]);
        $confirmResponse->assertRedirect('/2fa/setup');

        $user->refresh();
        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertIsArray($user->two_factor_recovery_codes);
        $this->assertCount(8, $user->two_factor_recovery_codes);

        // Recovery codes visible ONCE right after confirmation redirect, never again on reload
        $firstReveal = $this->get('/2fa/setup');
        $firstReveal->assertOk();
        $firstReveal->assertSee('recoveryCodes', false);

        $secondVisit = $this->get('/2fa/setup');
        $secondVisit->assertRedirect('/');

        // Full access to dashboard & stateful API is now unlocked
        $this->get('/')->assertOk();
        $this->getJson('/api/v1/ping')
            ->assertOk()
            ->assertJsonPath('data.authenticated', true)
            ->assertJsonPath('data.user_id', $user->id);
    }

    public function test_totp_anti_replay_deterministically_rejects_same_30_second_window_and_allows_next_window(): void
    {
        // Step starts cleanly at 09:00:00 (window step = 09:00:00..09:00:29)
        $clock = $this->bindFakeClock(CarbonImmutable::parse('2026-12-02 09:00:05', 'Asia/Jakarta'));

        $secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';
        $user = User::factory()->master()->create([
            'email' => 'pimpinan@bojonegoro.bawaslu.go.id',
            'password' => Hash::make('StrongPass#2026!'),
            'must_change_password' => false,
            'password_changed_at' => $clock->now()->subHour(),
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => [Hash::make('ABCD-EFGH')],
            'two_factor_confirmed_at' => $clock->now()->subHour(),
            'last_totp_step' => null,
        ]);

        // 1st login at 09:00:05 redirects directly to 2FA challenge
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPass#2026!',
        ])->assertRedirect('/2fa/challenge');

        $this->get('/')->assertRedirect('/2fa/challenge');

        $totp = $this->app->make(TotpAuthenticator::class);
        $step1 = $totp->currentStep();
        $code1 = $totp->codeForStep($secret, $step1);

        $this->post('/2fa/challenge', ['code' => $code1])->assertRedirect('/');
        $this->getJson('/api/v1/ping')->assertOk();
        $this->assertSame($step1, $user->fresh()->last_totp_step);

        // Logout and attempt immediate replay inside the SAME 30s window (+10s -> 09:00:15)
        $this->post('/logout')->assertRedirect('/login');
        $clock->advanceSeconds(10);
        $this->assertSame($step1, $totp->currentStep());

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPass#2026!',
        ])->assertRedirect('/2fa/challenge');

        $this->post('/2fa/challenge', ['code' => $code1])
            ->assertSessionHasErrors('code');

        $this->getJson('/api/v1/ping')
            ->assertStatus(403)
            ->assertJsonPath('code', 'TWO_FACTOR_REQUIRED');

        // Advance past the 30-second window boundary (+35s -> 09:00:50 -> next step)
        $clock->advanceSeconds(35);
        $step2 = $totp->currentStep();
        $this->assertGreaterThan($step1, $step2);
        $code2 = $totp->codeForStep($secret, $step2);

        $this->post('/2fa/challenge', ['code' => $code2])->assertRedirect('/');
        $this->getJson('/api/v1/ping')->assertOk();
        $this->assertSame($step2, $user->fresh()->last_totp_step);
    }

    public function test_recovery_code_is_single_use_and_unlocks_session(): void
    {
        $clock = $this->bindFakeClock(CarbonImmutable::parse('2026-12-02 10:00:05', 'Asia/Jakarta'));

        $user = User::factory()->create([
            'email' => 'staf2fa@bojonegoro.bawaslu.go.id',
            'password' => Hash::make('StrongPass#2026!'),
            'must_change_password' => false,
            'password_changed_at' => $clock->now()->subHour(),
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_recovery_codes' => [
                Hash::make('WXYZ-1234'),
                Hash::make('MNOP-5678'),
            ],
            'two_factor_confirmed_at' => $clock->now()->subHour(),
        ]);

        // Login 1: consume WXYZ-1234
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPass#2026!',
        ])->assertRedirect('/2fa/challenge');

        $this->post('/2fa/challenge', ['code' => 'wxyz-1234'])->assertRedirect('/');
        $this->getJson('/api/v1/ping')->assertOk();

        $user->refresh();
        $this->assertCount(1, $user->two_factor_recovery_codes);

        // Login 2: reusing WXYZ-1234 MUST fail
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'StrongPass#2026!',
        ])->assertRedirect('/2fa/challenge');

        $this->post('/2fa/challenge', ['code' => 'WXYZ-1234'])
            ->assertSessionHasErrors('code');

        $this->getJson('/api/v1/ping')
            ->assertStatus(403)
            ->assertJsonPath('code', 'TWO_FACTOR_REQUIRED');
    }
}
