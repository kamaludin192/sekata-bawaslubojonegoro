<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import { Download, Eye, Paperclip, ShieldCheck } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Label from '@/Components/ui/Label.vue';
import Select from '@/Components/ui/Select.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import type { ReportProgressPayload } from '@/Composables/useKeputusanPleno';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { KeputusanPlenoItem, StatusPleno } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    keputusan: KeputusanPlenoItem | null;
    onSubmit: (
        keputusanId: number,
        payload: ReportProgressPayload,
        file: File | null,
    ) => Promise<void>;
}>();

const MAX_BUKTI_BYTES = 10 * 1024 * 1024;
const ALLOWED_BUKTI_MIME = ['application/pdf', 'image/jpeg', 'image/png'];

const form = reactive({
    status_tindak_lanjut: 'PROSES' as StatusPleno,
    catatan_penyelesaian: '',
});

const selectedFile = ref<File | null>(null);
const fileError = ref<string | null>(null);
const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

watch(
    () => [open.value, props.keputusan] as const,
    ([isOpen, item]) => {
        if (!isOpen || !item) {
            return;
        }

        errors.value = {};
        generalError.value = null;
        fileError.value = null;
        selectedFile.value = null;
        form.status_tindak_lanjut = item.status_tindak_lanjut === 'SELESAI' ? 'PROSES' : item.status_tindak_lanjut;
        form.catatan_penyelesaian = item.catatan_penyelesaian ?? '';
    },
);

function handleFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0] ?? null;
    selectedFile.value = null;
    fileError.value = null;

    if (!file) {
        return;
    }

    const dotCount = file.name.split('.').length - 1;

    if (dotCount > 1) {
        fileError.value = 'Nama berkas tidak boleh memiliki ekstensi ganda (mis. bukti.php.jpg).';
        target.value = '';
        return;
    }

    if (!ALLOWED_BUKTI_MIME.includes(file.type)) {
        fileError.value = 'Berkas bukti harus berupa PDF, JPG, atau PNG.';
        target.value = '';
        return;
    }

    if (file.size > MAX_BUKTI_BYTES) {
        fileError.value = 'Ukuran berkas bukti melebihi batas maksimal 10 MB.';
        target.value = '';
        return;
    }

    selectedFile.value = file;
}

function openBukti(download: boolean): void {
    if (!props.keputusan) {
        return;
    }

    const suffix = download ? '?download=1' : '';
    window.open(`/api/v1/pleno/${props.keputusan.id}/bukti${suffix}`, '_blank', 'noopener');
}

async function submitForm(): Promise<void> {
    if (!props.keputusan) {
        return;
    }

    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        await props.onSubmit(
            props.keputusan.id,
            {
                status_tindak_lanjut: form.status_tindak_lanjut,
                catatan_penyelesaian: form.catatan_penyelesaian.trim() || null,
            },
            selectedFile.value,
        );
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Laporan tindak lanjut gagal disimpan.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        title="Lapor Tindak Lanjut Pleno"
        description="Perbarui progres instruksi dan lampirkan bukti pelaksanaan. Item berstatus SELESAI terkunci sampai dibuka kembali oleh Master."
        class="max-w-2xl"
    >
        <form v-if="props.keputusan" class="space-y-3.5 text-xs" @submit.prevent="submitForm">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-3 space-y-0.5">
                <p class="font-mono font-bold text-[#881337] dark:text-[#FDA4AF]">
                    {{ props.keputusan.kode_pleno }} • {{ props.keputusan.nomor_sidang }}
                </p>
                <p class="font-semibold text-slate-900 dark:text-white">
                    {{ props.keputusan.isi_keputusan }}
                </p>
                <p class="text-slate-500 dark:text-slate-400">
                    Tenggat {{ props.keputusan.tenggat_waktu ?? '—' }} • Status saat ini:
                    <strong>{{ props.keputusan.status_tindak_lanjut }}</strong>
                </p>
            </div>

            <div>
                <Label for="followUpStatusInput">Status Tindak Lanjut *</Label>
                <Select
                    id="followUpStatusInput"
                    v-model="form.status_tindak_lanjut"
                    :invalid="Boolean(firstFieldError(errors, 'status_tindak_lanjut'))"
                >
                    <option value="BELUM SELESAI">BELUM SELESAI</option>
                    <option value="PROSES">PROSES</option>
                    <option value="SELESAI">SELESAI</option>
                </Select>
                <p v-if="firstFieldError(errors, 'status_tindak_lanjut')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'status_tindak_lanjut') }}
                </p>
            </div>

            <div>
                <Label for="followUpCatatanInput">Catatan Penyelesaian</Label>
                <Textarea
                    id="followUpCatatanInput"
                    v-model="form.catatan_penyelesaian"
                    :rows="4"
                    placeholder="Ringkasan pelaksanaan dan hasil tindak lanjut."
                    :invalid="Boolean(firstFieldError(errors, 'catatan_penyelesaian'))"
                />
                <p v-if="firstFieldError(errors, 'catatan_penyelesaian')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'catatan_penyelesaian') }}
                </p>
            </div>

            <div>
                <Label for="followUpFileInput">Lampiran Bukti (PDF/JPG/PNG, maks 10 MB)</Label>
                <input
                    id="followUpFileInput"
                    type="file"
                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                    class="block w-full cursor-pointer rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#1E293B] px-3 py-2 text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:rounded-md file:border-0 file:bg-[#881337] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-[#700F2D] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#881337] dark:focus-visible:outline-[#FBBF24]"
                    @change="handleFileChange"
                />
                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                    MIME asli diverifikasi ulang di server (finfo). SVG, HTML, skrip PHP, dan ekstensi ganda ditolak.
                    Unggah dilakukan sebelum status akhir tersimpan dalam pengiriman yang sama.
                </p>
                <p v-if="fileError" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300" role="alert">
                    {{ fileError }}
                </p>
                <p v-if="firstFieldError(errors, 'file')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'file') }}
                </p>
                <p v-if="selectedFile" class="mt-1 font-mono text-[11px] text-[#881337] dark:text-[#FDA4AF]">
                    {{ selectedFile.name }}
                </p>
            </div>

            <div
                v-if="props.keputusan.has_lampiran_bukti"
                class="rounded-xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/60 dark:bg-emerald-950/20 p-3 flex flex-wrap items-center justify-between gap-2"
            >
                <p class="font-medium text-slate-800 dark:text-slate-100">
                    <Paperclip class="w-3.5 h-3.5 inline mr-1" />
                    {{ props.keputusan.lampiran_original_name ?? 'Lampiran bukti tersimpan' }}
                    <span class="text-slate-500 dark:text-slate-400">({{ props.keputusan.lampiran_mime ?? '—' }})</span>
                </p>
                <div class="flex gap-1.5">
                    <Button variant="outline" size="sm" @click="openBukti(false)">
                        <Eye class="w-3 h-3" />
                        <span>Pratinjau</span>
                    </Button>
                    <Button variant="outline" size="sm" @click="openBukti(true)">
                        <Download class="w-3 h-3" />
                        <span>Unduh</span>
                    </Button>
                </div>
            </div>

            <Alert variant="warning">
                <ShieldCheck class="w-4 h-4 shrink-0 mt-0.5" />
                <span>
                    Berkas hanya dialirkan melalui endpoint privat terotorisasi. Setelah status SELESAI,
                    progres dan bukti terkunci sampai Master menjalankan reopen.
                </span>
            </Alert>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button type="submit" variant="default" size="sm" :disabled="submitting">
                    {{ submitting ? 'Menyimpan...' : 'Kirim Laporan Tindak Lanjut' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
