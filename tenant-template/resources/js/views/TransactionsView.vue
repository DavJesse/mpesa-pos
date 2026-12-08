<template>
    <AppShell
        page-title="Transactions Ledger"
        active-route="transactions"
        :user="currentUser"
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

        <div class="tx-container">
            <!-- Header -->
            <header class="tx-header">
                <div>
                    <h1 class="tx-title">Transactions Ledger</h1>
                    <p class="tx-subtitle">{{ scopeSubtitle }}</p>
                </div>

                <BaseButton
                    v-if="isAdmin"
                    variant="outline"
                    size="md"
                    :loading="exporting"
                    @click="handleExportCsv"
                >
                    <template #icon-left>
                        <Download :size="15" />
                    </template>
                    Export CSV
                </BaseButton>
            </header>

            <!-- Filter Bar -->
            <BaseCard padding="sm">
                <div :class="['tx-filters', { 'tx-filters--admin': isAdmin }]">
                    <BaseInput
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search receipt #, phone, or customer.."
                    >
                        <template #icon-left>
                            <Search :size="16" />
                        </template>
                    </BaseInput>

                    <BaseSelect
                        v-model="statusFilter"
                        :options="statusOptions"
                        placeholder="Status: All"
                    />

                    <BaseSelect
                        v-if="isAdmin"
                        v-model="branchFilter"
                        :options="branchOptions"
                        placeholder="All Branches"
                    />

                    <BaseSelect
                        v-model="datePreset"
                        :options="datePresetOptions"
                    />
                </div>

                <div v-if="datePreset === 'custom'" class="tx-custom-dates">
                    <BaseInput
                        v-model="customFrom"
                        type="date"
                        label="From Date"
                    />
                    <BaseInput
                        v-model="customTo"
                        type="date"
                        label="To Date"
                    />
                </div>
            </BaseCard>

            <!-- KPI Summary Strip -->
            <section class="tx-stats-grid" aria-label="Filtered transaction summary">
                <BaseStatCard
                    label="Total Collected"
                    :value="formatKes(summary.total_collected)"
                    tone="success"
                />
                <BaseStatCard
                    label="Confirmed Payments"
                    :value="summary.confirmed_count"
                    tone="default"
                />
                <BaseStatCard
                    label="Pending Prompts"
                    :value="summary.pending_count"
                    tone="pending"
                />
                <BaseStatCard
                    label="Failed / Cancelled"
                    :value="summary.failed_count"
                    tone="failed"
                />
            </section>

            <!-- Ledger Table -->
            <BaseTable
                :columns="columns"
                :rows="transactions"
                :loading="loading"
                :pagination="pagination"
                empty-title="No transactions found"
                empty-description="No transactions match the active filters. Try switching the date range to All Time."
                @page-change="fetchTransactions"
            >
                <template #cell-created_at="{ row }">
                    <div class="tx-two-line">
                        <span class="tx-primary-text tabular-nums">{{ formatTime(row.created_at) }}</span>
                        <span class="tx-secondary-text">{{ formatRelativeTime(row.created_at) }}</span>
                    </div>
                </template>

                <template #cell-customer="{ row }">
                    <div class="tx-two-line">
                        <span class="tx-primary-text tabular-nums">
                            {{ row.contact?.phone_number || '—' }}
                        </span>
                        <span class="tx-secondary-text">
                            {{ row.contact?.name || 'Walk-in Customer' }}
                        </span>
                    </div>
                </template>

                <template #cell-amount="{ row }">
                    <span class="tx-amount tabular-nums">{{ formatKes(row.amount) }}</span>
                </template>

                <template #cell-status="{ row }">
                    <BaseBadge :variant="statusBadgeVariant(row.status)">
                        <template #icon>
                            <CheckCircle2 v-if="row.status === 'success'" :size="13" />
                            <Clock v-else-if="row.status === 'pending'" :size="13" />
                            <XCircle v-else :size="13" />
                        </template>
                        {{ statusLabel(row.status) }}
                    </BaseBadge>
                </template>

                <template #cell-mpesa_receipt_number="{ row }">
                    <span class="tx-receipt tabular-nums">
                        {{ row.mpesa_receipt_number || '—' }}
                    </span>
                </template>

                <template #cell-branch_teller="{ row }">
                    <div class="tx-two-line">
                        <span class="tx-primary-text">{{ row.branch?.name || '—' }}</span>
                        <span class="tx-secondary-text">{{ row.user?.name || 'System' }}</span>
                    </div>
                </template>

                <template #cell-actions="{ row }">
                    <div class="tx-row-actions">
                        <BaseButton
                            v-if="row.status === 'failed'"
                            variant="outline"
                            size="sm"
                            @click="retryTransaction(row)"
                        >
                            <template #icon-left>
                                <RotateCcw :size="13" />
                            </template>
                            Retry
                        </BaseButton>

                        <BaseButton
                            variant="ghost"
                            size="sm"
                            @click="selectedTx = row"
                        >
                            <template #icon-left>
                                <Eye :size="13" />
                            </template>
                            Details
                        </BaseButton>
                    </div>
                </template>
            </BaseTable>
        </div>

        <!-- Transaction Details Modal -->
        <BaseModal
            :open="Boolean(selectedTx)"
            title="Transaction Details"
            subtitle="Safaricom STK Push audit log and settlement metadata."
            size="md"
            @close="selectedTx = null"
        >
            <div v-if="selectedTx" class="tx-detail-body">
                <div class="tx-detail-hero">
                    <div>
                        <span class="tx-detail-label">Amount</span>
                        <p class="tx-detail-amount tabular-nums">{{ formatKes(selectedTx.amount) }}</p>
                    </div>
                    <BaseBadge :variant="statusBadgeVariant(selectedTx.status)" size="md">
                        <template #icon>
                            <CheckCircle2 v-if="selectedTx.status === 'success'" :size="14" />
                            <Clock v-else-if="selectedTx.status === 'pending'" :size="14" />
                            <XCircle v-else :size="14" />
                        </template>
                        {{ statusLabel(selectedTx.status) }}
                    </BaseBadge>
                </div>

                <dl class="tx-detail-grid">
                    <div class="tx-detail-item">
                        <dt>Customer Name</dt>
                        <dd>{{ selectedTx.contact?.name || '—' }}</dd>
                    </div>
                    <div class="tx-detail-item">
                        <dt>Customer Phone</dt>
                        <dd class="tabular-nums">{{ selectedTx.contact?.phone_number || '—' }}</dd>
                    </div>
                    <div class="tx-detail-item">
                        <dt>M-Pesa Receipt #</dt>
                        <dd class="tabular-nums">{{ selectedTx.mpesa_receipt_number || '—' }}</dd>
                    </div>
                    <div class="tx-detail-item">
                        <dt>Branch</dt>
                        <dd>{{ selectedTx.branch?.name || '—' }}</dd>
                    </div>
                    <div class="tx-detail-item">
                        <dt>Teller</dt>
                        <dd>{{ selectedTx.user?.name || 'System' }}</dd>
                    </div>
                    <div class="tx-detail-item">
                        <dt>Created At</dt>
                        <dd class="tabular-nums">{{ formatDateTime(selectedTx.created_at) }}</dd>
                    </div>
                    <div class="tx-detail-item">
                        <dt>Paid At</dt>
                        <dd class="tabular-nums">{{ formatDateTime(selectedTx.paid_at) }}</dd>
                    </div>
                    <div class="tx-detail-item">
                        <dt>Result Code</dt>
                        <dd class="tabular-nums">{{ selectedTx.mpesa_result_code ?? '—' }}</dd>
                    </div>
                    <div class="tx-detail-item tx-detail-item--full">
                        <dt>Safaricom Result Description</dt>
                        <dd>{{ selectedTx.mpesa_result_desc || '—' }}</dd>
                    </div>
                    <div class="tx-detail-item tx-detail-item--full">
                        <dt>Checkout Request ID</dt>
                        <dd class="tabular-nums tx-mono">{{ selectedTx.mpesa_checkout_request_id || '—' }}</dd>
                    </div>
                </dl>
            </div>

            <template #footer>
                <BaseButton
                    v-if="selectedTx?.status === 'failed'"
                    variant="outline"
                    size="md"
                    @click="retryTransaction(selectedTx)"
                >
                    <template #icon-left>
                        <RotateCcw :size="14" />
                    </template>
                    Retry Payment
                </BaseButton>
                <BaseButton variant="secondary" size="md" @click="selectedTx = null">
                    Close
                </BaseButton>
            </template>
        </BaseModal>
    </AppShell>
