<?php

namespace Tests\Feature\Phase3;

use App\Actions\TahunAnggaran\CreateTahunAnggaranAction;
use App\Data\TahunAnggaran\CreateTahunAnggaranData;
use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Enums\TahunAnggaranStatus;
use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Models\AuditLog;
use App\Models\RealisasiLog;
use App\Models\RenjaKegiatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RenjaExcelImportExportTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const HEADERS = [
        'kode_kegiatan',
        'kode_program',
        'nama_kegiatan',
        'kelompok_anggaran',
        'tipe_kegiatan',
        'tanggal_kegiatan',
        'pagu',
        'serapan',
        'tahap_pencairan',
        'status_kegiatan',
    ];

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

    private function makeAdmin(): User
    {
        return User::factory()->admin()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function makeWorkbook(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $sheet->fromArray($rows, null, 'A2');

        $directory = storage_path('app/private/tmp');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.'import-'.Str::uuid().'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    private function uploadWorkbook(string $path, string $name = 'renja-import.xlsx'): UploadedFile
    {
        return new UploadedFile(
            $path,
            $name,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    /**
     * @return list<mixed>
     */
    private function row(string $kode, ?string $program, string $pagu, string $serapan, ?string $tanggal = '2026-03-05'): array
    {
        return [
            $kode,
            $program,
            'Kegiatan '.$kode,
            KelompokAnggaran::NonOperasional->value,
            'Pengawasan Lapangan',
            $tanggal,
            $pagu,
            $serapan,
            TahapPencairan::BelumDiajukan->value,
            RenjaStatus::BelumTerlaksana->value,
        ];
    }

    public function test_admin_exports_exact_renja_recap_xlsx_while_user_is_forbidden(): void
    {
        $this->seedTahun();

        RenjaKegiatan::create([
            'tahun_anggaran' => 2026,
            'program_id' => null,
            'kode_kegiatan' => 'RJ-2026-EXP',
            'nama_kegiatan' => 'Pengawasan Data Pemilih',
            'kelompok_anggaran' => KelompokAnggaran::Operasional,
            'tipe_kegiatan' => 'Pengawasan Lapangan',
            'tanggal_kegiatan' => '2026-04-01',
            'pagu_semula' => '1234567890123.99',
            'pagu' => '1234567890123.99',
            'serapan' => '123456789012.34',
            'tahap_pencairan' => TahapPencairan::TerbitSpm,
            'status_kegiatan' => RenjaStatus::Berjalan,
        ]);

        $admin = $this->makeAdmin();
        $staff = User::factory()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $response = $this->actingVerified($admin)
            ->get('/api/v1/renja/export?ta=2026')
            ->assertOk()
            ->assertDownload('Rekap-RENJA-2026.xlsx');

        $sheet = IOFactory::load($response->getFile()->getPathname())->getActiveSheet();
        $this->assertSame('kode_kegiatan', (string) $sheet->getCell('A1')->getValue());
        $this->assertSame('RJ-2026-EXP', (string) $sheet->getCell('A2')->getValue());
        $this->assertSame('1,234,567,890,123.99', (string) $sheet->getCell('G2')->getFormattedValue());
        $this->assertSame('123,456,789,012.34', (string) $sheet->getCell('H2')->getFormattedValue());

        $this->actingVerified($staff)
            ->get('/api/v1/renja/export?ta=2026')
            ->assertForbidden();
    }

    public function test_import_xlsx_inserts_rows_atomically_and_seeds_initial_realisasi_for_serapan(): void
    {
        $this->seedTahun();

        $admin = $this->makeAdmin();
        $path = $this->makeWorkbook([
            $this->row('RJ-2026-IMP-01', null, '18000000.00', '0.00'),
            $this->row('RJ-2026-IMP-02', null, '25000000.00', '7500000.00', null),
        ]);

        $this->actingVerified($admin)
            ->post('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'file' => $this->uploadWorkbook($path),
            ])
            ->assertCreated()
            ->assertJsonPath('data.imported_count', 2);

        $this->assertDatabaseCount('renja_kegiatan', 2);

        $withSerapan = RenjaKegiatan::query()->where('kode_kegiatan', 'RJ-2026-IMP-02')->firstOrFail();
        $this->assertSame('25000000.00', (string) $withSerapan->pagu);
        $this->assertSame('7500000.00', (string) $withSerapan->serapan);

        $log = RealisasiLog::query()->where('renja_id', $withSerapan->id)->sole();
        $this->assertSame('7500000.00', (string) $log->serapan_sesudah);
        $this->assertSame('0.00', (string) $log->serapan_sebelum);
    }

    public function test_numeric_money_cells_are_imported_without_float_rounding(): void
    {
        $this->seedTahun();

        $admin = $this->makeAdmin();

        $row = $this->row('RJ-2026-NUMERIC', null, '0.00', '0.00');
        $row[6] = 999999999999.99;
        $row[7] = 123456789012.34;

        $path = $this->makeWorkbook([$row]);

        $this->actingVerified($admin)
            ->post('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'file' => $this->uploadWorkbook($path, 'numeric.xlsx'),
            ])
            ->assertCreated();

        $renja = RenjaKegiatan::query()->where('kode_kegiatan', 'RJ-2026-NUMERIC')->firstOrFail();
        $this->assertSame('999999999999.99', (string) $renja->pagu);
        $this->assertSame('123456789012.34', (string) $renja->serapan);
    }

    public function test_import_rolls_back_entire_batch_when_duplicate_code_or_unknown_program_exists(): void
    {
        $this->seedTahun();

        RenjaKegiatan::create([
            'tahun_anggaran' => 2026,
            'program_id' => null,
            'kode_kegiatan' => 'RJ-2026-DUP',
            'nama_kegiatan' => 'Kegiatan Eksisting',
            'kelompok_anggaran' => KelompokAnggaran::Operasional,
            'tipe_kegiatan' => 'Rapat',
            'tanggal_kegiatan' => null,
            'pagu_semula' => '10000000.00',
            'pagu' => '10000000.00',
            'serapan' => '0.00',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan,
            'status_kegiatan' => RenjaStatus::BelumTerlaksana,
        ]);

        $admin = $this->makeAdmin();

        $rows = [
            [
                'kode_kegiatan' => 'RJ-2026-NEW',
                'kode_program' => null,
                'nama_kegiatan' => 'Baris Valid Pertama',
                'kelompok_anggaran' => KelompokAnggaran::Operasional->value,
                'tipe_kegiatan' => 'Rapat',
                'tanggal_kegiatan' => '2026-03-01',
                'pagu' => '10000000.00',
                'serapan' => '5000000.00',
                'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
                'status_kegiatan' => RenjaStatus::BelumTerlaksana->value,
            ],
            [
                'kode_kegiatan' => 'RJ-2026-DUP',
                'kode_program' => null,
                'nama_kegiatan' => 'Baris Duplikat',
                'kelompok_anggaran' => KelompokAnggaran::Operasional->value,
                'tipe_kegiatan' => 'Rapat',
                'tanggal_kegiatan' => null,
                'pagu' => '10000000.00',
                'serapan' => '0.00',
                'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
                'status_kegiatan' => RenjaStatus::BelumTerlaksana->value,
            ],
            [
                'kode_kegiatan' => 'RJ-2026-BAD-PROGRAM',
                'kode_program' => 'PRG-9999-XX',
                'nama_kegiatan' => 'Baris Program Tidak Ada',
                'kelompok_anggaran' => KelompokAnggaran::Operasional->value,
                'tipe_kegiatan' => 'Rapat',
                'tanggal_kegiatan' => null,
                'pagu' => '10000000.00',
                'serapan' => '0.00',
                'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
                'status_kegiatan' => RenjaStatus::BelumTerlaksana->value,
            ],
        ];

        $this->actingVerified($admin)
            ->postJson('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'rows' => $rows,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['rows.1', 'rows.2']);

        $this->assertDatabaseCount('renja_kegiatan', 1);
        $this->assertDatabaseMissing('renja_kegiatan', ['kode_kegiatan' => 'RJ-2026-NEW']);
        $this->assertSame(0, RealisasiLog::query()->count());
        $this->assertSame(0, AuditLog::query()->where('action', 'renja.imported')->count());
    }

    public function test_import_rejects_duplicate_codes_inside_the_payload_and_spoofed_files(): void
    {
        $this->seedTahun();
        $admin = $this->makeAdmin();

        $row = [
            'kode_kegiatan' => 'RJ-2026-SAME',
            'kode_program' => null,
            'nama_kegiatan' => 'Duplikat Dalam Payload',
            'kelompok_anggaran' => KelompokAnggaran::Operasional->value,
            'tipe_kegiatan' => 'Rapat',
            'tanggal_kegiatan' => null,
            'pagu' => '10000000.00',
            'serapan' => '0.00',
            'tahap_pencairan' => TahapPencairan::BelumDiajukan->value,
            'status_kegiatan' => RenjaStatus::BelumTerlaksana->value,
        ];

        $this->actingVerified($admin)
            ->postJson('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'rows' => [$row, $row],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('rows.1');

        $fakePath = storage_path('app/private/tmp/spoof-'.Str::uuid().'.xlsx');
        file_put_contents($fakePath, "<?php echo 'not a spreadsheet';");

        $this->actingVerified($admin)
            ->post('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'file' => $this->uploadWorkbook($fakePath, 'palsu.xlsx'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('renja_kegiatan', 0);
    }

    public function test_user_cannot_import_renja_even_with_valid_rows(): void
    {
        $this->seedTahun();

        $staff = User::factory()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $this->actingVerified($staff)
            ->postJson('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'rows' => [],
            ])
            ->assertForbidden();
    }

    public function test_import_rejects_zip_traversal_entries_and_oversized_files_before_any_insert(): void
    {
        $this->seedTahun();
        $admin = $this->makeAdmin();

        $directory = storage_path('app/private/tmp');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $traversalPath = $directory.DIRECTORY_SEPARATOR.'traversal-'.Str::uuid().'.xlsx';
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($traversalPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE));
        $zip->addFromString('[Content_Types].xml', '<Types/>');
        $zip->addFromString('../evil.xml', '<evil/>');
        $zip->close();

        $this->actingVerified($admin)
            ->post('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'file' => $this->uploadWorkbook($traversalPath, 'traversal.xlsx'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $oversizedPath = $directory.DIRECTORY_SEPARATOR.'oversized-'.Str::uuid().'.xlsx';
        file_put_contents($oversizedPath, str_repeat('A', 5 * 1024 * 1024 + 16));

        $this->actingVerified($admin)
            ->post('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'file' => $this->uploadWorkbook($oversizedPath, 'oversized.xlsx'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('renja_kegiatan', 0);
        $this->assertSame(0, RealisasiLog::query()->count());
    }

    public function test_user_with_oversized_spoof_file_is_rejected_by_authorization_without_parsing(): void
    {
        $this->seedTahun();

        $staff = User::factory()->create([
            'must_change_password' => false,
            'two_factor_confirmed_at' => now(),
        ]);

        $path = storage_path('app/private/tmp/user-spoof-'.Str::uuid().'.xlsx');
        file_put_contents($path, str_repeat('B', 5 * 1024 * 1024 + 16));

        $this->actingVerified($staff)
            ->post('/api/v1/renja/import', [
                'tahun_anggaran' => 2026,
                'file' => $this->uploadWorkbook($path, 'palsu.xlsx'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('renja_kegiatan', 0);
    }
}
