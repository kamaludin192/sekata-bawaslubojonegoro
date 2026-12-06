<?php

namespace Tests\Feature\Phase3;

use App\Actions\Anggaran\SeedInitialRealisasiAction;
use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Contracts\ClockInterface;
use App\Data\Anggaran\SeedInitialRealisasiData;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\RealisasiLog;
use App\Models\RenjaKegiatan;
use App\Models\RpdTarget;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeClock;
use Tests\TestCase;

class RealisasiAndKurvaSTest extends TestCase
{
    use RefreshDatabase;

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    private function bindClock(string $now = '2026-06-15 10:00:00'): FakeClock
    {
        $clock = new FakeClock(CarbonImmutable::parse($now));
        $this->app->instance(ClockInterface::class, $clock);

        return $clock;
    }

    private function seedTahun(int $tahun, TahunAnggaranStatus $status): void
    {
        $this->app->make(CreateTahunAnggaranAction::class)->execute(
            new CreateTahunAnggaranData(
                tahun: $tahun,
                label: (string) $tahun,
                status: $status,
            ),
        );
    }

    private function seedRenja(
        int $tahun = 2026,
        string $pagu = '50000000000.00',
        string $serapan = '12500000000.00',
        ?string $tanggal = '2026-03-05',
        string $kode = 'RJ-2026-KURVA',
    ): RenjaKegiatan {
        return RenjaKegiatan::create([
            'tahun_anggaran' => $tahun,
            'program_id' => null,
            'kode_kegiatan' => $kode,
            'nama_kegiatan' => 'Pengawasan Tahapan Pemilu',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional,
            'tipe_kegiatan' => 'Pengawasan Lapangan',
            'tanggal_kegiatan' => $tanggal,
            'pagu_semula' => $pagu,
            'pagu' => $pagu,
            'serapan' => $serapan,
            'tahap_pencairan' => TahapPencairan::PengajuanSpj,
            'status_kegiatan' => RenjaStatus::Berjalan,
        ]);
    }

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function test_rpd_targets_reject_non_monotonic_or_out_of_range_curves_and_persist_audit_trail(): void
    {
        $this->bindClock();
        $this->seedTahun(2026, TahunAnggaranStatus::Aktif);

        $admin = $this->makeAdmin();
        $staff = User::factory()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $decreasing = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $decreasing[] = [
                'bulan' => $bulan,
                'target_kumulatif_persen' => number_format(max(1, 60 - $bulan), 2, '.', ''),
            ];
        }

        $this->actingVerified($admin)
            ->putJson('/api/v1/rpd-targets/2026', ['targets' => $decreasing])
            ->assertStatus(422)
            ->assertJsonValidationErrors('targets.2');

