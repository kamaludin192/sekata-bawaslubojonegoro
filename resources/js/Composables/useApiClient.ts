export type ValidationErrors = Record<string, string[]>;

export type ApiErrorCode =
    | 'UNAUTHENTICATED'
    | 'PASSWORD_CHANGE_REQUIRED'
    | 'TWO_FACTOR_REQUIRED'
    | 'POLICY_DENIED'
    | 'CSRF_MISMATCH'
    | 'VALIDATION_ERROR'
    | 'RATE_LIMITED'
    | 'SERVER_ERROR';

export interface ApiEnvelope<T> {
    message?: string;
    data: T;
    meta?: Record<string, unknown>;
}

export interface ApiClientErrorOptions {
    status: number;
    code: ApiErrorCode;
    message: string;
    errors?: ValidationErrors;
    retryAfter?: number;
}

export class ApiClientError extends Error {
    public readonly status: number;
    public readonly code: ApiErrorCode;
    public readonly errors: ValidationErrors;
    public readonly retryAfter?: number;

    constructor(options: ApiClientErrorOptions) {
        super(options.message);
        this.name = 'ApiClientError';
        this.status = options.status;
        this.code = options.code;
        this.errors = options.errors ?? {};
        this.retryAfter = options.retryAfter;
    }
}

export interface ApiClientHooks {
    onUnauthenticated?: () => void;
    onPasswordChangeRequired?: () => void;
    onTwoFactorRequired?: () => void;
    onCsrfMismatch?: () => void;
}

function readXsrfToken(): string | null {
    if (typeof document === 'undefined') {
        return null;
    }

    const cookies = document.cookie ? document.cookie.split(';') : [];
    for (const rawCookie of cookies) {
        const trimmed = rawCookie.trim();
        if (trimmed.startsWith('XSRF-TOKEN=')) {
            return decodeURIComponent(trimmed.slice('XSRF-TOKEN='.length));
        }
    }

    const metaToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;
    return metaToken || null;
}

function defaultRedirect(path: string): void {
    if (typeof window !== 'undefined' && window.location.pathname !== path) {
        window.location.assign(path);
    }
}

function normalizeHttpError(
    status: number,
    payload: Record<string, unknown>,
    retryAfterHeader: string | null,
): ApiClientError {
    const rawMessage = typeof payload.message === 'string' && payload.message.length > 0
        ? payload.message
        : 'Terjadi kesalahan saat berkomunikasi dengan server.';
    const rawCode = typeof payload.code === 'string' ? payload.code : '';
    const errors = (payload.errors && typeof payload.errors === 'object'
        ? payload.errors
        : {}) as ValidationErrors;

    if (status === 401) {
        return new ApiClientError({ status, code: 'UNAUTHENTICATED', message: rawMessage });
    }

    if (status === 403) {
        if (rawCode === 'PASSWORD_CHANGE_REQUIRED') {
            return new ApiClientError({ status, code: 'PASSWORD_CHANGE_REQUIRED', message: rawMessage });
        }
        if (rawCode === 'TWO_FACTOR_REQUIRED') {
            return new ApiClientError({ status, code: 'TWO_FACTOR_REQUIRED', message: rawMessage });
        }
        return new ApiClientError({ status, code: 'POLICY_DENIED', message: rawMessage });
    }

    if (status === 419) {
        return new ApiClientError({ status, code: 'CSRF_MISMATCH', message: rawMessage });
    }

    if (status === 422) {
        return new ApiClientError({ status, code: 'VALIDATION_ERROR', message: rawMessage, errors });
    }

    if (status === 429) {
        const headerSeconds = retryAfterHeader ? Number.parseInt(retryAfterHeader, 10) : Number.NaN;
        const bodySeconds = typeof payload.retry_after === 'number' ? payload.retry_after : Number.NaN;
        const retryAfter = Number.isFinite(bodySeconds)
            ? bodySeconds
            : (Number.isFinite(headerSeconds) ? headerSeconds : undefined);

        return new ApiClientError({ status, code: 'RATE_LIMITED', message: rawMessage, retryAfter });
    }

    return new ApiClientError({ status, code: 'SERVER_ERROR', message: rawMessage });
}

export function useApiClient(hooks: ApiClientHooks = {}) {
    async function request<T>(path: string, init: RequestInit = {}): Promise<ApiEnvelope<T>> {
        const method = (init.method ?? 'GET').toUpperCase();
        const isFormData = typeof FormData !== 'undefined' && init.body instanceof FormData;

        const headers = new Headers(init.headers);
        headers.set('Accept', 'application/json');
        headers.set('X-Requested-With', 'XMLHttpRequest');

        if (!isFormData && init.body !== undefined && !headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }

        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
            const xsrfToken = readXsrfToken();
            if (xsrfToken && !headers.has('X-XSRF-TOKEN')) {
                headers.set('X-XSRF-TOKEN', xsrfToken);
            }
        }

        const response = await fetch(path, {
            ...init,
            method,
            headers,
            credentials: 'same-origin',
        });

        let payload: Record<string, unknown> = {};
        const contentType = response.headers.get('Content-Type') ?? '';
        if (contentType.includes('application/json')) {
            try {
                payload = (await response.json()) as Record<string, unknown>;
            } catch {
                payload = {};
            }
        }

        if (!response.ok) {
            const error = normalizeHttpError(
                response.status,
                payload,
                response.headers.get('Retry-After'),
            );

            if (error.code === 'UNAUTHENTICATED') {
                (hooks.onUnauthenticated ?? (() => defaultRedirect('/login')))();
            } else if (error.code === 'PASSWORD_CHANGE_REQUIRED') {
                (hooks.onPasswordChangeRequired ?? (() => defaultRedirect('/password/change')))();
            } else if (error.code === 'TWO_FACTOR_REQUIRED') {
                (hooks.onTwoFactorRequired ?? (() => defaultRedirect('/2fa/challenge')))();
            } else if (error.code === 'CSRF_MISMATCH' && hooks.onCsrfMismatch) {
                hooks.onCsrfMismatch();
            }

            throw error;
        }

        return payload as unknown as ApiEnvelope<T>;
    }

    return {
        request,
        get: <T>(path: string, init: RequestInit = {}) =>
            request<T>(path, { ...init, method: 'GET' }),
        post: <T>(path: string, body?: unknown, init: RequestInit = {}) =>
            request<T>(path, {
                ...init,
                method: 'POST',
                body: body === undefined ? undefined : JSON.stringify(body),
            }),
        put: <T>(path: string, body?: unknown, init: RequestInit = {}) =>
            request<T>(path, {
                ...init,
                method: 'PUT',
                body: body === undefined ? undefined : JSON.stringify(body),
            }),
        patch: <T>(path: string, body?: unknown, init: RequestInit = {}) =>
            request<T>(path, {
                ...init,
                method: 'PATCH',
                body: body === undefined ? undefined : JSON.stringify(body),
            }),
        del: <T>(path: string, init: RequestInit = {}) =>
            request<T>(path, { ...init, method: 'DELETE' }),
        postForm: <T>(path: string, formData: FormData, init: RequestInit = {}) =>
            request<T>(path, { ...init, method: 'POST', body: formData }),
    };
}
