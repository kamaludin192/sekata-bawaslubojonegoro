<?php

namespace Tests\Feature\Phase2;

use App\Enums\KelompokAnggaran;
use App\Enums\ProgramStatus;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaShellAndSyncTest extends TestCase
{
    use RefreshDatabase;

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    public function test_unauthenticated_and_incomplete_2fa_users_are_blocked_from_workspace_shell(): void
    {
        $this->get('/?tab=program')->assertRedirect('/login');

        $pendingPasswordUser = User::factory()->master()->create([
            'password' => Hash::make('StrongPass#2026!'),
            'must_change_password' => true,
        ]);

        $this->actingAs($pendingPasswordUser)
            ->get('/?tab=users')
            ->assertRedirect('/password/change');

        $pending2faUser = User::factory()->admin()->create([
            'must_change_password' => false,
            'password_changed_at' => now(),
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ]);

        $this->actingAs($pending2faUser)
            ->get('/?tab=dashboard')
            ->assertRedirect('/2fa/setup');

        $enrolledButUnchallenged = User::factory()->create([
            'must_change_password' => false,
            'password_changed_at' => now(),
            'two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP',
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingAs($enrolledButUnchallenged)
            ->get('/?tab=renja')
            ->assertRedirect('/2fa/challenge');
    }

    public function test_master_and_admin_can_access_all_8_workspace_tabs_while_user_cannot_open_users_tab(): void
    {
        TahunAnggaran::create([
            'tahun' => 2026,
            'label' => '2026',
            'status' => TahunAnggaranStatus::Aktif,
        ]);

        $master = User::factory()->master()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingVerified($master);

        $allTabs = ['dashboard', 'program', 'renja', 'jadwal', 'notulen', 'pleno', 'users', 'tautan'];
        foreach ($allTabs as $tab) {
            $this->get("/?tab={$tab}&ta=2026")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Workspace/Index')
                    ->where('initialTab', $tab)
                    ->where('initialTahun', 2026)
                    ->where('permissions.canViewUsers', true)
                    ->where('permissions.canManageMasterOrAdminUsers', true)
                    ->where('permissions.canManageData', true));
        }

        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingVerified($admin)
            ->get('/?tab=users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Workspace/Index')
                ->where('initialTab', 'users')
                ->where('permissions.canViewUsers', true)
                ->where('permissions.canManageMasterOrAdminUsers', false)
                ->where('permissions.canViewSensitiveAuditLogs', false));

        $staff = User::factory()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        // Regular User requesting Tab 7 (users) is safely normalized to dashboard and cannot query /api/v1/users.
        $this->actingVerified($staff)
            ->get('/?tab=users')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Workspace/Index')
                ->where('initialTab', 'dashboard')
                ->where('permissions.canViewUsers', false)
                ->where('permissions.canManageData', false));

        $this->getJson('/api/v1/users')->assertForbidden();
        $this->getJson('/api/v1/audit-logs')->assertForbidden();
        $this->getJson('/api/v1/tahun-anggaran')->assertOk();
    }

    public function test_api_v1_mutations_reject_missing_csrf_token_with_419_when_csrf_middleware_runs(): void
    {
        // Override only runningUnitTests() so Laravel's real CSRF verification pipeline executes.
        $this->app->bind(ValidateCsrfToken::class, function ($app) {
            return new class($app, $app['encrypter']) extends ValidateCsrfToken
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });

        $master = User::factory()->master()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingVerified($master);

        // Missing CSRF header/token must be rejected with HTTP 419
        $this->postJson('/api/v1/tahun-anggaran', [
            'tahun' => 2029,
            'label' => '2029 (Rencana)',
            'status' => TahunAnggaranStatus::Rencana->value,
        ])->assertStatus(419);

        $route = Route::getRoutes()->getByName('api.v1.tahun-anggaran.store');
        $this->assertNotNull($route);
        $this->assertContains(
            ValidateCsrfToken::class,
            $this->app->make('router')->gatherRouteMiddleware($route),
        );

        $this->assertDatabaseMissing('tahun_anggarans', ['tahun' => 2029]);

        // Valid session CSRF token succeeds with HTTP 201
        $this->withSession([
            EnsureTwoFactorVerified::SESSION_KEY => $master->id,
            '_token' => 'sekata-valid-csrf-token',
        ])
            ->withHeader('X-CSRF-TOKEN', 'sekata-valid-csrf-token')
            ->postJson('/api/v1/tahun-anggaran', [
                'tahun' => 2029,
                'label' => '2029 (Rencana)',
                'status' => TahunAnggaranStatus::Rencana->value,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('tahun_anggarans', ['tahun' => 2029]);
    }

    public function test_program_renja_and_jadwal_schedule_edits_synchronize_across_two_independent_sessions(): void
    {
        TahunAnggaran::create([
            'tahun' => 2026,
            'label' => '2026',
            'status' => TahunAnggaranStatus::Aktif,
        ]);

        $master = User::factory()->master()->create([
            'email' => 'master.sync@bojonegoro.bawaslu.go.id',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $viewer = User::factory()->create([
            'email' => 'staf.sync@bojonegoro.bawaslu.go.id',
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        // Session A (Master) creates Program Kerja + unscheduled RENJA item
        $this->actingVerified($master);

        $progRes = $this->postJson('/api/v1/program-kerja', [
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-SYNC',
            'nama_program' => 'Program Sinkronisasi Lintas Perangkat',
            'penanggung_jawab' => 'Ketua Bawaslu',
            'target_output' => '100% Sinkron',
            'capaian_persen' => 45,
            'status_program' => ProgramStatus::Berjalan->value,
        ])->assertCreated();

        $programId = $progRes->json('data.id');

        $renjaRes = $this->postJson('/api/v1/renja', [
            'tahun_anggaran' => 2026,
            'program_id' => $programId,
            'kode_kegiatan' => 'RJ-2026-SYNC',
            'nama_kegiatan' => 'Rapat Sinkronisasi Tanpa Tanggal Awal',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional->value,
            'tipe_kegiatan' => 'Rapat Biasa',
            'tanggal_kegiatan' => null,
            'pagu' => '25000000.00',
            'serapan' => '0.00',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
            'status_kegiatan' => RenjaStatus::BelumTerlaksana->value,
        ])->assertCreated();

        $renjaId = $renjaRes->json('data.id');

        // Session B (User in separate session) immediately sees unscheduled item via API
        $this->flushSession();
        $this->actingVerified($viewer);

        $this->getJson('/api/v1/jadwal?ta=2026')
            ->assertOk()
            ->assertJsonCount(0, 'data.scheduled')
            ->assertJsonCount(1, 'data.unscheduled')
            ->assertJsonPath('data.unscheduled.0.kode_kegiatan', 'RJ-2026-SYNC');

        // Session A (Master) uses Edit RENJA / Jadwal shortcut to assign tanggal_kegiatan without pagu payload
        $this->flushSession();
        $this->actingVerified($master);

        $this->putJson("/api/v1/renja/{$renjaId}", [
            'program_id' => $programId,
            'kode_kegiatan' => 'RJ-2026-SYNC',
            'nama_kegiatan' => 'Rapat Sinkronisasi Dijadwalkan',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional->value,
            'tipe_kegiatan' => 'Rapat Biasa',
            'tanggal_kegiatan' => '2026-11-20',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
            'status_kegiatan' => RenjaStatus::Berjalan->value,
        ])->assertOk();

        // Session B (User) refreshes and sees chronological scheduled event + intact pagu across tabs
        $this->flushSession();
        $this->actingVerified($viewer);

        $this->getJson('/api/v1/jadwal?ta=2026')
            ->assertOk()
            ->assertJsonCount(1, 'data.scheduled')
            ->assertJsonCount(0, 'data.unscheduled')
            ->assertJsonPath('data.scheduled.0.kode_kegiatan', 'RJ-2026-SYNC')
            ->assertJsonPath('data.scheduled.0.tanggal_kegiatan', '2026-11-20');

        $this->getJson('/api/v1/renja?ta=2026')
            ->assertOk()
            ->assertJsonPath('data.0.pagu', '25000000.00')
            ->assertJsonPath('data.0.pagu_semula', '25000000.00')
            ->assertJsonPath('data.0.tanggal_kegiatan', '2026-11-20');

        $this->getJson('/api/v1/program-kerja?ta=2026')
            ->assertOk()
            ->assertJsonPath('data.0.renja_count', 1);
    }
}
