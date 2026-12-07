<template>
    <AppShell
        :page-title="pageTitle"
        :active-route="activeRoute"
        :user="user"
        @navigate="handleNavigate"
        @lock="handleLock"
    >
        <template #top-actions>
            <BaseButton variant="outline" size="sm" @click="handleLogout">
                Sign Out
            </BaseButton>
        </template>

        <BaseCard
            :title="`Welcome, ${user?.name || 'Teller'}`"
            subtitle="Authentication is active. POS Terminal and management views will be mounted here."
        >
            <p style="margin: 0; color: var(--text-secondary);">
                Signed in as <strong>{{ user?.role?.name || 'teller' }}</strong>
                <span v-if="user?.branch?.name"> at <strong>{{ user.branch.name }}</strong></span>.
            </p>
        </BaseCard>
    </AppShell>
</template>

<script setup>
import { computed } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useAuth } from '../composables/useAuth';

const router = useRouter();
const route = useRoute();
const { user, logout, clearSession } = useAuth();

const activeRoute = computed(() => String(route.name || 'pos'));
const pageTitle = computed(() => route.meta?.title || 'POS Terminal');

function handleNavigate(routeKey) {
    const map = {
        pos: '/',
        transactions: '/transactions',
        contacts: '/contacts',
        'admin-team': '/admin/team',
        'admin-settings': '/admin/settings',
    };
    router.push(map[routeKey] || '/');
}

function handleLock() {
    clearSession();
    router.push('/login?mode=pin');
}

async function handleLogout() {
    await logout();
    router.push('/login');
}
</script>
