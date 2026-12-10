<template>
    <AppShell
        page-title="POS Terminal"
        active-route="pos"
        :user="currentUser"
        @navigate="handleNavigate"
        @lock="handleLock"
    >
        <template #top-actions>
            <BaseButton variant="outline" size="sm" @click="handleLock">
                <template #icon-left>
                    <Lock :size="14" />
                </template>
                Lock / PIN
            </BaseButton>
        </template>

        <div class="pos-grid">
            <!-- Left Panel: New M-Pesa Payment / Real-Time State Machine -->
            <BaseCard
                title="New M-Pesa Payment"
                :subtitle="paymentSubtitle"
                padding="lg"
            >
                <!-- Idle Payment Form (< 3 taps/clicks) -->
                <form
                    v-if="!activePayment"
                    class="pos-form"
                    @submit.prevent="handleSendStk"
                >
                    <BaseInput
                        ref="amountInputRef"
                        v-model="form.amount"
                        type="number"
                        label="Amount (KES)"
                        prefix="KES"
                        placeholder="0"
                        size="lg"
                        inputmode="decimal"
                        tabular-nums
                        autofocus
                        :error="errors.amount"
                        @enter="phoneInputRef?.focus()"
                    >
                        <template #label-right>
                            <span class="pos-step-hint">Step 1 of 3 · Enter advances</span>
                        </template>
                    </BaseInput>

                    <div class="pos-chips" aria-label="Quick amount additions">
                        <BaseButton
                            v-for="chip in quickAmountChips"
                            :key="chip"
                            variant="outline"
                            size="sm"
                            @click="addQuickAmount(chip)"
                        >
                            +{{ chip.toLocaleString('en-KE') }}
                        </BaseButton>
                    </div>

                    <div class="pos-phone-wrap">
                        <BaseInput
                            ref="phoneInputRef"
                            v-model="form.phone_number"
                            type="tel"
                            label="Customer Phone"
                            placeholder="0712 345 678 or 0112..."
                            inputmode="tel"
                            tabular-nums
                            :error="errors.phone_number"
                            @enter="handleSendStk"
                            @focus="showSuggestions = true"
                            @blur="hideSuggestionsDelayed"
                        >
                            <template #icon-left>
                                <Phone :size="16" />
                            </template>
                            <template v-if="normalizedPhone" #suffix>
                                <span class="pos-phone-valid tabular-nums">
                                    <CheckCircle2 :size="14" />
                                    {{ normalizedPhone }}
                                </span>
                            </template>
                        </BaseInput>

                        <!-- Contact Autocomplete Dropdown -->
                        <div
                            v-if="showSuggestions && contactSuggestions.length > 0"
                            class="pos-suggestions"
                            role="listbox"
                        >
                            <button
                                v-for="contact in contactSuggestions"
                                :key="contact.id"
                                type="button"
                                class="pos-suggestion-item"
                                @mousedown.prevent="selectSuggestedContact(contact)"
                            >
                                <span class="pos-suggestion-name">{{ contact.name }}</span>
                                <span class="pos-suggestion-phone tabular-nums">
                                    {{ contact.phone_number }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <!-- Collapsible Optional Fields -->
                    <div class="pos-optional">
                        <button
                            type="button"
                            class="pos-optional__toggle"
                            @click="showOptional = !showOptional"
                        >
                            <ChevronUp v-if="showOptional" :size="15" />
                            <ChevronDown v-else :size="15" />
                            <span>Customer name &amp; reference (optional)</span>
                        </button>

                        <div v-if="showOptional" class="pos-optional__fields">
                            <BaseInput
                                v-model="form.contact_name"
                                type="text"
                                label="Customer Name"
                                placeholder="e.g. Alice Maina"
                                :error="errors.contact_name"
                            />
                            <BaseInput
                                v-model="form.reference"
                                type="text"
                                label="Account Reference"
                                placeholder="e.g. INV-1042"
                                :error="errors.reference"
                            />
                        </div>
                    </div>

                    <p v-if="formError" class="pos-form-error">{{ formError }}</p>

                    <BaseButton
                        type="submit"
                        variant="primary"
                        size="lg"
                        block
                        :loading="sending"
                    >
                        <template #icon-left>
                            <Send :size="17" />
                        </template>
                        Send STK Push
                    </BaseButton>
                </form>

                <!-- Real-Time Payment State Machine -->
                <div v-else class="pos-state">
                    <!-- State 1: Pending -->
                    <template v-if="activePayment.status === 'pending'">
                        <div class="pos-state__badge pos-state__badge--pending">
                            <span class="pos-spinner" aria-hidden="true" />
                        </div>
                        <h3 class="pos-state__title">Waiting for Customer PIN</h3>
                        <p class="pos-state__summary tabular-nums">
                            {{ formatKes(activePayment.amount) }} → {{ activePayment.phone_number }}
                        </p>
                        <p class="pos-state__meta tabular-nums">
                            Elapsed: {{ formattedElapsed }} ·
                            {{ realtimeEnabled ? 'Live · WebSocket' : 'Live · Auto-sync' }}
                        </p>
                        <BaseButton
                            variant="outline"
                            size="md"
                            block
                            @click="resetForNextCustomer"
                        >
                            Start Another Payment (Esc)
                        </BaseButton>
                    </template>

                    <!-- State 2: Success -->
                    <template v-else-if="activePayment.status === 'success'">
                        <div class="pos-state__badge pos-state__badge--success">
                            <CheckCircle2 :size="32" />
                        </div>
                        <h3 class="pos-state__title">Payment Confirmed</h3>
                        <p class="pos-state__amount tabular-nums">
                            {{ formatKes(activePayment.amount) }}
                        </p>
                        <div v-if="activePayment.mpesa_receipt_number" class="pos-receipt-pill tabular-nums">
                            Receipt: {{ activePayment.mpesa_receipt_number }}
                        </div>
                        <p class="pos-state__meta">
                            {{ activePayment.contact_name || activePayment.phone_number }}
                            <span v-if="activePayment.contact_name" class="tabular-nums">
                                · {{ activePayment.phone_number }}
                            </span>
                        </p>
                        <BaseButton
                            variant="primary"
                            size="lg"
                            block
                            @click="resetForNextCustomer"
                        >
                            Next Customer (Enter)
                        </BaseButton>
                    </template>

                    <!-- State 3: Failed -->
                    <template v-else>
                        <div class="pos-state__badge pos-state__badge--failed">
                            <XCircle :size="32" />
                        </div>
                        <h3 class="pos-state__title">Payment Failed</h3>
                        <p class="pos-state__summary tabular-nums">
                            {{ formatKes(activePayment.amount) }} → {{ activePayment.phone_number }}
                        </p>
                        <p class="pos-state__error-desc">
                            {{ activePayment.mpesa_result_desc || 'The STK push request could not be completed.' }}
                        </p>
                        <div class="pos-state__actions">
                            <BaseButton
                                variant="primary"
                                size="md"
                                :loading="sending"
                                @click="retryActivePayment"
                            >
                                <template #icon-left>
                                    <RotateCcw :size="15" />
                                </template>
                                Retry STK Push
                            </BaseButton>
                            <BaseButton
                                variant="outline"
                                size="md"
                                @click="resetForNextCustomer"
                            >
                                Clear
                            </BaseButton>
                        </div>
                    </template>
                </div>
            </BaseCard>

            <!-- Right Panel: Live Branch Feed -->
            <BaseCard
                title="Live Branch Feed"
                :subtitle="feedSubtitle"
                padding="none"
            >
                <template #header-right>
                    <BaseButton
                        variant="outline"
                        size="sm"
                        @click="$router.push('/transactions')"
                    >
                        View All
                        <template #icon-right>
                            <ArrowUpRight :size="14" />
                        </template>
                    </BaseButton>
                </template>

                <div class="feed-controls">
                    <div class="feed-search">
                        <BaseInput
                            v-model="feedSearch"
                            type="text"
                            placeholder="Search phone, contact, or receipt..."
                        >
                            <template #icon-left>
                                <Search :size="15" />
                            </template>
                        </BaseInput>
                    </div>
                    <BaseSegmentedControl
                        v-model="feedStatus"
                        :options="feedStatusOptions"
                        size="sm"
                    />
                </div>

                <div v-if="feedLoading && feedTransactions.length === 0" class="feed-empty">
                    Loading branch activity...
                </div>

                <div v-else-if="feedTransactions.length === 0" class="feed-empty">
                    No matching transactions for {{ branchName }}.
                </div>

                <ul v-else class="feed-list">
                    <li
                        v-for="tx in feedTransactions"
                        :key="tx.id"
                        class="feed-item"
                    >
                        <div class="feed-item__left">
                            <div class="feed-item__top">
                                <span class="feed-item__phone tabular-nums">
                                    {{ tx.contact?.phone_number || '—' }}
                                </span>
                                <BaseBadge :variant="statusBadgeVariant(tx.status)">
                                    <template #icon>
                                        <CheckCircle2 v-if="tx.status === 'success'" :size="12" />
                                        <Clock v-else-if="tx.status === 'pending'" :size="12" />
                                        <XCircle v-else :size="12" />
                                    </template>
                                    {{ statusLabel(tx.status) }}
                                </BaseBadge>
                            </div>

                            <p class="feed-item__meta">
                                <span>{{ formatRelativeTime(tx.created_at) }}</span>
                                <span v-if="tx.contact?.name"> · {{ tx.contact.name }}</span>
                                <span
                                    v-if="tx.status === 'success' && tx.mpesa_receipt_number"
                                    class="feed-item__receipt tabular-nums"
                                >
                                    · {{ tx.mpesa_receipt_number }}
                                </span>
                                <span
                                    v-else-if="tx.status === 'failed' && tx.mpesa_result_desc"
                                    class="feed-item__fail-desc"
                                >
                                    · {{ tx.mpesa_result_desc }}
                                </span>
                            </p>
                        </div>

                        <div class="feed-item__right">
                            <BaseButton
                                v-if="tx.status === 'failed'"
                                variant="outline"
                                size="sm"
                                @click="loadIntoPaymentPad(tx)"
                            >
                                <template #icon-left>
                                    <RotateCcw :size="13" />
                                </template>
                                Retry
                            </BaseButton>
                            <span class="feed-item__amount tabular-nums">
                                {{ formatKes(tx.amount) }}
                            </span>
                        </div>
                    </li>
                </ul>
            </BaseCard>
        </div>
    </AppShell>
</template>

<script setup>
import { ref, reactive, computed, watch, nextTick, onMounted, onBeforeUnmount } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import {
    Lock,
    Phone,
    Send,
    ChevronDown,
    ChevronUp,
    ArrowUpRight,
    Search,
    CheckCircle2,
    Clock,
    XCircle,
    RotateCcw,
} from 'lucide-vue-next';
import {
    BaseBadge,
    BaseButton,
    BaseCard,
    BaseInput,
    BaseSegmentedControl,
} from '../components/ui';
import api, { getSafeErrorMessage } from '../services/api';
import {
    subscribeToBranch,
    subscribeToTransaction,
    isRealtimeConfigured,
} from '../services/echo';
import { normalizeKenyanPhone } from '../utils/kenyanPhone';
import { useAuth } from '../composables/useAuth';
import { useShellNavigation } from '../composables/useShellNavigation';
import { useToast } from '../composables/useToast';

const route = useRoute();
const router = useRouter();
const { user: currentUser } = useAuth();
const { handleNavigate, handleLock } = useShellNavigation();
const toast = useToast();

const amountInputRef = ref(null);
const phoneInputRef = ref(null);
const realtimeEnabled = computed(() => isRealtimeConfigured());

const branchName = computed(() => currentUser.value?.branch?.name || 'Active Branch');
const branchShortcode = computed(
    () => currentUser.value?.branch?.mpesa_shortcode_override_nullable || ''
);
const paymentSubtitle = computed(() =>
    branchShortcode.value
        ? `${branchName.value} · Shortcode ${branchShortcode.value}`
        : branchName.value
);
const feedSubtitle = computed(() => `Latest activity at ${branchName.value}`);

// --------------------------------------------------------------------------
// Left Panel: STK Push Form & State Machine
// --------------------------------------------------------------------------
const quickAmountChips = [100, 500, 1000, 2500];
const showOptional = ref(false);
const sending = ref(false);
const formError = ref('');

const form = reactive({
    amount: '',
    phone_number: '',
    contact_name: '',
    reference: '',
});

const errors = reactive({
    amount: '',
    phone_number: '',
    contact_name: '',
    reference: '',
});

const normalizedPhone = computed(() => normalizeKenyanPhone(form.phone_number));

function generateIdempotencyKey() {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return `stk-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`;
}

const checkoutIdempotencyKey = ref(generateIdempotencyKey());

watch([() => form.amount, () => form.phone_number], () => {
    checkoutIdempotencyKey.value = generateIdempotencyKey();
});

const activePayment = ref(null);
const elapsedSeconds = ref(0);
let elapsedTimer = null;
let fallbackPollTimer = null;
let fallbackStopTimeout = null;
let unsubBranch = () => {};
let unsubActiveTx = () => {};

const formattedElapsed = computed(() => {
    const mins = String(Math.floor(elapsedSeconds.value / 60)).padStart(2, '0');
    const secs = String(elapsedSeconds.value % 60).padStart(2, '0');
    return `${mins}:${secs}`;
});

function clearFormErrors() {
    formError.value = '';
    errors.amount = '';
    errors.phone_number = '';
    errors.contact_name = '';
    errors.reference = '';
}

function addQuickAmount(delta) {
    const current = Number(form.amount) || 0;
    form.amount = String(current + delta);
    errors.amount = '';
}

// Contact Autocomplete
const contactSuggestions = ref([]);
const showSuggestions = ref(false);
let suggestTimer = null;
let hideSuggestionsTimer = null;

watch(
    () => form.phone_number,
    (value) => {
        errors.phone_number = '';
        clearTimeout(suggestTimer);
        const trimmed = String(value || '').trim();
        if (trimmed.length < 3 || activePayment.value) {
            contactSuggestions.value = [];
            return;
        }
        suggestTimer = setTimeout(async () => {
            try {
                const { data } = await api.get('/api/v1/contacts', {
                    params: { search: trimmed, limit: 5 },
                });
                contactSuggestions.value = data.data || [];
            } catch {
                contactSuggestions.value = [];
            }
        }, 200);
    }
);

function selectSuggestedContact(contact) {
    form.phone_number = contact.phone_number;
    form.contact_name = contact.name;
    showOptional.value = true;
    showSuggestions.value = false;
    contactSuggestions.value = [];
}

function hideSuggestionsDelayed() {
    clearTimeout(hideSuggestionsTimer);
    hideSuggestionsTimer = setTimeout(() => {
        showSuggestions.value = false;
    }, 150);
}

// --------------------------------------------------------------------------
// Timers & Real-Time Subscriptions
// --------------------------------------------------------------------------
function stopTimersAndTxSub() {
    clearInterval(elapsedTimer);
    elapsedTimer = null;
    clearInterval(fallbackPollTimer);
    fallbackPollTimer = null;
    clearTimeout(fallbackStopTimeout);
    fallbackStopTimeout = null;
    unsubActiveTx();
    unsubActiveTx = () => {};
}

function startPendingTracking(txId, checkoutRequestId) {
    stopTimersAndTxSub();
    elapsedSeconds.value = 0;

    elapsedTimer = setInterval(() => {
        elapsedSeconds.value += 1;
    }, 1000);

    unsubActiveTx = subscribeToTransaction(txId, handleTransactionConfirmed);

    // Graceful fallback when Reverb isn't configured/running
    if (!isRealtimeConfigured() && checkoutRequestId) {
        fallbackPollTimer = setInterval(async () => {
            if (!activePayment.value || activePayment.value.status !== 'pending') {
                stopTimersAndTxSub();
                return;
            }
            try {
                const { data } = await api.get('/api/v1/transactions', {
                    params: { search: checkoutRequestId, per_page: 1 },
                });
                const latest = data.data?.[0];
                if (latest && String(latest.id) === String(txId) && latest.status !== 'pending') {
                    handleTransactionConfirmed(latest);
                }
            } catch {
                // Keep polling silently until timeout
            }
        }, 3000);

        fallbackStopTimeout = setTimeout(() => {
            clearInterval(fallbackPollTimer);
            fallbackPollTimer = null;
        }, 90000);
    }
}

async function dispatchStkPayload({ amount, phone_number, contact_name = '', reference = '' }) {
    clearFormErrors();
    const numericAmount = Number(amount);
    if (!numericAmount || numericAmount < 1) {
        errors.amount = 'Enter an amount of at least KES 1.';
        amountInputRef.value?.focus();
        return;
    }

    const canonicalPhone = normalizeKenyanPhone(phone_number);
    if (!canonicalPhone) {
        errors.phone_number = 'Enter a valid Kenyan phone number (07xx, 01xx, or 254...).';
        phoneInputRef.value?.focus();
        return;
    }

    sending.value = true;
    showSuggestions.value = false;

    const payload = {
        amount: numericAmount,
        phone_number: canonicalPhone,
    };
    if (contact_name.trim()) payload.contact_name = contact_name.trim();
    if (reference.trim()) payload.reference = reference.trim();

    try {
        const { data } = await api.post('/api/v1/mpesa/stkpush', payload, {
            headers: {
                'Idempotency-Key': checkoutIdempotencyKey.value,
            },
        });
        const txData = data.data || {};

        activePayment.value = {
            id: txData.transaction_id,
            checkout_request_id: txData.checkout_request_id,
            amount: numericAmount,
            phone_number: canonicalPhone,
            contact_name: contact_name.trim(),
            reference: reference.trim(),
            status: 'pending',
            mpesa_receipt_number: null,
            mpesa_result_desc: '',
        };

        startPendingTracking(txData.transaction_id, txData.checkout_request_id);
        toast.info('STK Push Sent', `Prompt sent to ${canonicalPhone}`);
        fetchFeed(true);
    } catch (err) {
        const res = err.response;
        if (res?.status === 422 && res.data?.errors) {
            errors.amount = res.data.errors.amount?.[0] || '';
            errors.phone_number = res.data.errors.phone_number?.[0] || '';
            errors.contact_name = res.data.errors.contact_name?.[0] || '';
            errors.reference = res.data.errors.reference?.[0] || '';
        } else if (res?.status === 400 && res.data?.data?.transaction_id) {
            activePayment.value = {
                id: res.data.data.transaction_id,
                checkout_request_id: res.data.data.checkout_request_id,
                amount: numericAmount,
                phone_number: canonicalPhone,
                contact_name: contact_name.trim(),
                reference: reference.trim(),
                status: 'failed',
                mpesa_receipt_number: null,
                mpesa_result_desc: res.data.message || 'STK Push rejected by Safaricom.',
            };
            fetchFeed(true);
        } else {
            formError.value = getSafeErrorMessage(err, 'Could not initiate STK push.');
        }
    } finally {
        sending.value = false;
    }
}

function handleSendStk() {
    if (sending.value) return;
    dispatchStkPayload(form);
}

function retryActivePayment() {
    if (!activePayment.value || sending.value) return;
    checkoutIdempotencyKey.value = generateIdempotencyKey();
    dispatchStkPayload({
        amount: activePayment.value.amount,
        phone_number: activePayment.value.phone_number,
        contact_name: activePayment.value.contact_name || '',
        reference: activePayment.value.reference || '',
    });
}

function resetForNextCustomer() {
    stopTimersAndTxSub();
    activePayment.value = null;
    form.amount = '';
    form.phone_number = '';
    form.contact_name = '';
    form.reference = '';
    showOptional.value = false;
    checkoutIdempotencyKey.value = generateIdempotencyKey();
    clearFormErrors();
    nextTick(() => amountInputRef.value?.focus());
}

function loadIntoPaymentPad(tx) {
    stopTimersAndTxSub();
    activePayment.value = null;
    clearFormErrors();
    form.amount = tx.amount ? String(Number(tx.amount)) : '';
    form.phone_number = tx.contact?.phone_number || '';
    form.contact_name = tx.contact?.name || '';
    form.reference = '';
    showOptional.value = Boolean(form.contact_name);
    checkoutIdempotencyKey.value = generateIdempotencyKey();
    nextTick(() => {
        if (!form.amount) {
            amountInputRef.value?.focus();
        } else {
            phoneInputRef.value?.focus();
        }
    });
}

// --------------------------------------------------------------------------
// Right Panel: Live Branch Feed
// --------------------------------------------------------------------------
const feedTransactions = ref([]);
const feedLoading = ref(true);
const feedSearch = ref('');
const feedStatus = ref('');

const feedStatusOptions = [
    { value: '', label: 'All' },
    { value: 'success', label: 'Paid' },
    { value: 'pending', label: 'Pending' },
    { value: 'failed', label: 'Failed' },
];

async function fetchFeed(silent = false) {
    if (!silent) {
        feedLoading.value = true;
    }
    try {
        const params = { per_page: 15 };
        if (feedSearch.value.trim()) {
            params.search = feedSearch.value.trim();
        }
        if (feedStatus.value) {
            params.status = feedStatus.value;
        }
        const { data } = await api.get('/api/v1/transactions', { params });
        feedTransactions.value = data.data || [];
    } catch {
        // Silent refresh avoids noisy toasts on background feed updates
    } finally {
        feedLoading.value = false;
    }
}

let feedSearchTimer = null;
watch(feedSearch, () => {
    clearTimeout(feedSearchTimer);
    feedSearchTimer = setTimeout(() => fetchFeed(false), 250);
});

watch(feedStatus, () => fetchFeed(false));

function handleTransactionConfirmed(payload) {
    if (!payload?.id) return;

    // Update matching row in Live Branch Feed in-place (preserving eager-loaded contact/branch/user)
    const idx = feedTransactions.value.findIndex((tx) => String(tx.id) === String(payload.id));
    if (idx !== -1) {
        const existing = feedTransactions.value[idx];
        feedTransactions.value[idx] = {
            ...existing,
            status: payload.status,
            mpesa_receipt_number: payload.mpesa_receipt_number ?? existing.mpesa_receipt_number,
            mpesa_result_code: payload.mpesa_result_code ?? existing.mpesa_result_code,
            mpesa_result_desc: payload.mpesa_result_desc ?? existing.mpesa_result_desc,
            paid_at: payload.paid_at ?? existing.paid_at,
        };
    } else {
        fetchFeed(true);
    }

    // Transition active payment card if this event matches the current push
    if (activePayment.value && String(activePayment.value.id) === String(payload.id)) {
        activePayment.value = {
            ...activePayment.value,
            status: payload.status,
            mpesa_receipt_number: payload.mpesa_receipt_number || null,
            mpesa_result_desc: payload.mpesa_result_desc || '',
        };
        stopTimersAndTxSub();

        if (payload.status === 'success') {
            toast.success(
                'Payment Confirmed',
                payload.mpesa_receipt_number
                    ? `Receipt ${payload.mpesa_receipt_number}`
                    : formatKes(activePayment.value.amount)
            );
        } else if (payload.status === 'failed') {
            toast.warning('Payment Failed', payload.mpesa_result_desc || 'Transaction did not complete.');
        }
    }
}

// --------------------------------------------------------------------------
// Query Prefill, Keyboard Shortcuts & Lifecycle
// --------------------------------------------------------------------------
function applyQueryPrefill() {
    const { phone, name, amount } = route.query;
    if (!phone && !name && !amount) return;

    if (amount) form.amount = String(amount);
    if (phone) form.phone_number = String(phone);
    if (name) {
        form.contact_name = String(name);
        showOptional.value = true;
    }

    router.replace({ path: '/' });
    nextTick(() => {
        if (!form.amount) {
            amountInputRef.value?.focus();
        } else if (!form.phone_number) {
            phoneInputRef.value?.focus();
        }
    });
}

function handlePosKeydown(event) {
    if (event.key === 'Escape') {
        resetForNextCustomer();
        return;
    }

    if (
        event.key === 'Enter' &&
        activePayment.value &&
        activePayment.value.status === 'success'
    ) {
        event.preventDefault();
        resetForNextCustomer();
    }
}

watch(
    () => currentUser.value?.branch_id,
    (branchId) => {
        unsubBranch();
        unsubBranch = subscribeToBranch(branchId, handleTransactionConfirmed);
    },
    { immediate: true }
);

onMounted(() => {
    applyQueryPrefill();
    fetchFeed(false);
    window.addEventListener('keydown', handlePosKeydown);
});

onBeforeUnmount(() => {
    stopTimersAndTxSub();
    unsubBranch();
    clearTimeout(suggestTimer);
    clearTimeout(hideSuggestionsTimer);
    clearTimeout(feedSearchTimer);
    window.removeEventListener('keydown', handlePosKeydown);
});

// --------------------------------------------------------------------------
// Formatters
// --------------------------------------------------------------------------
function statusBadgeVariant(status) {
    if (status === 'success') return 'success';
    if (status === 'pending') return 'pending';
    return 'failed';
}

function statusLabel(status) {
    if (status === 'success') return 'Paid';
    if (status === 'pending') return 'Pending';
    return 'Failed';
}

function formatKes(value) {
    const num = Number(value || 0);
    const hasFraction = Math.abs(num % 1) > 0.001;
    return `KES ${num.toLocaleString('en-KE', {
        minimumFractionDigits: hasFraction ? 2 : 0,
        maximumFractionDigits: 2,
    })}`;
}

function formatRelativeTime(isoString) {
    if (!isoString) return 'Just now';
    const diffSec = Math.max(0, Math.floor((Date.now() - new Date(isoString).getTime()) / 1000));
    if (diffSec < 60) return 'Just now';
    const diffMin = Math.floor(diffSec / 60);
    if (diffMin < 60) return `${diffMin}m ago`;
    const diffHr = Math.floor(diffMin / 60);
    if (diffHr < 24) return `${diffHr}h ago`;
    return new Date(isoString).toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
    });
}
</script>