</template>

<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import {
    Zap,
    Download,
    Search,
    CheckCircle2,
    Clock,
    XCircle,
    RotateCcw,
    Eye,
} from 'lucide-vue-next';
import {
    BaseBadge,
    BaseButton,
    BaseCard,
    BaseInput,
    BaseModal,
    BaseSelect,
    BaseStatCard,
    BaseTable,
} from '../components/ui';
import api, { getSafeErrorMessage } from '../services/api';
import { useAuth } from '../composables/useAuth';
import { useShellNavigation } from '../composables/useShellNavigation';
import { useToast } from '../composables/useToast';

const router = useRouter();
const { user: currentUser, isAdmin } = useAuth();
const { handleNavigate, goToPos, handleLock } = useShellNavigation();
const toast = useToast();

const transactions = ref([]);
const branches = ref([]);
const loading = ref(true);
const exporting = ref(false);
const selectedTx = ref(null);

const searchQuery = ref('');
const statusFilter = ref('');
const branchFilter = ref('');
const datePreset = ref('today');
const customFrom = ref('');
const customTo = ref('');

const summary = ref({
    total_collected: 0,
    confirmed_count: 0,
    pending_count: 0,
    failed_count: 0,
});

const pagination = ref({
    current_page: 1,
    last_page: 1,
    from: 0,
    to: 0,
    total: 0,
});

