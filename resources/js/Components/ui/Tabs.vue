<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

export interface TabOption {
    id: string;
    label: string;
}

const modelValue = defineModel<string>({ required: true });

const props = defineProps<{
    tabs: TabOption[];
    ariaLabel?: string;
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div
        role="tablist"
        :aria-label="props.ariaLabel ?? 'Sub-tab navigasi'"
        :class="
            cn(
                'inline-flex flex-wrap items-center gap-1 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-100/80 dark:bg-[#0F172A] p-1',
                props.class,
            )
        "
    >
        <button
            v-for="tab in props.tabs"
            :key="tab.id"
            type="button"
            role="tab"
            :aria-selected="modelValue === tab.id"
            :tabindex="modelValue === tab.id ? 0 : -1"
            :class="
                cn(
                    'px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer',
                    'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#881337] dark:focus-visible:outline-[#FBBF24]',
                    modelValue === tab.id
                        ? 'bg-[#881337] text-white shadow-xs'
                        : 'text-slate-600 dark:text-slate-300 hover:bg-white/80 dark:hover:bg-slate-800',
                )
            "
            @click="modelValue = tab.id"
        >
            {{ tab.label }}
        </button>
    </div>
</template>
