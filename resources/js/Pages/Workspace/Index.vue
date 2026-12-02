<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppShellLayout from '@/Components/layout/AppShellLayout.vue';
import ManajemenPenggunaTab from '@/Features/Users/ManajemenPenggunaTab.vue';
import TautanBackupTab from '@/Features/Backup/TautanBackupTab.vue';
import PhasePlaceholderTab from '@/Features/Workspace/PhasePlaceholderTab.vue';
import type { WorkspacePermissions, WorkspaceTabId } from '@/types/sekata';

const props = defineProps<{
    initialTab: WorkspaceTabId;
    initialTahun: number | null;
}>();

const page = usePage<{
    permissions?: WorkspacePermissions;
}>();

const permissions = computed<WorkspacePermissions>(
    () =>
        page.props.permissions ?? {
            canManageData: false,
            canManageTahunAnggaran: false,
            canViewUsers: false,
            canManageMasterOrAdminUsers: false,
            canViewAuditLogs: false,
            canViewSensitiveAuditLogs: false,
        },
);

const activeTab = ref<WorkspaceTabId>(props.initialTab || 'dashboard');

function selectTab(tabId: WorkspaceTabId): void {
    if (tabId === 'users' && !permissions.value.canViewUsers) {
        return;
    }

    activeTab.value = tabId;

    if (typeof window !== 'undefined') {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tabId);
        window.history.replaceState(window.history.state, '', `${url.pathname}${url.search}${url.hash}`);
    }
}
</script>

<template>
    <Head title="Ruang Kerja SEKATA" />

    <AppShellLayout
        :active-tab="activeTab"
        :initial-tahun="props.initialTahun"
        @select-tab="selectTab"
    >
        <PhasePlaceholderTab
            v-if="activeTab === 'dashboard'"
            title="Ikhtisar Eksekutif & Kurva-S Dinamis"
            phase-label="Dijadwalkan pada Fase 3"
            description="Menampilkan kartu KPI 4 Dimensi berbasis aritmetika presisi bcmath, grafik Kurva-S RPD vs Realisasi SP2D, distribusi status tertib anggaran, serta peringatan potensi geser."
            :highlights="[
                'Sinkron langsung dengan Tahun Anggaran aktif di Topbar',
                'Tombol Atur Target RPD dan Cetak Kop ber-QR resmi',
            ]"
        />

        <PhasePlaceholderTab
            v-else-if="activeTab === 'program'"
            title="Dimensi 1 — Program Kerja Kelembagaan"
            phase-label="Dijadwalkan pada Sub-Tahap 2C"
            description="Pengelolaan sasaran strategis program kerja, capaian 0–100%, serta arsip aman (SoftDeletes) dengan validasi relasi RENJA aktif."
        />

        <PhasePlaceholderTab
            v-else-if="activeTab === 'renja'"
            title="Dimensi 2 — Data RENJA & Pengendalian Pagu"
            phase-label="Dijadwalkan pada Sub-Tahap 2D"
            description="Rincian kegiatan RENJA dengan penguncian kolom pagu dan pagu_semula pada mode edit serta arsip aman berbantu guard server."
        />

        <PhasePlaceholderTab
            v-else-if="activeTab === 'jadwal'"
            title="Dimensi 2 — Jadwal Pelaksanaan Kegiatan"
            phase-label="Dijadwalkan pada Sub-Tahap 2D"
            description="Pemisahan agenda bertanggal kronologis dan pos belum bertanggal dilengkapi pintasan langsung melengkapi tanggal kegiatan."
        />

        <PhasePlaceholderTab
            v-else-if="activeTab === 'notulen'"
            title="Dimensi 3 — Notulen & Lembar Pleno"
            phase-label="Dijadwalkan pada Fase 4"
            description="Pencatatan usulan rapat, himpunan Lembar Pleno, pengesahan khusus Master menjadi Keputusan Pleno, dan ekspor .DOC ber-QR PNG inline."
        />

        <PhasePlaceholderTab
            v-else-if="activeTab === 'pleno'"
            title="Dimensi 3 — Register Keputusan Pleno & Bukti Privat"
            phase-label="Dijadwalkan pada Fase 4"
            description="Instruksi rapat pleno, penugasan pelaksana, unggah & streaming lampiran bukti privat (PDF/JPG/PNG maksimal 10 MB), serta pembukaan kembali (reopen) khusus Master."
        />

        <ManajemenPenggunaTab
            v-else-if="activeTab === 'users' && permissions.canViewUsers"
            :permissions="permissions"
        />

        <TautanBackupTab
            v-else-if="activeTab === 'tautan'"
        />
    </AppShellLayout>
</template>
