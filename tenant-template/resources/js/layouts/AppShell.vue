<template>
    <div class="app-shell">
        <!-- Mobile backdrop -->
        <div
            v-if="mobileNavOpen"
            class="app-shell__backdrop"
            @click="mobileNavOpen = false"
        />

        <!-- Sidebar -->
        <aside :class="['app-sidebar', { 'app-sidebar--open': mobileNavOpen }]">
            <div class="app-sidebar__brand">
                <span class="app-sidebar__logo" aria-hidden="true">▲</span>
                <span class="app-sidebar__brand-name">{{ brandName }}</span>
            </div>

            <nav class="app-sidebar__nav" aria-label="Main navigation">
                <button
                    v-for="item in primaryNav"
                    :key="item.key"
                    type="button"
                    :class="['app-nav-item', { 'app-nav-item--active': activeRoute === item.key }]"
                    @click="navigate(item.key)"
                >
                    <component :is="item.icon" :size="17" />
                    <span>{{ item.label }}</span>
                </button>

                <template v-if="isAdmin">
                    <div class="app-sidebar__divider" />
                    <p class="app-sidebar__section">Administration</p>
                    <button
                        v-for="item in adminNav"
                        :key="item.key"
                        type="button"
                        :class="['app-nav-item', { 'app-nav-item--active': activeRoute === item.key }]"
                        @click="navigate(item.key)"
                    >
                        <component :is="item.icon" :size="17" />
                        <span>{{ item.label }}</span>
                    </button>
                </template>
            </nav>

            <div class="app-sidebar__footer">
                <div class="app-user-card">
                    <div class="app-user-card__avatar">{{ userInitials }}</div>
                    <div class="app-user-card__meta">
                        <p class="app-user-card__name">{{ user?.name || 'Teller' }}</p>
                        <p class="app-user-card__role">{{ roleLabel }} · {{ branchName }}</p>
                    </div>
                    <button
                        type="button"
                        class="app-user-card__lock"
                        title="Lock / Switch PIN"
                        @click="$emit('lock')"
                    >
                        <Lock :size="15" />
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="app-main">
            <header class="app-topbar">
                <div class="app-topbar__left">
                    <button
                        type="button"
                        class="app-topbar__menu-btn"
                        aria-label="Toggle navigation"
                        @click="mobileNavOpen = !mobileNavOpen"
                    >
                        <Menu :size="18" />
                    </button>
                    <div class="app-breadcrumb">
                        <span class="app-breadcrumb__branch">{{ branchName }}</span>
                        <span class="app-breadcrumb__sep">/</span>
                        <span class="app-breadcrumb__page">{{ pageTitle }}</span>
                    </div>
                </div>

                <div class="app-topbar__actions">
                    <BaseButton variant="outline" size="sm" @click="toggleTheme">
                        <template #icon-left>
                            <Sun v-if="isDark" :size="14" />
                            <Moon v-else :size="14" />
                        </template>
                        {{ themeLabel }}
                    </BaseButton>
                    <slot name="top-actions" />
                </div>
            </header>

            <main class="app-content">
                <slot />
            </main>
        </div>

        <BaseToast />
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import {
    CreditCard,
    Receipt,
    Users,
    Building2,
    Settings,
    Lock,
    Menu,
    Sun,
    Moon,
} from 'lucide-vue-next';
import { BaseButton, BaseToast } from '../components/ui';
import { useTheme } from '../composables/useTheme';
import { getTenantName } from '../services/api';

