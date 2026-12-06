<script setup lang="ts">
import { computed } from 'vue';
import { QrCode, Scale, ShieldAlert } from 'lucide-vue-next';
import Card from '@/Components/ui/Card.vue';
import BackupRestorePanel from '@/Features/Backup/BackupRestorePanel.vue';
import QrVerificationHistoryPanel from '@/Features/Verification/QrVerificationHistoryPanel.vue';
import DeviceSessionsPanel from '@/Features/Sessions/DeviceSessionsPanel.vue';
import type { WorkspacePermissions } from '@/types/sekata';

const props = withDefaults(
    defineProps<{
        permissions?: WorkspacePermissions;
    }>(),
    {
        permissions: undefined,
    },
);

const canExportBackup = computed<boolean>(() => props.permissions?.canManageData ?? false);
const isMaster = computed<boolean>(() => props.permissions?.canManageMasterOrAdminUsers ?? false);

const portalLinks = [
    {
        title: 'SIPS Bawaslu RI',
        description: 'Sistem Informasi Penyelesaian Sengketa Proses Pemilu & Pemilihan.',
        icon: Scale,
        iconBoxClass: 'bg-[#881337] text-amber-300',
        note: 'Jaringan internal Bawaslu',
    },
    {
        title: 'SigapLapor',
        description: 'Sistem Informasi Penanganan Pelanggaran & Laporan Masyarakat.',
        icon: ShieldAlert,
        iconBoxClass: 'bg-[#0F172A] text-white',
        note: 'Jaringan internal Bawaslu',
    },
    {
        title: 'Portal Validasi QR-Code (/verifikasi)',
        description: 'Halaman pengecekan keaslian dokumen laporan fisik dan .DOC yang dicetak dari SEKATA.',
        icon: QrCode,
        iconBoxClass: 'bg-amber-600 text-white',
        note: 'Publik tanpa login (/verifikasi)',
    },
];
</script>

<template>
    <div class="space-y-6">
        <!-- Direktori Tautan Layanan Internal -->
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                Direktori Layanan &amp; Aplikasi Internal Bawaslu
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                Tautan layanan pengawasan, penanganan pelanggaran, serta portal verifikasi QR laporan resmi.
            </p>

            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <Card
                    v-for="item in portalLinks"
                    :key="item.title"
                    class="p-5 flex items-start gap-3.5"
                >
                    <div :class="['w-9 h-9 rounded-lg flex items-center justify-center shrink-0', item.iconBoxClass]">
                        <component :is="item.icon" class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-bold text-xs text-slate-900 dark:text-white">
                            {{ item.title }}
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                            {{ item.description }}
                        </p>
                        <p class="text-[10px] font-mono text-slate-400 dark:text-slate-500 mt-2">
                            {{ item.note }}
                        </p>
                    </div>
                </Card>
            </div>
        </div>

        <!-- Sesi Perangkat Saya (Tersambung API Fase 1) -->
        <DeviceSessionsPanel />

        <!-- Backup/Restore .ZIP & Riwayat Verifikasi QR (Fase 5) -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
            <BackupRestorePanel
                :is-master="isMaster"
                :can-export="canExportBackup"
            />

            <QrVerificationHistoryPanel
                v-if="canExportBackup"
                :is-master="isMaster"
            />
            <Card v-else class="p-5">
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Riwayat Token Verifikasi QR</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Riwayat token QR hanya dapat dilihat Master dan Admin.
                </p>
            </Card>
        </div>
    </div>
</template>
