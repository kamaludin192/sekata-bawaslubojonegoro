<?php

namespace Tests\Feature\Phase5;

use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\KeputusanPleno;
use App\Models\NotulenLembarPleno;
use App\Models\ProgramKerja;
use App\Models\RenjaKegiatan;
use App\Models\ReportVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrReportVerificationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    private function verifiedUser(string $role = 'user', array $overrides = []): User
    {
        $factory = match ($role) {
            'master' => User::factory()->master(),
            'admin' => User::factory()->admin(),
            default => User::factory(),
        };

        return $factory->create(array_merge([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ], $overrides));
    }

    private function seedTahun(): void
    {
        $this->app->make(CreateTahunAnggaranAction::class)->execute(
            new CreateTahunAnggaranData(
                tahun: 2026,
                label: '2026',
                status: TahunAnggaranStatus::Aktif,
            ),
        );
    }

    private function seedRenja(): void
    {
        $program = ProgramKerja::create([
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-01',
            'nama_program' => 'Pengawasan Pilkada',
            'penanggung_jawab' => 'Tim A',
            'target_output' => 'Laporan',
            'capaian_persen' => 50,
            'status_program' => 'BERJALAN',
        ]);

        RenjaKegiatan::create([
            'tahun_anggaran' => 2026,
            'program_id' => $program->id,
            'kode_kegiatan' => 'RJ-2026-01',
            'nama_kegiatan' => 'Pengawasan Tahapan',
            'kelompok_anggaran' => 'Operasional',
            'tipe_kegiatan' => 'Rapat',
            'tanggal_kegiatan' => '2026-03-10',
            'pagu_semula' => '100000000.00',
            'pagu' => '100000000.00',
            'serapan' => '25000000.00',
            'tahap_pencairan' => 'Cair SP2D',
            'status_kegiatan' => 'BERJALAN',
        ]);
    }

    private function seedPleno(User $pelaksana): void
    {
        $notulen = NotulenLembarPleno::create([
            'tahun_anggaran' => 2026,
            'kode_butir' => 'NTL-2026-01',
            'nomor_lembar' => 'Lembar Pleno #01/2026',
            'tanggal_catat' => '2026-03-10',
            'pengusul_nama' => 'RAHASIA PENGUSUL XYZ',
            'jabatan_pengusul' => 'Jabatan Rahasia',
            'pokok_bahasan' => 'BAHASAN RAHASIA ABC',
            'catatan_notulen' => 'CATATAN NOTULEN RAHASIA',
            'status_lembar' => 'TERHIMPUN LEMBAR PLENO',
        ]);

        KeputusanPleno::create([
            'kode_pleno' => 'PLN-2026-01',
            'tahun_anggaran' => 2026,
            'notulen_id' => $notulen->id,
            'nomor_sidang' => 'Pleno Rutin #12/2026',
            'tanggal_rapat' => '2026-03-15',
            'isi_keputusan' => 'INSTRUKSI PIMPINAN RAHASIA XYZ',
            'pelaksana_id' => $pelaksana->id,
            'tenggat_waktu' => '2026-04-01',
            'status_tindak_lanjut' => 'PROSES',
        ]);
    }

    private function issueQr(User $actor, string $type, array $filter = []): array
    {
        $response = $this->actingVerified($actor)->postJson('/api/v1/reports/verifications', [
            'tahun_anggaran' => 2026,
            'report_type' => $type,
            'filter' => $filter,
        ]);

        $response->assertCreated();

        return $response->json('data');
    }

    public function test_master_and_admin_can_issue_qr_user_cannot_and_snapshot_is_non_sensitive(): void
    {
        $this->seedTahun();
        $this->seedRenja();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser('user', ['nama_lengkap' => 'NAMA PEGAWAI RAHASIA']);
        $this->seedPleno($staff);

        $this->actingVerified($staff)->postJson('/api/v1/reports/verifications', [
            'tahun_anggaran' => 2026,
            'report_type' => 'renja_rekap',
        ])->assertForbidden();

        $data = $this->issueQr($master, 'renja_rekap');
        $this->assertMatchesRegularExpression('~^BWS-BJN-[A-Z2-7]{16}$~', $data['verification_code']);
        $this->assertStringContainsString('/verifikasi?code='.$data['verification_code'], $data['verify_url']);
        $this->assertStringStartsWith('data:image/png;base64,', $data['qr_png_data_uri']);
        $this->assertSame('100000000.00', $data['summary_snapshot']['total_pagu']);
        $this->assertSame('25.00', $data['summary_snapshot']['serapan_persen']);

        $row = ReportVerification::query()->where('verification_code', $data['verification_code'])->firstOrFail();
        $this->assertSame($master->id, $row->issued_by);
        $this->assertSame(64, strlen($row->payload_sha256));

        $adminData = $this->issueQr($admin, 'lembar_pleno', ['nomor_lembar' => 'Lembar Pleno #01/2026']);
        $snapshotJson = json_encode($adminData['summary_snapshot']);

        foreach (['RAHASIA PENGUSUL XYZ', 'BAHASAN RAHASIA ABC', 'CATATAN NOTULEN RAHASIA', 'NAMA PEGAWAI RAHASIA', 'INSTRUKSI PIMPINAN RAHASIA XYZ', '@'] as $secret) {
            $this->assertStringNotContainsString($secret, (string) $snapshotJson);
        }
        $this->assertSame(['Lembar Pleno #01/2026'], $adminData['summary_snapshot']['nomor_lembar_list']);
        $this->assertSame(1, $adminData['summary_snapshot']['jumlah_butir']);

        $audit = AuditLog::query()->action('report_verification.issued')->latest('id')->firstOrFail();
        $this->assertSame($adminData['id'], $audit->entity_id);

        $this->actingVerified($staff)->getJson('/api/v1/reports/verifications')->assertForbidden();
        $this->actingVerified($admin)->getJson('/api/v1/reports/verifications')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_public_verification_reads_db_snapshot_ignores_tampered_query_and_leaks_nothing(): void
    {
        $this->seedTahun();
        $this->seedRenja();
        $master = $this->verifiedUser('master');
        $staff = $this->verifiedUser('user', ['nama_lengkap' => 'NAMA PEGAWAI RAHASIA', 'email' => 'rahasia-staf@example.test']);
        $this->seedPleno($staff);

        $data = $this->issueQr($master, 'berita_acara_pleno', ['nomor_sidang' => 'Pleno Rutin #12/2026']);
        $code = $data['verification_code'];

        // No login at all; tampered extra params must be ignored.
        $response = $this->get('/verifikasi?code='.$code.'&ta=1999&nama=NAMA%20PEGAWAI%20RAHASIA&status=DICABUT');
        $response->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $content = (string) $response->getContent();
        $this->assertStringContainsString('SAH', $content);
        $this->assertStringContainsString($code, $content);

        // Inspect exactly what the page receives as verification props: no
        // employee names, pleno contents, instructions, e-mails, or bukti paths.
        preg_match('~<script data-page="app" type="application/json">(.*?)</script>~s', $content, $m);
        $page = json_decode(html_entity_decode($m[1] ?? '', ENT_QUOTES, 'UTF-8'), true);
        $verificationJson = json_encode($page['props']['verification'] ?? null);
        $this->assertSame('SAH', $page['props']['status'] ?? null);
        $this->assertSame(['Pleno Rutin #12/2026'], $page['props']['verification']['summary_snapshot']['nomor_sidang_list'] ?? null);
        foreach (['RAHASIA PENGUSUL XYZ', 'BAHASAN RAHASIA ABC', 'CATATAN NOTULEN RAHASIA', 'NAMA PEGAWAI RAHASIA', 'rahasia-staf@example.test', 'INSTRUKSI PIMPINAN RAHASIA', 'bukti_pleno'] as $secret) {
            $this->assertStringNotContainsString($secret, (string) $verificationJson);
        }

        // Tamper attempts cannot flip the DB-backed status.
        $tampered = $this->get('/verifikasi?code='.$code.'&revoked_at=2099-01-01&status=DICABUT');
        $tampered->assertOk();
        preg_match('~<script data-page="app" type="application/json">(.*?)</script>~s', (string) $tampered->getContent(), $tm);
        $tamperedPage = json_decode(html_entity_decode($tm[1] ?? '', ENT_QUOTES, 'UTF-8'), true);
        $this->assertSame('SAH', $tamperedPage['props']['status'] ?? null);
        $this->assertNull($tamperedPage['props']['verification']['revoked_at'] ?? null);

        $this->get('/verifikasi?code=BWS-BJN-TIDAKADA1234567')
            ->assertOk()
            ->assertSee('tidak_ditemukan');

        $this->get('/verifikasi.html?code='.$code.'&ta=1999')
            ->assertRedirect('/verifikasi?code='.$code);
    }

    public function test_only_master_can_revoke_and_public_page_reflects_revocation(): void
    {
        $this->seedTahun();
        $this->seedRenja();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();

        $data = $this->issueQr($master, 'anggaran_ringkasan');
        $id = $data['id'];

        $this->actingVerified($admin)->postJson("/api/v1/reports/verifications/{$id}/revoke", [
            'revoke_reason' => 'Revisi setelah cetak.',
        ])->assertForbidden();

        $this->actingVerified($staff)->postJson("/api/v1/reports/verifications/{$id}/revoke", [
            'revoke_reason' => 'Revisi setelah cetak.',
        ])->assertForbidden();

        $this->actingVerified($master)->postJson("/api/v1/reports/verifications/{$id}/revoke", [])
            ->assertStatus(422)->assertJsonValidationErrors('revoke_reason');

        $this->postJson("/api/v1/reports/verifications/{$id}/revoke", [
            'revoke_reason' => 'Terdapat revisi POK setelah cetak.',
        ])->assertOk()->assertJsonPath('data.revoked_at', fn ($v) => $v !== null);

        $row = ReportVerification::findOrFail($id);
        $this->assertNotNull($row->revoked_at);
        $this->assertSame($master->id, $row->revoked_by);
        $this->assertSame('Terdapat revisi POK setelah cetak.', $row->revoke_reason);

        $this->get('/verifikasi?code='.$row->verification_code)
            ->assertOk()
            ->assertSee('DICABUT');

        $this->actingVerified($master)->postJson("/api/v1/reports/verifications/{$id}/revoke", [
            'revoke_reason' => 'Cabut dua kali.',
        ])->assertStatus(422);
    }

    public function test_doc_exports_embed_qr_png_inline_and_are_master_admin_only(): void
    {
        $this->seedTahun();
        $this->seedRenja();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser('user', ['nama_lengkap' => 'NAMA PEGAWAI RAHASIA']);
        $this->seedPleno($staff);

        $this->actingVerified($staff)->get('/api/v1/notulen/export-doc?ta=2026')->assertForbidden();
        $this->actingVerified($staff)->get('/api/v1/pleno/export-doc?ta=2026')->assertForbidden();

        $lembar = $this->actingVerified($admin)->get('/api/v1/notulen/export-doc?ta=2026&nomor_lembar='.urlencode('Lembar Pleno #01/2026'));
        $lembar->assertOk();
        $this->assertStringContainsString('application/msword', (string) $lembar->headers->get('Content-Type'));
        $this->assertStringContainsString('data:image/png;base64,', (string) $lembar->getContent());
        $this->assertStringContainsString('Lembar Pleno #01/2026', (string) $lembar->getContent());
        $this->assertStringContainsString('BWS-BJN-', (string) $lembar->getContent());
        $this->assertDatabaseHas('report_verifications', ['report_type' => 'lembar_pleno', 'tahun_anggaran' => 2026]);

        $berita = $this->actingVerified($master)->get('/api/v1/pleno/export-doc?ta=2026&nomor_sidang='.urlencode('Pleno Rutin #12/2026'));
        $berita->assertOk();
        $this->assertStringContainsString('data:image/png;base64,', (string) $berita->getContent());
        $this->assertStringContainsString('Pleno Rutin #12/2026', (string) $berita->getContent());
        $this->assertDatabaseHas('report_verifications', ['report_type' => 'berita_acara_pleno', 'tahun_anggaran' => 2026]);

        // Whole-TA export without filter also works.
        $whole = $this->actingVerified($master)->get('/api/v1/pleno/export-doc?ta=2026');
        $whole->assertOk();
        $this->assertStringContainsString('data:image/png;base64,', (string) $whole->getContent());
    }

    public function test_public_verification_rate_limit_30_per_minute_per_ip(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $data = $this->issueQr($master, 'renja_rekap');
        $code = $data['verification_code'];

        for ($i = 0; $i < 30; $i++) {
            $this->get('/verifikasi?code='.$code)->assertOk();
        }

        $this->get('/verifikasi?code='.$code)->assertStatus(429);
    }
}
