<?php

namespace App\Http\Requests\Api\V1;

use App\Models\RevisiPaguLog;
use Illuminate\Foundation\Http\FormRequest;

class StoreRevisiPokRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('create', RevisiPaguLog::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nomor_revisi' => ['required', 'string', 'max:80'],
            'pagu_sesudah' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'keterangan' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pagu_sesudah.regex' => 'Pagu sesudah revisi harus berupa nominal positif dengan maksimal 2 angka desimal.',
            'keterangan.required' => 'Alasan revisi POK wajib diisi.',
        ];
    }
}
