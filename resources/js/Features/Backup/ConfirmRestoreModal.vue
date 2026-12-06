<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { ShieldAlert } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Dialog from '@/Components/ui/Dialog.vue';
import Input from '@/Components/ui/Input.vue';
import Label from '@/Components/ui/Label.vue';
import type { ValidationErrors } from '@/Composables/useApiClient';
import { extractErrorMessage, extractValidationErrors, firstFieldError } from '@/lib/errors';
import type { BackupMetadata, BackupRestoreResult } from '@/types/sekata';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    metadata: BackupMetadata | null;
    onRestore: (file: File, currentPassword: string, totpCode: string) => Promise<BackupRestoreResult>;
    onSuccess?: (result: BackupRestoreResult) => void;
}>();

const selectedFile = ref<File | null>(null);
const currentPassword = ref<string>('');
const totpCode = ref<string>('');
const submitting = ref<boolean>(false);
const errors = ref<ValidationErrors>({});
const generalError = ref<string | null>(null);

const canSubmit = computed<boolean>(
    () => selectedFile.value !== null && currentPassword.value.length > 0 && totpCode.value.trim().length >= 6,
);

watch(
    () => open.value,
    (isOpen) => {
        if (isOpen) {
            selectedFile.value = null;
            currentPassword.value = '';
            totpCode.value = '';
            errors.value = {};
            generalError.value = null;
        }
    },
);

function handleFileChange(event: Event): void {
    const target = event.target as HTMLInputElement;
    selectedFile.value = target.files?.[0] ?? null;
    errors.value = {};
    generalError.value = null;
}

async function handleRestore(): Promise<void> {
    if (!selectedFile.value) {
        return;
    }

    submitting.value = true;
    errors.value = {};
    generalError.value = null;

    try {
        const result = await props.onRestore(selectedFile.value, currentPassword.value, totpCode.value.trim());
        open.value = false;
        props.onSuccess?.(result);
    } catch (err) {
        errors.value = extractValidationErrors(err);
        if (Object.keys(errors.value).length === 0) {
            generalError.value = extractErrorMessage(err, 'Restore .ZIP gagal diproses.');
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <Dialog
        v-model:open="open"
        title="Restore Cadangan (.ZIP) — Khusus Master"
        description="Full replace seluruh tabel domain lintas Tahun Anggaran dari arsip terverifikasi. Konfirmasi ulang kata sandi dan kode TOTP Master wajib valid."
        class="max-w-2xl"
    >
        <form class="space-y-3.5 text-xs" @submit.prevent="handleRestore">
            <Alert v-if="generalError" variant="error" role="alert">
                <span>{{ generalError }}</span>
            </Alert>

            <Alert variant="warning">
                <ShieldAlert class="w-4 h-4 shrink-0 mt-0.5" />
                <span>
                    <strong>Peringatan:</strong> restore mengganti seluruh data domain lintas TA secara atomik.
                    Kredensial akun yang sudah ada dipertahankan, <span class="font-mono">audit_logs</span> dan
                    <span class="font-mono">report_verifications</span> historis tidak pernah diubah. Pastikan arsip berasal dari ekspor resmi SEKATA.
                </span>
            </Alert>

            <div>
                <Label for="restoreZipFileInput">Berkas Cadangan (.ZIP) *</Label>
                <input
                    id="restoreZipFileInput"
                    type="file"
                    accept=".zip,application/zip"
                    class="block w-full cursor-pointer rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#1E293B] px-3 py-2 text-xs text-slate-700 dark:text-slate-200 file:mr-3 file:rounded-md file:border-0 file:bg-[#881337] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-[#700F2D] focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#881337] dark:focus-visible:outline-[#FBBF24]"
                    @change="handleFileChange"
                >
                <p v-if="selectedFile" class="mt-1 font-mono text-[11px] text-[#881337] dark:text-[#FDA4AF]">
                    {{ selectedFile.name }}
                </p>
                <p v-if="firstFieldError(errors, 'backup_zip')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                    {{ firstFieldError(errors, 'backup_zip') }}
                </p>
            </div>

            <div
                v-if="props.metadata"
                class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-[#0F172A] p-3 space-y-1"
            >
                <p class="font-semibold text-slate-800 dark:text-slate-100">Batas unggah PHP server (RSK-03)</p>
                <p class="font-mono text-[11px] text-slate-600 dark:text-slate-300">
                    upload_max_filesize: {{ props.metadata.upload_max_filesize }} •
                    post_max_size: {{ props.metadata.post_max_size }} •
                    efektif: {{ props.metadata.effective_max_label }} •
                    max_execution_time: {{ props.metadata.max_execution_time }}s
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    Bila arsip melebihi batas efektif, naikkan melalui <span class="font-mono">.user.ini</span> / panel hosting lalu muat ulang halaman.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <Label for="restoreMasterPassword">Kata Sandi Master *</Label>
                    <Input
                        id="restoreMasterPassword"
                        v-model="currentPassword"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="Konfirmasi ulang sandi Master"
                        :invalid="Boolean(firstFieldError(errors, 'current_password'))"
                    />
                    <p v-if="firstFieldError(errors, 'current_password')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'current_password') }}
                    </p>
                </div>
                <div>
                    <Label for="restoreMasterTotp">Kode TOTP 6 Digit *</Label>
                    <Input
                        id="restoreMasterTotp"
                        v-model="totpCode"
                        type="text"
                        required
                        autocomplete="one-time-code"
                        inputmode="numeric"
                        placeholder="Kode aplikasi authenticator"
                        :invalid="Boolean(firstFieldError(errors, 'totp_code'))"
                    />
                    <p v-if="firstFieldError(errors, 'totp_code')" class="mt-1 text-[11px] text-rose-700 dark:text-rose-300">
                        {{ firstFieldError(errors, 'totp_code') }}
                    </p>
                </div>
            </div>

            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                <Button variant="outline" size="sm" :disabled="submitting" @click="open = false">Batal</Button>
                <Button type="submit" variant="destructive" size="sm" :disabled="submitting || !canSubmit">
                    {{ submitting ? 'Memulihkan...' : 'Ya, Restore Sekarang' }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
