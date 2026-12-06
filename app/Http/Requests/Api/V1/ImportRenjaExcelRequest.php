<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\KelompokAnggaran;
use App\Enums\RenjaStatus;
use App\Enums\TahapPencairan;
use App\Infrastructure\Excel\RenjaExcelParser;
use App\Models\RenjaKegiatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ImportRenjaExcelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('import', RenjaKegiatan::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tahun_anggaran' => ['required', 'integer', 'exists:tahun_anggarans,tahun'],
            'file' => ['nullable', 'file', 'max:5120'],
            'rows' => ['required', 'array', 'min:1', 'max:500'],
            'rows.*.kode_kegiatan' => ['required', 'string', 'max:30'],
            'rows.*.kode_program' => ['nullable', 'string', 'max:30'],
            'rows.*.nama_kegiatan' => ['required', 'string', 'max:255'],
            'rows.*.kelompok_anggaran' => ['required', Rule::enum(KelompokAnggaran::class)],
            'rows.*.tipe_kegiatan' => ['required', 'string', 'max:100'],
            'rows.*.tanggal_kegiatan' => ['nullable', 'date_format:Y-m-d'],
            'rows.*.pagu' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'rows.*.serapan' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'rows.*.tahap_pencairan' => ['required', Rule::enum(TahapPencairan::class)],
            'rows.*.status_kegiatan' => ['required', Rule::enum(RenjaStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun_anggaran.exists' => 'Tahun Anggaran impor tidak ditemukan.',
            'file.max' => 'Berkas .XLSX melebihi batas 5 MB.',
            'rows.required' => 'Unggah berkas .XLSX atau kirim daftar baris RENJA.',
            'rows.*.kode_kegiatan.required' => 'Setiap baris wajib memiliki kode_kegiatan.',
            'rows.*.pagu.regex' => 'Nominal pagu harus berupa angka positif dengan maksimal 2 desimal.',
            'rows.*.serapan.regex' => 'Nominal serapan harus berupa angka positif dengan maksimal 2 desimal.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $file = $this->file('file');

        if (! $file instanceof UploadedFile) {
            return;
        }

        // Do not parse an attacker-supplied workbook before authorization and size checks.
        $actor = $this->user();

        if ($actor === null || ! $actor->can('import', RenjaKegiatan::class)) {
            return;
        }

        if ((int) $file->getSize() > 5 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'file' => ['Berkas .XLSX melebihi batas 5 MB.'],
            ]);
        }

        $rows = app(RenjaExcelParser::class)->parse($file);

        $this->merge(['rows' => $rows]);
        $this->request->remove('file');
    }
}
