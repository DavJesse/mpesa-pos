<template>
    <AppShell
        page-title="Daraja M-Pesa Settings"
        active-route="admin-settings"
        :user="user"
        @navigate="handleNavigate"
        @lock="handleLock"
    >
        <template #top-actions>
            <BaseButton variant="primary" size="sm" @click="goToPos">
                <template #icon-left>
                    <Zap :size="14" />
                </template>
                New Charge
            </BaseButton>
        </template>

        <div class="settings-container">
            <header class="settings-header">
                <div>
                    <h1 class="settings-title">Daraja M-Pesa Settings</h1>
                    <p class="settings-subtitle">
                        Encrypted Safaricom Daraja API credentials and callback webhook endpoint
                    </p>
                </div>

                <BaseBadge
                    v-if="!loading"
                    :variant="configured ? 'success' : 'pending'"
                    size="md"
                >
                    <template #icon>
                        <ShieldCheck v-if="configured" :size="14" />
                    </template>
                    {{ statusLabel }}
                </BaseBadge>
            </header>

            <BaseCard padding="lg">
                <div v-if="loading" class="settings-loading">
                    <div class="settings-skeleton settings-skeleton--row" />
                    <div class="settings-skeleton settings-skeleton--field" />
                    <div class="settings-skeleton settings-skeleton--field" />
                    <div class="settings-skeleton settings-skeleton--field" />
                </div>

                <form v-else class="settings-form" @submit.prevent="handleSave">
                    <!-- Environment & Shortcode Type -->
                    <div class="settings-split">
                        <div class="settings-control">
                            <label class="settings-control__label">Daraja Environment</label>
                            <BaseSegmentedControl
                                v-model="form.env"
                                :options="envOptions"
                                block
                            />
                        </div>

                        <div class="settings-control">
                            <label class="settings-control__label">Shortcode Type</label>
                            <BaseSegmentedControl
                                v-model="form.shortcode_type"
                                :options="shortcodeTypeOptions"
                                block
                            />
                        </div>
                    </div>

                    <div class="settings-divider" />

                    <!-- API Credentials Header -->
                    <div class="settings-section-head">
                        <h2 class="settings-section-title">API Credentials</h2>
                        <button
                            v-if="configured"
                            type="button"
                            class="settings-toggle-btn"
                            @click="toggleEditSecrets"
                        >
                            <EyeOff v-if="editingSecrets" :size="14" />
                            <Eye v-else :size="14" />
                            <span>{{ editingSecrets ? 'Cancel secret edits' : 'Edit secrets' }}</span>
                        </button>
                    </div>

                    <BaseInput
                        v-model="form.shortcode"
                        type="text"
                        label="Business Shortcode"
                        placeholder="174379"
                        inputmode="numeric"
                        tabular-nums
                        :error="errors.shortcode"
                    />

                    <!-- Read-only Masked View (when configured & not editing secrets) -->
                    <template v-if="configured && !editingSecrets">
                        <BaseInput
                            :model-value="masked.consumer_key_masked || '••••••••'"
                            type="text"
                            label="Consumer Key"
                            readonly
                            tabular-nums
                        >
                            <template #icon-left>
                                <KeyRound :size="15" />
                            </template>
                        </BaseInput>

                        <BaseInput
                            :model-value="masked.consumer_secret_masked || '••••••••'"
                            type="text"
                            label="Consumer Secret"
                            readonly
                            tabular-nums
                        >
                            <template #icon-left>
                                <KeyRound :size="15" />
                            </template>
                        </BaseInput>

                        <BaseInput
                            :model-value="masked.passkey_masked || '••••••••'"
                            type="text"
                            label="Lipa Na M-Pesa Passkey"
                            readonly
                            tabular-nums
                        >
                            <template #icon-left>
                                <KeyRound :size="15" />
                            </template>
                        </BaseInput>
                    </template>

                    <!-- Editable Secret Inputs -->
                    <template v-else>
                        <BaseInput
                            v-model="form.consumer_key"
                            :type="reveal.consumer_key ? 'text' : 'password'"
                            label="Consumer Key"
                            :placeholder="configured ? 'Leave blank to keep existing Consumer Key' : 'Enter Daraja Consumer Key'"
                            :error="errors.consumer_key"
                            autocomplete="off"
                        >
                            <template #icon-left>
                                <KeyRound :size="15" />
                            </template>
                            <template #suffix>
                                <button
                                    type="button"
                                    class="settings-eye-btn"
                                    :aria-label="reveal.consumer_key ? 'Hide Consumer Key' : 'Show Consumer Key'"
                                    @click="reveal.consumer_key = !reveal.consumer_key"
                                >
                                    <EyeOff v-if="reveal.consumer_key" :size="15" />
                                    <Eye v-else :size="15" />
                                </button>
                            </template>
                        </BaseInput>

                        <BaseInput
                            v-model="form.consumer_secret"
                            :type="reveal.consumer_secret ? 'text' : 'password'"
                            label="Consumer Secret"
                            :placeholder="configured ? 'Leave blank to keep existing Consumer Secret' : 'Enter Daraja Consumer Secret'"
                            :error="errors.consumer_secret"
                            autocomplete="off"
                        >
                            <template #icon-left>
                                <KeyRound :size="15" />
                            </template>
                            <template #suffix>
                                <button
                                    type="button"
                                    class="settings-eye-btn"
                                    :aria-label="reveal.consumer_secret ? 'Hide Consumer Secret' : 'Show Consumer Secret'"
                                    @click="reveal.consumer_secret = !reveal.consumer_secret"
                                >
                                    <EyeOff v-if="reveal.consumer_secret" :size="15" />
                                    <Eye v-else :size="15" />
                                </button>
                            </template>
                        </BaseInput>

                        <BaseInput
                            v-model="form.passkey"
                            :type="reveal.passkey ? 'text' : 'password'"
                            label="Lipa Na M-Pesa Passkey"
                            :placeholder="configured ? 'Leave blank to keep existing Passkey' : 'Enter Lipa Na M-Pesa Online Passkey'"
                            :error="errors.passkey"
                            autocomplete="off"
                        >
                            <template #icon-left>
                                <KeyRound :size="15" />
                            </template>
                            <template #suffix>
                                <button
                                    type="button"
                                    class="settings-eye-btn"
                                    :aria-label="reveal.passkey ? 'Hide Passkey' : 'Show Passkey'"
                                    @click="reveal.passkey = !reveal.passkey"
                                >
                                    <EyeOff v-if="reveal.passkey" :size="15" />
                                    <Eye v-else :size="15" />
                                </button>
                            </template>
                        </BaseInput>
                    </template>

                    <div class="settings-divider" />

                    <!-- Auto-generated Webhook Callback URL -->
                    <div class="settings-webhook">
                        <div class="settings-webhook__row">
                            <div class="settings-webhook__input">
                                <BaseInput
                                    :model-value="callbackUrl"
                                    type="text"
                                    label="Webhook Callback URL (Auto-generated)"
                                    placeholder="Auto-generated after saving credentials"
                                    readonly
                                    tabular-nums
                                />
                            </div>
                            <BaseButton
                                variant="outline"
                                size="md"
                                :disabled="!callbackUrl"
                                @click="handleCopyUrl"
                            >
                                <template #icon-left>
                                    <Check v-if="copied" :size="15" />
                                    <Copy v-else :size="15" />
                                </template>
                                {{ copied ? 'Copied' : 'Copy URL' }}
                            </BaseButton>
                        </div>
                        <p class="settings-webhook__hint">
                            Safaricom posts STK Push confirmation payloads to this encrypted tenant endpoint.
                        </p>
                    </div>

                    <p v-if="formError" class="settings-error">{{ formError }}</p>

                    <footer class="settings-footer">
                        <span class="settings-updated tabular-nums">
                            <template v-if="formattedUpdatedAt">
                                Last updated {{ formattedUpdatedAt }}
                            </template>
                        </span>

                        <BaseButton
                            type="submit"
                            variant="secondary"
                            size="lg"
                            :loading="saving"
                        >
                            Save Daraja Credentials
                        </BaseButton>
                    </footer>
                </form>
            </BaseCard>
        </div>
    </AppShell>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { Zap, ShieldCheck, KeyRound, Eye, EyeOff, Copy, Check } from 'lucide-vue-next';
