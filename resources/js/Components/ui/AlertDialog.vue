<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import {
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogOverlay,
    AlertDialogPortal,
    AlertDialogRoot,
    AlertDialogTitle,
} from 'reka-ui';
import { cn } from '@/lib/utils';

const open = defineModel<boolean>('open', { default: false });

const props = defineProps<{
    title: string;
    description?: string;
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <AlertDialogRoot v-model:open="open">
        <AlertDialogPortal>
            <AlertDialogOverlay class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-[1px] transition-opacity" />
            <AlertDialogContent
                :class="
                    cn(
                        'fixed left-1/2 top-1/2 z-50 w-[calc(100%-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2',
                        'rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111827] p-6 shadow-xl',
                        'text-slate-900 dark:text-slate-100 focus:outline-none',
                        props.class,
                    )
                "
            >
                <AlertDialogTitle class="text-base font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ props.title }}
                </AlertDialogTitle>
                <AlertDialogDescription
                    v-if="props.description"
                    class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300"
                >
                    {{ props.description }}
                </AlertDialogDescription>
                <div class="mt-4">
                    <slot />
                </div>
            </AlertDialogContent>
        </AlertDialogPortal>
    </AlertDialogRoot>
</template>
