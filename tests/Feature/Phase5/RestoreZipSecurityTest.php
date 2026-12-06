<?php

namespace Tests\Feature\Phase5;

use App\Actions\Backup\ExportBackupZipAction;
use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Contracts\ClockInterface;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Infrastructure\Security\TotpAuthenticator;
use App\Models\AuditLog;
use App\Models\KeputusanPleno;
use App\Models\ReportVerification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\Support\FakeClock;
use Tests\TestCase;
use ZipArchive;

class RestoreZipSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    private FakeClock $clock;

    private int $totpCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clock = new FakeClock(CarbonImmutable::parse('2026-12-02 10:00:05', 'Asia/Jakarta'));
        $this->app->instance(ClockInterface::class, $this->clock);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/bukti_pleno'));
        File::ensureDirectoryExists(storage_path('app/private/bukti_pleno'));
        File::deleteDirectory(storage_path('app/private/backup-staging'));
        File::deleteDirectory(storage_path('app/private/backups'));
        File::delete(storage_path('app/private/evil.txt'));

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
            'two_factor_confirmed_at' => $this->clock->now(),
        ], $overrides));
    }

    private function freshTotp(): string
    {
        $this->totpCounter++;
        $this->clock->set(CarbonImmutable::parse('2026-12-02 10:00:05', 'Asia/Jakarta')->addSeconds(31 * $this->totpCounter));

        /** @var TotpAuthenticator $totp */
        $totp = $this->app->make(TotpAuthenticator::class);

        return $totp->codeForStep(self::SECRET, $totp->currentStep());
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

        $master = $this->verifiedUser('master', [
            'email' => 'master@bojonegoro.bawaslu.go.id',
            'password' => Hash::make('MasterPass#2026!'),
            'two_factor_secret' => self::SECRET,
        ]);
        $admin = $this->verifiedUser('admin', ['email' => 'admin@bojonegoro.bawaslu.go.id']);
        $staff = $this->verifiedUser('user', ['email' => 'staff@bojonegoro.bawaslu.go.id', 'nama_lengkap' => 'Staff Asli']);
        $arsip = $this->verifiedUser('user', ['email' => 'arsip@bojonegoro.bawaslu.go.id', 'nama_lengkap' => 'Staff Arsip']);

        $programId = DB::table('program_kerja')->insertGetId([
            'tahun_anggaran' => 2026, 'kode_program' => 'PRG-2026-01', 'nama_program' => 'Pengawasan',
            'penanggung_jawab' => 'Tim A', 'target_output' => 'Laporan', 'capaian_persen' => 10,
            'status_program' => 'BERJALAN', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('renja_kegiatan')->insert([
            'tahun_anggaran' => 2026, 'program_id' => $programId, 'kode_kegiatan' => 'RJ-2026-01',
            'nama_kegiatan' => 'Kegiatan A', 'kelompok_anggaran' => 'Operasional', 'tipe_kegiatan' => 'Rapat',
            'tanggal_kegiatan' => '2026-03-10', 'pagu_semula' => '100000000.00', 'pagu' => '100000000.00',
            'serapan' => '10000000.00', 'tahap_pencairan' => 'Cair SP2D', 'status_kegiatan' => 'BERJALAN',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $buktiRelative = 'bukti_pleno/2026/seed-bukti-uuid.pdf';
        $absolute = storage_path('app/private/'.$buktiRelative);
        File::ensureDirectoryExists(dirname($absolute));
        File::put($absolute, $this->pdfBytes());

        KeputusanPleno::create([
            'kode_pleno' => 'PLN-2026-01', 'tahun_anggaran' => 2026,
            'nomor_sidang' => 'Pleno Rutin #12/2026', 'tanggal_rapat' => '2026-03-15',
            'isi_keputusan' => 'Laksanakan pengawasan.', 'pelaksana_id' => $staff->id,
            'tenggat_waktu' => '2026-04-01', 'status_tindak_lanjut' => 'PROSES',
            'lampiran_bukti' => $buktiRelative, 'lampiran_original_name' => 'bukti.pdf',
            'lampiran_mime' => 'application/pdf',
        ]);

        AuditLog::create([
            'user_id' => $master->id,
            'user_email_snapshot' => $master->email,
            'user_role_snapshot' => 'Master',
            'action' => 'seed.marker',
            'entity_type' => 'seed',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        ReportVerification::create([
            'verification_code' => 'BWS-BJN-HISTORIS123456',
            'tahun_anggaran' => 2026,
            'report_type' => 'renja_rekap',
            'summary_snapshot' => ['title' => 'Rekap RENJA'],
            'payload_sha256' => hash('sha256', 'historis'),
            'issued_by' => $master->id,
            'issued_at' => now(),
        ]);

        return [
            'master' => $master,
            'admin' => $admin,
            'staff' => $staff,
            'arsip' => $arsip,
            'bukti' => $buktiRelative,
        ];
    }

    private function uploadedZip(string $path): UploadedFile
    {
        return new UploadedFile($path, basename($path), 'application/zip', null, true);
    }

    private function postRestore(User $actor, string $zipPath, string $password = 'MasterPass#2026!', ?string $totp = null): \Illuminate\Testing\TestResponse
    {
        return $this->actingVerified($actor)->post('/api/v1/system/restore', [
            'backup_zip' => $this->uploadedZip($zipPath),
            'current_password' => $password,
            'totp_code' => $totp ?? $this->freshTotp(),
        ]);
    }

    /**
     * @param  array<string, string>  $entries  path => contents
     */
    private function makeZip(array $entries, string $name): string
    {
        $path = storage_path('app/private/backups/test-'.$name.'.zip');
        File::ensureDirectoryExists(dirname($path));
        File::delete($path);

        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($entries as $entryName => $contents) {
            $zip->addFromString($entryName, $contents);
        }
        $zip->close();

        return $path;
    }

    private function minimalManifest(array $fileHashes): string
    {
        $files = [];
        foreach ($fileHashes as $path => $contents) {
            $files[$path] = ['sha256' => hash('sha256', $contents), 'size' => strlen($contents)];
        }

        return json_encode([
            'format' => 'sekata-backup',
            'version' => 1,
            'created_at' => '2026-12-02T10:00:00+07:00',
            'files' => $files,
        ]);
    }

    private function minimalData(): string
    {
        return json_encode([
            'tahun_anggarans' => [], 'users' => [], 'program_kerja' => [], 'renja_kegiatan' => [],
            'revisi_pagu_logs' => [], 'realisasi_logs' => [], 'rpd_targets' => [],
            'notulen_lembar_pleno' => [], 'keputusan_pleno' => [],
        ]);
    }

    public function test_full_restore_replaces_domain_maps_pelaksana_by_email_and_preserves_audit_and_history(): void
    {
        $s = $this->seedScenario();
        $master = $s['master'];

        $zipPath = $this->app->make(ExportBackupZipAction::class)->export($master, '127.0.0.1', 'PHPUnit');
        $auditBefore = AuditLog::count();
        $verificationsBefore = ReportVerification::count();

        // Mutations after export.
        DB::table('renja_kegiatan')->where('kode_kegiatan', 'RJ-2026-01')->update(['pagu' => '999.00']);
        DB::table('tahun_anggarans')->insert([
            'tahun' => 2027, 'label' => '2027', 'status' => 'RENCANA',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $s['staff']->forceFill(['nama_lengkap' => 'Staff Berubah', 'is_active' => false])->save();
        $mutatedStaffHash = Hash::make('MutatedStaff#2026!');
        DB::table('users')->where('id', $s['staff']->id)->update(['password' => $mutatedStaffHash]);

        // Retire archived admin, install a different active admin (conflict on restore).
        DB::table('users')->where('id', $s['admin']->id)->update(['is_active' => false]);
        $adminBaru = $this->verifiedUser('admin', ['email' => 'admin-baru@bojonegoro.bawaslu.go.id']);

        // Archived-only user disappears from current DB; restore must recreate inactive.
        DB::table('users')->where('id', $s['arsip']->id)->delete();

        // Unknown user created after export must be deactivated by restore sync.
        $asing = $this->verifiedUser('user', ['email' => 'asing@bojonegoro.bawaslu.go.id']);

        File::put(storage_path('app/private/'.$s['bukti']), 'CORRUPTED');

        $this->postRestore($master, $zipPath)
            ->assertOk()
            ->assertJsonPath('data.keputusan_pleno_count', 1);

        // Domain fully replaced.
        $this->assertEquals('100000000.00', DB::table('renja_kegiatan')->where('kode_kegiatan', 'RJ-2026-01')->value('pagu'));
        $this->assertNull(DB::table('tahun_anggarans')->where('tahun', 2027)->first());

        // Pelaksana mapped by e-mail.
        $keputusan = KeputusanPleno::query()->firstOrFail();
        $this->assertSame($s['staff']->id, $keputusan->pelaksana_id);
        $this->assertSame('Staff Asli', $s['staff']->fresh()->nama_lengkap);
        $this->assertTrue($s['staff']->fresh()->is_active);

        // Existing credentials preserved.
        $this->assertSame($mutatedStaffHash, DB::table('users')->where('id', $s['staff']->id)->value('password'));

        // Archived-only user recreated inactive; post-export unknown deactivated.
        $arsipRestored = User::query()->where('email', 'arsip@bojonegoro.bawaslu.go.id')->firstOrFail();
        $this->assertFalse($arsipRestored->is_active);
        $this->assertTrue($arsipRestored->must_change_password);
        $this->assertFalse($asing->fresh()->is_active);
        $this->assertFalse($adminBaru->fresh()->is_active);

        // Single active Admin restored from archive; operator master active.
        $activeAdmins = User::query()->where('role', 'Admin')->where('is_active', true)->pluck('email')->all();
        $this->assertSame(['admin@bojonegoro.bawaslu.go.id'], $activeAdmins);
        $this->assertTrue($master->fresh()->is_active);

        // Append-only history preserved + restore audit appended.
        $this->assertGreaterThan($auditBefore, AuditLog::count());
        $this->assertSame(1, AuditLog::query()->action('seed.marker')->count());
        $this->assertSame($verificationsBefore, ReportVerification::count());
        $this->assertDatabaseHas('report_verifications', ['verification_code' => 'BWS-BJN-HISTORIS123456']);
        $this->assertSame(1, AuditLog::query()->action('backup.restored')->count());

        // Bukti file swapped back from the verified staging copy.
        $this->assertSame($this->pdfBytes(), File::get(storage_path('app/private/'.$s['bukti'])));
    }

    public function test_restore_is_master_only_and_requires_password_and_totp_reauth(): void
    {
        $s = $this->seedScenario();
        $zipPath = $this->app->make(ExportBackupZipAction::class)->export($s['master'], '127.0.0.1', 'PHPUnit');
        DB::table('renja_kegiatan')->where('kode_kegiatan', 'RJ-2026-01')->update(['pagu' => '555.00']);

        $this->postRestore($s['admin'], $zipPath)->assertForbidden();
        $this->postRestore($s['staff'], $zipPath)->assertForbidden();

        $this->postRestore($s['master'], $zipPath, password: 'SalahPass#2026!')->assertStatus(422);
        $this->postRestore($s['master'], $zipPath, totp: '000000')->assertStatus(422);

        // No partial restore happened.
        $this->assertEquals('555.00', DB::table('renja_kegiatan')->where('kode_kegiatan', 'RJ-2026-01')->value('pagu'));
        $this->assertSame(0, AuditLog::query()->action('backup.restored')->count());
    }

    public function test_restore_rejects_zip_slip_symlink_zip_bomb_sha_mismatch_and_dangerous_mime(): void
    {
        $s = $this->seedScenario();
        DB::table('renja_kegiatan')->where('kode_kegiatan', 'RJ-2026-01')->update(['pagu' => '777.00']);

        // Zip Slip.
        $slipZip = $this->makeZip([
            'manifest.json' => $this->minimalManifest(['data.json' => $this->minimalData()]),
            'data.json' => $this->minimalData(),
            '../evil.txt' => 'pwned',
        ], 'slip');
        $this->postRestore($s['master'], $slipZip)->assertStatus(422)->assertJsonValidationErrors('backup_zip');
        $this->assertFileDoesNotExist(storage_path('app/private/evil.txt'));

        // Zip bomb: highly compressible oversized payload under files/.
        $bombContents = str_repeat('A', 3 * 1024 * 1024);
        $bombManifest = $this->minimalManifest([
            'data.json' => $this->minimalData(),
            'files/bukti_pleno/2026/bomb.pdf' => $bombContents,
        ]);
        $bombZip = $this->makeZip([
            'manifest.json' => $bombManifest,
            'data.json' => $this->minimalData(),
            'files/bukti_pleno/2026/bomb.pdf' => $bombContents,
        ], 'bomb');
        $this->postRestore($s['master'], $bombZip)->assertStatus(422)->assertJsonValidationErrors('backup_zip');

        // SHA-256 mismatch: manifest hash does not match data.json contents.
        $badManifest = json_encode([
            'format' => 'sekata-backup', 'version' => 1,
            'files' => ['data.json' => ['sha256' => str_repeat('0', 64)]],
        ]);
        $shaZip = $this->makeZip([
            'manifest.json' => $badManifest,
            'data.json' => $this->minimalData(),
        ], 'sha');
        $this->postRestore($s['master'], $shaZip)->assertStatus(422)->assertJsonValidationErrors('backup_zip');

        // Dangerous MIME inside files/ with a correct checksum.
        $evilContents = "<?php echo 'pwned'; ?>";
        $evilManifest = $this->minimalManifest([
            'data.json' => $this->minimalData(),
            'files/bukti_pleno/2026/evil.pdf' => $evilContents,
        ]);
        $evilZip = $this->makeZip([
            'manifest.json' => $evilManifest,
            'data.json' => $this->minimalData(),
            'files/bukti_pleno/2026/evil.pdf' => $evilContents,
        ], 'evil');
        $this->postRestore($s['master'], $evilZip)->assertStatus(422)->assertJsonValidationErrors('backup_zip');

        // Symlink entry (patched central-directory external attributes).
        $linkContents = $this->pdfBytes();
        $linkManifest = $this->minimalManifest([
            'data.json' => $this->minimalData(),
            'files/bukti_pleno/2026/link.pdf' => $linkContents,
        ]);
        $linkZip = $this->makeZip([
            'manifest.json' => $linkManifest,
            'data.json' => $this->minimalData(),
            'files/bukti_pleno/2026/link.pdf' => $linkContents,
        ], 'link');
        $this->patchEntryAsSymlink($linkZip, 'files/bukti_pleno/2026/link.pdf');
        $this->postRestore($s['master'], $linkZip)->assertStatus(422)->assertJsonValidationErrors('backup_zip');

        // Database untouched by every rejected archive.
        $this->assertEquals('777.00', DB::table('renja_kegiatan')->where('kode_kegiatan', 'RJ-2026-01')->value('pagu'));
        $this->assertSame(0, AuditLog::query()->action('backup.restored')->count());
    }

    private function patchEntryAsSymlink(string $zipPath, string $entryName): void
    {
        $bytes = (string) file_get_contents($zipPath);
        $offset = 0;
        $length = strlen($bytes);

        while (($pos = strpos($bytes, "PK\x01\x02", $offset)) !== false && $pos + 46 <= $length) {
            $nameLength = unpack('v', substr($bytes, $pos + 28, 2))[1];
            $name = substr($bytes, $pos + 46, $nameLength);

            if ($name === $entryName) {
                // External attributes (offset 38): unix mode in the high 16 bits.
                $mode = (0120000 | 0777) << 16;
                $bytes = substr_replace($bytes, pack('V', $mode), $pos + 38, 4);
                break;
            }

            $offset = $pos + 46 + $nameLength;
        }

        file_put_contents($zipPath, $bytes);
    }
}