import {
    BaseBadge,
    BaseButton,
    BaseCard,
    BaseInput,
    BaseSegmentedControl,
} from '../components/ui';
import api, { getSafeErrorMessage } from '../services/api';
import { useAuth } from '../composables/useAuth';
import { useShellNavigation } from '../composables/useShellNavigation';
import { useToast } from '../composables/useToast';

const { user } = useAuth();
const { handleNavigate, goToPos, handleLock } = useShellNavigation();
const toast = useToast();

const envOptions = [
    { value: 'sandbox', label: 'Sandbox' },
    { value: 'production', label: 'Production' },
];

const shortcodeTypeOptions = [
    { value: 'paybill', label: 'Paybill' },
    { value: 'till', label: 'Buy Goods (Till)' },
];

const loading = ref(true);
const saving = ref(false);
const configured = ref(false);
const editingSecrets = ref(false);
const copied = ref(false);
const formError = ref('');
const callbackUrl = ref('');
const updatedAt = ref('');

const form = reactive({
    env: 'sandbox',
    shortcode_type: 'paybill',
    shortcode: '',
    consumer_key: '',
    consumer_secret: '',
    passkey: '',
});

const masked = reactive({
    consumer_key_masked: '',
    consumer_secret_masked: '',
    passkey_masked: '',
});

