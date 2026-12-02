<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import {
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
} from 'reka-ui';
import { cn } from '@/lib/utils';

const open = defineModel<boolean>('open', { default: false });

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        closeOnEsc?: boolean;
        class?: HTMLAttributes['class'];
    }>(),
    {
        closeOnEsc: true,
    },
);

function handleEscape(event: KeyboardEvent): void {
    if (!props.closeOnEsc) {
        event.preventDefault();
    }
}

function handleInteractOutside(event: Event): void {
    if (!props.closeOnEsc) {
        event.preventDefault();
    }
}
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay
                class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-[1px] transition-opacity"
            />
            <DialogContent
                :class="
                    cn(
                        'fixed left-1/2 top-1/2 z-50 w-[calc(100%-2rem)] max-w-lg -translate-x-1/2 -translate-y-1/2',
                        'rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#111827] p-6 shadow-xl',
                        'text-slate-900 dark:text-slate-100 focus:outline-none',
                        props.class,
                    )
                "
                @escape-key-down="handleEscape"
                @interact-outside="handleInteractOutside"
            >
                <DialogTitle class="text-base font-bold tracking-tight text-slate-900 dark:text-white">
                    {{ props.title }}
                </DialogTitle>
                <DialogDescription
                    v-if="props.description"
                    class="mt-1 text-xs text-slate-600 dark:text-slate-300"
                >
                    {{ props.description }}
                </DialogDescription>
                <div class="mt-4">
                    <slot />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
