<template>
    <div class="login-page">
        <div class="login-page__topbar">
            <BaseButton variant="outline" size="sm" @click="toggleTheme">
                <template #icon-left>
                    <Sun v-if="isDark" :size="14" />
                    <Moon v-else :size="14" />
                </template>
                {{ themeLabel }}
            </BaseButton>
        </div>

        <div class="login-grid">
            <!-- Left Column: Auth Form -->
            <div class="login-form-col">
                <div class="login-form-wrap">
                    <header class="login-store-header">
                        <div class="login-store-brand">
                            <span class="login-store-mark" aria-hidden="true">▲</span>
                            <div>
                                <p class="login-store-name">{{ storeName }}</p>
                                <p class="login-store-host">{{ tenantHost }}</p>
                            </div>
                        </div>
                        <button
                            v-if="showSwitchStore"
                            type="button"
                            class="login-link-muted"
                            @click="$router.push('/setup')"
                        >
                            Switch Store
                        </button>
                    </header>

                    <h1 class="login-title">Sign in</h1>

                    <BaseSegmentedControl
                        v-model="authMode"
                        :options="modeOptions"
                        block
                    />

                    <!-- Email & Password Login -->
                    <form
                        v-if="authMode === 'email'"
                        class="login-form"
                        @submit.prevent="handleEmailLogin"
                    >
                        <BaseInput
                            v-model="emailForm.email"
                            type="email"
                            label="Email Address"
                            placeholder="teller@store.co.ke"
                            autocomplete="email"
                            :error="errors.email"
                            autofocus
                            @enter="passwordInputRef?.focus()"
                        >
                            <template #icon-left>
                                <Mail :size="16" />
                            </template>
                        </BaseInput>

                        <BaseInput
                            ref="passwordInputRef"
                            v-model="emailForm.password"
                            :type="showPassword ? 'text' : 'password'"
                            label="Password"
                            placeholder="••••••••••••"
                            autocomplete="current-password"
                            :error="errors.password"
                        >
                            <template #icon-left>
                                <Lock :size="16" />
                            </template>
                            <template #suffix>
                                <button
                                    type="button"
                                    class="login-eye-btn"
                                    :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" :size="16" />
                                    <Eye v-else :size="16" />
                                </button>
                            </template>
                        </BaseInput>

                        <div class="login-options-row">
                            <label class="login-checkbox">
                                <input v-model="emailForm.rememberCounter" type="checkbox" />
                                <span>Remember this counter</span>
                            </label>
                            <button
                                type="button"
                                class="login-link-emerald"
                                @click="authMode = 'pin'"
                            >
                                Use 4-digit PIN
                            </button>
                        </div>

                        <p v-if="formError" class="login-form-error">{{ formError }}</p>

                        <BaseButton
                            type="submit"
                            variant="secondary"
                            size="lg"
                            block
                            :loading="submitting"
                        >
                            Sign in
                        </BaseButton>
                    </form>

                    <!-- Quick POS PIN Login -->
                    <div v-else class="login-form">
                        <div v-if="selectedAccount" class="login-selected-user">
                            <div class="login-avatar">{{ initials(selectedAccount.name) }}</div>
                            <div class="login-selected-meta">
                                <p class="login-selected-name">{{ selectedAccount.name }}</p>
                                <p class="login-selected-role">
                                    {{ formatRole(selectedAccount.role) }}
                                    <span v-if="selectedAccount.branch"> · {{ selectedAccount.branch }}</span>
                                </p>
                            </div>
                            <button
                                type="button"
                                class="login-link-muted"
                                @click="clearSelectedAccount"
                            >
                                Change
                            </button>
                        </div>

                        <BaseInput
                            v-else
                            v-model="pinEmail"
                            type="email"
                            label="Staff Email"
                            placeholder="teller@store.co.ke"
                            autocomplete="email"
                        >
                            <template #icon-left>
                                <Mail :size="16" />
                            </template>
                        </BaseInput>

                        <div class="pin-display" aria-label="4-digit POS PIN">
                            <div
                                v-for="slot in 4"
                                :key="slot"
                                :class="['pin-dot-box', { 'pin-dot-box--filled': pinDigits.length >= slot }]"
                            >
                                <span v-if="pinDigits.length >= slot" class="pin-dot" />
                            </div>
                        </div>

                        <p v-if="formError" class="login-form-error">{{ formError }}</p>

                        <div class="pin-keypad">
                            <button
                                v-for="digit in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
                                :key="digit"
                                type="button"
                                class="pin-key tabular-nums"
                                :disabled="submitting"
                                @click="appendPinDigit(digit)"
                            >
                                {{ digit }}
                            </button>
                            <button
                                type="button"
                                class="pin-key pin-key--muted"
                                :disabled="submitting"
                                @click="pinDigits = ''"
                            >
                                Clear
                            </button>
                            <button
                                type="button"
                                class="pin-key tabular-nums"
                                :disabled="submitting"
                                @click="appendPinDigit('0')"
                            >
                                0
                            </button>
                            <button
                                type="button"
                                class="pin-key pin-key--muted"
                                :disabled="submitting"
                                aria-label="Backspace"
                                @click="pinDigits = pinDigits.slice(0, -1)"
                            >
                                <Delete :size="18" />
                            </button>
                        </div>
                    </div>

                    <!-- Remembered Counter Accounts -->
                    <div v-if="rememberedAccounts.length > 0" class="login-remembered">
                        <p class="login-remembered__title">Quick Counter Accounts</p>
                        <div class="login-remembered__grid">
                            <button
                                v-for="account in rememberedAccounts"
                                :key="account.id"
                                type="button"
                                :class="[
                                    'login-account-card',
                                    { 'login-account-card--active': selectedAccount?.id === account.id && authMode === 'pin' },
                                ]"
                                @click="selectCounterAccount(account)"
                            >
                                <span class="login-avatar">{{ initials(account.name) }}</span>
                                <span class="login-account-meta">
                                    <span class="login-account-name">{{ account.name }}</span>
                                    <span class="login-account-role">{{ formatRole(account.role) }}</span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Showcase Panel -->
            <div class="login-brand-col">
                <div class="login-showcase">
                    <div class="login-showcase__mark" aria-hidden="true">
                        <span class="login-showcase__triangle">▲</span>
                    </div>

                    <div class="login-showcase__body">
                        <p class="login-showcase__eyebrow">{{ storeName }}</p>
                        <h2 class="login-showcase__title">Welcome to {{ storeName }} Counter</h2>
                        <p class="login-showcase__desc">
                            Accept M-Pesa STK Push payments in under three taps, monitor branch confirmations
                            in real time, and reconcile daily till totals cleanly.
                        </p>
                        <p class="login-showcase__meta">Real-time Daraja confirmation · Branch-scoped feeds</p>

                        <div class="login-showcase__card">
                            <p class="login-showcase__card-title">Fast shift handovers across every till</p>
                            <p class="login-showcase__card-desc">
                                Switch between tellers, branch managers, and admins seamlessly with 4-digit PIN unlock.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { Mail, Lock, Eye, EyeOff, Sun, Moon, Delete } from 'lucide-vue-next';
