<template>
    <div class="setup-page">
        <div class="setup-page__topbar">
            <BaseButton variant="outline" size="sm" @click="toggleTheme">
                <template #icon-left>
                    <Sun v-if="isDark" :size="14" />
                    <Moon v-else :size="14" />
                </template>
                {{ themeLabel }}
            </BaseButton>
        </div>

        <div class="setup-grid">
            <!-- Left Column: Setup Form -->
            <div class="setup-form-col">
                <div class="setup-form-wrap">
                    <header class="setup-brand">
                        <span class="setup-brand__mark" aria-hidden="true">▲</span>
                        <span class="setup-brand__name">{{ appName }}</span>
                    </header>

                    <div class="setup-intro">
                        <p class="setup-eyebrow">
                            <Smartphone :size="14" />
                            <span>Native Counter &amp; Desktop Setup</span>
                        </p>
                        <h1 class="setup-title">Connect to your store</h1>
                        <p class="setup-subtitle">
                            Enter your store's address once to bind this counter device to your merchant
                            workspace and live payment feed.
                        </p>
                    </div>

                    <BaseSegmentedControl
                        v-model="mode"
                        :options="modeOptions"
                        block
                    />

                    <form class="setup-form" @submit.prevent="handleConnect">
                        <BaseInput
                            v-if="mode === 'subdomain'"
                            v-model="subdomain"
                            type="text"
                            label="Tenant Subdomain"
                            prefix="https://"
                            :suffix="`.${baseDomain}`"
                            placeholder="quickmart"
                            :error="inputError"
                            autofocus
                            @enter="handleConnect"
                        />

                        <BaseInput
                            v-else
                            v-model="customDomain"
                            type="url"
                            label="Custom Store URL"
                            placeholder="https://pos.yourstore.co.ke"
                            hint="HTTPS is required in production (http://localhost is permitted for local dev)."
                            :error="inputError"
                            autofocus
                            @enter="handleConnect"
                        />

                        <!-- Connection Verification Feedback -->
                        <div v-if="verifiedResult" class="setup-status setup-status--success">
                            <CheckCircle2 :size="17" class="setup-status__icon" />
                            <div class="setup-status__text">
                                <p class="setup-status__title">
                                    Connected to {{ verifiedResult.appName }}
                                </p>
                                <p class="setup-status__meta tabular-nums">
                                    {{ verifiedResult.origin }} · {{ verifiedResult.latencyMs }} ms
                                </p>
                            </div>
                        </div>

                        <div v-else-if="errorMessage" class="setup-status setup-status--error">
                            <AlertCircle :size="17" class="setup-status__icon" />
                            <p class="setup-status__msg">{{ errorMessage }}</p>
                        </div>

                        <div class="setup-actions">
                            <BaseButton
                                variant="outline"
                                size="lg"
                                :loading="testing"
                                :disabled="connecting"
                                @click="handleTestConnection"
                            >
                                <template #icon-left>
                                    <Wifi :size="16" />
                                </template>
                                Test Connection
                            </BaseButton>

                            <BaseButton
                                type="submit"
                                variant="secondary"
                                size="lg"
                                class="setup-connect-btn"
                                :loading="connecting"
                                :disabled="testing"
                            >
                                Connect &amp; Continue
                                <template #icon-right>
                                    <ArrowRight :size="16" />
                                </template>
                            </BaseButton>
                        </div>
                    </form>

                    <footer class="setup-footer">
                        <span class="setup-footer__hint">Web browsers skip this step automatically</span>
                        <div class="setup-footer__links">
                            <button
                                v-if="showResetLink"
                                type="button"
                                class="setup-link-muted"
                                @click="handleResetSavedHost"
                            >
                                Reset
                            </button>
                            <button
                                type="button"
                                class="setup-link"
                                @click="$router.push('/login')"
                            >
                                Go to Login
                            </button>
                        </div>
                    </footer>
                </div>
            </div>

            <!-- Right Column: Showcase Panel -->
            <div class="setup-brand-col">
                <div class="setup-showcase">
                    <div class="setup-showcase__mark" aria-hidden="true">
                        <span class="setup-showcase__triangle">▲</span>
                    </div>

                    <div class="setup-showcase__body">
                        <p class="setup-showcase__eyebrow">Universal Counter App</p>
                        <h2 class="setup-showcase__title">One app, every tenant branch</h2>
                        <p class="setup-showcase__desc">
                            Binding your store domain routes API requests and real-time M-Pesa confirmation
                            events directly to your isolated merchant database.
                        </p>

                        <div class="setup-showcase__card">
                            <p class="setup-showcase__card-title">Saved locally for instant shift startup</p>
                            <p class="setup-showcase__card-desc">
                                Once connected, tellers unlock counters with a 4-digit POS PIN in under two seconds.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { useRouter } from 'vue-router';