<style scoped>
.pos-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    align-items: start;
}

.pos-form {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.pos-step-hint {
    font-size: 12px;
    color: var(--text-secondary);
}

.pos-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.pos-phone-wrap {
    position: relative;
}

.pos-phone-valid {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
    background-color: var(--status-success-bg);
    color: var(--status-success-fg);
}

.pos-suggestions {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 25;
    background-color: var(--bg-surface);
    border: 1px solid var(--border-subtle);
    border-radius: 10px;
    overflow: hidden;
}

.pos-suggestion-item {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border: none;
    border-bottom: 1px solid var(--border-subtle);
    background: transparent;
    color: var(--text-primary);
    font-family: inherit;
    font-size: 13px;
    text-align: left;
    cursor: pointer;
}

.pos-suggestion-item:last-child {
    border-bottom: none;
}

.pos-suggestion-item:hover {
    background-color: var(--bg-elevated);
}

.pos-suggestion-name {
    font-weight: 600;
}

.pos-suggestion-phone {
    font-size: 12px;
    color: var(--text-secondary);
}

.pos-optional {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.pos-optional__toggle {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    border: none;
    background: transparent;
    color: var(--text-secondary);
    font-family: inherit;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    padding: 2px 0;
    align-self: flex-start;
}

.pos-optional__toggle:hover {
    color: var(--text-primary);
}

.pos-optional__fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.pos-form-error {
    margin: 0;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 13px;
    background-color: var(--status-failed-bg);
    color: var(--status-failed-fg);
}

/* Payment State Machine */
.pos-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 12px;
    padding: 20px 8px 8px;
}

.pos-state__badge {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.pos-state__badge--pending {
    background-color: var(--status-pending-bg);
    color: var(--status-pending-fg);
}

.pos-state__badge--success {
    background-color: var(--status-success-bg);
    color: var(--status-success-fg);
}

.pos-state__badge--failed {
    background-color: var(--status-failed-bg);
    color: var(--status-failed-fg);
}

.pos-spinner {
    width: 28px;
    height: 28px;
    border: 3px solid currentColor;
    border-right-color: transparent;
    border-radius: 50%;
    animation: pos-spin 0.7s linear infinite;
}

@keyframes pos-spin {
    to {
        transform: rotate(360deg);
    }
}

.pos-state__title {
    margin: 4px 0 0;
    font-size: 20px;
    font-weight: 700;
}

.pos-state__amount {
    margin: 0;
    font-size: 26px;
    font-weight: 700;
    color: var(--status-success-fg);
}

.pos-state__summary {
    margin: 0;
    font-size: 15px;
    font-weight: 600;
    color: var(--text-primary);
}

.pos-receipt-pill {
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 13px;
    font-weight: 600;
    background-color: var(--bg-elevated);
    border: 1px solid var(--border-subtle);
}

.pos-state__meta {
    margin: 0 0 8px;
    font-size: 13px;
    color: var(--text-secondary);
}

.pos-state__error-desc {
    margin: 0 0 8px;
    font-size: 13px;
    color: var(--status-failed-fg);
}

.pos-state__actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    width: 100%;
}

/* Right Panel: Live Branch Feed */
.feed-controls {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 16px 20px 14px;
    border-bottom: 1px solid var(--border-subtle);
    flex-wrap: wrap;
}

.feed-search {
    flex: 1;
    min-width: 180px;
}

.feed-empty {
    padding: 36px 20px;
    text-align: center;
    font-size: 13px;
    color: var(--text-secondary);
}

.feed-list {
    list-style: none;
    margin: 0;
    padding: 0;
}

.feed-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 20px;
    border-bottom: 1px solid var(--border-subtle);
}

.feed-item:last-child {
    border-bottom: none;
}

.feed-item__left {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
}

.feed-item__top {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.feed-item__phone {
    font-size: 14px;
    font-weight: 700;
    color: var(--text-primary);
}

.feed-item__meta {
    margin: 0;
    font-size: 12px;
    color: var(--text-secondary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.feed-item__receipt {
    color: var(--text-primary);
    font-weight: 600;
}

.feed-item__fail-desc {
    color: var(--status-failed-fg);
}

.feed-item__right {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}

.feed-item__amount {
    font-size: 14px;
    font-weight: 700;
    color: var(--text-primary);
}

@media (max-width: 960px) {
    .pos-grid {
        grid-template-columns: 1fr;
    }

    .pos-optional__fields {
        grid-template-columns: 1fr;
    }
}
</style>
