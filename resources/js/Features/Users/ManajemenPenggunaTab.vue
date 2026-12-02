<script setup lang="ts">
import { computed, ref } from 'vue';
import Tabs, { type TabOption } from '@/Components/ui/Tabs.vue';
import AuditLogSubTab from '@/Features/AuditLog/AuditLogSubTab.vue';
import TahunAnggaranSubTab from '@/Features/TahunAnggaran/TahunAnggaranSubTab.vue';
import UsersSubTab from '@/Features/Users/UsersSubTab.vue';
import type { WorkspacePermissions } from '@/types/sekata';

const props = defineProps<{
    permissions: WorkspacePermissions;
}>();

const activeSubTab = ref<string>('akun');

const subTabs = computed<TabOption[]>(() => {
    const list: TabOption[] = [
        { id: 'akun', label: 'Akun Pengguna' },
        { id: 'tahun', label: 'Tahun Anggaran' },
    ];
    if (props.permissions.canViewAuditLogs) {
        list.push({ id: 'audit', label: 'Audit Log' });
    }
    return list;
});
</script>

<template>
    <div class="space-y-4">
        <Tabs v-model="activeSubTab" :tabs="subTabs" aria-label="Sub-tab Manajemen Pengguna" />

        <UsersSubTab v-if="activeSubTab === 'akun'" :permissions="props.permissions" />
        <TahunAnggaranSubTab v-else-if="activeSubTab === 'tahun'" :permissions="props.permissions" />
        <AuditLogSubTab v-else-if="activeSubTab === 'audit' && props.permissions.canViewAuditLogs" :permissions="props.permissions" />
    </div>
</template>
