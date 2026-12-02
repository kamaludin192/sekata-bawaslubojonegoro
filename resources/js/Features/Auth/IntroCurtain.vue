<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

const isVisible = ref(true);
const isLeaving = ref(false);
const isReduced = ref(false);

let leaveTimer: ReturnType<typeof setTimeout> | null = null;
let finishTimer: ReturnType<typeof setTimeout> | null = null;
let watchdogTimer: ReturnType<typeof setTimeout> | null = null;

function dismiss(instant = false): void {
    if (!isVisible.value || isLeaving.value) {
        return;
    }

    isLeaving.value = true;
    const delay = instant || isReduced.value ? 180 : 420;
    finishTimer = setTimeout(() => {
        isVisible.value = false;
    }, delay);
}

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape') {
        dismiss(true);
    }
}

onMounted(() => {
    if (typeof window === 'undefined') {
        isVisible.value = false;
        return;
    }

    isReduced.value = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
    window.addEventListener('keydown', handleKeydown);

    leaveTimer = setTimeout(() => dismiss(false), isReduced.value ? 160 : 820);
    watchdogTimer = setTimeout(() => {
        isVisible.value = false;
    }, 2400);
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleKeydown);
    }
    if (leaveTimer) clearTimeout(leaveTimer);
    if (finishTimer) clearTimeout(finishTimer);
    if (watchdogTimer) clearTimeout(watchdogTimer);
});
</script>

<template>
    <div
        v-if="isVisible"
        id="loginIntroCurtain"
        class="login-intro-curtain"
        :class="{ 'is-leaving': isLeaving }"
        role="dialog"
        aria-modal="true"
        aria-label="Pembukaan Ruang Kerja SEKATA"
        @click="dismiss(true)"
    >
        <div class="intro-curtain-content">
            <div class="intro-seal-wrap">
                <img src="/images/logo-bawaslu.png" alt="Logo Bawaslu Kabupaten Bojonegoro">
            </div>
            <div class="intro-horizon-line" aria-hidden="true"></div>
            <div class="intro-wordmark">
                <p class="intro-wordmark-title">SEKATA</p>
                <p class="intro-wordmark-sub">Bawaslu Kabupaten Bojonegoro</p>
            </div>
        </div>
        <button
            type="button"
            class="intro-skip-btn"
            @click.stop="dismiss(true)"
        >
            Lewati (Esc)
        </button>
    </div>
</template>
