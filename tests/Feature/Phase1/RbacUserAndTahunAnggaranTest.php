<?php

namespace Tests\Feature\Phase1;

use App\Actions\Auth\BootstrapMasterAction;
use App\Contracts\ClockInterface;
use App\Enums\TahunAnggaranStatus;
use App\Enums\UserRole;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Infrastructure\Security\TotpAuthenticator;
use App\Models\AuditLog;
use App\Models\RpdTarget;
use App\Models\TahunAnggaran;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacUserAndTahunAnggaranTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET_MASTER = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    private const MASTER_PASSWORD = 'MasterSecret#2026!';

    private function bindFakeClock(CarbonImmutable $initialTime): object
    {
        $clock = new class($initialTime) implements ClockInterface
        {
            public function __construct(private CarbonImmutable $now) {}

            public function now(): CarbonImmutable
            {
                return $this->now;
            }

            public function advanceSeconds(int $seconds): void
            {
                $this->now = $this->now->addSeconds($seconds);
            }
        };

        $this->app->instance(ClockInterface::class, $clock);

        return $clock;
    }

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    private function currentMasterTotp(): string
    {
        $totp = $this->app->make(TotpAuthenticator::class);

        return $totp->codeForStep(self::SECRET_MASTER, $totp->currentStep());
    }

    public function test_admin_can_manage_regular_users_and_is_forbidden_from_master_or_second_admin(): void
    {
        $master = User::factory()->master()->create([
            'password' => Hash::make(self::MASTER_PASSWORD),
            'must_change_password' => false,
            'two_factor_secret' => self::SECRET_MASTER,
            'two_factor_confirmed_at' => now(),
        ]);

        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_secret' => self::SECRET_MASTER,
            'two_factor_confirmed_at' => now(),
        ]);

        $staff = User::factory()->create([
            'email' => 'staf1@bojonegoro.bawaslu.go.id',
            'must_change_password' => false,
        ]);

        $this->actingVerified($admin);

        // Admin can list users without leaking secret fields
        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonMissingPath('data.0.password')
            ->assertJsonMissingPath('data.0.two_factor_secret');

        // Admin can create User and receives 16-char temporary_password once
        $createRes = $this->postJson('/api/v1/users', [
            'nip' => '199501012022031001',
            'nama_lengkap' => 'Budi Santoso',
            'jabatan' => 'Staf Pengawasan',
            'email' => 'budi@bojonegoro.bawaslu.go.id',
            'role' => 'User',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.user.role', 'User')
            ->assertJsonPath('data.user.must_change_password', true);

        $tempPass = (string) $createRes->json('data.temporary_password');
        $this->assertSame(16, strlen($tempPass));

        $budi = User::query()->where('email', 'budi@bojonegoro.bawaslu.go.id')->firstOrFail();
        $this->assertTrue(Hash::check($tempPass, $budi->password));

        // Admin can reset security on User (revoking sessions & clearing 2FA)
        DB::table('sessions')->insert([
            'id' => 'budi-sess-1',
            'user_id' => $budi->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'p',
            'last_activity' => time(),
        ]);

        $resetRes = $this->postJson("/api/v1/users/{$budi->id}/reset-security");
        $resetRes->assertOk();
        $this->assertSame(16, strlen((string) $resetRes->json('data.temporary_password')));
        $this->assertSame(0, DB::table('sessions')->where('user_id', $budi->id)->count());

        // Admin CANNOT create Admin or Master (403)
        $this->postJson('/api/v1/users', [
            'nama_lengkap' => 'Admin Kedua',
            'email' => 'admin2@bojonegoro.bawaslu.go.id',
            'role' => 'Admin',
        ])->assertForbidden();

        $this->postJson('/api/v1/users', [
            'nama_lengkap' => 'Master Baru',
            'email' => 'master2@bojonegoro.bawaslu.go.id',
            'role' => 'Master',
        ])->assertForbidden();

        // Admin CANNOT edit, promote, toggle active, or reset security on Master (403)
        $this->putJson("/api/v1/users/{$master->id}", [
            'nama_lengkap' => 'Hacked Master',
            'jabatan' => 'Hacker',
            'role' => 'Master',
            'is_active' => true,
        ])->assertForbidden();

        $this->postJson("/api/v1/users/{$master->id}/toggle-active", ['is_active' => false])
            ->assertForbidden();

        $this->postJson("/api/v1/users/{$master->id}/reset-security")
            ->assertForbidden();

        $this->putJson("/api/v1/users/{$staff->id}", [
            'nama_lengkap' => $staff->nama_lengkap,
            'jabatan' => $staff->jabatan,
            'role' => 'Admin',
            'is_active' => true,
        ])->assertForbidden();
    }

    public function test_master_sensitive_actions_require_reauth_and_protect_last_active_master_and_single_admin(): void
    {
        $clock = $this->bindFakeClock(CarbonImmutable::parse('2026-12-02 11:00:05', 'Asia/Jakarta'));

        $master = User::factory()->master()->create([
            'password' => Hash::make(self::MASTER_PASSWORD),
            'must_change_password' => false,
            'two_factor_secret' => self::SECRET_MASTER,
            'two_factor_confirmed_at' => $clock->now()->subHour(),
            'last_totp_step' => null,
        ]);

        $admin = User::factory()->admin()->create([
            'email' => 'admin1@bojonegoro.bawaslu.go.id',
            'must_change_password' => false,
            'two_factor_secret' => self::SECRET_MASTER,
            'two_factor_confirmed_at' => $clock->now()->subHour(),
        ]);

        $this->actingVerified($master);

        // 1. Sensitive Master action WITHOUT password + TOTP rejected (422)
        $this->postJson('/api/v1/users', [
            'nama_lengkap' => 'Master Kedua',
            'email' => 'master2@bojonegoro.bawaslu.go.id',
            'role' => 'Master',
        ])->assertStatus(422)->assertJsonValidationErrors('actor_password');

        // 2. Missing/wrong TOTP rejected (422)
        $this->postJson("/api/v1/users/{$admin->id}/reset-security", [
            'actor_password' => self::MASTER_PASSWORD,
            'actor_totp_code' => '000000',
        ])->assertStatus(422)->assertJsonValidationErrors('actor_totp_code');

        // 3. Last active Master CANNOT be deactivated or demoted even WITH valid re-auth
        $totp1 = $this->currentMasterTotp();
        $this->postJson("/api/v1/users/{$master->id}/toggle-active", [
            'is_active' => false,
            'actor_password' => self::MASTER_PASSWORD,
            'actor_totp_code' => $totp1,
        ])->assertStatus(422)->assertJsonValidationErrors('is_active');
        $this->assertTrue($master->fresh()->is_active);

        // Advance 35s for fresh TOTP window and verify creating second Master succeeds WITH valid re-auth
        $clock->advanceSeconds(35);
        $totp2 = $this->currentMasterTotp();
        $this->postJson('/api/v1/users', [
            'nama_lengkap' => 'Master Kedua',
            'jabatan' => 'Komisioner',
            'email' => 'master2@bojonegoro.bawaslu.go.id',
            'role' => 'Master',
            'actor_password' => self::MASTER_PASSWORD,
            'actor_totp_code' => $totp2,
        ])->assertCreated();

        // 4. Master CANNOT create a 2nd active Admin while 1st Admin is active
        $clock->advanceSeconds(35);
        $totp3 = $this->currentMasterTotp();
        $this->postJson('/api/v1/users', [
            'nama_lengkap' => 'Admin Konflik',
            'email' => 'admin.conflict@bojonegoro.bawaslu.go.id',
            'role' => 'Admin',
            'actor_password' => self::MASTER_PASSWORD,
            'actor_totp_code' => $totp3,
        ])->assertStatus(422)->assertJsonValidationErrors('role');

        // 5. Master CAN reset security on Admin WITH valid re-auth
        $clock->advanceSeconds(35);
        $totp4 = $this->currentMasterTotp();
        $resetAdmin = $this->postJson("/api/v1/users/{$admin->id}/reset-security", [
            'actor_password' => self::MASTER_PASSWORD,
            'actor_totp_code' => $totp4,
        ]);
        $resetAdmin->assertOk();
        $this->assertSame(16, strlen((string) $resetAdmin->json('data.temporary_password')));
        $this->assertTrue($admin->fresh()->must_change_password);
        $this->assertNull($admin->fresh()->two_factor_confirmed_at);

        // 6. Now that 2 Masters exist, deactivating Master #2 succeeds and revokes Master #2's sessions
        $master2 = User::query()->where('email', 'master2@bojonegoro.bawaslu.go.id')->firstOrFail();
        $clock->advanceSeconds(35);
        $totp5 = $this->currentMasterTotp();
        $this->postJson("/api/v1/users/{$master2->id}/toggle-active", [
            'is_active' => false,
            'actor_password' => self::MASTER_PASSWORD,
            'actor_totp_code' => $totp5,
        ])->assertOk()->assertJsonPath('data.is_active', false);
    }

    public function test_tahun_anggaran_arsip_editing_audit_log_scoping_and_user_role_restrictions(): void
    {
        $bootstrap = app(BootstrapMasterAction::class)->execute();
        $master = $bootstrap->masterUser;
        $master->forceFill([
            'password' => Hash::make(self::MASTER_PASSWORD),
            'must_change_password' => false,
            'two_factor_secret' => self::SECRET_MASTER,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_secret' => self::SECRET_MASTER,
            'two_factor_confirmed_at' => now(),
        ]);

        $user = User::factory()->create([
            'must_change_password' => false,
            'two_factor_secret' => self::SECRET_MASTER,
            'two_factor_confirmed_at' => now(),
        ]);

        // Seed one sensitive security log alongside operational logs
        AuditLog::create([
            'user_id' => $master->id,
            'user_email_snapshot' => $master->email,
            'user_role_snapshot' => 'Master',
            'action' => 'auth.login_password_verified',
            'entity_type' => 'users',
            'entity_id' => $master->id,
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        // 1. User gets 200 on read TahunAnggaran, but 403 on TA mutations, User endpoints, and AuditLog
        $this->actingVerified($user);
        $this->getJson('/api/v1/tahun-anggaran')->assertOk()->assertJsonCount(3, 'data');
        $this->postJson('/api/v1/tahun-anggaran', [
            'tahun' => 2029,
            'label' => '2029',
            'status' => 'RENCANA',
        ])->assertForbidden();
        $this->putJson('/api/v1/tahun-anggaran/2025', [
            'label' => '2025 Hack',
            'status' => 'ARSIP',
        ])->assertForbidden();
        $this->getJson('/api/v1/users')->assertForbidden();
        $this->postJson('/api/v1/users', [
            'nama_lengkap' => 'Test',
            'email' => 'test.forbidden@example.com',
            'role' => 'User',
        ])->assertForbidden();
        $this->getJson('/api/v1/audit-logs')->assertForbidden();

        // 2. Admin can create TA (seeds 12 RPD), edit ARSIP TA (logs before & after), and sees operational AuditLogs ONLY
        $this->actingVerified($admin);
        $this->postJson('/api/v1/tahun-anggaran', [
            'tahun' => 2028,
            'label' => '2028 (Rencana)',
            'status' => 'RENCANA',
        ])->assertCreated()->assertJsonPath('data.tahun', 2028);

        $this->assertSame(12, RpdTarget::query()->where('tahun_anggaran', 2028)->count());

        $this->putJson('/api/v1/tahun-anggaran/2025', [
            'label' => '2025 (Arsip Koreksi API)',
            'status' => TahunAnggaranStatus::Arsip->value,
        ])->assertOk()->assertJsonPath('data.label', '2025 (Arsip Koreksi API)');

        $taAudit = AuditLog::query()->action('tahun_anggaran.updated')->latest('id')->firstOrFail();
        $this->assertSame('2025 (Arsip)', $taAudit->old_values['label']);
        $this->assertSame('2025 (Arsip Koreksi API)', $taAudit->new_values['label']);

        $adminLogs = $this->getJson('/api/v1/audit-logs')->assertOk()->json('data');
        $adminActions = array_column($adminLogs, 'action');
        $this->assertContains('tahun_anggaran.updated', $adminActions);
        $this->assertNotContains('auth.login_password_verified', $adminActions);
        $this->assertNotContains('auth.bootstrap_master', $adminActions);

        // 3. Master sees full audit logs including auth.* entries
        $this->actingVerified($master);
        $masterLogs = $this->getJson('/api/v1/audit-logs')->assertOk()->json('data');
        $masterActions = array_column($masterLogs, 'action');
        $this->assertContains('auth.login_password_verified', $masterActions);
        $this->assertContains('tahun_anggaran.updated', $masterActions);

        // 4. DeviceSessionController lists active session and revokes other sessions cleanly
        DB::table('sessions')->insert([
            'id' => 'foreign-master-session',
            'user_id' => $master->id,
            'ip_address' => '192.168.100.20',
            'user_agent' => 'Tablet',
            'payload' => 'p',
            'last_activity' => time() - 120,
        ]);

        $this->getJson('/api/v1/sessions')->assertOk();
        $this->postJson('/api/v1/sessions/logout-others', [
            'current_password' => self::MASTER_PASSWORD,
        ])->assertOk()->assertJsonPath('data.revoked_sessions', 1);
        $this->assertDatabaseMissing('sessions', ['id' => 'foreign-master-session']);
    }
}
