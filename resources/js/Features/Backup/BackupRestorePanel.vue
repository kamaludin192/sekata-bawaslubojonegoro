<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { ArchiveRestore, DatabaseBackup, LockKeyhole } from 'lucide-vue-next';
import Alert from '@/Components/ui/Alert.vue';
import Button from '@/Components/ui/Button.vue';
import Card from '@/Components/ui/Card.vue';
import { useBackupRestore } from '@/Composables/useBackupRestore';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import ConfirmRestoreModal from '@/Features/Backup/ConfirmRestoreModal.vue';
import type { BackupRestoreResult } from '@/types/sekata';

const props = defineProps<{
    isMaster: boolean;
    canExport: boolean;
}>();

const {
    metadata,
    loadingMetadata,
    metadataError,
    fetchMetadata,
    restoreBackup,
    downloadBackup,
} = useBackupRestore();
const { showToast } = useWorkspaceToast();

const restoreModalOpen = ref<boolean>(false);
const lastResult = ref<BackupRestoreResult | null>(null);

function handleRestoreSuccess(result: BackupRestoreResult): void {
    lastResult.value = result;
    showToast(
        `Restore selesai: ${result.tahun_anggarans_count} TA, ${result.program_kerja_count} program, ${result.renja_kegiatan_count} RENJA, ${result.keputusan_pleno_count} keputusan pleno dipulihkan.`,
        'success',
        8000,
    );
}

onMounted(() => {
    if (props.isMaster) {
        void fetchMetadata();
    }
});
</script>

<template>
    <Card class="p-5">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-700/40 flex items-center justify-center text-[#881337] dark:text-[#FDA4AF] shrink-0">
                <DatabaseBackup class="w-4 h-4" />
            </div>
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Backup &amp; Restore Paket Lengkap (.ZIP)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Ekspor lintas Tahun Anggaran (<span class="font-mono">manifest.json</span> + <span class="font-mono">data.json</span> bebas kredensial + lampiran terverifikasi SHA-256). Restore atomik khusus Master dengan konfirmasi Sandi + TOTP.
                </p>
            </div>
        </div>

        <Alert v-if="!canExport" variant="warning" class="mt-3">
            <LockKeyhole class="w-4 h-4 shrink-0 mt-0.5" />
            <span>Ekspor dan restore cadangan hanya tersedia untuk Master dan Admin. Akun Anda hanya dapat membaca data internal.</span>
        </Alert>

        <template v-else>
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <Button variant="default" size="sm" @click="downloadBackup">
                    <DatabaseBackup class="w-3.5 h-3.5" />
                    <span>Unduh Backup .ZIP</span>
                </Button>

                <Alert v-if="lastResult" variant="success" class="flex-1 min-w-52">
                    <span>
                        Restore terakhir: {{ lastResult.tahun_anggarans_count }} TA •
                        {{ lastResult.renja_kegiatan_count }} RENJA •
                        {{ lastResult.keputusan_pleno_count }} keputusan pleno •
                        {{ lastResult.users_synced_count }} akun tersinkron.
                    </span>
                </Alert>
            </div>

            <div v-if="isMaster" class="mt-4 rounded-xl border border-rose-200 dark:border-rose-800/60 bg-rose-50/60 dark:bg-rose-950/20 p-3.5">
                <p class="flex items-center gap-1.5 text-xs font-semibold text-rose-900 dark:text-rose-200">
                    <ArchiveRestore class="w-4 h-4" />
                    Area Restore — Khusus Master
                </p>
                <p class="mt-1 text-[11px] text-rose-700 dark:text-rose-300 leading-relaxed">
                    Restore melakukan penggantian penuh seluruh tabel domain lintas TA dalam satu transaksi. Arsip divalidasi ketat (Zip Slip, symlink, zip-bomb, SHA-256, MIME finfo) di staging sebelum menyentuh database.
                </p>

                <div v-if="loadingMetadata" class="mt-2 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                    Memuat batas unggah PHP server...
                </div>
                <div v-else-if="metadata" class="mt-2 font-mono text-[11px] text-slate-600 dark:text-slate-300">
                    Batas unggah efektif server: <strong>{{ metadata.effective_max_label }}</strong>
                    (upload_max_filesize {{ metadata.upload_max_filesize }} • post_max_size {{ metadata.post_max_size }} •
                    max_execution_time {{ metadata.max_execution_time }}s)
                </div>
                <p v-else-if="metadataError" class="mt-2 text-[11px] text-rose-600 dark:text-rose-300">{{ metadataError }}</p>

                <div class="mt-3">
                    <Button variant="destructive" size="sm" @click="restoreModalOpen = true">
                        <ArchiveRestore class="w-3.5 h-3.5" />
                        <span>Buka Restore .ZIP</span>
                    </Button>
                </div>
            </div>

            <p v-else class="mt-3 flex items-center gap-1.5 text-[11px] text-slate-400 dark:text-slate-500">
                <LockKeyhole class="w-3.5 h-3.5" />
                Restore .ZIP hanya dapat dijalankan oleh Master setelah konfirmasi ulang Password + TOTP.
            </p>
        </template>

        <ConfirmRestoreModal
            v-model:open="restoreModalOpen"
            :metadata="metadata"
            :on-restore="restoreBackup"
            :on-success="handleRestoreSuccess"
        />
    </Card>
</template>
