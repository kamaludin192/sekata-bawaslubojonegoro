<script setup lang="ts">
import type { Component } from 'vue';
import {
    BarChart3,
    Calendar,
    Compass,
    FileSignature,
    LayoutGrid,
    LogOut,
    PenLine,
    Table2,
    Users,
    X,
} from 'lucide-vue-next';
import Badge from '@/Components/ui/Badge.vue';
import {
    isTabVisibleForPermissions,
    SIDEBAR_GROUPS,
    WORKSPACE_TABS,
} from '@/Components/layout/workspaceTabs';
import type { AuthUser, UserRole, WorkspacePermissions, WorkspaceTabId } from '@/types/sekata';

const props = defineProps<{
    activeTab: WorkspaceTabId;
    user: AuthUser;
    permissions: WorkspacePermissions;
    showCloseButton?: boolean;
}>();

const emit = defineEmits<{
    selectTab: [tabId: WorkspaceTabId];
    closeMobile: [];
    logout: [];
}>();

const iconMap: Record<string, Component> = {
    'bar-chart-3': BarChart3,
    compass: Compass,
    'table-2': Table2,
    calendar: Calendar,
    'pen-line': PenLine,
    'file-signature': FileSignature,
    users: Users,
    grid: LayoutGrid,
};

function roleLabel(role: UserRole): string {
    if (role === 'Master') {
        return 'Master (Pimpinan)';
    }
    if (role === 'Admin') {
        return 'Admin (Sekretariat)';
    }
    return 'User (Pelaksana)';
}

function tabsForGroup(groupId: string) {
    return WORKSPACE_TABS.filter(
        (tab) => tab.group === groupId && isTabVisibleForPermissions(tab, props.permissions),
    );
}
</script>

<template>
    <div class="h-full flex flex-col bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100">
        <!-- Institutional Brand Header -->
        <div class="h-16 px-5 border-b border-slate-200 dark:border-[#1F2937] flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 rounded-lg logo-badge p-1 flex items-center justify-center shrink-0 border border-slate-200/80 shadow-xs">
                    <img
                        src="/images/logo-bawaslu.png"
                        alt="Logo Bawaslu Kabupaten Bojonegoro"
                        class="w-full h-full object-contain"
                    >
                </div>
                <div class="leading-tight min-w-0">
                    <span class="font-bold text-slate-900 dark:text-white text-sm tracking-tight block">
                        SEKATA
                    </span>
                    <span class="text-[11px] text-[#881337] dark:text-[#FDA4AF] font-semibold block truncate">
                        Bawaslu Kab. Bojonegoro
                    </span>
                </div>
            </div>

            <button
                v-if="props.showCloseButton"
                type="button"
                aria-label="Tutup menu navigasi"
                class="lg:hidden text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 p-1 rounded-lg cursor-pointer"
                @click="emit('closeMobile')"
            >
                <X class="w-5 h-5" />
            </button>
        </div>

        <!-- 8 Tab Sidebar Navigation -->
        <nav class="flex-1 px-3 py-3 space-y-0.5 overflow-y-auto" aria-label="Menu Utama SEKATA">
            <template v-for="(group, groupIdx) in SIDEBAR_GROUPS" :key="group.id">
                <div
                    :class="[
                        'px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500',
                        groupIdx > 0 ? 'pt-4' : '',
                    ]"
                >
                    {{ group.label }}
                </div>

                <button
                    v-for="tab in tabsForGroup(group.id)"
                    :key="tab.id"
                    type="button"
                    :data-tab="tab.id"
                    :aria-current="props.activeTab === tab.id ? 'page' : undefined"
                    :class="[
                        'nav-item w-full flex items-center gap-2.5 px-3 py-2 text-[13px] font-medium rounded-lg transition-colors cursor-pointer text-left',
                        props.activeTab === tab.id
                            ? 'active'
                            : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100/80 dark:hover:bg-slate-800/80',
                    ]"
                    @click="emit('selectTab', tab.id)"
                >
                    <component :is="iconMap[tab.icon]" class="w-4 h-4 shrink-0" />
                    <span class="truncate">{{ tab.navLabel }}</span>
                </button>
            </template>
        </nav>

        <!-- Active Authenticated Identity Footer (No simulation / demo controls) -->
        <div class="p-3.5 border-t border-slate-200 dark:border-[#1F2937] bg-slate-50 dark:bg-[#0F172A] space-y-2.5 shrink-0">
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-xs font-semibold text-slate-900 dark:text-white truncate">
                        {{ props.user.nama_lengkap }}
                    </p>
                    <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 truncate">
                        {{ props.user.email }}
                    </p>
                </div>
                <Badge variant="rose" class="shrink-0 text-[10px]">
                    {{ props.user.role }}
                </Badge>
            </div>

            <div class="flex items-center justify-between text-[11px] pt-2 border-t border-slate-200/80 dark:border-slate-800">
                <span class="text-slate-500 dark:text-slate-400 truncate">
                    {{ roleLabel(props.user.role) }}
                </span>
                <button
                    type="button"
                    class="text-slate-700 dark:text-slate-200 hover:text-[#881337] dark:hover:text-[#FDA4AF] font-semibold flex items-center gap-1 transition-colors cursor-pointer shrink-0"
                    @click="emit('logout')"
                >
                    <LogOut class="w-3.5 h-3.5" />
                    <span>Keluar</span>
                </button>
            </div>
        </div>
    </div>
</template>
