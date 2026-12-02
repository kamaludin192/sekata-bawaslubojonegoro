<?php

namespace Tests\Feature\Phase2;

use App\Enums\KelompokAnggaran;
use App\Enums\ProgramStatus;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramKerjaTest extends TestCase
{
    use RefreshDatabase;

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    private function seedTahunAnggaran(): void
    {
        TahunAnggaran::create([
            'tahun' => 2025,
            'label' => '2025 (Arsip)',
            'status' => TahunAnggaranStatus::Arsip,
        ]);

        TahunAnggaran::create([
            'tahun' => 2026,
            'label' => '2026',
            'status' => TahunAnggaranStatus::Aktif,
        ]);
    }

    public function test_master_and_admin_can_crud_program_kerja_including_arsip_ta_while_user_is_read_only(): void
    {
        $this->seedTahunAnggaran();

        $admin = User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $staff = User::factory()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingVerified($admin);

        // Create rejects out-of-range capaian_persen (> 100)
        $this->postJson('/api/v1/program-kerja', [
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-01',
            'nama_program' => 'Pengawasan Partisipatif',
            'penanggung_jawab' => 'Ketua Bawaslu',
            'target_output' => '100% Kecamatan',
            'capaian_persen' => 120,
            'status_program' => ProgramStatus::Berjalan->value,
        ])->assertStatus(422)->assertJsonValidationErrors('capaian_persen');

        $createRes = $this->postJson('/api/v1/program-kerja', [
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-01',
            'nama_program' => 'Pengawasan Pemutakhiran Data Pemilih',
            'penanggung_jawab' => 'Ketua Bawaslu Bojonegoro',
            'target_output' => '100% Kecamatan Tersupervisi',
            'capaian_persen' => 75,
            'status_program' => ProgramStatus::Berjalan->value,
            'keterangan' => 'Fokus coklit',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.kode_program', 'PRG-2026-01')
            ->assertJsonPath('data.capaian_persen', 75);

        $programId = $createRes->json('data.id');

        // Program Kerja on ARSIP TA (2025) can also be managed with full audit logging
        $this->postJson('/api/v1/program-kerja', [
            'tahun_anggaran' => 2025,
            'kode_program' => 'PRG-2025-01',
            'nama_program' => 'Evaluasi Pengawasan 2025',
            'penanggung_jawab' => 'Pimpinan Bawaslu',
            'target_output' => 'Buku Laporan',
            'capaian_persen' => 100,
            'status_program' => ProgramStatus::Tercapai->value,
        ])->assertCreated();

        // Update succeeds and logs before/after
        $this->putJson("/api/v1/program-kerja/{$programId}", [
            'kode_program' => 'PRG-2026-01',
            'nama_program' => 'Pengawasan Pemutakhiran Data Pemilih (Revisi)',
            'penanggung_jawab' => 'Ketua Bawaslu Bojonegoro',
            'target_output' => '100% Kecamatan Tersupervisi',
            'capaian_persen' => 82,
            'status_program' => ProgramStatus::Berjalan->value,
            'keterangan' => 'Pembaruan triwulan',
        ])->assertOk()->assertJsonPath('data.capaian_persen', 82);

        $audit = AuditLog::query()
            ->action('program_kerja.updated')
            ->where('entity_id', $programId)
            ->latest('id')
            ->first();
        $this->assertNotNull($audit);
        $this->assertSame(75, $audit->old_values['capaian_persen']);
        $this->assertSame(82, $audit->new_values['capaian_persen']);

        // Regular User can read/filter, but gets 403 on mutations
        $this->actingVerified($staff);
        $this->getJson('/api/v1/program-kerja?ta=2026&status=BERJALAN')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_program', 'PRG-2026-01');

        $this->postJson('/api/v1/program-kerja', [
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-99',
            'nama_program' => 'Unauthorized',
            'penanggung_jawab' => 'User',
            'target_output' => 'None',
            'capaian_persen' => 0,
            'status_program' => ProgramStatus::Perencanaan->value,
        ])->assertForbidden();

        $this->putJson("/api/v1/program-kerja/{$programId}", [
            'kode_program' => 'PRG-2026-01',
            'nama_program' => 'Hack',
            'penanggung_jawab' => 'User',
            'target_output' => 'None',
            'capaian_persen' => 0,
            'status_program' => ProgramStatus::Berjalan->value,
        ])->assertForbidden();

        $this->deleteJson("/api/v1/program-kerja/{$programId}")->assertForbidden();
    }

    public function test_archiving_program_kerja_fails_422_while_active_renja_exists_and_allows_kode_reuse_after_archive(): void
    {
        $this->seedTahunAnggaran();

        $master = User::factory()->master()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $program = ProgramKerja::create([
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-LOCK',
            'nama_program' => 'Program Dengan Pos RENJA',
            'penanggung_jawab' => 'Ketua Bawaslu',
            'target_output' => 'Output',
            'capaian_persen' => 40,
            'status_program' => ProgramStatus::Berjalan,
        ]);

        $renja = RenjaKegiatan::create([
            'tahun_anggaran' => 2026,
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-01',
            'nama_kegiatan' => 'Rapat Koordinasi',
            'kelompok_anggaran' => KelompokAnggaran::NonOperasional,
            'tipe_kegiatan' => 'Rapat Biasa',
            'tanggal_kegiatan' => '2026-08-15',
            'pagu_semula' => '15000000.00',
            'pagu' => '15000000.00',
            'serapan' => '0.00',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan,
            'status_kegiatan' => RenjaStatus::BelumTerlaksana,
        ]);

        $this->actingVerified($master);

        // Must reject 422 while active child RENJA exists
        $this->deleteJson("/api/v1/program-kerja/{$program->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('program_kerja');

        $this->assertNull($program->fresh()?->deleted_at);

        // Archive child RENJA first (serapan is 0.00)
        $this->deleteJson("/api/v1/renja/{$renja->id}")->assertOk();

        // Now Program Kerja can be soft-deleted safely
        $this->deleteJson("/api/v1/program-kerja/{$program->id}")->assertOk();

        $this->assertSoftDeleted('program_kerja', ['id' => $program->id]);

        // Deleted code can be reused thanks to partial unique index WHERE deleted_at IS NULL
        $this->postJson('/api/v1/program-kerja', [
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-LOCK',
            'nama_program' => 'Program Baru Mengganti Kode Arsip',
            'penanggung_jawab' => 'Ketua Bawaslu',
            'target_output' => 'Output Baru',
            'capaian_persen' => 10,
            'status_program' => ProgramStatus::Perencanaan->value,
        ])->assertCreated();
    }
}
