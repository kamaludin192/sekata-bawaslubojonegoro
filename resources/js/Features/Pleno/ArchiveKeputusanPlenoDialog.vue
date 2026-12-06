<script setup lang="ts">
import { ref, watch } from 'vue';
import { Archive, ShieldAlert } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import AlertDialog from '@/Components/ui/AlertDialog.vue';
import Button from '@/Components/ui/Button.vue';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { KeputusanPlenoItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    keputusan: KeputusanPlenoItem | null;
    onConfirmArchive: (keputusanId: number) => Promise<void>;
}>();

const submitting = ref<boolean>(false);
const serverError = ref<string | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        serverError.value = null;
    }
});

async function handleArchive(): Promise<void> {
    if (!props.keputusan) {
        return;
    }

    submitting.value = true;
    serverError.value = null;

    try {
        await props.onConfirmArchive(props.keputusan.id);
        open.value = false;
    } catch (err) {
        const validationErrors = extractValidationErrors(err);
        serverError.value =
            firstFieldError(validationErrors, 'status_tindak_lanjut') ??
            firstFieldError(validationErrors, 'lampiran_bukti') ??
            firstFieldError(validationErrors, 'keputusan_pleno') ??
            extractErrorMessage(err);
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AlertDialog
        v-model:open="open"
        title="Arsipkan Keputusan Pleno?"
        description="Khusus Master. Penghapusan aman (SoftDeletes); ditolak server (422) bila sudah SELESAI atau memiliki lampiran bukti."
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
                    {{ props.keputusan.status_tindak_lanjut }} • Bukti:
                    {{ props.keputusan.has_lampiran_bukti ? 'ada' : 'belum ada' }}
                </p>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button variant="destructive" size="sm" :disabled="submitting" @click="handleArchive">
                    <Archive class="w-3.5 h-3.5" />
                    <span>{{ submitting ? 'Memproses...' : 'Ya, Arsipkan Keputusan' }}</span>
                </Button>
            </div>
        </div>
    </AlertDialog>
</template>
