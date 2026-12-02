<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-lg text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#881337] dark:focus-visible:outline-[#FBBF24] disabled:pointer-events-none disabled:opacity-60 cursor-pointer',
    {
        variants: {
            variant: {
                default: 'bg-[#881337] text-white border border-[#700F2D] hover:bg-[#700F2D] shadow-xs',
                outline:
                    'border border-slate-300 dark:border-slate-700 bg-white dark:bg-[#1E293B] text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800',
                ghost: 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800',
                destructive: 'bg-[#9F1239] text-white border border-[#881337] hover:bg-[#881337]',
            },
            size: {
                default: 'px-4 py-2.5 text-sm',
                sm: 'px-3 py-1.5 text-xs',
                lg: 'px-5 py-3 text-sm',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

type ButtonVariants = VariantProps<typeof buttonVariants>;

const props = withDefaults(
    defineProps<{
        type?: 'button' | 'submit' | 'reset';
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
        class?: HTMLAttributes['class'];
        disabled?: boolean;
    }>(),
    {
        type: 'button',
        variant: 'default',
        size: 'default',
        disabled: false,
    },
);
</script>

<template>
    <button
        :type="props.type"
        :disabled="props.disabled"
        :class="cn(buttonVariants({ variant: props.variant, size: props.size }), props.class)"
    >
        <slot />
    </button>
</template>