import {
    Sun,
    Moon,
    Wifi,
    ArrowRight,
    Smartphone,
    CheckCircle2,
    AlertCircle,
} from 'lucide-vue-next';
import { BaseButton, BaseInput, BaseSegmentedControl } from '../components/ui';
import { useTheme } from '../composables/useTheme';
import { useAuth } from '../composables/useAuth';
import { useToast } from '../composables/useToast';
import {
    getTenantName,
    getTenantBaseUrl,
    getSaasBaseDomain,
    hasSavedTenantUrl,
    normalizeTenantOrigin,
    testTenantConnection,
    setTenantConfig,
    clearTenantConfig,
    isNativePlatform,
} from '../services/api';

const router = useRouter();
const { isDark, themeLabel, toggleTheme } = useTheme();
const { clearAllDeviceAuth } = useAuth();
const toast = useToast();

const appName = computed(() => getTenantName());
const baseDomain = getSaasBaseDomain();

const modeOptions = [
    { value: 'subdomain', label: 'Store Subdomain' },
    { value: 'custom', label: 'Custom Domain' },
];

const mode = ref('subdomain');
const subdomain = ref('');
const customDomain = ref('');

// Pre-populate from previously saved tenant URL if available
if (hasSavedTenantUrl()) {
    const savedOrigin = getTenantBaseUrl();
    const expectedSuffix = `.${baseDomain}`;
    try {
        const parsed = new URL(savedOrigin);
        if (
            parsed.protocol === 'https:' &&
            parsed.hostname.endsWith(expectedSuffix) &&
            !parsed.port
        ) {
            const prefix = parsed.hostname.slice(0, -expectedSuffix.length);
            if (prefix && !prefix.includes('.')) {
                mode.value = 'subdomain';
                subdomain.value = prefix;
            } else {
                mode.value = 'custom';
                customDomain.value = savedOrigin;
            }
        } else {
            mode.value = 'custom';
            customDomain.value = savedOrigin;
        }
    } catch {
        mode.value = 'custom';
        customDomain.value = savedOrigin;
    }
}

const testing = ref(false);
const connecting = ref(false);
const inputError = ref('');
const errorMessage = ref('');
const verifiedResult = ref(null);

const showResetLink = computed(() => !isNativePlatform() && hasSavedTenantUrl());

watch([mode, subdomain, customDomain], () => {
    inputError.value = '';
    errorMessage.value = '';
    verifiedResult.value = null;
});

function resolveCurrentOrigin() {
    return normalizeTenantOrigin({
        mode: mode.value,
        subdomain: subdomain.value,
        customDomain: customDomain.value,
        baseDomain,
    });
}

function formatConnectionError(err) {
    if (err?.code === 'ECONNABORTED') {
        return 'Connection timed out. Verify the store server is online and reachable.';
    }
    if (err?.isAxiosError && !err?.response) {
        return 'Could not reach this store URL. Check the domain, HTTPS certificate, or CORS settings.';
    }
    if (err?.response?.data?.message) {
        return err.response.data.message;
    }
    if (err?.response?.status) {
        return `Server returned HTTP ${err.response.status}.`;
    }
    return err?.message || 'Unable to verify store connection.';
}

async function handleTestConnection() {
    inputError.value = '';
    errorMessage.value = '';
    verifiedResult.value = null;

    let origin;
    try {
        origin = resolveCurrentOrigin();
    } catch (err) {
        inputError.value = err.message;
        return;
    }

    testing.value = true;
    try {
        verifiedResult.value = await testTenantConnection(origin);
    } catch (err) {
        errorMessage.value = formatConnectionError(err);
    } finally {
        testing.value = false;
    }
}

async function handleConnect() {
    inputError.value = '';
    errorMessage.value = '';

    let origin;
    try {
        origin = resolveCurrentOrigin();
    } catch (err) {
        inputError.value = err.message;
        return;
    }

    connecting.value = true;
    try {
        const result =
            verifiedResult.value && verifiedResult.value.origin === origin
                ? verifiedResult.value
                : await testTenantConnection(origin);

        verifiedResult.value = result;

        const { changed } = setTenantConfig(result.origin, result.appName);
        if (changed) {
            clearAllDeviceAuth();
        }

        toast.success(`Connected to ${result.appName}`, result.origin);
        router.replace('/login');
    } catch (err) {
        errorMessage.value = formatConnectionError(err);
    } finally {
        connecting.value = false;
    }
}

