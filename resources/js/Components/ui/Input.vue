<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const modelValue = defineModel<string>({ default: '' });

const props = withDefaults(
    defineProps<{
        id?: string;
        type?: string;
        placeholder?: string;
        autocomplete?: string;
        required?: boolean;
        disabled?: boolean;
        invalid?: boolean;
        class?: HTMLAttributes['class'];
    }>(),
    {
        type: 'text',
        required: false,
        disabled: false,
        invalid: false,
    },
);
</script>

<template>
    <input
        :id="props.id"
        v-model="modelValue"
        :type="props.type"
        :placeholder="props.placeholder"
        :autocomplete="props.autocomplete"
        :required="props.required"
        :disabled="props.disabled"
        :aria-invalid="props.invalid || undefined"
        :class="
            cn(
                'w-full rounded-lg border px-3.5 py-2.5 text-base sm:text-sm transition-colors',
                'bg-white dark:bg-[#1E293B] text-slate-900 dark:text-slate-100',
                'placeholder:text-slate-400 dark:placeholder:text-slate-500',
                'focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[#881337] dark:focus-visible:outline-[#FBBF24]',
                props.invalid
                    ? 'border-rose-600 bg-rose-50/70 dark:bg-rose-950/30 dark:border-rose-500'
                    : 'border-slate-300 dark:border-slate-700 focus:border-[#881337]',
                props.disabled && 'opacity-60 cursor-not-allowed',
                props.class,
            )
        "
    >
</template>