const columns = [
    { key: 'created_at', label: 'Time', tabular: true },
    { key: 'customer', label: 'Customer' },
    { key: 'amount', label: 'Amount', align: 'right', tabular: true },
    { key: 'status', label: 'Status' },
    { key: 'mpesa_receipt_number', label: 'Receipt #', tabular: true },
    { key: 'branch_teller', label: 'Branch & Teller' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const statusOptions = [
    { value: 'success', label: 'Status: Paid' },
    { value: 'pending', label: 'Status: Pending' },
    { value: 'failed', label: 'Status: Failed' },
];

const datePresetOptions = [
    { value: 'today', label: 'Today' },
    { value: 'yesterday', label: 'Yesterday' },
    { value: '7d', label: 'Last 7 Days' },
    { value: '30d', label: 'Last 30 Days' },
    { value: 'all', label: 'All Time' },
    { value: 'custom', label: 'Custom Range' },
];

const branchOptions = computed(() =>
    branches.value.map((branch) => ({
        value: branch.id,
        label: branch.name,
    }))
);

const scopeSubtitle = computed(() => {
    if (!isAdmin.value) {
        return `Scoped to ${currentUser.value?.branch?.name || 'your branch'}`;
    }
    if (branchFilter.value) {
        const match = branches.value.find((b) => b.id === branchFilter.value);
        return match ? `Scoped to ${match.name}` : 'Scoped to selected branch';
    }
    return 'All Branches · Tenant-wide ledger';
});

function toIsoDate(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function resolveDateRange() {
    const today = new Date();
    if (datePreset.value === 'today') {
        const d = toIsoDate(today);
        return { from: d, to: d };
    }
    if (datePreset.value === 'yesterday') {
        const y = new Date(today);
        y.setDate(y.getDate() - 1);
        const d = toIsoDate(y);
        return { from: d, to: d };
    }
    if (datePreset.value === '7d') {
        const start = new Date(today);
        start.setDate(start.getDate() - 6);
        return { from: toIsoDate(start), to: toIsoDate(today) };
    }
    if (datePreset.value === '30d') {
        const start = new Date(today);
        start.setDate(start.getDate() - 29);
        return { from: toIsoDate(start), to: toIsoDate(today) };
    }
    if (datePreset.value === 'custom') {
        return {
            from: customFrom.value || undefined,
            to: customTo.value || undefined,
        };
    }
    return { from: undefined, to: undefined };
}

function buildFilterParams() {
    const params = {};
    if (searchQuery.value.trim()) {
        params.search = searchQuery.value.trim();
    }
    if (statusFilter.value) {
        params.status = statusFilter.value;
    }
    if (isAdmin.value && branchFilter.value) {
        params.branch_id = branchFilter.value;
    }
    const { from, to } = resolveDateRange();
    if (from) params.from = from;
    if (to) params.to = to;
    return params;
}

async function fetchBranches() {
    if (!isAdmin.value) return;
    try {
        const { data } = await api.get('/api/v1/admin/branches', {
            params: { all: 1 },
        });
        branches.value = data.data || [];
    } catch {
        // Non-blocking
    }
}

async function fetchTransactions(page = 1) {
    loading.value = true;
    try {
        const params = {
            ...buildFilterParams(),
            page,
        };
        const { data } = await api.get('/api/v1/transactions', { params });
        transactions.value = data.data || [];
        summary.value = data.summary || {
            total_collected: 0,
            confirmed_count: 0,
            pending_count: 0,
            failed_count: 0,
        };
        pagination.value = {
            current_page: data.current_page || 1,
            last_page: data.last_page || 1,
            from: data.from || 0,
            to: data.to || 0,
            total: data.total || 0,
        };
    } catch (err) {
        toast.error('Failed to load transactions', getSafeErrorMessage(err));
    } finally {
        loading.value = false;
    }
}

async function handleExportCsv() {
    exporting.value = true;
    try {
        const response = await api.get('/api/v1/transactions/export', {
            params: buildFilterParams(),
            responseType: 'blob',
        });

        const disposition = response.headers?.['content-disposition'] || '';
        const filenameMatch = disposition.match(/filename="?([^"]+)"?/i);
        const filename = filenameMatch?.[1] || `mpesa-transactions-${toIsoDate(new Date())}.csv`;

        const blobUrl = window.URL.createObjectURL(new Blob([response.data], { type: 'text/csv;charset=utf-8;' }));
        const link = document.createElement('a');
        link.href = blobUrl;
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(blobUrl);

        toast.success('CSV exported', filename);
    } catch (err) {
        toast.error('Export failed', getSafeErrorMessage(err, 'Unable to export transactions.'));
    } finally {
        exporting.value = false;
    }
}

function retryTransaction(tx) {
    selectedTx.value = null;
    router.push({
        path: '/',
        query: {
            phone: tx.contact?.phone_number || '',
            name: tx.contact?.name || '',
            amount: String(tx.amount || ''),
        },
    });
}

let searchTimer = null;
watch(searchQuery, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => fetchTransactions(1), 250);
});

