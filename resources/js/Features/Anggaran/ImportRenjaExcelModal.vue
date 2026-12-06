<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { FileSpreadsheet, ShieldCheck, Upload } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Label from '@/Components/ui/Label.vue';
import type { ImportRenjaResult } from '@/types/sekata';
import type { ValidationErrors } from '@/Composables/useApiClient';
import { extractErrorMessage, extractValidationErrors } from '@/lib/errors';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    tahun: number | null;
    onImport: (file: File) => Promise<ImportRenjaResult>;
}>();

const selectedFile = ref<File | null>(null);
const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const rowErrors = computed<Array<{ key: string; messages: string[] }>>(() =>
    Object.entries(errors.value)
        .filter(([key]) => key.startsWith('rows.'))
        .map(([key, messages]) => ({ key, messages })),
);

const fileErrors = computed<string[]>(() => errors.value.file ?? []);

watch(
    () => open.value,
    (isOpen) => {
        if (!isOpen) {
            return;
        }

        selectedFile.value = null;
        errors.value = {};
        generalError.value = null;
    },
);

function handleFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    selectedFile.value = target.files?.[0] ?? null;
    errors.value = {};
    generalError.value = null;
}

async function submitForm(): Promise<void> {
    if (!selectedFile.value || props.tahun === null) {
        return;
    }

    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        await props.onImport(selectedFile.value);
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Impor RENJA gagal diproses.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        title="Impor RENJA dari Excel"
        :description="`Impor insert-only untuk Tahun Anggaran ${props.tahun ?? '—'}. Seluruh baris dibatalkan bila ada satu kode duplikat atau program tidak terdaftar.`"
        class="max-w-2xl"
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <Alert v-for="message in fileErrors" :key="message" variant="error" role="alert">
                <span>{{ message }}</span>
            </Alert>

            <div>
                <Label for="renjaExcelFileInput">Berkas Workbook (.XLSX) *</Label>
                <input
                    id="renjaExcelFileInput"
                    type="file"
                    accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    class="block w-full cursor-pointer rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#1E293B] px-3 py-2 text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:rounded-md file:border-0 file:bg-[#881337] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-[#700F2D] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#881337] dark:focus-visible:outline-[#FBBF24]"
                    @change="handleFileChange"
                />
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Maksimal 5 MB. Hanya menerima MIME workbook .XLSX asli; berkas .xls, .csv, atau ekstensi ganda ditolak.
                </p>
                <p v-if="selectedFile" class="mt-1 font-mono text-[11px] text-[#881337] dark:text-[#FDA4AF]">
                    {{ selectedFile.name }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3">
                <p class="font-semibold text-slate-800 dark:text-slate-100 flex items-center gap-1.5">
                    <FileSpreadsheet class="w-4 h-4 text-[#881337] dark:text-[#FDA4AF]" />
                    Format kolom baris pertama
                </p>
                <p class="mt-1 font-mono text-[10px] text-slate-600 dark:text-slate-300 leading-relaxed">
                    kode_kegiatan • kode_program • nama_kegiatan • kelompok_anggaran • tipe_kegiatan •
                    tanggal_kegiatan • pagu • serapan • tahap_pencairan • status_kegiatan
                </p>
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    Baris pertama adalah header. Contoh nilai: <span class="font-mono">RJ-2026-01</span>,
                    <span class="font-mono">25000000.00</span>, <span class="font-mono">2026-03-05</span>.
                </p>
            </div>

            <div v-if="rowErrors.length > 0" class="rounded-xl border border-rose-300 dark:border-rose-500/40 bg-rose-50 dark:bg-rose-950/30 p-3">
                <p class="font-semibold text-rose-900 dark:text-rose-200">
                    Impor dibatalkan total — perbaiki baris berikut lalu unggah ulang:
                </p>
                <ul class="mt-1.5 space-y-1 list-disc list-inside text-[11px] text-rose-800 dark:text-rose-200">
                    <li v-for="row in rowErrors" :key="row.key">
                        <span v-for="(message, index) in row.messages" :key="index">{{ message }}</span>
                    </li>
                </ul>
            </div>

            <Alert variant="warning">
                <ShieldCheck class="w-4 h-4 shrink-0 mt-0.5" />
                <span>
                    Mode insert-only: data lama tidak ditimpa. Bila satu baris gagal validasi, tidak ada satu pun
                    baris yang tersimpan dan log realisasi awal tidak dibuat.
                </span>
            </Alert>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting || !selectedFile">
                    <Upload class="w-3.5 h-3.5" />
                    <span>{{ submitting ? 'Mengimpor...' : 'Impor Sekarang' }}</span>
                </Button>
            </div>
        </form>
    </Dialog>
</template>
