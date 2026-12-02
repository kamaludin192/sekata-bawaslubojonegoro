<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ProgramStatus;
use App\Models\ProgramKerja;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProgramKerjaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $program = $this->route('programKerja');

        return $actor !== null
            && $program instanceof ProgramKerja
            && $actor->can('update', $program);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ProgramKerja|null $program */
        $program = $this->route('programKerja');

        return [
            'kode_program' => [
                'required',
                'string',
                'max:30',
                Rule::unique('program_kerja', 'kode_program')
                    ->ignore($program?->id)
                    ->whereNull('deleted_at'),
            ],
            'nama_program' => ['required', 'string', 'max:255'],
            'penanggung_jawab' => ['required', 'string', 'max:120'],
            'target_output' => ['required', 'string', 'max:255'],
            'capaian_persen' => ['required', 'integer', 'min:0', 'max:100'],
            'status_program' => ['required', Rule::enum(ProgramStatus::class)],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
