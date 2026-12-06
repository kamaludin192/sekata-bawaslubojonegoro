<?php

namespace Tests\Feature\Phase3;

use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\KelompokAnggaran;
use App\Enums\ProgramStatus;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;
use App\Models\RevisiPaguLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisiPokTest extends TestCase
{
    use RefreshDatabase;

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    private function seedTahun(int $tahun = 2026): void
    {
        $this->app->make(CreateTahunAnggaranAction::class)->execute(
            new CreateTahunAnggaranData(
                tahun: $tahun,
                label: (string) $tahun,
                status: TahunAnggaranStatus::Aktif,
            ),
        );
    }

    private function seedRenja(string $pagu = '50000000000.00', string $serapan = '12500000000.00'): RenjaKegiatan
    {
        return RenjaKegiatan::create([
            'tahun_anggaran' => 2026,
            'program_id' => null,
            'kode_kegiatan' => 'RJ-2026-REV',
            'nama_kegiatan' => 'Pengawasan Tahapan Pemilu',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional,
            'tipe_kegiatan' => 'Pengawasan Lapangan',
            'tanggal_kegiatan' => '2026-03-05',
            'pagu_semula' => $pagu,
            'pagu' => $pagu,
            'serapan' => $serapan,
            'tahap_pencairan' => TahapPencairan::PengajuanSpj,
            'status_kegiatan' => RenjaStatus::Berjalan,
        ]);
    }

    public function test_admin_executes_revisi_pok_atomically_with_log_and_audit_using_bcmath(): void
    {
        $this->seedTahun();

        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $renja = $this->seedRenja('1234567890123.99', '1000000000000.55');
        $this->actingVerified($admin);

        $response = $this->postJson("/api/v1/renja/{$renja->id}/revisi-pagu", [
            'nomor_revisi' => 'POK-REV-02/2026',
            'pagu_sesudah' => '2234567890123.99',
            'keterangan' => 'Penambahan volume pengawasan pada masa kampanye.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.renja.pagu', '2234567890123.99')
            ->assertJsonPath('data.renja.pagu_semula', '1234567890123.99')
            ->assertJsonPath('data.renja.serapan', '1000000000000.55')
            ->assertJsonPath('data.revisi_pagu_logs.0.nomor_revisi', 'POK-REV-02/2026')
            ->assertJsonPath('data.revisi_pagu_logs.0.pagu_sebelum', '1234567890123.99')
            ->assertJsonPath('data.revisi_pagu_logs.0.pagu_sesudah', '2234567890123.99');

        $renja->refresh();
        $this->assertSame('2234567890123.99', (string) $renja->pagu);
        $this->assertSame('1234567890123.99', (string) $renja->pagu_semula);

        $log = RevisiPaguLog::query()->where('renja_id', $renja->id)->firstOrFail();
        $this->assertSame('POK-REV-02/2026', $log->nomor_revisi);
        $this->assertSame($admin->id, $log->created_by);

        $audit = AuditLog::query()->action('renja.revisi_pok')->latest('id')->firstOrFail();
        $this->assertSame('1234567890123.99', $audit->old_values['pagu']);
        $this->assertSame('2234567890123.99', $audit->new_values['pagu']);
        $this->assertSame('POK-REV-02/2026', $audit->new_values['nomor_revisi']);
    }

    public function test_revisi_pok_rejects_negative_and_below_actual_serapan_amounts(): void
    {
        $this->seedTahun();

        $master = User::factory()->master()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $renja = $this->seedRenja('50000000000.00', '12500000000.00');
        $this->actingVerified($master);

        $this->postJson("/api/v1/renja/{$renja->id}/revisi-pagu", [
            'nomor_revisi' => 'POK-REV-NEG',
            'pagu_sesudah' => '-100.00',
            'keterangan' => 'Nominal negatif harus ditolak.',
        ])->assertStatus(422)->assertJsonValidationErrors('pagu_sesudah');

        $this->postJson("/api/v1/renja/{$renja->id}/revisi-pagu", [
            'nomor_revisi' => 'POK-REV-BELOW',
            'pagu_sesudah' => '12499999999.99',
            'keterangan' => 'Pagu di bawah serapan aktual harus ditolak.',
        ])->assertStatus(422)->assertJsonValidationErrors('pagu_sesudah');

        $this->assertSame(0, RevisiPaguLog::query()->count());
        $this->assertSame('50000000000.00', (string) $renja->fresh()->pagu);
    }

    public function test_user_is_forbidden_from_submitting_revisi_pok_but_can_read_history(): void
    {
        $this->seedTahun();

        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
        $staff = User::factory()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $renja = $this->seedRenja();

        $this->actingVerified($admin)->postJson("/api/v1/renja/{$renja->id}/revisi-pagu", [
            'nomor_revisi' => 'POK-REV-01/2026',
            'pagu_sesudah' => '60000000000.00',
            'keterangan' => 'Penyesuaian pagu awal.',
        ])->assertCreated();

        $this->actingVerified($staff);

        $this->getJson("/api/v1/renja/{$renja->id}/revisi-pagu")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson("/api/v1/renja/{$renja->id}/revisi-pagu", [
            'nomor_revisi' => 'POK-REV-HACK',
            'pagu_sesudah' => '70000000000.00',
            'keterangan' => 'Percobaan mutasi oleh User.',
        ])->assertForbidden();

        $this->assertSame(1, RevisiPaguLog::query()->count());
        $this->assertSame('60000000000.00', (string) $renja->fresh()->pagu);
    }

    public function test_archive_guard_blocks_zero_serapan_renja_that_has_revisi_pok_history(): void
    {
        $this->seedTahun();

        $master = User::factory()->master()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $renja = $this->seedRenja('30000000.00', '0.00');
        $this->actingVerified($master);

        $this->postJson("/api/v1/renja/{$renja->id}/revisi-pagu", [
            'nomor_revisi' => 'POK-REV-ARCHIVE',
            'pagu_sesudah' => '35000000.00',
            'keterangan' => 'Revisi sebelum upaya arsip.',
        ])->assertCreated();

        $this->deleteJson("/api/v1/renja/{$renja->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('renja');

        $this->assertNull($renja->fresh()->deleted_at);
        $this->assertDatabaseHas('renja_kegiatan', [
            'id' => $renja->id,
            'deleted_at' => null,
        ]);
    }

    public function test_revisi_log_records_are_append_only_by_design_and_program_relation_is_intact(): void
    {
        $this->seedTahun();

        ProgramKerja::create([
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-01',
            'nama_program' => 'Pengawasan Data Pemilih',
            'penanggung_jawab' => 'Ketua Bawaslu',
            'target_output' => '100% Kecamatan',
            'capaian_persen' => 40,
            'status_program' => ProgramStatus::Berjalan,
        ]);

        $renja = $this->seedRenja();
        $renja->update(['program_id' => ProgramKerja::query()->value('id')]);

        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingVerified($admin)->postJson("/api/v1/renja/{$renja->id}/revisi-pagu", [
            'nomor_revisi' => 'POK-REV-03/2026',
            'pagu_sesudah' => '48000000000.00',
            'keterangan' => 'Efisiensi belanja perjalanan dinas.',
        ])->assertCreated();

        $this->assertDatabaseHas('renja_kegiatan', [
            'id' => $renja->id,
            'program_id' => $renja->program_id,
            'pagu' => '48000000000.00',
        ]);
    }
}
