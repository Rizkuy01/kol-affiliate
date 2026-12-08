/** Error validasi Laravel (422) dari permintaan JSON. */
export class ValidationError extends Error {
    constructor(public readonly errors: Record<string, string>) {
        super('Validasi gagal');
    }
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

/**
 * Permintaan JSON kecil di luar alur Inertia (mis. pencarian dan tambah cepat).
 * Token CSRF diambil dari cookie XSRF-TOKEN bawaan Laravel.
 */
export async function requestJson<T>(url: string, options: { method?: 'GET' | 'POST'; body?: unknown; signal?: AbortSignal } = {}): Promise<T> {
    const response = await fetch(url, {
        method: options.method ?? 'GET',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: options.body === undefined ? undefined : JSON.stringify(options.body),
        credentials: 'same-origin',
        signal: options.signal,
    });

    if (response.status === 422) {
        const data = (await response.json()) as { errors?: Record<string, string[]> };
        throw new ValidationError(Object.fromEntries(Object.entries(data.errors ?? {}).map(([key, messages]) => [key, messages[0]])));
    }

    if (!response.ok) {
        throw new Error(`Permintaan gagal (${response.status}).`);
    }

    return (await response.json()) as T;
}
