/**
 * Thin client for the Laravel JSON API.
 *
 * Errors are normalised into two shapes so components never have to inspect a
 * Response: ApiError for transport/HTTP failures and ValidationError for 422s
 * that carry a field -> messages map.
 */

export class ApiError extends Error {
    constructor(message, status = 0) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
    }
}

export class ValidationError extends Error {
    constructor(message, errors = {}, status = 422) {
        super(message);
        this.name = 'ValidationError';
        this.errors = errors;
        this.status = status;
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
        const headers = { Accept: 'application/json', ...(options.headers ?? {}) };

        if (options.body) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        let response;

        try {
            response = await fetch(`${baseUrl}${path}`, { ...options, headers });
        } catch (error) {
            if (error.name === 'AbortError') {
                throw error;
            }

            throw new ApiError('The network request failed.', 0);
        }

        const isJson = (response.headers.get('content-type') ?? '').includes('application/json');
        const payload = isJson ? await response.json().catch(() => null) : null;

        if (!response.ok) {
            if (response.status === 422) {
                throw new ValidationError(
                    payload?.message ?? 'The given data was invalid.',
                    payload?.errors ?? {},
                );
            }

            throw new ApiError(payload?.message ?? `Request failed with status ${response.status}.`, response.status);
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

        register(payload) {
            return request('/registrations', {
                method: 'POST',
                body: JSON.stringify(payload),
            });
        },
    };
}
