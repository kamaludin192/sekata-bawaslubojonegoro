<script setup lang="ts">
import { ref, watch } from 'vue';
import { LockOpen, ShieldAlert } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import AlertDialog from '@/Components/ui/AlertDialog.vue';
import Button from '@/Components/ui/Button.vue';
import Label from '@/Components/ui/Label.vue';
import Textarea from '@/Components/ui/Textarea.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { KeputusanPlenoItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    keputusan: KeputusanPlenoItem | null;
    onConfirmReopen: (keputusanId: number, alasan: string) => Promise<void>;
}>();

const alasan = ref<string>('');
const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const serverError = ref<string | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        alasan.value = '';
        errors.value = {};
        serverError.value = null;
    }
});

async function handleReopen(): Promise<void> {
    if (!props.keputusan) {
        return;
    }

    submitting.value = true;
    errors.value = {};
    serverError.value = null;

    try {
        await props.onConfirmReopen(props.keputusan.id, alasan.value.trim());
        open.value = false;
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            serverError.value = extractErrorMessage(err, 'Pembukaan kembali gagal diproses.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AlertDialog
        v-model:open="open"
        title="Buka Kembali Keputusan Pleno?"
        description="Khusus Master. Status SELESAI berubah menjadi PROSES agar pelaksana dapat memperbaiki laporan dan bukti. Alasan wajib tercatat pada audit log."
    >
        <div v-if="props.keputusan" class="space-y-3 text-xs">
            <Alert v-if="serverError" variant="error" role="alert">
                <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" />
                <span>{{ serverError }}</span>
            </Alert>

            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0F172A] p-3.5 space-y-1">
                <p class="font-mono font-bold text-[#881337] dark:text-[#FDA4AF]">
                    {{ props.keputusan.kode_pleno }} • {{ props.keputusan.nomor_sidang }}
                </p>
                <p class="font-semibold text-slate-900 dark:text-white">
                    {{ props.keputusan.isi_keputusan }}
                </p>
                <p class="text-slate-500 dark:text-slate-400">
                    Status saat ini: <strong>{{ props.keputusan.status_tindak_lanjut }}</strong>
                </p>
            </div>

            <div>
                <Label for="reopenAlasanInput">Alasan Pembukaan Kembali *</Label>
                <Textarea
                    id="reopenAlasanInput"
                    v-model="alasan"
                    :rows="3"
                    required
                    placeholder="Contoh: Bukti PDF buram, unggah ulang dokumen bertanda tangan."
                    :invalid="Boolean(firstFieldError(errors, 'alasan'))"
                />
                <p v-if="firstFieldError(errors, 'alasan')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'alasan') }}
                </p>
                <p v-if="firstFieldError(errors, 'status_tindak_lanjut')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'status_tindak_lanjut') }}
                </p>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button variant="destructive" size="sm" :disabled="submitting || alasan.trim().length < 3" @click="handleReopen">
                    <LockOpen class="w-3.5 h-3.5" />
                    <span>{{ submitting ? 'Memproses...' : 'Ya, Buka Kembali (PROSES)' }}</span>
                </Button>
            </div>
        </div>
    </AlertDialog>
</template>
