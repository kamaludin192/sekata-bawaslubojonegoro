<script setup lang="ts">
import { Minimize2 } from 'lucide-vue-next';

const props = defineProps<{
    active: boolean;
    tahunLabel: string;
}>();

const emit = defineEmits<{
    exit: [];
}>();
</script>

<template>
    <div
        id="presentationExitBar"
        :class="[
            props.active ? 'flex' : 'hidden',
            'bg-[#0F172A] text-white px-4 lg:px-6 py-2.5 items-center justify-between border-b border-amber-400/30 no-print',
        ]"
    >
        <div class="flex flex-wrap items-center gap-2.5 text-xs">
            <span class="px-2 py-0.5 rounded bg-[#881337] text-amber-300 font-bold uppercase tracking-wider">
                Mode Paparan Pleno
            </span>
            <span class="text-slate-200">
                Bawaslu Kabupaten Bojonegoro • Tahun Anggaran
                <strong class="font-mono tabular-nums text-white">{{ props.tahunLabel }}</strong>
            </span>
        </div>

        <button
            type="button"
            class="px-3 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold flex items-center gap-1.5 transition-colors cursor-pointer"
            @click="emit('exit')"
        >
            <Minimize2 class="w-3.5 h-3.5" />
            <span>Keluar Mode Paparan (Esc)</span>
        </button>
    </div>
</template>
