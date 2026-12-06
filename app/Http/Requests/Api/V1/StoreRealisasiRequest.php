<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TahapPencairan;
use App\Models\RealisasiLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRealisasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('create', RealisasiLog::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'serapan_sesudah' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'tanggal_realisasi' => ['required', 'date_format:Y-m-d'],
            'tahap_pencairan' => ['required', Rule::enum(TahapPencairan::class)],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'serapan_sesudah.regex' => 'Serapan kumulatif harus berupa nominal positif dengan maksimal 2 angka desimal.',
            'tanggal_realisasi.date_format' => 'Format tanggal realisasi harus YYYY-MM-DD.',
        ];
    }
}