const reveal = reactive({
    consumer_key: false,
    consumer_secret: false,
    passkey: false,
});

const errors = reactive({
    shortcode: '',
    consumer_key: '',
    consumer_secret: '',
    passkey: '',
});

const statusLabel = computed(() => {
    if (!configured.value) return 'Not Configured';
    return form.env === 'production' ? 'Active · Production' : 'Active · Sandbox';
});

const formattedUpdatedAt = computed(() => {
    if (!updatedAt.value) return '';
    try {
        return new Date(updatedAt.value).toLocaleString();
    } catch {
        return '';
    }
});

function clearErrors() {
    formError.value = '';
    errors.shortcode = '';
    errors.consumer_key = '';
    errors.consumer_secret = '';
    errors.passkey = '';
}

function resetSecretInputs() {
    form.consumer_key = '';
    form.consumer_secret = '';
    form.passkey = '';
    reveal.consumer_key = false;
    reveal.consumer_secret = false;
    reveal.passkey = false;
}

function toggleEditSecrets() {
    editingSecrets.value = !editingSecrets.value;
    if (!editingSecrets.value) {
        resetSecretInputs();
        clearErrors();
    }
}

function applyResponseData(data) {
    if (!data) return;
    form.shortcode = data.shortcode || '';
    form.env = data.env || 'sandbox';
    form.shortcode_type = data.shortcode_type || 'paybill';
    masked.consumer_key_masked = data.consumer_key_masked || '';
    masked.consumer_secret_masked = data.consumer_secret_masked || '';
    masked.passkey_masked = data.passkey_masked || '';
    callbackUrl.value = data.callback_url || '';
    updatedAt.value = data.updated_at || '';
}

async function fetchSettings() {
    loading.value = true;
    clearErrors();
    try {
        const { data } = await api.get('/api/v1/admin/settings/mpesa');
        configured.value = Boolean(data.configured);
        if (data.configured && data.data) {
            applyResponseData(data.data);
            editingSecrets.value = false;
        } else {
            editingSecrets.value = true;
        }
    } catch (err) {
        formError.value = getSafeErrorMessage(err, 'Unable to load Daraja settings.');
    } finally {
        loading.value = false;
    }
}

