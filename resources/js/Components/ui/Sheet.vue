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
        title?: string;
        side?: 'left' | 'right';
        class?: HTMLAttributes['class'];
    }>(),
    {
        side: 'left',
    },
);
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-[1px] lg:hidden" />
            <DialogContent
                :class="
                    cn(
                        'fixed inset-y-0 z-50 w-72 bg-white dark:bg-[#111827] border-slate-200 dark:border-[#1F2937] shadow-2xl flex flex-col focus:outline-none lg:hidden',
                        props.side === 'left' ? 'left-0 border-r' : 'right-0 border-l',
                        props.class,
                    )
                "
            >
                <DialogTitle class="sr-only">
                    {{ props.title ?? 'Menu Navigasi SEKATA' }}
                </DialogTitle>
                <DialogDescription class="sr-only">
                    Navigasi 8 tab ruang kerja SEKATA Bawaslu Kabupaten Bojonegoro.
                </DialogDescription>
                <slot />
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
