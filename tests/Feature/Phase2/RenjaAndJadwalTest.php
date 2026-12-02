<?php

namespace Tests\Feature\Phase2;

use App\Contracts\RenjaArchiveGuardInterface;
use App\Enums\KelompokAnggaran;
use App\Enums\ProgramStatus;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Infrastructure\Anggaran\DefaultRenjaArchiveGuard;
use App\Models\AuditLog;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenjaAndJadwalTest extends TestCase
{
    use RefreshDatabase;

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    private function seedTaAndProgram(): ProgramKerja
    {
        TahunAnggaran::create([
            'tahun' => 2026,
            'label' => '2026',
            'status' => TahunAnggaranStatus::Aktif,
        ]);

        return ProgramKerja::create([
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-01',
            'nama_program' => 'Pengawasan Data Pemilih',
            'penanggung_jawab' => 'Ketua Bawaslu',
            'target_output' => '100% Kecamatan',
            'capaian_persen' => 50,
            'status_program' => ProgramStatus::Berjalan,
        ]);
    }

    public function test_renja_creation_sets_pagu_semula_with_bcmath_precision_and_edit_locks_budget_fields(): void
    {
        $program = $this->seedTaAndProgram();

        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $staff = User::factory()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingVerified($admin);

        // Rejects initial serapan exceeding pagu
        $this->postJson('/api/v1/renja', [
            'tahun_anggaran' => 2026,
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-ERR',
            'nama_kegiatan' => 'Invalid Serapan',
            'kelompok_anggaran' => KelompokAnggaran::Operasional->value,
            'tipe_kegiatan' => 'Operasional Rutin',
            'tanggal_kegiatan' => null,
            'pagu' => '10000000.00',
            'serapan' => '10000000.01',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
            'status_kegiatan' => RenjaStatus::BelumTerlaksana->value,
        ])->assertStatus(422)->assertJsonValidationErrors('serapan');

        // Create valid RENJA with decimal cents checked via bcmath
        $createRes = $this->postJson('/api/v1/renja', [
            'tahun_anggaran' => 2026,
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-01',
            'nama_kegiatan' => 'Rapat Kerja Teknis',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional->value,
            'tipe_kegiatan' => 'Rapat Biasa',
            'tanggal_kegiatan' => null,
            'pagu' => '45000000.50',
            'serapan' => '15000000.25',
            'tahap_pencairan' => TahapPencairan::TerbitSpm->value,
            'status_kegiatan' => RenjaStatus::Berjalan->value,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.pagu_semula', '45000000.50')
            ->assertJsonPath('data.pagu', '45000000.50')
            ->assertJsonPath('data.serapan', '15000000.25')
            ->assertJsonPath('data.sisa_pagu', '30000000.25');

        $renjaId = $createRes->json('data.id');

        // Mass-assignment injection attempt of pagu / pagu_semula / serapan on PUT MUST return 422
        $this->putJson("/api/v1/renja/{$renjaId}", [
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-01',
            'nama_kegiatan' => 'Rapat Kerja Teknis Updated',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional->value,
            'tipe_kegiatan' => 'Rapat Biasa',
            'tanggal_kegiatan' => '2026-10-15',
            'tahap_pencairan' => TahapPencairan::TerbitSpm->value,
            'status_kegiatan' => RenjaStatus::Berjalan->value,
            'pagu' => '999999999.00',
            'pagu_semula' => '1.00',
            'serapan' => '0.00',
        ])->assertStatus(422)->assertJsonValidationErrors(['pagu', 'pagu_semula', 'serapan']);

        $renjaRecord = RenjaKegiatan::findOrFail($renjaId);
        $this->assertSame('45000000.50', (string) $renjaRecord->pagu);
        $this->assertSame('45000000.50', (string) $renjaRecord->pagu_semula);
        $this->assertSame('15000000.25', (string) $renjaRecord->serapan);

        // Valid Edit RENJA assigning tanggal_kegiatan without budget columns succeeds & logs audit
        $this->putJson("/api/v1/renja/{$renjaId}", [
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-01',
            'nama_kegiatan' => 'Rapat Kerja Teknis Dijadwalkan',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional->value,
            'tipe_kegiatan' => 'Rapat Biasa',
            'tanggal_kegiatan' => '2026-10-15',
            'tahap_pencairan' => TahapPencairan::CairSp2d->value,
            'status_kegiatan' => RenjaStatus::TerlaksanaDanTerserap->value,
        ])->assertOk()
            ->assertJsonPath('data.tanggal_kegiatan', '2026-10-15')
            ->assertJsonPath('data.pagu', '45000000.50');

        $audit = AuditLog::query()
            ->action('renja.updated')
            ->where('entity_id', $renjaId)
            ->latest('id')
            ->first();
        $this->assertNotNull($audit);
        $this->assertNull($audit->old_values['tanggal_kegiatan']);
        $this->assertSame('2026-10-15', $audit->new_values['tanggal_kegiatan']);

        // User can read, gets 403 on write
        $this->actingVerified($staff);
        $this->getJson('/api/v1/renja?ta=2026')->assertOk()->assertJsonCount(1, 'data');
        $this->putJson("/api/v1/renja/{$renjaId}", [
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-01',
            'nama_kegiatan' => 'Attempt by User',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional->value,
            'tipe_kegiatan' => 'Rapat Biasa',
            'tanggal_kegiatan' => '2026-10-20',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
            'status_kegiatan' => RenjaStatus::Berjalan->value,
        ])->assertForbidden();
    }

    public function test_renja_archive_guard_blocks_positive_serapan_and_jadwal_separates_chronologically(): void
    {
        $this->assertInstanceOf(
            DefaultRenjaArchiveGuard::class,
            $this->app->make(RenjaArchiveGuardInterface::class),
        );

        $program = $this->seedTaAndProgram();

        $master = User::factory()->master()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $absorbed = RenjaKegiatan::create([
            'tahun_anggaran' => 2026,
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-PAID',
            'nama_kegiatan' => 'Kegiatan Sudah Terserap',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional,
            'tipe_kegiatan' => 'Rapat Biasa',
            'tanggal_kegiatan' => '2026-12-05',
            'pagu_semula' => '30000000.00',
            'pagu' => '30000000.00',
            'serapan' => '5000000.00',
            'tahap_pencairan' => TahapPencairan::PengajuanSpj,
            'status_kegiatan' => RenjaStatus::Berjalan,
        ]);

        RenjaKegiatan::create([
            'tahun_anggaran' => 2026,
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-EARLY',
            'nama_kegiatan' => 'Agenda Awal Bulan Oktober',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional,
            'tipe_kegiatan' => 'Perjalanan Dinas',
            'tanggal_kegiatan' => '2026-10-02',
            'pagu_semula' => '12000000.00',
            'pagu' => '12000000.00',
            'serapan' => '0.00',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan,
            'status_kegiatan' => RenjaStatus::BelumTerlaksana,
        ]);

        $unscheduled = RenjaKegiatan::create([
            'tahun_anggaran' => 2026,
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-TBD',
            'nama_kegiatan' => 'Pemeliharaan Rutin Kantor',
            'kelompok_anggaran' => KelompokAnggaran::Operasional,
            'tipe_kegiatan' => 'Operasional Rutin',
            'tanggal_kegiatan' => null,
            'pagu_semula' => '20000000.00',
            'pagu' => '20000000.00',
            'serapan' => '0.00',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan,
            'status_kegiatan' => RenjaStatus::BelumTerlaksana,
        ]);

        $this->actingVerified($master);

        // Guard rejects archive when serapan > 0
        $this->deleteJson("/api/v1/renja/{$absorbed->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('renja');
        $this->assertNull($absorbed->fresh()?->deleted_at);

        // Jadwal endpoint separates chronological scheduled vs unscheduled items
        $this->getJson('/api/v1/jadwal?ta=2026')
            ->assertOk()
            ->assertJsonCount(2, 'data.scheduled')
            ->assertJsonCount(1, 'data.unscheduled')
            ->assertJsonPath('data.scheduled.0.kode_kegiatan', 'RJ-2026-EARLY')
            ->assertJsonPath('data.scheduled.1.kode_kegiatan', 'RJ-2026-PAID')
            ->assertJsonPath('data.unscheduled.0.kode_kegiatan', 'RJ-2026-TBD');

        // Zero-serapan RENJA can be safely soft-deleted
        $this->deleteJson("/api/v1/renja/{$unscheduled->id}")->assertOk();
        $this->assertSoftDeleted('renja_kegiatan', ['id' => $unscheduled->id]);

        $this->getJson('/api/v1/jadwal?ta=2026')
            ->assertOk()
            ->assertJsonCount(0, 'data.unscheduled');
    }
}
