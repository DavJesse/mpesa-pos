import { ref, computed } from 'vue';
import api, { TOKEN_KEY } from '../services/api';

const USER_KEY = 'pos_user';
const REMEMBERED_KEY = 'pos_remembered_accounts';

function readJson(key, fallback) {
    try {
        const raw = localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
    } catch {
        return fallback;
    }
}

const token = ref(localStorage.getItem(TOKEN_KEY) || '');
const user = ref(readJson(USER_KEY, null));
const rememberedAccounts = ref(readJson(REMEMBERED_KEY, []));

export function useAuth() {
    const isAuthenticated = computed(() => Boolean(token.value));
    const isAdmin = computed(() => user.value?.role?.name === 'admin');

    function setSession(newToken, newUser) {
        token.value = newToken;
        user.value = newUser;
        localStorage.setItem(TOKEN_KEY, newToken);
        localStorage.setItem(USER_KEY, JSON.stringify(newUser));
    }

    function clearSession() {
        token.value = '';
        user.value = null;
        localStorage.removeItem(TOKEN_KEY);
        localStorage.removeItem(USER_KEY);
    }

    function clearAllDeviceAuth() {
        clearSession();
        rememberedAccounts.value = [];
        localStorage.removeItem(REMEMBERED_KEY);
    }

    function rememberAccount(account) {
        if (!account?.id) return;
        const entry = {
            id: account.id,
            name: account.name,
            email: account.email,
            role: account.role?.name || 'teller',
            branch: account.branch?.name || '',
        };
        const filtered = rememberedAccounts.value.filter((item) => item.id !== entry.id);
        const updated = [entry, ...filtered].slice(0, 6);
        rememberedAccounts.value = updated;
        localStorage.setItem(REMEMBERED_KEY, JSON.stringify(updated));
    }

    async function loginWithEmail({ email, password, rememberCounter = false }) {
        const { data } = await api.post('/api/v1/auth/login', {
            email,
            password,
            device_name: 'pos-web',
        });

        setSession(data.token, data.user);
        if (rememberCounter) {
            rememberAccount(data.user);
        }
        return data.user;
    }

    async function loginWithPin({ user_id, email, pos_pin }) {
        const payload = {
            pos_pin,
            device_name: 'pos-pin-web',
        };
        if (user_id) {
            payload.user_id = user_id;
        } else {
            payload.email = email;
        }

        const { data } = await api.post('/api/v1/auth/pin-login', payload);
        setSession(data.token, data.user);
        rememberAccount(data.user);
        return data.user;
    }

    async function fetchUser() {
        if (!token.value) return null;
        const { data } = await api.get('/api/v1/user');
        user.value = data;
        localStorage.setItem(USER_KEY, JSON.stringify(data));
        return data;
    }

    async function logout() {
        try {
            if (token.value) {
                await api.post('/api/v1/auth/logout');
            }
        } finally {
            clearSession();
        }
    }

    return {
        token,
        user,
        rememberedAccounts,
        isAuthenticated,
        isAdmin,
        loginWithEmail,
        loginWithPin,
        fetchUser,
        logout,
        clearSession,
        clearAllDeviceAuth,
    };
}
