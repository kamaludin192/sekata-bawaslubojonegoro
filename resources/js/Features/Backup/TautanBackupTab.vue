<script setup lang="ts">
import { QrCode, Scale, ShieldAlert } from 'lucide-vue-next';
import Card from '@/Components/ui/Card.vue';
import DeviceSessionsPanel from '@/Features/Sessions/DeviceSessionsPanel.vue';
import PhasePlaceholderTab from '@/Features/Workspace/PhasePlaceholderTab.vue';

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
        note: 'Aktif pada Fase 5',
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
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <PhasePlaceholderTab
                title="Backup & Restore Paket Lengkap (.ZIP)"
                phase-label="Dijadwalkan pada Fase 5"
                description="Ekspor arsip lintas Tahun Anggaran (manifest.json + data.json bebas kredensial + lampiran) dan Restore atomik khusus Master dengan konfirmasi Sandi + TOTP serta proteksi Zip-Slip."
                :highlights="[
                    'Validasi checksum SHA-256 & finfo MIME nyata di direktori staging',
                    'Indikator batas ukuran unggah PHP server (.user.ini)',
                ]"
            />

            <PhasePlaceholderTab
                title="Riwayat Token Verifikasi QR"
                phase-label="Dijadwalkan pada Fase 5"
                description="Pemantauan daftar kode verifikasi laporan resmi (BWS-BJN-*) beserta status sah atau pencabutan (revoked_at) khusus Master."
                :highlights="[
                    'Snapshot tervalidasi langsung dari report_verifications server',
                    'Tanpa membocorkan nama pegawai maupun berkas bukti privat',
                ]"
            />
        </div>
    </div>
</template>
