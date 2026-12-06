<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import { Calculator, TrendingUp } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { RpdTargetValuePayload } from '@/Composables/useAnggaranActions';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import { compareDecimalStrings } from '@/lib/formatters';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    tahun: number | null;
    initialTargets: Array<{ bulan: number; target_kumulatif_persen: string }>;
    onSubmit: (tahun: number, targets: RpdTargetValuePayload[]) => Promise<void>;
}>();

const BULAN_LABELS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

const LINEAR_TARGETS = BULAN_LABELS.map((_, index) => {
    const value = (100 / 12) * (index + 1);

    return value.toFixed(2);
});

const form = reactive<{ values: string[] }>({
    values: [...LINEAR_TARGETS],
});

const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);
const localErrors = ref<Record<number, string>>({});

function applyExistingTargets(): void {
    const byMonth = new Map<number, string>();

    for (const target of props.initialTargets) {
        byMonth.set(Number(target.bulan), target.target_kumulatif_persen);
    }

    form.values = BULAN_LABELS.map((_, index) => byMonth.get(index + 1) ?? LINEAR_TARGETS[index]);
}

function applyLinearPattern(): void {
    form.values = [...LINEAR_TARGETS];
    localErrors.value = {};
    errors.value = {};
}

watch(
    () => [open.value, props.tahun, props.initialTargets] as const,
    ([isOpen]) => {
        if (!isOpen) {
            return;
        }

        errors.value = {};
        localErrors.value = {};
        generalError.value = null;
        applyExistingTargets();
    },
);

function validateLocally(): boolean {
    const nextErrors: Record<number, string> = {};
    let previous: string | null = null;

    form.values.forEach((raw, index) => {
        const value = raw.trim();

        if (!/^\d{1,3}(?:\.\d{1,2})?$/.test(value)) {
            nextErrors[index] = 'Gunakan angka 0–100 dengan maksimal 2 desimal.';

            return;
        }

        if (compareDecimalStrings(value, '0.00') < 0 || compareDecimalStrings(value, '100.00') > 0) {
            nextErrors[index] = 'Target kumulatif harus berada antara 0% hingga 100%.';
        }

        if (previous !== null && compareDecimalStrings(value, previous) < 0) {
            nextErrors[index] = `Tidak boleh lebih kecil dari ${BULAN_LABELS[index - 1]} (${previous}%).`;
        }

        previous = value;
    });

    localErrors.value = nextErrors;

    return Object.keys(nextErrors).length === 0;
}

async function submitForm(): Promise<void> {
    if (props.tahun === null) {
        return;
    }

    errors.value = {};
    generalError.value = null;

    if (!validateLocally()) {
        generalError.value = 'Periksa kembali target RPD. Nilai wajib monoton naik dari Januari s.d. Desember.';

        return;
    }

    submitting.value = true;

    try {
        await props.onSubmit(
            props.tahun,
            form.values.map((value, index) => ({
                bulan: index + 1,
                target_kumulatif_persen: value.trim(),
            })),
        );
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Target RPD gagal disimpan.');
        }
    } finally {
        submitting.value = false;
    }
}

function fieldMessage(index: number): string | undefined {
    return localErrors.value[index] ?? firstFieldError(errors.value, `targets.${index + 1}`);
}
</script>

<template>
    <Dialog
        v-model:open="open"
        title="Atur Target RPD"
        :description="`Kurva target kumulatif Tahun Anggaran ${props.tahun ?? '—'}. Nilai wajib monoton naik (0% s.d. 100%) dari Januari hingga Desember.`"
        class="max-w-3xl"
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Target bersifat kumulatif terhadap pagu tahunan, bukan target bulanan.
                </p>
                <Button type="button" variant="outline" size="sm" @click="applyLinearPattern">
                    <Calculator class="w-3.5 h-3.5" />
                    <span>Pola Linear 1/12</span>
                </Button>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                <div v-for="(label, index) in BULAN_LABELS" :key="label">
                    <Label :for="`rpdBulan${index + 1}`">{{ label }}</Label>
                    <div class="relative">
                        <Input
                            :id="`rpdBulan${index + 1}`"
                            v-model="form.values[index]"
                            required
                            class="font-mono tabular-nums pr-7"
                            :invalid="Boolean(fieldMessage(index))"
                        />
                        <span class="absolute right-3 top-2.5 text-slate-400 dark:text-slate-500">%</span>
                    </div>
                    <p v-if="fieldMessage(index)" class="mt-1 text-[10px] text-rose-700 dark:text-rose-300">
                        {{ fieldMessage(index) }}
                    </p>
                </div>
            </div>

            <Alert variant="info">
                <TrendingUp class="w-4 h-4 shrink-0 mt-0.5" />
                <span>
                    Setiap perubahan target dicatat pada audit log beserta nilai sebelum dan sesudahnya.
                    Kurva-S dan label grafik akan diperbarui setelah tersimpan.
                </span>
            </Alert>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : 'Simpan Target RPD' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
