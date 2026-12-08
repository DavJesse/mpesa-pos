import { useRouter } from 'vue-router';
import { useAuth } from './useAuth';
import { disconnectEcho } from '../services/echo';

const ROUTE_MAP = {
    pos: '/',
    transactions: '/transactions',
    contacts: '/contacts',
    'admin-team': '/admin/team',
    'admin-settings': '/admin/settings',
};

export function useShellNavigation() {
    const router = useRouter();
    const { logout, clearSession } = useAuth();

    function handleNavigate(routeKey) {
        router.push(ROUTE_MAP[routeKey] || '/');
    }

    function goToPos() {
        router.push('/');
    }

    function handleLock() {
        disconnectEcho();
        clearSession();
        router.push('/login?mode=pin');
    }

    async function handleLogout() {
        disconnectEcho();
        await logout();
        router.push('/login');
    }

    return {
        handleNavigate,
        goToPos,
        handleLock,
        handleLogout,
    };
}
