<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ReportType;
use App\Models\ReportVerification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueReportVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('issue', ReportVerification::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tahun_anggaran' => ['required', 'integer', 'exists:tahun_anggarans,tahun'],
            'report_type' => ['required', Rule::enum(ReportType::class)],
            'filter' => ['sometimes', 'nullable', 'array'],
            'filter.scope_label' => ['sometimes', 'nullable', 'string', 'max:120'],
            'filter.nomor_lembar' => ['sometimes', 'nullable', 'string', 'max:80'],
            'filter.nomor_sidang' => ['sometimes', 'nullable', 'string', 'max:80'],
        ];
    }
}
