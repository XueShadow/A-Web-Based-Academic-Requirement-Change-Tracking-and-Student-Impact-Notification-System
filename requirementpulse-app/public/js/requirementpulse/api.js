const TOKEN_KEY = 'requirementpulse.token';

export class ApiError extends Error {
    constructor(message, status, payload) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.payload = payload;
    }
}

export function getToken() {
    return sessionStorage.getItem(TOKEN_KEY);
}

export function setToken(token) {
    sessionStorage.setItem(TOKEN_KEY, token);
}

export function clearToken() {
    sessionStorage.removeItem(TOKEN_KEY);
}

export async function api(path, options = {}) {
    const headers = { Accept: 'application/json' };
    const token = getToken();

    if (options.auth !== false && token) {
        headers.Authorization = `Bearer ${token}`;
    }
    if (options.body !== undefined) {
        headers['Content-Type'] = 'application/json';
    }

    let response;
    try {
        response = await fetch(`/api${path}`, {
            method: options.method || 'GET',
            headers,
            body: options.body === undefined ? undefined : JSON.stringify(options.body),
            credentials: 'same-origin',
        });
    } catch (error) {
        throw new ApiError('Could not reach the server. Check your connection and try again.', 0, error);
    }

    const text = response.status === 204 ? '' : await response.text();
    let payload = null;
    if (text) {
        try {
            payload = JSON.parse(text);
        } catch {
            payload = { message: text };
        }
    }

    if (!response.ok) {
        if (response.status === 401 && token) {
            clearToken();
            window.dispatchEvent(new CustomEvent('requirementpulse:auth-expired'));
        }

        const validation = payload?.errors
            ? Object.values(payload.errors).flat().join(' ')
            : '';
        throw new ApiError(validation || payload?.message || `Request failed (${response.status}).`, response.status, payload);
    }

    return payload;
}

export function apiUrl(path) {
    return `/api${path}`;
}
