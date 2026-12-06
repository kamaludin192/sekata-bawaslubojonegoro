<?php

namespace App\Http\Requests\Api\V1;

use App\Models\RpdTarget;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class UpdateRpdTargetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('update', RpdTarget::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'targets' => ['required', 'array', 'size:12'],
            'targets.*.bulan' => ['required', 'integer', 'between:1,12', 'distinct'],
            'targets.*.target_kumulatif_persen' => [
                'required',
                'regex:/^\d{1,3}(?:\.\d{1,2})?$/',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'targets.size' => 'Target RPD wajib berisi tepat 12 bulan (Januari s.d. Desember).',
            'targets.*.bulan.distinct' => 'Setiap bulan hanya boleh muncul satu kali pada target RPD.',
            'targets.*.target_kumulatif_persen.regex' => 'Target kumulatif harus berupa persentase dengan maksimal 2 angka desimal.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var list<array{bulan: int, target_kumulatif_persen: string}> $targets */
            $targets = $this->input('targets', []);
            usort($targets, fn (array $a, array $b): int => $a['bulan'] <=> $b['bulan']);

            $previous = null;
            $previousBulan = null;

            foreach ($targets as $target) {
                $value = (string) $target['target_kumulatif_persen'];

                if (bccomp($value, '0.00', 2) < 0 || bccomp($value, '100.00', 2) > 0) {
                    $validator->errors()->add(
                        "targets.{$target['bulan']}",
                        "Target kumulatif bulan {$target['bulan']} harus berada antara 0% hingga 100%.",
                    );

                    continue;
                }

                if ($previous !== null && bccomp($value, $previous, 2) < 0) {
                    $validator->errors()->add(
                        "targets.{$target['bulan']}",
                        "Target kumulatif bulan {$target['bulan']} tidak boleh lebih kecil dari bulan {$previousBulan} ({$previous}%).",
                    );
                }

                $previous = bcadd($value, '0', 2);
                $previousBulan = $target['bulan'];
            }
        });
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new ValidationException($validator);
    }
}
