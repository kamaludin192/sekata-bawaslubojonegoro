<script setup lang="ts">
import { computed, ref } from 'vue';
import { ChevronDown, LogOut, Menu, Presentation, ShieldCheck } from 'lucide-vue-next';
import DarkModeToggle from '@/Components/layout/DarkModeToggle.vue';
import Select from '@/Components/ui/Select.vue';
import type { WorkspaceTabMeta } from '@/Components/layout/workspaceTabs';
import type { AuthUser, TahunAnggaranItem, UserRole } from '@/types/sekata';

const props = defineProps<{
    tabMeta: WorkspaceTabMeta;
    user: AuthUser;
    tahunAnggaranList: TahunAnggaranItem[];
    activeTahun: number | null;
    loadingTahun: boolean;
}>();

const emit = defineEmits<{
    openMobileMenu: [];
    changeTahun: [tahun: number];
    togglePresentation: [];
    openSessions: [];
    logout: [];
}>();

const profileMenuOpen = ref<boolean>(false);

const roleLabel = computed<string>(() => {
    const map: Record<UserRole, string> = {
        Master: 'Master (Pimpinan)',
        Admin: 'Admin (Sekretariat)',
        User: 'User (Pelaksana)',
    };
    return map[props.user.role] ?? props.user.role;
});

function formatTahunOption(item: TahunAnggaranItem): string {
    if (item.label && item.label !== String(item.tahun)) {
        return `TA ${item.label}`;
    }
    return item.status === 'AKTIF' ? `TA ${item.tahun}` : `TA ${item.tahun} (${item.status})`;
}

function handleTahunChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    const parsed = Number.parseInt(target.value, 10);
    if (Number.isFinite(parsed)) {
        emit('changeTahun', parsed);
    }
}

function handleOpenSessions(): void {
    profileMenuOpen.value = false;
    emit('openSessions');
}

function handleLogout(): void {
    profileMenuOpen.value = false;
    emit('logout');
}
</script>

<template>
    <header class="min-h-16 py-2.5 lg:py-0 lg:h-16 bg-white dark:bg-[#111827] border-b border-slate-200 dark:border-[#1F2937] px-4 lg:px-8 flex items-center justify-between gap-2 shrink-0 no-print">
        <!-- Left: Mobile trigger & Breadcrumb + Page Title -->
        <div class="flex items-center gap-3 min-w-0 flex-1 pr-2">
            <button
                type="button"
                aria-label="Buka menu navigasi"
                class="lg:hidden p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 shrink-0 cursor-pointer"
                @click="emit('openMobileMenu')"
            >
                <Menu class="w-5 h-5" />
            </button>

            <div class="min-w-0">
                <div class="hidden sm:flex items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500">
                    <span>Bawaslu Kabupaten Bojonegoro</span>
                    <span>/</span>
                    <span class="text-slate-600 dark:text-slate-300 font-medium truncate">
                        {{ props.tabMeta.breadcrumbLabel }}
                    </span>
                </div>
                <h1 class="font-bold text-slate-900 dark:text-white text-lg sm:text-[22px] leading-tight truncate">
                    {{ props.tabMeta.pageTitle }}
                </h1>
            </div>
        </div>

        <!-- Right: Tahun Anggaran selector, Paparan, Dark Mode, Profile Menu -->
        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
            <Select
                id="tahunAnggaranSelector"
                aria-label="Pilih Tahun Anggaran"
                :model-value="props.activeTahun !== null ? String(props.activeTahun) : ''"
                :disabled="props.loadingTahun || props.tahunAnggaranList.length === 0"
                class="w-auto min-w-[7.5rem] font-mono text-xs font-semibold bg-amber-50 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200 border-amber-300 dark:border-amber-500/40 px-2.5 py-1.5"
                @change="handleTahunChange"
            >
                <option v-if="props.tahunAnggaranList.length === 0" value="">
                    Memuat TA...
                </option>
                <option
                    v-for="item in props.tahunAnggaranList"
                    :key="item.tahun"
                    :value="String(item.tahun)"
                >
                    {{ formatTahunOption(item) }}
                </option>
            </Select>

            <button
                type="button"
                title="Mode Paparan Layar Penuh Rapat Pleno"
                class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#1E293B] hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-medium text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
                @click="emit('togglePresentation')"
            >
                <Presentation class="w-3.5 h-3.5 text-[#881337] dark:text-[#FDA4AF]" />
                <span class="hidden xl:inline">Paparan</span>
            </button>

            <DarkModeToggle />

            <!-- Role Indicator & Profile Dropdown -->
            <div class="relative">
                <button
                    type="button"
                    aria-haspopup="menu"
                    :aria-expanded="profileMenuOpen"
                    class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg bg-rose-50/80 dark:bg-[rgba(136,19,55,0.24)] border border-rose-200/80 dark:border-[rgba(251,113,133,0.35)] text-xs font-semibold text-rose-950 dark:text-[#FDA4AF] hover:bg-rose-100/80 dark:hover:bg-[rgba(136,19,55,0.35)] transition-colors cursor-pointer"
                    @click="profileMenuOpen = !profileMenuOpen"
                >
                    <span class="w-1.5 h-1.5 rounded-full bg-[#9F1239] dark:bg-[#FDA4AF]"></span>
                    <span class="hidden md:inline">{{ roleLabel }}</span>
                    <span class="md:hidden">{{ props.user.role }}</span>
                    <ChevronDown class="w-3.5 h-3.5 opacity-75" />
                </button>

                <div
                    v-if="profileMenuOpen"
                    role="menu"
                    class="absolute right-0 mt-2 w-60 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111827] shadow-lg p-2 z-40"
                >
                    <div class="px-2.5 py-2 border-b border-slate-100 dark:border-slate-800">
                        <p class="text-xs font-bold text-slate-900 dark:text-white truncate">
                            {{ props.user.nama_lengkap }}
                        </p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                            {{ props.user.jabatan }}
                        </p>
                        <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400 truncate mt-0.5">
                            {{ props.user.email }}
                        </p>
                    </div>

                    <button
                        type="button"
                        role="menuitem"
                        class="mt-1 w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                        @click="handleOpenSessions"
                    >
                        <ShieldCheck class="w-3.5 h-3.5 text-[#881337] dark:text-[#FDA4AF]" />
                        <span>Sesi Perangkat Saya</span>
                    </button>

                    <button
                        type="button"
                        role="menuitem"
                        class="w-full flex items-center gap-2 px-2.5 py-2 rounded-lg text-xs font-semibold text-rose-700 dark:text-[#FDA4AF] hover:bg-rose-50 dark:hover:bg-rose-950/30 cursor-pointer"
                        @click="handleLogout"
                    >
                        <LogOut class="w-3.5 h-3.5" />
                        <span>Keluar dari SEKATA</span>
                    </button>
                </div>
            </div>
        </div>
    </header>
</template>