watch([statusFilter, branchFilter, datePreset, customFrom, customTo], () => {
    if (datePreset.value === 'custom' && !customFrom.value && !customTo.value) {
        return;
    }
    fetchTransactions(1);
});

onBeforeUnmount(() => clearTimeout(searchTimer));
onMounted(() => {
    fetchBranches();
    fetchTransactions(1);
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

function formatTime(isoString) {
    if (!isoString) return '—';
    try {
        return new Date(isoString).toLocaleTimeString('en-GB', {
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch {
        return '—';
    }
}

function formatRelativeTime(isoString) {
    if (!isoString) return '';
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

function formatDateTime(isoString) {
    if (!isoString) return '—';
    try {
        return new Date(isoString).toLocaleString();
    } catch {
        return '—';
    }
}
</script>

<style scoped>
.tx-container {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.tx-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.tx-title {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.tx-subtitle {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--text-secondary);
}

.tx-filters {
    display: grid;
    grid-template-columns: 1fr 180px 160px;
    gap: 12px;
}

.tx-filters--admin {
    grid-template-columns: 1fr 170px 180px 160px;
}

.tx-custom-dates {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-top: 12px;
}

.tx-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
}

.tx-two-line {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.tx-primary-text {
    font-weight: 600;
    color: var(--text-primary);
}

.tx-secondary-text {
    font-size: 12px;
    color: var(--text-secondary);
}

.tx-amount {
    font-weight: 700;
    color: var(--text-primary);
}

.tx-receipt {
    font-size: 13px;
    color: var(--text-primary);
}

.tx-row-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
}

.tx-detail-body {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.tx-detail-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 10px;
    background-color: var(--bg-elevated);
    border: 1px solid var(--border-subtle);
}

.tx-detail-label {
    font-size: 12px;
    color: var(--text-secondary);
}

.tx-detail-amount {
    margin: 2px 0 0;
    font-size: 22px;
    font-weight: 700;
    color: var(--text-primary);
}

.tx-detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin: 0;
}

.tx-detail-item dt {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    color: var(--text-secondary);
}

.tx-detail-item dd {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--text-primary);
    word-break: break-word;
}

.tx-detail-item--full {
    grid-column: 1 / -1;
}

.tx-mono {
    font-size: 12px;
    color: var(--text-secondary);
}

@media (max-width: 960px) {
    .tx-filters,
    .tx-filters--admin {
        grid-template-columns: 1fr 1fr;
    }

    .tx-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 600px) {
    .tx-filters,
    .tx-filters--admin,
    .tx-custom-dates,
    .tx-detail-grid {
        grid-template-columns: 1fr;
    }
}
</style>