import { BaseButton, BaseInput, BaseSegmentedControl } from '../components/ui';
import { useTheme } from '../composables/useTheme';
import { useAuth } from '../composables/useAuth';
import { useToast } from '../composables/useToast';
import { getTenantBaseUrl, getTenantName, getSafeErrorMessage, isNativePlatform } from '../services/api';

const router = useRouter();
const route = useRoute();
const { isDark, themeLabel, toggleTheme } = useTheme();
const { rememberedAccounts, loginWithEmail, loginWithPin } = useAuth();
const toast = useToast();

const authMode = ref(route.query.mode === 'pin' ? 'pin' : 'email');
const modeOptions = [
    { value: 'email', label: 'Email Login' },
    { value: 'pin', label: 'Quick POS PIN' },
];

const showSwitchStore = computed(() => isNativePlatform());
const tenantHost = computed(() => {
    try {
        return new URL(getTenantBaseUrl()).host;
    } catch {
        return window.location.host;
    }
});
const storeName = computed(() => getTenantName());

const passwordInputRef = ref(null);
const showPassword = ref(false);
const submitting = ref(false);
const formError = ref('');
const errors = ref({ email: '', password: '' });

const emailForm = ref({
    email: rememberedAccounts.value[0]?.email || '',
    password: '',
    rememberCounter: true,
});

