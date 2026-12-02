<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const modelValue = defineModel<string>({ default: '' });

const props = withDefaults(
    defineProps<{
        id?: string;
        ariaLabel?: string;
        disabled?: boolean;
        required?: boolean;
        invalid?: boolean;
        class?: HTMLAttributes['class'];
    }>(),
    {
        disabled: false,
        required: false,
        invalid: false,
    },
);
</script>

<template>
    <select
        :id="props.id"
        v-model="modelValue"
        :aria-label="props.ariaLabel"
        :disabled="props.disabled"
        :required="props.required"
        :aria-invalid="props.invalid || undefined"
        :class="
            cn(
                'w-full rounded-lg border px-3 py-2 text-base sm:text-xs font-medium transition-colors',
                'bg-white dark:bg-[#1E293B] text-slate-900 dark:text-slate-100',
                'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#881337] dark:focus-visible:outline-[#FBBF24]',
                props.invalid
                    ? 'border-rose-600 bg-rose-50/70 dark:bg-rose-950/30 dark:border-rose-500'
                    : 'border-slate-300 dark:border-slate-700 focus:border-[#881337]',
                props.disabled && 'opacity-65 cursor-not-allowed bg-slate-100 dark:bg-slate-800',
                props.class,
            )
        "
    >
        <slot />
    </select>
</template>
