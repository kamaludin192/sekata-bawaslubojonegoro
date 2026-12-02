<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div
        :class="
            cn(
                'rounded-xl border border-slate-200 dark:border-[#1F2937] bg-white dark:bg-[#111827] text-slate-900 dark:text-slate-100 shadow-xs',
                props.class,
            )
        "
    >
        <slot />
    </div>
</template>
