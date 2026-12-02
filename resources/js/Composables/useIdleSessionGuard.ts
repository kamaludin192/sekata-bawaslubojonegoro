import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

export interface IdleSessionGuardOptions {
    lifetimeMinutes?: number;
    warningLeadSeconds?: number;
    onExtend?: () => Promise<void> | void;
    onExpire?: () => void;
}

export function useIdleSessionGuard(options: IdleSessionGuardOptions = {}) {
    const totalSeconds = Math.max(60, (options.lifetimeMinutes ?? 60) * 60);
    const warningLead = Math.min(totalSeconds - 10, options.warningLeadSeconds ?? 300);

    const lastActivityAt = ref<number>(Date.now());
    const remainingSeconds = ref<number>(totalSeconds);
    const showWarning = computed<boolean>(
        () => remainingSeconds.value <= warningLead && remainingSeconds.value > 0,
    );
    const isExpired = computed<boolean>(() => remainingSeconds.value <= 0);

    let intervalId: ReturnType<typeof setInterval> | null = null;
    let expiredFired = false;

    function markActivity(): void {
        if (expiredFired) {
            return;
        }
        lastActivityAt.value = Date.now();
        remainingSeconds.value = totalSeconds;
    }

    async function extendSession(): Promise<void> {
        markActivity();
        if (options.onExtend) {
            await options.onExtend();
        }
    }

    function tick(): void {
        const elapsed = Math.floor((Date.now() - lastActivityAt.value) / 1000);
        remainingSeconds.value = Math.max(0, totalSeconds - elapsed);

        if (remainingSeconds.value === 0 && !expiredFired) {
            expiredFired = true;
            if (options.onExpire) {
                options.onExpire();
            }
        }
    }

    const activityEvents = ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'] as const;

    onMounted(() => {
        if (typeof window === 'undefined') {
            return;
        }
        activityEvents.forEach((evt) => window.addEventListener(evt, markActivity, { passive: true }));
        intervalId = setInterval(tick, 1000);
    });

    onBeforeUnmount(() => {
        if (typeof window !== 'undefined') {
            activityEvents.forEach((evt) => window.removeEventListener(evt, markActivity));
        }
        if (intervalId !== null) {
            clearInterval(intervalId);
            intervalId = null;
        }
    });

    return {
        remainingSeconds,
        showWarning,
        isExpired,
        markActivity,
        extendSession,
    };
}
