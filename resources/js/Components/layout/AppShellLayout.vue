<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import AppSidebar from '@/Components/layout/AppSidebar.vue';
import AppTopbar from '@/Components/layout/AppTopbar.vue';
import IdleWarningDialog from '@/Components/layout/IdleWarningDialog.vue';
import PresentationExitBar from '@/Components/layout/PresentationExitBar.vue';
import { findWorkspaceTab } from '@/Components/layout/workspaceTabs';
import { useActiveTahunAnggaran } from '@/Composables/useActiveTahunAnggaran';
import { useApiClient } from '@/Composables/useApiClient';
import { useIdleSessionGuard } from '@/Composables/useIdleSessionGuard';
import { useWorkspaceToast } from '@/Composables/useWorkspaceToast';
import type { AuthUser, WorkspacePermissions, WorkspaceTabId } from '@/types/sekata';

const props = defineProps<{
    activeTab: WorkspaceTabId;
    initialTahun?: number | null;
}>();

const emit = defineEmits<{
    selectTab: [tabId: WorkspaceTabId];
}>();

const page = usePage<{
    app?: { name?: string; sessionLifetimeMinutes?: number };
    auth?: { user?: AuthUser | null };
    permissions?: WorkspacePermissions;
}>();

const api = useApiClient();
const { toasts, dismissToast } = useWorkspaceToast();
const {
    tahunAnggaranList,
    activeTahun,
    activeTahunRecord,
    loadingTahun,
    loadTahunAnggaran,
    setActiveTahun,
} = useActiveTahunAnggaran();

const mobileMenuOpen = ref<boolean>(false);
const presentationMode = ref<boolean>(false);

const currentUser = computed<AuthUser>(
    () =>
        page.props.auth?.user ?? {
            id: 0,
            nama_lengkap: 'Personel SEKATA',
            jabatan: 'Internal Bawaslu',
            email: 'internal@bojonegoro.bawaslu.go.id',
            role: 'User',
            must_change_password: false,
            two_factor_confirmed: true,
        },
);

const currentPermissions = computed<WorkspacePermissions>(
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

const currentTabMeta = computed(() => findWorkspaceTab(props.activeTab));

const activeTahunLabel = computed<string>(() => {
    if (activeTahunRecord.value) {
        return activeTahunRecord.value.label || String(activeTahunRecord.value.tahun);
    }
    return activeTahun.value ? String(activeTahun.value) : '—';
});

function logout(): void {
    router.post('/logout');
}

const idleGuard = useIdleSessionGuard({
    lifetimeMinutes: page.props.app?.sessionLifetimeMinutes ?? 60,
    onExtend: async () => {
        await api.get('/api/v1/ping');
    },
    onExpire: logout,
});

function togglePresentationMode(force?: boolean): void {
    presentationMode.value = force !== undefined ? force : !presentationMode.value;
}

watch(presentationMode, (active) => {
    if (typeof document !== 'undefined' && document.body) {
        document.body.classList.toggle('presentation-mode', active);
    }
});

function handleGlobalKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && presentationMode.value) {
        presentationMode.value = false;
    }
}

onMounted(() => {
    loadTahunAnggaran(props.initialTahun ?? null);
    if (typeof window !== 'undefined') {
        window.addEventListener('keydown', handleGlobalKeydown);
    }
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleGlobalKeydown);
    }
    if (typeof document !== 'undefined' && document.body) {
        document.body.classList.remove('presentation-mode');
    }
});
</script>

<template>
    <div class="min-h-screen bg-[#F6F7F9] dark:bg-[#0B1120] text-slate-800 dark:text-slate-100 antialiased">
        <!-- Institutional Bawaslu Maroon & Gold Accent Stripe -->
        <div class="bawaslu-top-stripe no-print"></div>

        <!-- Presentation Mode Top Exit Bar -->
        <PresentationExitBar
            :active="presentationMode"
            :tahun-label="activeTahunLabel"
            @exit="togglePresentationMode(false)"
        />

        <!-- Toast Notifications Container -->
        <div
            aria-live="polite"
            class="fixed bottom-5 right-5 z-[100] flex flex-col gap-2 max-w-sm w-[calc(100%-2.5rem)] pointer-events-none no-print"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :class="[
                    'pointer-events-auto flex items-start justify-between gap-2.5 px-3.5 py-2.5 rounded-xl border text-xs font-medium shadow-lg',
                    toast.type === 'success' && 'bg-emerald-50 border-emerald-300 text-emerald-900 dark:bg-emerald-950/90 dark:border-emerald-700 dark:text-emerald-100',
                    toast.type === 'error' && 'bg-rose-50 border-rose-300 text-rose-900 dark:bg-rose-950/90 dark:border-rose-700 dark:text-rose-100',
                    toast.type === 'warning' && 'bg-amber-50 border-amber-300 text-amber-900 dark:bg-amber-950/90 dark:border-amber-700 dark:text-amber-100',
                    toast.type === 'info' && 'bg-white border-slate-300 text-slate-800 dark:bg-[#111827] dark:border-slate-700 dark:text-slate-100',
                ]"
            >
                <span class="leading-relaxed">{{ toast.message }}</span>
                <button
                    type="button"
                    aria-label="Tutup notifikasi"
                    class="opacity-70 hover:opacity-100 cursor-pointer shrink-0"
                    @click="dismissToast(toast.id)"
                >
                    <X class="w-3.5 h-3.5" />
                </button>
            </div>
        </div>

        <div class="flex h-[calc(100vh-3px)] overflow-hidden">
            <AppSidebar
                v-model:mobile-open="mobileMenuOpen"
                :active-tab="props.activeTab"
                :user="currentUser"
                :permissions="currentPermissions"
                @select-tab="emit('selectTab', $event)"
                @logout="logout"
            />

            <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
                <AppTopbar
                    :tab-meta="currentTabMeta"
                    :user="currentUser"
                    :tahun-anggaran-list="tahunAnggaranList"
                    :active-tahun="activeTahun"
                    :loading-tahun="loadingTahun"
                    @open-mobile-menu="mobileMenuOpen = true"
                    @change-tahun="setActiveTahun"
                    @toggle-presentation="togglePresentationMode()"
                    @open-sessions="emit('selectTab', 'tautan')"
                    @logout="logout"
                />

                <main class="flex-1 overflow-y-auto p-4 lg:p-8 space-y-6">
                    <slot />
                </main>
            </div>
        </div>

        <IdleWarningDialog
            :open="idleGuard.showWarning.value"
            :remaining-seconds="idleGuard.remainingSeconds.value"
            @extend="idleGuard.extendSession"
            @logout="logout"
        />
    </div>
</template>
