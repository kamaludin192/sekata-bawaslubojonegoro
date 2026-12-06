<script setup lang="ts">
import { ref, watch } from 'vue';
import { Archive, ShieldAlert } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import AlertDialog from '@/Components/ui/AlertDialog.vue';
import Button from '@/Components/ui/Button.vue';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { NotulenItem } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    notulen: NotulenItem | null;
    onConfirmArchive: (notulenId: number) => Promise<void>;
}>();

const submitting = ref<boolean>(false);
const serverError = ref<string | null>(null);

watch(open, (isOpen) => {
    if (isOpen) {
        serverError.value = null;
    }
});

async function handleArchive(): Promise<void> {
    if (!props.notulen) {
        return;
    }

    submitting.value = true;
    serverError.value = null;

    try {
        await props.onConfirmArchive(props.notulen.id);
        open.value = false;
    } catch (err) {
        const validationErrors = extractValidationErrors(err);
        serverError.value =
            firstFieldError(validationErrors, 'status_lembar') ?? extractErrorMessage(err);
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <AlertDialog
        v-model:open="open"
        title="Arsipkan Notulen?"
        description="Penghapusan aman (SoftDeletes) menyembunyikan butir dari daftar aktif. Notulen yang sudah MASUK PLENO ditolak server (422)."
    >
        <div v-if="props.notulen" class="space-y-3 text-xs">
            <Alert v-if="serverError" variant="error" role="alert">
                <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" />
                <span>{{ serverError }}</span>
            </Alert>

            <div class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0F172A] p-3.5 space-y-1">
                <p class="font-mono font-bold text-[#881337] dark:text-[#FDA4AF]">
                    {{ props.notulen.kode_butir }}
                </p>
                <p class="font-semibold text-slate-900 dark:text-white">
                    {{ props.notulen.pokok_bahasan }}
                </p>
                <p class="text-slate-500 dark:text-slate-400">
                    {{ props.notulen.nomor_lembar }} • {{ props.notulen.status_lembar }}
                </p>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">
                    Batal
                </Button>
                <Button variant="destructive" size="sm" :disabled="submitting" @click="handleArchive">
                    <Archive class="w-3.5 h-3.5" />
                    <span>{{ submitting ? 'Memproses...' : 'Ya, Arsipkan Notulen' }}</span>
                </Button>
            </div>
        </div>
    </AlertDialog>
</template>
