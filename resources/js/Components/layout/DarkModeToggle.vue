<script setup lang="ts">
import { Moon, Sun } from 'lucide-vue-next';
import { useDarkMode } from '@/Composables/useDarkMode';

const { isDark, toggleDarkMode } = useDarkMode();
</script>

<template>
    <button
        type="button"
        :aria-label="isDark ? 'Aktifkan Mode Terang' : 'Aktifkan Mode Gelap'"
        :title="isDark ? 'Mode Terang' : 'Mode Gelap'"
        class="p-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#1E293B] hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 transition-colors cursor-pointer"
        @click="toggleDarkMode"
    >
        <Sun v-if="isDark" class="w-4 h-4 text-amber-400" />
        <Moon v-else class="w-4 h-4" />
    </button>
</template>
