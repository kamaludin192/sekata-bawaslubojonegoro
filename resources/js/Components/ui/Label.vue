<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    for?: string;
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <label
        :for="props.for"
        :class="cn('block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5', props.class)"
    >
        <slot />
    </label>
</template>
