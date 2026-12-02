<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        compact?: boolean;
        stickyHeader?: boolean;
        class?: HTMLAttributes['class'];
    }>(),
    {
        compact: false,
        stickyHeader: false,
    },
);
</script>

<template>
    <div class="rounded-xl border border-slate-200 dark:border-[#1F2937] bg-white dark:bg-[#111827] overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table
                :class="
                    cn(
                        'w-full text-left border-collapse text-xs',
                        props.compact && 'table-compact',
                        props.stickyHeader && 'sticky-table',
                        props.class,
                    )
                "
            >
                <slot />
            </table>
        </div>
    </div>
</template>
