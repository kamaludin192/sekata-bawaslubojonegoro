const LEGACY_KEYS = new Set([
    'sekata_pro_role',
    'sekata_pro_email',
    'sekata_pro_divisi',
    'sekata_csrf',
    'sekata_auth_mode',
]);

const LEGACY_PREFIXES = ['sekata_v5_', 'sekata_pro_'];

export function purgeLegacyClientStorage(): void {
    if (typeof window === 'undefined' || typeof window.localStorage === 'undefined') {
        return;
    }

    try {
        const keysToRemove: string[] = [];
        for (let i = 0; i < window.localStorage.length; i += 1) {
            const key = window.localStorage.key(i);
            if (!key || key === 'sekata_dark_mode') {
                continue;
            }
            if (LEGACY_KEYS.has(key) || LEGACY_PREFIXES.some((prefix) => key.startsWith(prefix))) {
                keysToRemove.push(key);
            }
        }
        keysToRemove.forEach((key) => window.localStorage.removeItem(key));
    } catch {
        // Ignore browser privacy restrictions on storage access.
    }
}
