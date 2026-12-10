import axios from 'axios';

const TOKEN_KEY = 'pos_token';
const TENANT_URL_KEY = 'pos_tenant_url';
const TENANT_NAME_KEY = 'pos_tenant_name';
const LOCAL_DEV_HOSTS = ['localhost', '127.0.0.1', '10.0.2.2'];
const SUBDOMAIN_REGEX = /^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/i;

export function hasSavedTenantUrl() {
    return Boolean(localStorage.getItem(TENANT_URL_KEY));
}

export function getSaasBaseDomain() {
    if (typeof document !== 'undefined') {
        const metaDomain = document.querySelector('meta[name="base-domain"]')?.getAttribute('content') || '';
        const cleaned = metaDomain.trim().replace(/^\.+/, '');
        if (cleaned) {
            return cleaned;
        }
    }

    if (typeof window !== 'undefined') {
        const host = window.location.hostname;
        if (host && !LOCAL_DEV_HOSTS.includes(host)) {
            const parts = host.split('.').filter(Boolean);
            if (parts.length >= 3) {
                return parts.slice(1).join('.');
            }
        }
    }

    return 'yoursaas.co.ke';
}

export function normalizeTenantOrigin({
    mode = 'custom',
    subdomain = '',
    customDomain = '',
    baseDomain = getSaasBaseDomain(),
}) {
    if (mode === 'subdomain') {
        const cleaned = String(subdomain).trim().toLowerCase();
        if (!SUBDOMAIN_REGEX.test(cleaned)) {
            throw new Error('Enter a valid subdomain using letters, numbers, and hyphens only.');
        }

        const cleanBase = String(baseDomain).trim().replace(/^\.+|\.+$/g, '');
        if (!cleanBase) {
            throw new Error('Base domain is not configured.');
        }

        const url = new URL(`https://${cleaned}.${cleanBase}`);
        return url.origin;
    }

    const raw = String(customDomain).trim();
    if (!raw) {
        throw new Error('Please enter your store URL.');
    }

    const hasExplicitScheme = /^[a-z][a-z0-9+.-]*:/i.test(raw);
    let candidate = raw;
    if (!hasExplicitScheme) {
        const hostOnly = raw.split('/')[0].split(':')[0].toLowerCase();
        const defaultProtocol = LOCAL_DEV_HOSTS.includes(hostOnly) ? 'http://' : 'https://';
        candidate = `${defaultProtocol}${raw}`;
    }

    let url;
    try {
        url = new URL(candidate);
    } catch {
        throw new Error('Enter a valid store URL (e.g. https://pos.yourstore.co.ke).');
    }

    if (url.username || url.password) {
        throw new Error('Store URL must not contain embedded credentials.');
    }

    const isAllowedLocalHttp = url.protocol === 'http:' && LOCAL_DEV_HOSTS.includes(url.hostname);
    if (url.protocol !== 'https:' && !isAllowedLocalHttp) {
        throw new Error('Only HTTPS URLs are allowed (HTTP is permitted only for localhost).');
    }

    if (!url.hostname) {
        throw new Error('Store URL must include a valid hostname.');
    }

    return url.origin;
}

export async function testTenantConnection(origin) {
    const validatedOrigin = normalizeTenantOrigin({ mode: 'custom', customDomain: origin });
    const startedAt = typeof performance !== 'undefined' ? performance.now() : Date.now();

    const response = await axios.get(`${validatedOrigin}/api/v1/ping`, {
        timeout: 6000,
        headers: {
            Accept: 'application/json',
        },
    });

    if (response.status !== 200 || response.data?.ok !== true || typeof response.data?.app !== 'string') {
        throw new Error('The server did not respond as a valid POS tenant.');
    }

    const endedAt = typeof performance !== 'undefined' ? performance.now() : Date.now();

    return {
        origin: validatedOrigin,
        appName: response.data.app,
        latencyMs: Math.max(1, Math.round(endedAt - startedAt)),
    };
}

export function setTenantConfig(origin, appName = '') {
    const validatedOrigin = normalizeTenantOrigin({ mode: 'custom', customDomain: origin });
    const previous = localStorage.getItem(TENANT_URL_KEY) || window.location.origin;
    const changed = previous.replace(/\/+$/, '') !== validatedOrigin;

    localStorage.setItem(TENANT_URL_KEY, validatedOrigin);
    if (appName) {
        localStorage.setItem(TENANT_NAME_KEY, appName);
    }

    if (changed) {
        localStorage.removeItem(TOKEN_KEY);
        localStorage.removeItem('pos_user');
        localStorage.removeItem('pos_remembered_accounts');
    }

    return {
        origin: validatedOrigin,
        changed,
    };
}

export function clearTenantConfig() {
    localStorage.removeItem(TENANT_URL_KEY);
    localStorage.removeItem(TENANT_NAME_KEY);
}

export function getTenantBaseUrl() {
    const saved = localStorage.getItem(TENANT_URL_KEY);
    if (saved) {
        return saved.replace(/\/+$/, '');
    }
    return window.location.origin;
}

export function getTenantName() {
    const saved = localStorage.getItem(TENANT_NAME_KEY);
    if (saved) {
        return saved;
    }
    if (typeof document !== 'undefined') {
        const metaName = document.querySelector('meta[name="app-name"]')?.getAttribute('content');
        if (metaName) {
            return metaName;
        }
    }
    return 'POS Terminal';
}

export function isNativePlatform() {
    return typeof window !== 'undefined' && (
        window.location.protocol === 'capacitor:' ||
        Boolean(window.Capacitor?.isNativePlatform?.())
    );
}

const api = axios.create({
    baseURL: getTenantBaseUrl(),
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

api.interceptors.request.use((config) => {
    config.baseURL = getTenantBaseUrl();
    const token = localStorage.getItem(TOKEN_KEY);
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        const status = error.response?.status;
        const url = error.config?.url || '';
        const isAuthAttempt = url.includes('/auth/login') || url.includes('/auth/pin-login');
        const pathname = window.location.pathname;

        if (status === 401 && !isAuthAttempt) {
            localStorage.removeItem(TOKEN_KEY);
            if (pathname !== '/login' && pathname !== '/setup') {
                window.location.assign('/login');
            }
        }

        return Promise.reject(error);
    }
);

const SAFE_CLIENT_STATUSES = [400, 401, 403, 404, 409, 422, 429];
const SENSITIVE_PATTERN = /SQLSTATE|SELECT\s|INSERT\s|UPDATE\s|DELETE\s|Stack trace|vendor\/laravel/i;

export function getSafeErrorMessage(err, fallback = 'Something went wrong. Please try again.') {
    if (err?.code === 'ECONNABORTED') {
        return 'Request timed out. Please try again.';
    }

    if (err?.isAxiosError && !err?.response) {
        return 'Could not reach the server. Please check your connection.';
    }

    if (err?.response) {
        const status = err.response.status;
        if (status >= 500) {
            return 'A server error occurred. Please try again shortly.';
        }

        if (SAFE_CLIENT_STATUSES.includes(status)) {
            const msg = err.response.data?.message;
            if (typeof msg === 'string' && msg.trim() && !SENSITIVE_PATTERN.test(msg)) {
                return msg.trim();
            }
        }

        return fallback;
    }

    if (err instanceof Error && err.message && !SENSITIVE_PATTERN.test(err.message)) {
        return err.message;
    }

    return fallback;
}

export default api;
export { TOKEN_KEY, TENANT_URL_KEY, TENANT_NAME_KEY };
