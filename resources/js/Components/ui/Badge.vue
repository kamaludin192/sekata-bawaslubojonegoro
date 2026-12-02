<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const badgeVariants = cva(
    'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap transition-colors',
    {
        variants: {
            variant: {
                default: 'bg-slate-100 border-slate-300 text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200',
                maroon: 'bg-[#881337] border-[#700F2D] text-white dark:bg-[#881337] dark:border-rose-700',
                rose: 'bg-rose-50 border-rose-200 text-[#9F1239] dark:bg-[rgba(136,19,55,0.24)] dark:border-[rgba(251,113,133,0.35)] dark:text-[#FDA4AF]',
                danger: 'bg-[#FFF1F2] border-rose-300 text-[#BE123C] dark:bg-[rgba(136,19,55,0.24)] dark:border-[rgba(251,113,133,0.35)] dark:text-[#FDA4AF]',
                warning: 'bg-amber-50 border-amber-300 text-[#B45309] dark:bg-[rgba(180,83,9,0.20)] dark:border-[rgba(251,191,36,0.35)] dark:text-[#FDE68A]',
                success: 'bg-emerald-50 border-emerald-200 text-[#047857] dark:bg-[rgba(4,120,87,0.22)] dark:border-[rgba(52,211,153,0.35)] dark:text-[#6EE7B7]',
                info: 'bg-sky-50 border-sky-200 text-sky-800 dark:bg-[rgba(3,105,161,0.22)] dark:border-[rgba(56,189,248,0.35)] dark:text-[#7DD3FC]',
                indigo: 'bg-indigo-50 border-indigo-200 text-indigo-700 dark:bg-[rgba(67,56,202,0.22)] dark:border-[rgba(129,140,248,0.35)] dark:text-[#A5B4FC]',
                slateDark: 'bg-[#0F172A] border-slate-800 text-white dark:bg-slate-800 dark:border-slate-600 dark:text-slate-100',
            },
        },
        defaultVariants: {
            variant: 'default',
        },
    },
);

type BadgeVariants = VariantProps<typeof badgeVariants>;

const props = withDefaults(
    defineProps<{
        variant?: BadgeVariants['variant'];
        class?: HTMLAttributes['class'];
    }>(),
    {
        variant: 'default',
    },
);
</script>

<template>
    <span :class="cn(badgeVariants({ variant: props.variant }), props.class)">
        <slot />
    </span>
</template>