        $outOfRange = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $outOfRange[] = [
                'bulan' => $bulan,
                'target_kumulatif_persen' => $bulan === 12 ? '101.00' : number_format($bulan * 5, 2, '.', ''),
            ];
        }

        $this->actingVerified($admin)
            ->putJson('/api/v1/rpd-targets/2026', ['targets' => $outOfRange])
            ->assertStatus(422)
            ->assertJsonValidationErrors('targets.12');

        $valid = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $valid[] = [
                'bulan' => $bulan,
                'target_kumulatif_persen' => number_format($bulan * 5, 2, '.', ''),
            ];
        }

        $this->actingVerified($admin)
            ->putJson('/api/v1/rpd-targets/2026', ['targets' => $valid])
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('data.11.target_kumulatif_persen', '60.00');

        $this->assertSame(
            '60.00',
            (string) RpdTarget::query()->where('tahun_anggaran', 2026)->where('bulan', 12)->value('target_kumulatif_persen'),
        );

        $audit = AuditLog::query()->action('rpd.updated')->latest('id')->firstOrFail();
        $this->assertSame('5.00', $audit->old_values['targets'][0]['target_kumulatif_persen']);
        $this->assertSame('60.00', $audit->new_values['targets'][11]['target_kumulatif_persen']);

        $this->actingVerified($staff)
            ->putJson('/api/v1/rpd-targets/2026', ['targets' => $valid])
            ->assertForbidden();
    }

    public function test_record_realisasi_rejects_over_pagu_future_and_cross_year_dates_then_accepts_downward_correction(): void
    {
        $this->bindClock('2026-06-15 10:00:00');
        $this->seedTahun(2026, TahunAnggaranStatus::Aktif);

        $admin = $this->makeAdmin();
        $renja = $this->seedRenja();

        $endpoint = "/api/v1/renja/{$renja->id}/realisasi";

        $this->actingVerified($admin)->postJson($endpoint, [
            'serapan_sesudah' => '50000000000.01',
            'tanggal_realisasi' => '2026-05-10',
            'tahap_pencairan' => TahapPencairan::VerifikasiBpp->value,
        ])->assertStatus(422)->assertJsonValidationErrors('serapan_sesudah');

        $this->actingVerified($admin)->postJson($endpoint, [
            'serapan_sesudah' => '15000000000.00',
            'tanggal_realisasi' => '2026-06-16',
            'tahap_pencairan' => TahapPencairan::VerifikasiBpp->value,
        ])->assertStatus(422)->assertJsonValidationErrors('tanggal_realisasi');

        $this->actingVerified($admin)->postJson($endpoint, [
            'serapan_sesudah' => '15000000000.00',
            'tanggal_realisasi' => '2025-12-31',
            'tahap_pencairan' => TahapPencairan::VerifikasiBpp->value,
        ])->assertStatus(422)->assertJsonValidationErrors('tanggal_realisasi');

        $this->actingVerified($admin)->postJson($endpoint, [
            'serapan_sesudah' => '15000000000.00',
            'tanggal_realisasi' => '2026-05-10',
            'tahap_pencairan' => TahapPencairan::VerifikasiBpp->value,
            'catatan' => 'Termin II cair.',
        ])->assertCreated()
            ->assertJsonPath('data.renja.serapan', '15000000000.00')
            ->assertJsonPath('data.realisasi_log.serapan_sebelum', '12500000000.00')
            ->assertJsonPath('data.realisasi_log.serapan_sesudah', '15000000000.00')
            ->assertJsonPath('data.realisasi_log.selisih_realisasi', '2500000000.00')
            ->assertJsonPath('data.realisasi_log.is_koreksi_turun', false);

        $this->actingVerified($admin)->postJson($endpoint, [
            'serapan_sesudah' => '10000000000.00',
            'tanggal_realisasi' => '2026-05-20',
            'tahap_pencairan' => TahapPencairan::TerbitSpm->value,
            'catatan' => 'Koreksi turun salah ketik nominal.',
        ])->assertCreated()
            ->assertJsonPath('data.renja.serapan', '10000000000.00')
            ->assertJsonPath('data.realisasi_log.selisih_realisasi', '-5000000000.00')
            ->assertJsonPath('data.realisasi_log.is_koreksi_turun', true);

        $renja->refresh();
        $this->assertSame('10000000000.00', (string) $renja->serapan);
        $this->assertSame(TahapPencairan::TerbitSpm, $renja->tahap_pencairan);

        $this->assertSame(2, RealisasiLog::query()->where('renja_id', $renja->id)->count());

        $audit = AuditLog::query()->action('renja.realisasi')->latest('id')->firstOrFail();
        $this->assertSame('-5000000000.00', $audit->new_values['selisih_realisasi']);
    }

    public function test_kurva_s_returns_full_year_for_arsip_current_month_cutoff_for_aktif_and_all_null_for_rencana(): void
    {
        $this->bindClock('2026-06-15 10:00:00');

        $this->seedTahun(2025, TahunAnggaranStatus::Arsip);
        $this->seedTahun(2026, TahunAnggaranStatus::Aktif);
        $this->seedTahun(2027, TahunAnggaranStatus::Rencana);

        $arsip = $this->seedRenja(2025, '10000000000.00', '4000000000.00', '2025-04-10', 'RJ-2025-ARSIP');
        $this->app->make(SeedInitialRealisasiAction::class)->execute(
            new SeedInitialRealisasiData(actor: null, renja: $arsip),
        );

        $this->seedRenja(2026, '20000000000.00', '3000000000.00', '2026-02-10', 'RJ-2026-AKTIF');
        $aktif = RenjaKegiatan::query()->where('kode_kegiatan', 'RJ-2026-AKTIF')->firstOrFail();
        $this->app->make(SeedInitialRealisasiAction::class)->execute(
            new SeedInitialRealisasiData(actor: null, renja: $aktif),
        );

        $admin = $this->makeAdmin();

        $this->actingVerified($admin)
            ->getJson('/api/v1/kurva-s?ta=2025')
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('data.0.aktual_serapan', '0.00')
            ->assertJsonPath('data.3.aktual_serapan', '40.00')
            ->assertJsonPath('data.11.target_rpd', '100.00');

        $this->actingVerified($admin)
            ->getJson('/api/v1/kurva-s?ta=2026')
            ->assertOk()
            ->assertJsonPath('data.5.bulan', 6)
            ->assertJsonPath('data.6.bulan', 7)
            ->assertJsonPath('data.6.aktual_serapan', null)
            ->assertJsonPath('data.6.aktual_nominal', null)
            ->assertJsonPath('data.1.aktual_nominal', '3000000000.00');

        $this->actingVerified($admin)
            ->getJson('/api/v1/kurva-s?ta=2027')
            ->assertOk()
            ->assertJsonPath('data.0.aktual_serapan', null)
            ->assertJsonPath('data.11.aktual_serapan', null)
            ->assertJsonPath('data.0.target_rpd', '5.00');
    }

    public function test_create_renja_with_initial_serapan_seeds_realisasi_log_and_keeps_kpi_equal_to_kurva_endpoint(): void
    {
        $this->bindClock('2026-06-15 10:00:00');
        $this->seedTahun(2026, TahunAnggaranStatus::Aktif);

        $admin = $this->makeAdmin();

        $this->actingVerified($admin)->postJson('/api/v1/renja', [
            'tahun_anggaran' => 2026,
            'program_id' => null,
            'kode_kegiatan' => 'RJ-2026-SEED',
            'nama_kegiatan' => 'Sosialisasi Pengawasan Partisipatif',
            'kelompok_anggaran' => KelompokAnggaran::Operasional->value,
            'tipe_kegiatan' => 'Sosialisasi',
            'tanggal_kegiatan' => null,
            'pagu' => '7500000000.00',
            'serapan' => '2500000000.00',
            'tahap_pencairan' => TahapPencairan::CairSp2d->value,
            'status_kegiatan' => RenjaStatus::TerlaksanaDanTerserap->value,
        ])->assertCreated();

        $renja = RenjaKegiatan::query()->where('kode_kegiatan', 'RJ-2026-SEED')->firstOrFail();

        $log = RealisasiLog::query()->where('renja_id', $renja->id)->sole();
        $this->assertSame('2026-06-15', $log->tanggal_realisasi->toDateString());
        $this->assertSame('2500000000.00', (string) $log->serapan_sesudah);
        $this->assertSame('0.00', (string) $log->serapan_sebelum);

        $this->actingVerified($admin)
            ->getJson('/api/v1/executive-summary?ta=2026')
            ->assertOk()
            ->assertJsonPath('data.kpi.total_serapan', '2500000000.00')
            ->assertJsonPath('data.kurva_s.5.aktual_nominal', '2500000000.00');
    }

    public function test_archived_tahun_anggaran_without_activity_date_seeds_realisasi_log_on_december_31(): void
    {
        $this->bindClock('2026-06-15 10:00:00');
        $this->seedTahun(2025, TahunAnggaranStatus::Arsip);

        $admin = $this->makeAdmin();

        $this->actingVerified($admin)->postJson('/api/v1/renja', [
            'tahun_anggaran' => 2025,
            'program_id' => null,
            'kode_kegiatan' => 'RJ-2025-ARSIP',
            'nama_kegiatan' => 'Kegiatan Arsip',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional->value,
            'tipe_kegiatan' => 'Pengawasan',
            'tanggal_kegiatan' => null,
            'pagu' => '1000000000.00',
            'serapan' => '500000000.00',
            'tahap_pencairan' => TahapPencairan::CairSp2d->value,
            'status_kegiatan' => RenjaStatus::TerlaksanaDanTerserap->value,
        ])->assertCreated();

        $renja = RenjaKegiatan::query()->where('kode_kegiatan', 'RJ-2025-ARSIP')->firstOrFail();
        $log = RealisasiLog::query()->where('renja_id', $renja->id)->sole();

        $this->assertSame('2025-12-31', $log->tanggal_realisasi->toDateString());
        $this->assertSame(TahapPencairan::CairSp2d, $log->tahap_pencairan);
    }

    public function test_archive_guard_blocks_renja_with_realisasi_history_even_when_serapan_returns_to_zero(): void
    {
        $this->bindClock('2026-06-15 10:00:00');
        $this->seedTahun(2026, TahunAnggaranStatus::Aktif);

        $admin = $this->makeAdmin();
        $renja = $this->seedRenja(tahun: 2026, pagu: '30000000.00', serapan: '0.00');
        $endpoint = "/api/v1/renja/{$renja->id}/realisasi";

        $this->actingVerified($admin)->postJson($endpoint, [
            'serapan_sesudah' => '5000000.00',
            'tanggal_realisasi' => '2026-05-10',
            'tahap_pencairan' => TahapPencairan::TerbitSpm->value,
        ])->assertCreated();

        $this->actingVerified($admin)->postJson($endpoint, [
            'serapan_sesudah' => '0.00',
            'tanggal_realisasi' => '2026-05-20',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
            'catatan' => 'Koreksi turun penuh karena SP2D dibatalkan.',
        ])->assertCreated()
            ->assertJsonPath('data.renja.serapan', '0.00')
            ->assertJsonPath('data.realisasi_log.is_koreksi_turun', true);

        $this->assertSame(2, RealisasiLog::query()->where('renja_id', $renja->id)->count());

        $this->actingVerified($admin)
            ->deleteJson("/api/v1/renja/{$renja->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('renja');

        $this->assertNull($renja->fresh()->deleted_at);
    }
}
