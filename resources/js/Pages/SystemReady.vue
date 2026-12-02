<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    appName?: string;
}>();
</script>

<template>
    <Head title="Pondasi Sistem" />
    <div class="min-h-screen bg-[#F6F7F9] text-slate-900">
        <div class="bawaslu-top-stripe"></div>
        <main class="mx-auto max-w-2xl px-6 py-16">
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex items-center gap-3">
                    <img
                        src="/images/logo-bawaslu.png"
                        alt="Logo Bawaslu Kabupaten Bojonegoro"
                        class="h-10 w-10 object-contain"
                    >
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-[#881337] uppercase">
                            Bawaslu Kabupaten Bojonegoro
                        </p>
                        <h1 class="text-lg font-bold tracking-tight text-slate-900">
                            {{ appName || 'SEKATA' }} — Pondasi Stack Aktif
                        </h1>
                    </div>
                </div>
                <p class="mt-4 text-sm text-slate-600">
                    Inertia.js (CSR), Vue 3, TypeScript, Tailwind CSS, dan font lokal IBM Plex Sans /
                    <span class="font-mono tabular-nums">IBM Plex Mono</span> siap digunakan tanpa CDN eksternal.
                </p>
            </div>
        </main>
    </div>
</template>
