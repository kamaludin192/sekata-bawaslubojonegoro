<?php

namespace App\Actions\Anggaran;

use App\Actions\Audit\RecordAuditLogAction;
use App\Contracts\ClockInterface;
use App\Contracts\TransactionRunnerInterface;
use App\Data\Anggaran\RecordRealisasiData;
use App\Data\Audit\AuditLogEntryData;
use App\Infrastructure\Anggaran\MoneyDecimal;
use App\Models\RealisasiLog;
use App\Models\RenjaKegiatan;
use App\Models\TahunAnggaran;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final readonly class RecordRealisasiAction
{
    public function __construct(
        private TransactionRunnerInterface $transactions,
        private ClockInterface $clock,
        private RecordAuditLogAction $recordAuditLog,
    ) {}

    public function execute(RecordRealisasiData $data): RenjaKegiatan
    {
        $serapanSesudah = MoneyDecimal::normalize($data->serapanSesudah);
        $tanggal = $this->parseTanggalRealisasi($data->tanggalRealisasi);
        $today = $this->clock->now()->startOfDay();

        if ($tanggal->greaterThan($today)) {
            throw ValidationException::withMessages([
                'tanggal_realisasi' => ['Tanggal realisasi tidak boleh melewati hari ini.'],
            ]);
        }

        return $this->transactions->run(function () use ($data, $serapanSesudah, $tanggal, $today): RenjaKegiatan {
            /** @var RenjaKegiatan $renja */
            $renja = RenjaKegiatan::query()->lockForUpdate()->findOrFail($data->renja->id);

            $tahunAnggaran = TahunAnggaran::query()
                ->where('tahun', $renja->tahun_anggaran)
                ->first();

            if ($tahunAnggaran === null) {
                throw ValidationException::withMessages([
                    'tanggal_realisasi' => ['Tahun Anggaran pos RENJA tidak ditemukan.'],
                ]);
            }

            if ($tanggal->year !== (int) $renja->tahun_anggaran) {
                throw ValidationException::withMessages([
                    'tanggal_realisasi' => [
                        "Tanggal realisasi harus berada di dalam Tahun Anggaran {$renja->tahun_anggaran}.",
                    ],
                ]);
            }

            if ($tanggal->greaterThan($today)) {
                throw ValidationException::withMessages([
                    'tanggal_realisasi' => ['Tanggal realisasi tidak boleh melewati hari ini.'],
                ]);
            }

            $pagu = MoneyDecimal::normalize((string) $renja->pagu);
            $serapanSebelum = MoneyDecimal::normalize((string) $renja->serapan);

            if (MoneyDecimal::compare($serapanSesudah, '0.00') < 0) {
                throw ValidationException::withMessages([
                    'serapan_sesudah' => ['Serapan kumulatif tidak boleh negatif.'],
                ]);
            }

            if (MoneyDecimal::compare($serapanSesudah, $pagu) > 0) {
                throw ValidationException::withMessages([
                    'serapan_sesudah' => [
                        "Serapan kumulatif (Rp {$serapanSesudah}) tidak boleh melebihi pagu (Rp {$pagu}).",
                    ],
                ]);
            }

            $selisih = MoneyDecimal::sub($serapanSesudah, $serapanSebelum);
            $tahapSebelum = $renja->tahap_pencairan;

            RealisasiLog::create([
                'renja_id' => $renja->id,
                'tanggal_realisasi' => $tanggal->toDateString(),
                'serapan_sebelum' => $serapanSebelum,
                'serapan_sesudah' => $serapanSesudah,
                'selisih_realisasi' => $selisih,
                'tahap_pencairan' => $data->tahapPencairan,
                'catatan' => $data->catatan !== null && trim($data->catatan) !== '' ? trim($data->catatan) : null,
                'created_by' => $data->actor?->id,
            ]);

            $renja->update([
                'serapan' => $serapanSesudah,
                'tahap_pencairan' => $data->tahapPencairan,
            ]);
            $renja->refresh();

            $this->recordAuditLog->execute(new AuditLogEntryData(
                action: 'renja.realisasi',
                actor: $data->actor,
                entityType: 'renja_kegiatan',
                entityId: $renja->id,
                oldValues: [
                    'kode_kegiatan' => $renja->kode_kegiatan,
                    'serapan' => $serapanSebelum,
                    'tahap_pencairan' => $this->enumValue($tahapSebelum),
                ],
                newValues: [
                    'kode_kegiatan' => $renja->kode_kegiatan,
                    'tanggal_realisasi' => $tanggal->toDateString(),
                    'serapan' => $serapanSesudah,
                    'selisih_realisasi' => $selisih,
                    'tahap_pencairan' => $data->tahapPencairan->value,
                    'catatan' => $data->catatan,
                ],
                ipAddress: $data->ipAddress,
                userAgent: $data->userAgent,
            ));

            return $renja;
        });
    }

    private function parseTanggalRealisasi(string $value): CarbonImmutable
    {
        $raw = trim($value);

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw, $matches)) {
            throw ValidationException::withMessages([
                'tanggal_realisasi' => ['Format tanggal realisasi harus YYYY-MM-DD.'],
            ]);
        }

        [, $year, $month, $day] = $matches;

        if (! checkdate((int) $month, (int) $day, (int) $year)) {
            throw ValidationException::withMessages([
                'tanggal_realisasi' => ['Tanggal realisasi tidak valid.'],
            ]);
        }

        return CarbonImmutable::create(
            (int) $year,
            (int) $month,
            (int) $day,
            0,
            0,
            0,
            config('app.timezone', 'Asia/Jakarta'),
        );
    }

    private function enumValue(mixed $value): string
    {
        return $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    }
}
