<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TahunAnggaranStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTahunAnggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('create', \App\Models\TahunAnggaran::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100', 'unique:tahun_anggarans,tahun'],
            'label' => ['required', 'string', 'max:60'],
            'status' => ['required', Rule::enum(TahunAnggaranStatus::class)],
        ];
    }
}
