import { ApiClientError, type ValidationErrors } from '@/Composables/useApiClient';

export function extractValidationErrors(error: unknown): ValidationErrors {
    if (error instanceof ApiClientError && error.status === 422) {
        return error.errors;
    }
    return {};
}

export function extractErrorMessage(
    error: unknown,
    fallback = 'Terjadi kesalahan saat memproses permintaan.',
): string {
    if (error instanceof ApiClientError) {
        return error.message || fallback;
    }
    if (error instanceof Error && error.message.length > 0) {
        return error.message;
    }
    return fallback;
}

export function firstFieldError(errors: ValidationErrors, field: string): string | undefined {
    const messages = errors[field];
    if (!Array.isArray(messages) || messages.length === 0) {
        return undefined;
    }
    return messages[0];
}