async function handleSave() {
    clearErrors();
    saving.value = true;

    const payload = {
        shortcode: form.shortcode,
        env: form.env,
        shortcode_type: form.shortcode_type,
    };

    if (!configured.value || form.consumer_key.trim()) {
        payload.consumer_key = form.consumer_key;
    }
    if (!configured.value || form.consumer_secret.trim()) {
        payload.consumer_secret = form.consumer_secret;
    }
    if (!configured.value || form.passkey.trim()) {
        payload.passkey = form.passkey;
    }

    try {
        const { data } = await api.post('/api/v1/admin/settings/mpesa', payload);
        configured.value = true;
        editingSecrets.value = false;
        resetSecretInputs();
        applyResponseData(data.data);
        toast.success('Daraja settings saved', data.message || '');
    } catch (err) {
        const res = err.response;
        if (res?.status === 422 && res.data?.errors) {
            errors.shortcode = res.data.errors.shortcode?.[0] || '';
            errors.consumer_key = res.data.errors.consumer_key?.[0] || '';
            errors.consumer_secret = res.data.errors.consumer_secret?.[0] || '';
            errors.passkey = res.data.errors.passkey?.[0] || '';

            if (errors.consumer_key || errors.consumer_secret || errors.passkey) {
                editingSecrets.value = true;
            }
        } else {
            formError.value = getSafeErrorMessage(err, 'Unable to save Daraja settings.');
        }
    } finally {
        saving.value = false;
    }
}

async function handleCopyUrl() {
    if (!callbackUrl.value) return;

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(callbackUrl.value);
        } else {
            const textarea = document.createElement('textarea');
            textarea.value = callbackUrl.value;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'absolute';
            textarea.style.left = '-9999px';
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
        }

        copied.value = true;
        toast.success('Callback URL copied');
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch {
        toast.error('Copy failed', 'Please select and copy the URL manually.');
    }
}

onMounted(fetchSettings);
</script>

<style scoped>
.settings-container {
    max-width: 740px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.settings-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.settings-title {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.settings-subtitle {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--text-secondary);
}

.settings-loading {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.settings-skeleton {
    border-radius: 8px;
    background-color: var(--bg-elevated);
    opacity: 0.7;
}

.settings-skeleton--row {
    height: 44px;
}

.settings-skeleton--field {
    height: 52px;
}

.settings-form {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.settings-split {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.settings-control {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.settings-control__label {
    font-size: 13px;
    font-weight: 500;
    color: var(--text-primary);
}

.settings-divider {
    height: 1px;
    background-color: var(--border-subtle);
}

.settings-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.settings-section-title {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
    color: var(--text-primary);
}

.settings-toggle-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: none;
    background: transparent;
    color: var(--text-secondary);
    font-family: inherit;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    padding: 4px 6px;
    border-radius: 6px;
}

.settings-toggle-btn:hover {
    background-color: var(--bg-elevated);
    color: var(--text-primary);
}

.settings-eye-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: transparent;
    color: var(--text-secondary);
    cursor: pointer;
    padding: 4px;
}

.settings-webhook {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.settings-webhook__row {
    display: flex;
    align-items: flex-end;
    gap: 10px;
}

.settings-webhook__input {
    flex: 1;
    min-width: 0;
}

.settings-webhook__hint {
    margin: 0;
    font-size: 12px;
    color: var(--text-secondary);
}

.settings-error {
    margin: 0;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 13px;
    background-color: var(--status-failed-bg);
    color: var(--status-failed-fg);
}

.settings-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding-top: 6px;
}

.settings-updated {
    font-size: 12px;
    color: var(--text-secondary);
}

@media (max-width: 640px) {
    .settings-split {
        grid-template-columns: 1fr;
    }

    .settings-webhook__row {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>
