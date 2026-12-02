<script setup lang="ts">
import Sheet from '@/Components/ui/Sheet.vue';
import SidebarBody from '@/Components/layout/SidebarBody.vue';
import type { AuthUser, WorkspacePermissions, WorkspaceTabId } from '@/types/sekata';

const mobileOpen = defineModel<boolean>('mobileOpen', { default: false });

const props = defineProps<{
    activeTab: WorkspaceTabId;
    user: AuthUser;
    permissions: WorkspacePermissions;
}>();

const emit = defineEmits<{
    selectTab: [tabId: WorkspaceTabId];
    logout: [];
}>();

function handleMobileSelect(tabId: WorkspaceTabId): void {
    emit('selectTab', tabId);
    mobileOpen.value = false;
}
</script>

<template>
    <!-- Desktop Persistent Sidebar -->
    <aside class="hidden lg:flex w-64 shrink-0 border-r border-slate-200 dark:border-[#1F2937] bg-white dark:bg-[#111827] flex-col no-print">
        <SidebarBody
            :active-tab="props.activeTab"
            :user="props.user"
            :permissions="props.permissions"
            @select-tab="emit('selectTab', $event)"
            @logout="emit('logout')"
        />
    </aside>

    <!-- Mobile Responsive Drawer -->
    <Sheet v-model:open="mobileOpen" title="Menu Navigasi SEKATA">
        <SidebarBody
            :active-tab="props.activeTab"
            :user="props.user"
            :permissions="props.permissions"
            show-close-button
            @select-tab="handleMobileSelect"
            @close-mobile="mobileOpen = false"
            @logout="emit('logout')"
        />
    </Sheet>
</template>
