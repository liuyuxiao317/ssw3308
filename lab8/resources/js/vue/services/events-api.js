/**
 * Thin client for the Laravel JSON API (v1).
 *
 * Errors are normalised so components never inspect a Response:
 *  - ValidationError: 422 with a field -> messages map (details)
 *  - ApiError: any other HTTP/transport failure, carrying status + code
 * The API uses one envelope: { error: { code, message, details?, correlation_id } }.
 */

export class ApiError extends Error {
    constructor(message, status = 0, code = 'network_error') {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.code = code;
    }
}

export class ValidationError extends Error {
    constructor(message, errors = {}, status = 422) {
        super(message);
        this.name = 'ValidationError';
        this.errors = errors;
        this.status = status;
        this.code = 'validation_failed';
    }
}

export function createEventsApi({ baseUrl, csrfToken }) {
    const toQuery = (params) => {
        const search = new URLSearchParams();

        Object.entries(params).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) {
                search.set(key, String(value));
            }
        });

        const query = search.toString();

        return query === '' ? '' : `?${query}`;
    };

    const request = async (path, options = {}) => {
        const method = (options.method ?? 'GET').toUpperCase();
        const headers = { Accept: 'application/json', ...(options.headers ?? {}) };

        // Session-authenticated SPA: every write carries the CSRF token.
        if (method !== 'GET') {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        if (options.body) {
            headers['Content-Type'] = 'application/json';
        }

        let response;

        try {
            response = await fetch(`${baseUrl}${path}`, { ...options, method, headers });
        } catch (error) {
            if (error.name === 'AbortError') {
                throw error;
            }

            throw new ApiError('The network request failed.', 0, 'network_error');
        }

        if (response.status === 204) {
            return null;
        }

        const isJson = (response.headers.get('content-type') ?? '').includes('application/json');
        const payload = isJson ? await response.json().catch(() => null) : null;
        const envelope = payload?.error ?? null;

        if (!response.ok) {
            const message = envelope?.message ?? payload?.message ?? `Request failed with status ${response.status}.`;

            if (response.status === 422) {
                throw new ValidationError(message, envelope?.details ?? payload?.errors ?? {}, 422);
            }

            throw new ApiError(message, response.status, envelope?.code ?? 'http_error');
        }

        return payload;
    };

    return {
        list(params = {}, { signal } = {}) {
            return request(`/events${toQuery(params)}`, { signal });
        },

        show(id, { signal } = {}) {
            return request(`/events/${id}`, { signal });
        },

        me() {
            return request('/me');
        },

        login(credentials) {
            return request('/login', { method: 'POST', body: JSON.stringify(credentials) });
        },

        logout() {
            return request('/logout', { method: 'POST' });
        },

        register(eventId, payload) {
            return request(`/events/${eventId}/registrations`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
        },

        myRegistrations({ signal } = {}) {
            return request('/registrations', { signal });
        },
    };
}
