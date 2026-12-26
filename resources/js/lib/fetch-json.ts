import { localeRequestHeaders } from '@/lib/locale';

export class HttpError extends Error {
    status: number;

    constructor(status: number, message?: string) {
        super(message ?? `HTTP ${status}`);
        this.name = 'HttpError';
        this.status = status;
    }
}

/**
 * Fetch JSON and fail closed on non-2xx or invalid JSON.
 * Network/HTTP failures reject so callers can keep the page shell and show empty/error UI.
 */
export async function fetchJson<T>(
    input: RequestInfo | URL,
    init?: RequestInit,
): Promise<T> {
    const headers = new Headers(init?.headers);

    if (!headers.has('Accept')) {
        headers.set('Accept', 'application/json');
    }

    const localeHeaders = localeRequestHeaders();

    if (localeHeaders['X-Locale'] && !headers.has('X-Locale')) {
        headers.set('X-Locale', localeHeaders['X-Locale']);
    }

    const response = await fetch(input, {
        ...init,
        headers,
    });

    if (!response.ok) {
        throw new HttpError(response.status);
    }

    return (await response.json()) as T;
}