const selectedAccount = ref(rememberedAccounts.value[0] || null);
const pinEmail = ref('');
const pinDigits = ref('');

function initials(name = '') {
    return name
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase() || 'U';
}

function formatRole(role = 'teller') {
    return role.charAt(0).toUpperCase() + role.slice(1);
}

function selectCounterAccount(account) {
    selectedAccount.value = account;
    emailForm.value.email = account.email;
    authMode.value = 'pin';
    pinDigits.value = '';
    formError.value = '';
}

function clearSelectedAccount() {
    selectedAccount.value = null;
    pinDigits.value = '';
    formError.value = '';
}

async function handleEmailLogin() {
    errors.value = { email: '', password: '' };
    formError.value = '';

    if (!emailForm.value.email) {
        errors.value.email = 'Email address is required.';
        return;
    }
    if (!emailForm.value.password) {
        errors.value.password = 'Password is required.';
        return;
    }

    submitting.value = true;
    try {
        await loginWithEmail(emailForm.value);
        toast.success('Signed in', 'Welcome back to the counter.');
        router.replace('/');
    } catch (err) {
        const res = err.response;
        if (res?.status === 422 && res.data?.errors) {
            errors.value.email = res.data.errors.email?.[0] || '';
            errors.value.password = res.data.errors.password?.[0] || '';
        } else {
            formError.value = getSafeErrorMessage(err, 'Unable to sign in. Please check your credentials.');
        }
    } finally {
        submitting.value = false;
    }
}

function appendPinDigit(digit) {
    if (submitting.value || pinDigits.value.length >= 4) return;
    formError.value = '';
    pinDigits.value += digit;
}

watch(pinDigits, async (val) => {
    if (val.length !== 4 || submitting.value) return;

    if (!selectedAccount.value && !pinEmail.value) {
        formError.value = 'Select a staff account or enter your staff email first.';
        pinDigits.value = '';
        return;
    }

    submitting.value = true;
    try {
        await loginWithPin({
            user_id: selectedAccount.value?.id,
            email: selectedAccount.value ? undefined : pinEmail.value,
            pos_pin: val,
        });
        toast.success('Counter unlocked');
        router.replace('/');
    } catch (err) {
        formError.value = getSafeErrorMessage(err, 'Invalid POS PIN.');
        pinDigits.value = '';
    } finally {
        submitting.value = false;
    }
});

function handlePinKeydown(event) {
    if (authMode.value !== 'pin' || submitting.value) return;
    if (document.activeElement?.tagName === 'INPUT') return;

    if (/^\d$/.test(event.key)) {
        appendPinDigit(event.key);
    } else if (event.key === 'Backspace') {
        pinDigits.value = pinDigits.value.slice(0, -1);
    } else if (event.key === 'Escape') {
        pinDigits.value = '';
    }
}

