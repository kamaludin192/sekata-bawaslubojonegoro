<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

const alertVariants = cva('rounded-xl border p-3.5 text-xs leading-relaxed flex items-start gap-2.5', {
    variants: {
        variant: {
            error: 'bg-rose-50 border-rose-300 text-rose-900 dark:bg-rose-950/40 dark:border-rose-500/40 dark:text-rose-200',
            warning:
                'bg-amber-50 border-amber-300 text-amber-900 dark:bg-amber-950/30 dark:border-amber-500/40 dark:text-amber-200',
            success:
                'bg-emerald-50 border-emerald-300 text-emerald-900 dark:bg-emerald-950/30 dark:border-emerald-500/40 dark:text-emerald-200',
            info: 'bg-sky-50 border-sky-300 text-sky-900 dark:bg-sky-950/30 dark:border-sky-500/40 dark:text-sky-200',
        },
    },
    defaultVariants: {
        variant: 'info',
    },
});

type AlertVariants = VariantProps<typeof alertVariants>;

const props = withDefaults(
    defineProps<{
        variant?: AlertVariants['variant'];
        role?: 'alert' | 'status';
        class?: HTMLAttributes['class'];
    }>(),
    {
        variant: 'info',
        role: 'status',
    },
);
</script>

<template>
    <div :role="props.role" :class="cn(alertVariants({ variant: props.variant }), props.class)">
        <slot />
    </div>
</template>
