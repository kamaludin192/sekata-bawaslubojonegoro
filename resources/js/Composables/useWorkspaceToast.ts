import { ref } from 'vue';

export type ToastType = 'success' | 'error' | 'info' | 'warning';

export interface WorkspaceToast {
    id: number;
    type: ToastType;
    message: string;
}

const toasts = ref<WorkspaceToast[]>([]);
let nextToastId = 1;

export function useWorkspaceToast() {
    function dismissToast(id: number): void {
        toasts.value = toasts.value.filter((item) => item.id !== id);
    }

    function showToast(message: string, type: ToastType = 'info', durationMs = 4500): void {
        const id = nextToastId;
        nextToastId += 1;
        toasts.value = [...toasts.value, { id, type, message }];

        if (typeof window !== 'undefined' && durationMs > 0) {
            window.setTimeout(() => {
                dismissToast(id);
            }, durationMs);
        }
    }

    return {
        toasts,
        showToast,
        dismissToast,
    };
}