onMounted(() => window.addEventListener('keydown', handlePinKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', handlePinKeydown));
</script>

<style scoped>
.login-page {
    min-height: 100vh;
    background-color: var(--bg-canvas);
    color: var(--text-primary);
    display: flex;
    flex-direction: column;
    padding: 20px 24px;
}

.login-page__topbar {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 12px;
}

.login-grid {
    flex: 1;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
    max-width: 1120px;
    width: 100%;
    margin: 0 auto;
    align-items: center;
}

.login-form-col {
    display: flex;
    justify-content: center;
}

.login-form-wrap {
    width: 100%;
    max-width: 420px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.login-store-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.login-store-brand {
    display: flex;
    align-items: center;
    gap: 10px;
}

.login-store-mark {
    font-size: 20px;
    color: var(--cta-primary);
}

.login-store-name {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
}

.login-store-host {
    margin: 0;
    font-size: 12px;
    color: var(--text-secondary);
}

.login-title {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.login-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.login-eye-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: transparent;
    color: var(--text-secondary);
    cursor: pointer;
    padding: 4px;
}

.login-options-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
}

.login-checkbox {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: var(--text-secondary);
    cursor: pointer;
}

.login-checkbox input {
    accent-color: var(--cta-primary);
    width: 15px;
    height: 15px;
}

.login-link-emerald {
    border: none;
    background: transparent;
    color: var(--cta-primary);
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    padding: 0;
}

.login-link-muted {
    border: none;
    background: transparent;
    color: var(--text-secondary);
    font-family: inherit;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    padding: 0;
}

.login-link-muted:hover {
    color: var(--text-primary);
}

.login-form-error {
    margin: 0;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 13px;
    background-color: var(--status-failed-bg);
    color: var(--status-failed-fg);
}

.login-selected-user {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 10px;
}

.login-selected-meta {
    flex: 1;
    min-width: 0;
}

.login-selected-name {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
}

.login-selected-role {
    margin: 0;
    font-size: 12px;
    color: var(--text-secondary);
}

.pin-display {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}

.pin-dot-box {
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 10px;
}

.pin-dot-box--filled {
    border-color: var(--cta-primary);
}

.pin-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background-color: var(--text-primary);
}

.pin-keypad {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
}

.pin-key {
    height: 50px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    border: 1px solid var(--border-subtle);
    background-color: var(--bg-surface);
    color: var(--text-primary);
    font-family: inherit;
    font-size: 18px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.12s ease;
}

.pin-key:hover:not(:disabled) {
    background-color: var(--bg-elevated);
}

.pin-key--muted {
    font-size: 13px;
    color: var(--text-secondary);
}

.login-remembered {
    padding-top: 14px;
    border-top: 1px solid var(--border-subtle);
}

.login-remembered__title {
    margin: 0 0 10px;
    font-size: 12px;
    font-weight: 500;
    color: var(--text-secondary);
}

.login-remembered__grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}

.login-account-card {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 10px;
    text-align: left;
    color: var(--text-primary);
    font-family: inherit;
    cursor: pointer;
}

.login-account-card:hover {
    background-color: var(--bg-elevated);
}

.login-account-card--active {
    border-color: var(--cta-primary);
}

.login-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background-color: var(--bg-elevated);
    border: 1px solid var(--border-subtle);
    font-size: 12px;
    font-weight: 700;
    flex-shrink: 0;
}

.login-account-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.login-account-name {
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.login-account-role {
    font-size: 11px;
    color: var(--text-secondary);
}

/* Right Showcase Panel (always deep Midnight Obsidian styling) */
.login-brand-col {
    display: flex;
    justify-content: center;
}

.login-showcase {
    width: 100%;
    max-width: 480px;
    min-height: 580px;
    padding: 36px;
    border-radius: 20px;
    background: radial-gradient(circle at 65% 20%, rgba(16, 185, 129, 0.12), transparent 55%), #0B0F19;
    border: 1px solid #1F2937;
    color: #F9FAFB;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.login-showcase__mark {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
}

.login-showcase__triangle {
    font-size: 110px;
    line-height: 1;
    color: #10B981;
    opacity: 0.9;
}

.login-showcase__eyebrow {
    margin: 0 0 6px;
    font-size: 12px;
    font-weight: 600;
    color: #9CA3AF;
}

.login-showcase__title {
    margin: 0 0 10px;
    font-size: 24px;
    font-weight: 700;
}

.login-showcase__desc {
    margin: 0 0 12px;
    font-size: 14px;
    color: #9CA3AF;
    line-height: 1.55;
}

.login-showcase__meta {
    margin: 0 0 20px;
    font-size: 12px;
    color: #D1D5DB;
    font-weight: 500;
}

.login-showcase__card {
    padding: 18px 20px;
    border-radius: 12px;
    background-color: #111827;
    border: 1px solid #2D3748;
}

.login-showcase__card-title {
    margin: 0 0 6px;
    font-size: 15px;
    font-weight: 600;
}

.login-showcase__card-desc {
    margin: 0;
    font-size: 13px;
    color: #9CA3AF;
}

@media (max-width: 960px) {
    .login-grid {
        grid-template-columns: 1fr;
    }
    .login-brand-col {
        display: none;
    }
}
</style>
