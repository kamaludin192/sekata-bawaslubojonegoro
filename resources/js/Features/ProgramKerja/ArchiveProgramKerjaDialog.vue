<script setup lang="ts">
import { ref, watch } from 'vue';
import { Archive, ShieldAlert } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import AlertDialog from '@/Components/ui/AlertDialog.vue';
import Button from '@/Components/ui/Button.vue';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { ProgramKerjaItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    program: ProgramKerjaItem | null;
    onConfirmArchive: (programId: number) => Promise<void>;
}>();

const submitting = ref<boolean>(false);
const serverError = ref<string | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        serverError.value = null;
    }
});

async function handleArchive(): Promise<void> {
    if (!props.program) {
        return;
    }
    submitting.value = true;
    serverError.value = null;

    try {
        await props.onConfirmArchive(props.program.id);
        open.value = false;
    } catch (err) {
        const validationErrors = extractValidationErrors(err);
        serverError.value =
            firstFieldError(validationErrors, 'program_kerja') ?? extractErrorMessage(err);
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AlertDialog
        v-model:open="open"
        title="Arsipkan Program Kerja?"
        description="Penghapusan aman (SoftDeletes) akan menyembunyikan Program Kerja dari daftar aktif tanpa menghapus histori audit. Arsip ditolak jika masih terhubung ke pos RENJA aktif."
    >
        <div v-if="props.program" class="space-y-3 text-xs">
            <Alert v-if="serverError" variant="error" role="alert">
                <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" />
                <span>{{ serverError }}</span>
            </Alert>

            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0F172A] p-3.5 space-y-1">
                <p class="font-mono font-bold text-[#881337] dark:text-[#FDA4AF]">
                    {{ props.program.kode_program }}
                </p>
                <p class="font-semibold text-slate-900 dark:text-white">
                    {{ props.program.nama_program }}
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Pos RENJA aktif terkait:
                    <strong class="font-mono tabular-nums">{{ props.program.renja_count }}</strong>
                </p>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button variant="destructive" size="sm" :disabled="submitting" @click="handleArchive">
                    <Archive class="w-3.5 h-3.5" />
                    <span>{{ submitting ? 'Memproses...' : 'Ya, Arsipkan Program' }}</span>
                </Button>
            </div>
        </div>
    </AlertDialog>
</template>
