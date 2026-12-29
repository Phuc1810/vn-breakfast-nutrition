/**
 * Wrapper fetch() chuẩn hóa cho mọi API nội bộ (PROJECT_SPEC §9.1 & §10).
 * Tự gắn X-CSRF-Token và giữ nguyên dữ liệu form khi gặp 401/409/419.
 */
window.ApiClient = (() => {
    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    async function request(url, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = Object.assign(
            { Accept: 'application/json' },
            options.headers || {}
        );

        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
            headers['X-CSRF-Token'] = getCsrfToken();
            if (options.body && !(options.body instanceof FormData) && !headers['Content-Type']) {
                headers['Content-Type'] = 'application/json';
            }
        }

        const response = await fetch(url, Object.assign({}, options, {
            method,
            headers,
            credentials: 'same-origin',
        }));

        const etag = response.headers ? response.headers.get('ETag') : null;

        if (response.status === 304) {
            return { ok: true, status: 304, notModified: true, etag, body: null };
        }

        let body = null;
        try {
            body = await response.json();
        } catch (_) {
            body = { success: false, data: null, message: 'Phản hồi máy chủ không hợp lệ.', errors: { code: 'INVALID_JSON' } };
        }

        return { ok: response.ok, status: response.status, notModified: false, etag, body };
    }

    return {
        get: (url, headers = {}) => request(url, { method: 'GET', headers }),
        post: (url, payload) => request(url, { method: 'POST', body: JSON.stringify(payload) }),
        put: (url, payload) => request(url, { method: 'PUT', body: JSON.stringify(payload) }),
        patch: (url, payload) => request(url, { method: 'PATCH', body: JSON.stringify(payload) }),
        del: (url, payload = null) => request(url, { method: 'DELETE', body: payload ? JSON.stringify(payload) : undefined }),
    };
})();
