<script setup lang="ts">
import { Layers } from 'lucide-vue-next';
import Badge from '@/Components/ui/Badge.vue';
import Card from '@/Components/ui/Card.vue';

const props = defineProps<{
    title: string;
    phaseLabel: string;
    description: string;
    highlights?: string[];
}>();
</script>

<template>
    <Card class="p-6 lg:p-8">
        <div class="empty-state-box">
            <div class="mx-auto w-11 h-11 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-700/40 flex items-center justify-center text-[#881337] dark:text-[#FDA4AF]">
                <Layers class="w-5 h-5" />
            </div>

            <div class="mt-3 flex justify-center">
                <Badge variant="warning">{{ props.phaseLabel }}</Badge>
            </div>

            <h2 class="mt-3 text-base font-bold text-slate-900 dark:text-white">
                {{ props.title }}
            </h2>

            <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl mx-auto">
                {{ props.description }}
            </p>

            <ul
                v-if="props.highlights && props.highlights.length > 0"
                class="mt-4 inline-flex flex-col items-start gap-1.5 text-left text-xs text-slate-600 dark:text-slate-300 bg-white dark:bg-[#111827] border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3"
            >
                <li v-for="item in props.highlights" :key="item" class="flex items-center gap-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#881337] dark:bg-[#FBBF24] shrink-0"></span>
                    <span>{{ item }}</span>
                </li>
            </ul>
        </div>
    </Card>
</template>
