<script setup lang="ts">
import { ref, watch } from 'vue';
import { Archive, ShieldAlert } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import AlertDialog from '@/Components/ui/AlertDialog.vue';
import Button from '@/Components/ui/Button.vue';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import { formatRupiah } from '@/lib/formatters';
import type { RenjaKegiatanItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    renja: RenjaKegiatanItem | null;
    onConfirmArchive: (renjaId: number) => Promise<void>;
}>();

const submitting = ref<boolean>(false);
const serverError = ref<string | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        serverError.value = null;
    }
});

async function handleArchive(): Promise<void> {
    if (!props.renja) {
        return;
    }
    submitting.value = true;
    serverError.value = null;

    try {
        await props.onConfirmArchive(props.renja.id);
        open.value = false;
    } catch (err) {
        const validationErrors = extractValidationErrors(err);
        serverError.value =
            firstFieldError(validationErrors, 'renja') ?? extractErrorMessage(err);
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AlertDialog
        v-model:open="open"
        title="Arsipkan Pos Kegiatan RENJA?"
        description="Penghapusan aman (SoftDeletes) hanya diizinkan apabila belum ada realisasi serapan (> Rp 0) pada pos kegiatan ini."
    >
        <div v-if="props.renja" class="space-y-3 text-xs">
            <Alert v-if="serverError" variant="error" role="alert">
                <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" />
                <span>{{ serverError }}</span>
            </Alert>

            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0F172A] p-3.5 space-y-1">
                <p class="font-mono font-bold text-[#881337] dark:text-[#FDA4AF]">
                    {{ props.renja.kode_kegiatan }}
                </p>
                <p class="font-semibold text-slate-900 dark:text-white">
                    {{ props.renja.nama_kegiatan }}
                </p>
                <p class="text-[11px] font-mono tabular-nums text-slate-600 dark:text-slate-300">
                    Pagu: {{ formatRupiah(props.renja.pagu) }} • Serapan: {{ formatRupiah(props.renja.serapan) }}
                </p>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button variant="destructive" size="sm" :disabled="submitting" @click="handleArchive">
                    <Archive class="w-3.5 h-3.5" />
                    <span>{{ submitting ? 'Memproses...' : 'Ya, Arsipkan Pos' }}</span>
                </Button>
            </div>
        </div>
    </AlertDialog>
</template>
