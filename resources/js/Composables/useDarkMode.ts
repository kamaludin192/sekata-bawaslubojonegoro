import { ref } from 'vue';

const DARK_MODE_STORAGE_KEY = 'sekata_dark_mode';

const isDark = ref<boolean>(false);
let initialized = false;

function applyThemeClass(dark: boolean): void {
    if (typeof document === 'undefined') {
        return;
    }
    document.documentElement.classList.toggle('dark', dark);
    if (document.body) {
        document.body.classList.toggle('dark-mode', dark);
    }
}

export function initializeDarkMode(): void {
    if (initialized || typeof window === 'undefined') {
        return;
    }
    initialized = true;

    try {
        const saved = window.localStorage.getItem(DARK_MODE_STORAGE_KEY);
        isDark.value = saved === '1' || saved === 'true';
    } catch {
        isDark.value = false;
    }

    applyThemeClass(isDark.value);
}

export function useDarkMode() {
    initializeDarkMode();

    function setDarkMode(dark: boolean): void {
        isDark.value = dark;
        applyThemeClass(dark);

        if (typeof window !== 'undefined') {
            try {
                window.localStorage.setItem(DARK_MODE_STORAGE_KEY, dark ? '1' : '0');
            } catch {
                // Ignore browser privacy restrictions.
            }
        }
    }

    function toggleDarkMode(): void {
        setDarkMode(!isDark.value);
    }

    return {
        isDark,
        setDarkMode,
        toggleDarkMode,
    };
}
