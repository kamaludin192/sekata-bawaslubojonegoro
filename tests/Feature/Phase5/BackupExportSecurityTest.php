<?php

namespace Tests\Feature\Phase5;

use App\Actions\Backup\ExportBackupZipAction;
use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\KeputusanPleno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class BackupExportSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/bukti_pleno'));
        File::ensureDirectoryExists(storage_path('app/private/bukti_pleno'));
        File::deleteDirectory(storage_path('app/private/backup-staging'));
        File::deleteDirectory(storage_path('app/private/backups'));

        parent::tearDown();
    }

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

    private function pdfBytes(): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
    }

    private function seedScenario(): array
    {
        $this->app->make(CreateTahunAnggaranAction::class)->execute(
            new CreateTahunAnggaranData(tahun: 2026, label: '2026', status: TahunAnggaranStatus::Aktif),
        );

        $master = $this->verifiedUser('master', ['email' => 'master@bojonegoro.bawaslu.go.id']);
        $admin = $this->verifiedUser('admin', ['email' => 'admin@bojonegoro.bawaslu.go.id']);
        $staff = $this->verifiedUser('user', ['email' => 'staff@bojonegoro.bawaslu.go.id']);

        $programId = \Illuminate\Support\Facades\DB::table('program_kerja')->insertGetId([
            'tahun_anggaran' => 2026,
            'kode_program' => 'PRG-2026-01',
            'nama_program' => 'Pengawasan',
            'penanggung_jawab' => 'Tim A',
            'target_output' => 'Laporan',
            'capaian_persen' => 10,
            'status_program' => 'BERJALAN',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \Illuminate\Support\Facades\DB::table('renja_kegiatan')->insert([
            'tahun_anggaran' => 2026,
            'program_id' => $programId,
            'kode_kegiatan' => 'RJ-2026-01',
            'nama_kegiatan' => 'Kegiatan A',
            'kelompok_anggaran' => 'Operasional',
            'tipe_kegiatan' => 'Rapat',
            'tanggal_kegiatan' => '2026-03-10',
            'pagu_semula' => '100000000.00',
            'pagu' => '100000000.00',
            'serapan' => '10000000.00',
            'tahap_pencairan' => 'Cair SP2D',
            'status_kegiatan' => 'BERJALAN',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $buktiRelative = 'bukti_pleno/2026/seed-bukti-uuid.pdf';
        $absolute = storage_path('app/private/'.$buktiRelative);
        File::ensureDirectoryExists(dirname($absolute));
        File::put($absolute, $this->pdfBytes());

        KeputusanPleno::create([
            'kode_pleno' => 'PLN-2026-01',
            'tahun_anggaran' => 2026,
            'nomor_sidang' => 'Pleno Rutin #12/2026',
            'tanggal_rapat' => '2026-03-15',
            'isi_keputusan' => 'Laksanakan pengawasan.',
            'pelaksana_id' => $staff->id,
            'tenggat_waktu' => '2026-04-01',
            'status_tindak_lanjut' => 'PROSES',
            'lampiran_bukti' => $buktiRelative,
            'lampiran_original_name' => 'bukti.pdf',
            'lampiran_mime' => 'application/pdf',
        ]);

        return [$master, $admin, $staff, $buktiRelative];
    }

    /**
     * @return array<string, string>
     */
    private function zipEntries(string $zipPath): array
    {
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath));
        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            $entries[$name] = (string) $zip->getFromIndex($i);
        }
        $zip->close();

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertKeysAbsent(array $payload, array $forbidden, string $path = ''): void
    {
        foreach ($payload as $key => $value) {
            $this->assertNotContains(strtolower((string) $key), $forbidden, "Forbidden key [{$path}.{$key}] leaked into backup data.json");
            if (is_array($value)) {
                $this->assertKeysAbsent($value, $forbidden, $path.'.'.$key);
            }
        }
    }

    public function test_export_zip_excludes_credentials_and_audit_logs_but_includes_verified_files(): void
    {
        [$master, $admin, $staff, $buktiRelative] = $this->seedScenario();

        $zipPath = $this->app->make(ExportBackupZipAction::class)->export($master, '127.0.0.1', 'PHPUnit');
        $this->assertFileExists($zipPath);

        $entries = $this->zipEntries($zipPath);
        $this->assertArrayHasKey('manifest.json', $entries);
        $this->assertArrayHasKey('data.json', $entries);
        $this->assertArrayHasKey('files/'.$buktiRelative, $entries);
        $this->assertSame($this->pdfBytes(), $entries['files/'.$buktiRelative]);

        $data = json_decode($entries['data.json'], true);
        $this->assertIsArray($data);
        $this->assertArrayNotHasKey('audit_logs', $data);
        $this->assertKeysAbsent($data, ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'last_totp_step', 'remember_token', 'audit_logs']);
        $this->assertStringNotContainsString('$2y$', $entries['data.json']);
        $this->assertStringNotContainsString('two_factor', $entries['data.json']);

        // Roster emails are retained (needed for restore mapping by e-mail).
        $emails = array_column($data['users'] ?? [], 'email');
        $this->assertContains('staff@bojonegoro.bawaslu.go.id', $emails);
        $this->assertContains('master@bojonegoro.bawaslu.go.id', $emails);

        $manifest = json_decode($entries['manifest.json'], true);
        $this->assertSame(hash('sha256', $entries['data.json']), $manifest['files']['data.json']['sha256'] ?? $manifest['files']['data.json'] ?? null);
        $buktiKey = 'files/'.$buktiRelative;
        $buktiHash = $manifest['files'][$buktiKey]['sha256'] ?? $manifest['files'][$buktiKey] ?? null;
        $this->assertSame(hash('sha256', $this->pdfBytes()), $buktiHash);

        $audit = AuditLog::query()->action('backup.exported')->latest('id')->firstOrFail();
        $this->assertSame($master->id, $audit->entity_id);
    }

    public function test_export_endpoint_allows_master_and_admin_rejects_user_and_metadata_is_available(): void
    {
        [$master, $admin, $staff] = $this->seedScenario();

        $this->actingVerified($staff)->get('/api/v1/system/backup')->assertForbidden();
        $this->actingVerified($staff)->get('/api/v1/system/backup/metadata')->assertForbidden();

        $this->actingVerified($admin)->get('/api/v1/system/backup')->assertOk();
        $this->actingVerified($master)->get('/api/v1/system/backup/metadata')
            ->assertOk()
            ->assertJsonStructure(['data' => ['upload_max_filesize', 'post_max_size', 'upload_max_bytes', 'post_max_bytes', 'max_execution_time']]);
    }
}
