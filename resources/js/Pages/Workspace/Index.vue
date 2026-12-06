<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppShellLayout from '@/Components/layout/AppShellLayout.vue';
import ExecutiveSummaryTab from '@/Features/Anggaran/ExecutiveSummaryTab.vue';
import JadwalTab from '@/Features/Jadwal/JadwalTab.vue';
import ProgramKerjaTab from '@/Features/ProgramKerja/ProgramKerjaTab.vue';
import RenjaTab from '@/Features/Renja/RenjaTab.vue';
import ManajemenPenggunaTab from '@/Features/Users/ManajemenPenggunaTab.vue';
import TautanBackupTab from '@/Features/Backup/TautanBackupTab.vue';
import NotulenTab from '@/Features/Pleno/NotulenTab.vue';
import KeputusanPlenoTab from '@/Features/Pleno/KeputusanPlenoTab.vue';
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
        <ExecutiveSummaryTab
            v-if="activeTab === 'dashboard'"
            :permissions="permissions"
        />

        <ProgramKerjaTab
            v-else-if="activeTab === 'program'"
            :permissions="permissions"
        />

        <RenjaTab
            v-else-if="activeTab === 'renja'"
            :permissions="permissions"
        />

        <JadwalTab
            v-else-if="activeTab === 'jadwal'"
            :permissions="permissions"
        />

        <NotulenTab
            v-else-if="activeTab === 'notulen'"
            :permissions="permissions"
        />

        <KeputusanPlenoTab
            v-else-if="activeTab === 'pleno'"
            :permissions="permissions"
        />

        <ManajemenPenggunaTab
            v-else-if="activeTab === 'users' && permissions.canViewUsers"
            :permissions="permissions"
        />

        <TautanBackupTab
            v-else-if="activeTab === 'tautan'"
            :permissions="permissions"
        />
    </AppShellLayout>
</template>
