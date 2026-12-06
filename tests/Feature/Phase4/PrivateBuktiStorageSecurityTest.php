<?php

namespace Tests\Feature\Phase4;

use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\StatusPleno;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\KeputusanPleno;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PrivateBuktiStorageSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1X1_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/private/bukti_pleno'));

        // sekata:check-sqlite requires the private bukti root to exist.
        File::ensureDirectoryExists(storage_path('app/private/bukti_pleno'));

        parent::tearDown();
    }

    private function actingVerified(User $user): self
    {
        return $this->actingAs($user)
            ->withSession([EnsureTwoFactorVerified::SESSION_KEY => $user->id]);
    }

    private function verifiedUser(string $role = 'user'): User
    {
        $factory = match ($role) {
            'master' => User::factory()->master(),
            'admin' => User::factory()->admin(),
            default => User::factory(),
        };

        return $factory->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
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

    private function seedKeputusan(User $pelaksana, StatusPleno $status = StatusPleno::Proses): KeputusanPleno
    {
        return KeputusanPleno::create([
            'kode_pleno' => 'PLN-2026-01',
            'tahun_anggaran' => 2026,
            'nomor_sidang' => 'Pleno Rutin #12/2026',
            'tanggal_rapat' => '2026-03-15',
            'isi_keputusan' => 'Tim pengawasan dibentuk untuk seluruh kecamatan.',
            'pelaksana_id' => $pelaksana->id,
            'tenggat_waktu' => '2026-04-01',
            'status_tindak_lanjut' => $status,
        ]);
    }

    private function pdfBytes(): string
    {
        return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [] /Count 0 >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
    }

    private function pngBytes(): string
    {
        return (string) base64_decode(self::PNG_1X1_BASE64, true);
    }

    private function makeUpload(string $contents, string $originalName, string $mimeType): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'bukti-');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $originalName, $mimeType, null, true);
    }

    public function test_assigned_pelaksana_uploads_valid_pdf_to_private_uuid_path_outside_public(): void
    {
        $this->seedTahun();
        $staff = $this->verifiedUser();
        $keputusan = $this->seedKeputusan($staff);

        $response = $this->actingVerified($staff)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pdfBytes(), 'bukti-rapat.pdf', 'application/pdf'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.has_lampiran_bukti', true)
            ->assertJsonPath('data.lampiran_original_name', 'bukti-rapat.pdf')
            ->assertJsonPath('data.lampiran_mime', 'application/pdf');

        $keputusan->refresh();
        $this->assertNotNull($keputusan->lampiran_bukti);
        $this->assertMatchesRegularExpression(
            '~^bukti_pleno/2026/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.pdf$~',
            (string) $keputusan->lampiran_bukti,
        );

        $absolute = storage_path('app/private/'.$keputusan->lampiran_bukti);
        $this->assertFileExists($absolute);
        $this->assertFileDoesNotExist(public_path($keputusan->lampiran_bukti));
        $this->assertStringNotContainsString('public', $absolute);

        // Static web access to the private storage tree must not resolve.
        $this->actingVerified($staff)
            ->get('/storage/app/private/'.$keputusan->lampiran_bukti)
            ->assertNotFound();
        $this->actingVerified($staff)
            ->get('/uploads/'.$keputusan->lampiran_bukti)
            ->assertNotFound();

        $audit = AuditLog::query()->action('keputusan_pleno.bukti_uploaded')->latest('id')->firstOrFail();
        $this->assertSame($keputusan->id, $audit->entity_id);
        $this->assertSame('application/pdf', $audit->new_values['lampiran_mime']);
    }

    public function test_rejects_oversized_svg_html_double_extension_and_mime_spoofing(): void
    {
        $this->seedTahun();
        $staff = $this->verifiedUser();
        $keputusan = $this->seedKeputusan($staff);

        $this->actingVerified($staff);

        $oversized = $this->pdfBytes().str_repeat('0', 11 * 1024 * 1024);
        $this->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($oversized, 'bukti-besar.pdf', 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload(
                '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
                'bukti.svg',
                'image/svg+xml',
            ),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload('<html><body>phishing</body></html>', 'bukti.html', 'text/html'),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pngBytes(), 'bukti.php.jpg', 'image/png'),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload("<?php echo 'pwned'; ?>", 'bukti.pdf', 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('file');

        $this->assertNull($keputusan->fresh()->lampiran_bukti);
        $this->assertDirectoryDoesNotExist(storage_path('app/private/bukti_pleno/2026'));
    }

    public function test_streaming_is_authorized_for_master_admin_and_pelaksana_with_security_headers(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();
        $otherStaff = $this->verifiedUser();
        $keputusan = $this->seedKeputusan($staff);

        $this->actingVerified($staff)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pdfBytes(), 'bukti-rapat.pdf', 'application/pdf'),
        ])->assertCreated();

        foreach ([$master, $admin, $staff] as $actor) {
            $response = $this->actingVerified($actor)->get("/api/v1/pleno/{$keputusan->id}/bukti");

            $response->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Content-Type', 'application/pdf');

            $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));

            $content = method_exists($response, 'streamedContent')
                ? $response->streamedContent()
                : (string) $response->getContent();
            $this->assertStringContainsString('%PDF', $content);
        }

        $download = $this->actingVerified($staff)->get("/api/v1/pleno/{$keputusan->id}/bukti?download=1");
        $download->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));

        $this->actingVerified($otherStaff)->get("/api/v1/pleno/{$keputusan->id}/bukti")->assertForbidden();
    }

    public function test_upload_idor_and_role_matrix(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $admin = $this->verifiedUser('admin');
        $staff = $this->verifiedUser();
        $otherStaff = $this->verifiedUser();
        $keputusan = $this->seedKeputusan($staff);

        $this->actingVerified($otherStaff)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pdfBytes(), 'bukti.pdf', 'application/pdf'),
        ])->assertForbidden();

        $this->actingVerified($admin)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pdfBytes(), 'bukti.pdf', 'application/pdf'),
        ])->assertForbidden();

        $this->assertNull($keputusan->fresh()->lampiran_bukti);

        $this->actingVerified($master)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pdfBytes(), 'bukti-master.pdf', 'application/pdf'),
        ])->assertCreated();

        $this->assertNotNull($keputusan->fresh()->lampiran_bukti);
    }

    public function test_upload_is_locked_when_keputusan_is_selesai(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $staff = $this->verifiedUser();
        $keputusan = $this->seedKeputusan($staff, StatusPleno::Selesai);

        $this->actingVerified($staff)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pdfBytes(), 'bukti.pdf', 'application/pdf'),
        ])->assertForbidden();

        $this->actingVerified($master)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pdfBytes(), 'bukti.pdf', 'application/pdf'),
        ])->assertStatus(422)->assertJsonValidationErrors('status_tindak_lanjut');

        $this->assertNull($keputusan->fresh()->lampiran_bukti);
    }

    public function test_replacing_bukti_deletes_previous_file_and_blocks_archive(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $staff = $this->verifiedUser();
        $keputusan = $this->seedKeputusan($staff);

        $this->actingVerified($staff)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pdfBytes(), 'pertama.pdf', 'application/pdf'),
        ])->assertCreated();

        $firstPath = (string) $keputusan->fresh()->lampiran_bukti;
        $this->assertFileExists(storage_path('app/private/'.$firstPath));

        $this->actingVerified($master);
        $this->deleteJson("/api/v1/pleno/{$keputusan->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('lampiran_bukti');

        $this->actingVerified($staff)->post("/api/v1/pleno/{$keputusan->id}/bukti", [
            'file' => $this->makeUpload($this->pngBytes(), 'pengganti.png', 'image/png'),
        ])->assertCreated()->assertJsonPath('data.lampiran_mime', 'image/png');

        $secondPath = (string) $keputusan->fresh()->lampiran_bukti;
        $this->assertNotSame($firstPath, $secondPath);
        $this->assertFileDoesNotExist(storage_path('app/private/'.$firstPath));
        $this->assertFileExists(storage_path('app/private/'.$secondPath));
    }

    public function test_download_without_lampiran_returns_404(): void
    {
        $this->seedTahun();
        $master = $this->verifiedUser('master');
        $staff = $this->verifiedUser();
        $keputusan = $this->seedKeputusan($staff);

        $this->actingVerified($master)->get("/api/v1/pleno/{$keputusan->id}/bukti")->assertNotFound();
    }
}
