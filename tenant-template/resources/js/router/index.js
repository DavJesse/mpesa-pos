import { createRouter, createWebHistory } from 'vue-router';
import { useAuth } from '../composables/useAuth';
import { isNativePlatform, hasSavedTenantUrl } from '../services/api';
import SetupView from '../views/SetupView.vue';
import LoginView from '../views/LoginView.vue';
import PosPlaceholderView from '../views/PosPlaceholderView.vue';
import TransactionsView from '../views/TransactionsView.vue';
import ContactsView from '../views/ContactsView.vue';
import BranchesTeamView from '../views/BranchesTeamView.vue';
import DarajaSettingsView from '../views/DarajaSettingsView.vue';

const routes = [
    {
        path: '/setup',
        name: 'setup',
        component: SetupView,
        meta: { public: true, title: 'Store Setup' },
    },
    {
        path: '/login',
        name: 'login',
        component: LoginView,
        meta: { guestOnly: true, title: 'Sign In' },
    },
    {
        path: '/',
        name: 'pos',
        component: PosPlaceholderView,
        meta: { requiresAuth: true, title: 'POS Terminal' },
    },
    {
        path: '/transactions',
        name: 'transactions',
        component: TransactionsView,
        meta: { requiresAuth: true, title: 'Transactions Ledger' },
    },
    {
        path: '/contacts',
        name: 'contacts',
        component: ContactsView,
        meta: { requiresAuth: true, title: 'Contacts Directory' },
    },
    {
        path: '/admin/team',
        name: 'admin-team',
        component: BranchesTeamView,
        meta: { requiresAuth: true, requiresAdmin: true, title: 'Branches & Team' },
    },
    {
        path: '/admin/settings',
        name: 'admin-settings',
        component: DarajaSettingsView,
        meta: { requiresAuth: true, requiresAdmin: true, title: 'Daraja M-Pesa Settings' },
    },
    {
        path: '/:pathMatch(.*)*',
        redirect: '/',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to) => {
    if (isNativePlatform() && !hasSavedTenantUrl() && to.name !== 'setup') {
        return '/setup';
    }

    const { isAuthenticated, isAdmin, user, fetchUser, clearSession } = useAuth();

    if (isAuthenticated.value && !user.value) {
        try {
            await fetchUser();
        } catch {
            clearSession();
            return '/login';
        }
    }

    if (to.meta.requiresAuth && !isAuthenticated.value) {
        return '/login';
    }

    if (to.meta.guestOnly && isAuthenticated.value) {
        return '/';
    }

    if (to.meta.requiresAdmin && !isAdmin.value) {
        return '/';
    }

    return true;
});

export default router;