function handleResetSavedHost() {
    clearTenantConfig();
    clearAllDeviceAuth();
    verifiedResult.value = null;
    errorMessage.value = '';
    toast.info('Reset to current browser origin');
}
</script>

<style scoped>
.setup-page {
    min-height: 100vh;
    background-color: var(--bg-canvas);
    color: var(--text-primary);
    display: flex;
    flex-direction: column;
    padding: 20px 24px;
}

.setup-page__topbar {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 12px;
}

.setup-grid {
    flex: 1;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
    max-width: 1120px;
    width: 100%;
    margin: 0 auto;
    align-items: center;
}

.setup-form-col {
    display: flex;
    justify-content: center;
}

.setup-form-wrap {
    width: 100%;
    max-width: 420px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.setup-brand {
    display: flex;
    align-items: center;
    gap: 10px;
}

.setup-brand__mark {
    font-size: 20px;
    color: var(--cta-primary);
}

.setup-brand__name {
    font-size: 16px;
    font-weight: 700;
}

.setup-intro {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.setup-eyebrow {
    margin: 0;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-secondary);
}

.setup-title {
    margin: 0;
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.setup-subtitle {
    margin: 0;
    font-size: 14px;
    color: var(--text-secondary);
    line-height: 1.5;
}

.setup-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.setup-status {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    border-radius: 10px;
    font-size: 13px;
}

.setup-status--success {
    background-color: var(--status-success-bg);
    color: var(--status-success-fg);
}

.setup-status--error {
    background-color: var(--status-failed-bg);
    color: var(--status-failed-fg);
}

.setup-status__icon {
    flex-shrink: 0;
    margin-top: 1px;
}

.setup-status__text {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.setup-status__title {
    margin: 0;
    font-weight: 600;
}

.setup-status__meta,
.setup-status__msg {
    margin: 0;
    font-size: 12px;
}

.setup-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.setup-connect-btn {
    flex: 1 1 190px;
}

.setup-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-top: 14px;
    border-top: 1px solid var(--border-subtle);
    font-size: 12px;
}

.setup-footer__hint {
    color: var(--text-secondary);
}

.setup-footer__links {
    display: flex;
    align-items: center;
    gap: 12px;
}

.setup-link {
    border: none;
    background: transparent;
    color: var(--text-primary);
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    padding: 0;
}

.setup-link-muted {
    border: none;
    background: transparent;
    color: var(--text-secondary);
    font-family: inherit;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    padding: 0;
}

.setup-link:hover,
.setup-link-muted:hover {
    text-decoration: underline;
}

/* Right Showcase Panel (always Midnight Obsidian styling) */
.setup-brand-col {
    display: flex;
    justify-content: center;
}

.setup-showcase {
    width: 100%;
    max-width: 480px;
    min-height: 540px;
    padding: 36px;
    border-radius: 20px;
    background: radial-gradient(circle at 65% 20%, rgba(16, 185, 129, 0.12), transparent 55%), #0B0F19;
    border: 1px solid #1F2937;
    color: #F9FAFB;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.setup-showcase__mark {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
}

.setup-showcase__triangle {
    font-size: 110px;
    line-height: 1;
    color: #10B981;
    opacity: 0.9;
}

.setup-showcase__eyebrow {
    margin: 0 0 6px;
    font-size: 12px;
    font-weight: 600;
    color: #10B981;
}

.setup-showcase__title {
    margin: 0 0 10px;
    font-size: 24px;
    font-weight: 700;
}

.setup-showcase__desc {
    margin: 0 0 20px;
    font-size: 14px;
    color: #9CA3AF;
    line-height: 1.55;
}

.setup-showcase__card {
    padding: 18px 20px;
    border-radius: 12px;
    background-color: #111827;
    border: 1px solid #2D3748;
}

.setup-showcase__card-title {
    margin: 0 0 6px;
    font-size: 15px;
    font-weight: 600;
}

.setup-showcase__card-desc {
    margin: 0;
    font-size: 13px;
    color: #9CA3AF;
}

@media (max-width: 960px) {
    .setup-grid {
        grid-template-columns: 1fr;
    }

    .setup-brand-col {
        display: none;
    }
}
</style>