const props = defineProps({
    brandName: {
        type: String,
        default: () => getTenantName(),
    },
    pageTitle: {
        type: String,
        default: 'POS Terminal',
    },
    activeRoute: {
        type: String,
        default: 'pos',
    },
    user: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['navigate', 'lock']);

const { isDark, themeLabel, toggleTheme } = useTheme();
const mobileNavOpen = ref(false);

const primaryNav = [
    { key: 'pos', label: 'POS Terminal', icon: CreditCard },
    { key: 'transactions', label: 'Transactions', icon: Receipt },
    { key: 'contacts', label: 'Contacts', icon: Users },
];

const adminNav = [
    { key: 'admin-team', label: 'Branches & Team', icon: Building2 },
    { key: 'admin-settings', label: 'Daraja Settings', icon: Settings },
];

const isAdmin = computed(() => props.user?.role?.name === 'admin');
const branchName = computed(() => props.user?.branch?.name || 'All Branches');
const roleLabel = computed(() => {
    const role = props.user?.role?.name || 'teller';
    return role.charAt(0).toUpperCase() + role.slice(1);
});

const userInitials = computed(() => {
    const name = props.user?.name || 'U';
    return name
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
});

function navigate(routeKey) {
    mobileNavOpen.value = false;
    emit('navigate', routeKey);
}
</script>

<style scoped>
.app-shell {
    display: flex;
    min-height: 100vh;
    background-color: var(--bg-canvas);
    color: var(--text-primary);
}

.app-shell__backdrop {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 35;
    background-color: var(--overlay-backdrop);
}

.app-sidebar {
    width: 240px;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
    background-color: var(--bg-surface);
    border-right: 1px solid var(--border-subtle);
}

.app-sidebar__brand {
    display: flex;
    align-items: center;
    gap: 10px;
    height: 60px;
    padding: 0 20px;
    border-bottom: 1px solid var(--border-subtle);
}

.app-sidebar__logo {
    color: var(--cta-primary);
    font-size: 18px;
    line-height: 1;
}

.app-sidebar__brand-name {
    font-size: 16px;
    font-weight: 700;
    letter-spacing: -0.01em;
}

.app-sidebar__nav {
    flex: 1;
    padding: 16px 12px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.app-sidebar__divider {
    height: 1px;
    background-color: var(--border-subtle);
    margin: 12px 8px;
}

.app-sidebar__section {
    margin: 0 0 6px;
    padding: 0 10px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--text-secondary);
}

.app-nav-item {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid transparent;
    background: transparent;
    color: var(--text-secondary);
    font-family: inherit;
    font-size: 14px;
    font-weight: 500;
    text-align: left;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}

.app-nav-item:hover:not(.app-nav-item--active) {
    background-color: var(--bg-elevated);
    color: var(--text-primary);
}

.app-nav-item--active {
    background-color: var(--nav-active-bg);
    color: var(--nav-active-fg);
    border-color: var(--nav-active-border);
    font-weight: 600;
}

.app-sidebar__footer {
    padding: 12px;
    border-top: 1px solid var(--border-subtle);
}

.app-user-card {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px;
    border-radius: 10px;
    background-color: var(--bg-elevated);
}

.app-user-card__avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    font-size: 12px;
    font-weight: 700;
    flex-shrink: 0;
}

.app-user-card__meta {
    flex: 1;
    min-width: 0;
}

.app-user-card__name {
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.app-user-card__role {
    margin: 0;
    font-size: 11px;
    color: var(--text-secondary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.app-user-card__lock {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: none;
    background: transparent;
    color: var(--text-secondary);
    cursor: pointer;
}

.app-user-card__lock:hover {
    background-color: var(--bg-surface);
    color: var(--text-primary);
}

.app-main {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
}

.app-topbar {
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 0 24px;
    background-color: var(--bg-surface);
    border-bottom: 1px solid var(--border-subtle);
}

.app-topbar__left {
    display: flex;
    align-items: center;
    gap: 12px;
}

.app-topbar__menu-btn {
    display: none;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: 1px solid var(--border-subtle);
    background: transparent;
    color: var(--text-primary);
    cursor: pointer;
}

.app-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
}

.app-breadcrumb__branch {
    color: var(--text-secondary);
}

.app-breadcrumb__sep {
    color: var(--border-subtle);
}

.app-breadcrumb__page {
    font-weight: 600;
    color: var(--text-primary);
}

.app-topbar__actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

.app-content {
    flex: 1;
    padding: 24px;
    max-width: 1320px;
    width: 100%;
    margin: 0 auto;
}

@media (max-width: 900px) {
    .app-shell__backdrop {
        display: block;
    }

    .app-sidebar {
        position: fixed;
        top: 0;
        bottom: 0;
        left: 0;
        z-index: 40;
        transform: translateX(-100%);
        transition: transform 0.2s ease;
    }

    .app-sidebar--open {
        transform: translateX(0);
    }

    .app-topbar {
        padding: 0 16px;
    }

    .app-topbar__menu-btn {
        display: inline-flex;
    }

    .app-content {
        padding: 16px;
    }
}
</style>
