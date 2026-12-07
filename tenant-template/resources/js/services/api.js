import axios from 'axios';

const TOKEN_KEY = 'pos_token';
const TENANT_URL_KEY = 'pos_tenant_url';
const TENANT_NAME_KEY = 'pos_tenant_name';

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

        if (status === 401 && !isAuthAttempt) {
            localStorage.removeItem(TOKEN_KEY);
            if (window.location.pathname !== '/login') {
                window.location.assign('/login');
            }
        }

        return Promise.reject(error);
    }
);

export default api;
export { TOKEN_KEY, TENANT_URL_KEY, TENANT_NAME_KEY };
