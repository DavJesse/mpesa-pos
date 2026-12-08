<template>
    <AppShell
        page-title="Contacts Directory"
        active-route="contacts"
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

        <div class="contacts-container">
            <header class="contacts-header">
                <div>
                    <h1 class="contacts-title">Contacts Directory</h1>
                    <p class="contacts-subtitle">
                        Saved customers for 1-tap POS autofill and instant charging
                    </p>
                </div>

                <BaseButton variant="secondary" size="md" @click="openContactModal()">
                    <template #icon-left>
                        <Plus :size="16" />
                    </template>
                    Add Contact
                </BaseButton>
            </header>

            <BaseCard padding="sm">
                <BaseInput
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search by customer name or 07xx / 254xx.."
                >
                    <template #icon-left>
                        <Search :size="16" />
                    </template>
                </BaseInput>
            </BaseCard>

            <BaseTable
                :columns="columns"
                :rows="contacts"
                :loading="loading"
                :pagination="pagination"
                empty-title="No contacts found"
                empty-description="Add a customer contact or complete an STK Push payment to auto-save them."
                @page-change="fetchContacts"
            >
                <template #cell-name="{ row }">
                    <span class="contacts-name">{{ row.name }}</span>
                </template>

                <template #cell-phone_number="{ row }">
                    <span class="contacts-phone tabular-nums">{{ row.phone_number }}</span>
                </template>

                <template #cell-payments_count="{ row }">
                    <span class="contacts-muted tabular-nums">
                        {{ Number(row.payments_count ?? 0) }}
                    </span>
                </template>

                <template #cell-total_spent="{ row }">
                    <span class="contacts-spent tabular-nums">
                        {{ formatKes(row.total_spent) }}
                    </span>
                </template>

                <template #cell-created_at="{ row }">
                    <span class="contacts-muted tabular-nums">
                        {{ formatDate(row.created_at) }}
                    </span>
                </template>

                <template #cell-actions="{ row }">
                    <div class="contacts-row-actions">
                        <BaseButton
                            variant="primary"
                            size="sm"
                            @click="chargeContact(row)"
                        >
                            <template #icon-left>
                                <Zap :size="13" />
                            </template>
                            Charge
                        </BaseButton>

                        <BaseButton
                            variant="outline"
                            size="sm"
                            @click="openContactModal(row)"
                        >
                            <template #icon-left>
                                <Pencil :size="13" />
                            </template>
                            Edit
                        </BaseButton>
                    </div>
                </template>
            </BaseTable>
        </div>

        <!-- Add / Edit Contact Modal -->
        <BaseModal
            :open="modalOpen"
            :title="editingContact ? 'Edit Contact' : 'Add Contact'"
            subtitle="Phone numbers are automatically normalized to 2547XXXXXXXX."
            @close="closeContactModal"
        >
            <form id="contact-form" class="contacts-modal-form" @submit.prevent="submitContactForm">
                <BaseInput
                    v-model="form.name"
                    type="text"
                    label="Customer Name"
                    placeholder="e.g. Alice Maina"
                    :error="errors.name"
                    autofocus
                >
                    <template #icon-left>
                        <User :size="15" />
                    </template>
                </BaseInput>

                <BaseInput
                    v-model="form.phone_number"
                    type="tel"
                    label="Phone Number"
                    placeholder="0712 345 678 or 254712345678"
                    inputmode="tel"
                    tabular-nums
                    :hint="normalizedPhone ? `Normalized: ${normalizedPhone}` : ''"
                    :error="errors.phone_number"
                >
                    <template #icon-left>
                        <Phone :size="15" />
                    </template>
                </BaseInput>

                <p v-if="formError" class="contacts-modal-error">{{ formError }}</p>
            </form>

            <template #footer>
                <div class="contacts-modal-footer">
                    <div>
                        <BaseButton
                            v-if="editingContact"
                            variant="ghost"
                            size="md"
                            @click="switchToDelete"
                        >
                            <template #icon-left>
                                <Trash2 :size="14" />
                            </template>
                            Delete
                        </BaseButton>
                    </div>

                    <div class="contacts-modal-footer__right">
                        <BaseButton variant="outline" size="md" @click="closeContactModal">
                            Cancel
                        </BaseButton>
                        <BaseButton
                            type="submit"
                            form="contact-form"
                            variant="secondary"
                            size="md"
                            :loading="submitting"
                        >
                            {{ editingContact ? 'Save Changes' : 'Add Contact' }}
                        </BaseButton>
                    </div>
                </div>
            </template>
        </BaseModal>

        <!-- Delete Contact Confirmation Modal -->
        <BaseModal
            :open="Boolean(deleteTarget)"
            title="Delete Contact"
            size="sm"
            @close="deleteTarget = null"
        >
            <div v-if="deleteTarget" class="contacts-confirm-body">
                <p class="contacts-confirm-text">
                    Remove <strong>{{ deleteTarget.name }}</strong>
                    (<span class="tabular-nums">{{ deleteTarget.phone_number }}</span>) from your contacts directory?
                </p>
                <p v-if="deleteError" class="contacts-modal-error">{{ deleteError }}</p>
            </div>

            <template #footer>
                <BaseButton variant="outline" size="md" @click="deleteTarget = null">
                    Cancel
                </BaseButton>
                <BaseButton
                    variant="danger"
                    size="md"
                    :loading="deleting"
                    @click="confirmDeleteContact"
                >
                    Delete Contact
                </BaseButton>
            </template>
        </BaseModal>
    </AppShell>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import { Zap, Plus, Search, Pencil, Trash2, User, Phone } from 'lucide-vue-next';
import {
    BaseButton,
    BaseCard,
    BaseInput,
    BaseModal,
    BaseTable,
} from '../components/ui';
import api, { getSafeErrorMessage } from '../services/api';
import { normalizeKenyanPhone } from '../utils/kenyanPhone';
import { useAuth } from '../composables/useAuth';
import { useShellNavigation } from '../composables/useShellNavigation';
import { useToast } from '../composables/useToast';

const router = useRouter();
const { user: currentUser } = useAuth();
const { handleNavigate, goToPos, handleLock } = useShellNavigation();
const toast = useToast();

const contacts = ref([]);
const loading = ref(true);
const searchQuery = ref('');
const pagination = ref({
    current_page: 1,
    last_page: 1,
    from: 0,
    to: 0,
    total: 0,
});

const columns = [
    { key: 'name', label: 'Name' },
    { key: 'phone_number', label: 'Phone Number', tabular: true },
    { key: 'payments_count', label: 'Payments', align: 'right', tabular: true },
    { key: 'total_spent', label: 'Total Spent', align: 'right', tabular: true },
    { key: 'created_at', label: 'Added' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

async function fetchContacts(page = 1) {
    loading.value = true;
    try {
        const params = { page };
        if (searchQuery.value.trim()) {
            params.search = searchQuery.value.trim();
        }

        const { data } = await api.get('/api/v1/contacts', { params });
        contacts.value = data.data || [];
        pagination.value = {
            current_page: data.current_page || 1,
            last_page: data.last_page || 1,
            from: data.from || 0,
            to: data.to || 0,
            total: data.total || 0,
        };
    } catch (err) {
        toast.error('Failed to load contacts', getSafeErrorMessage(err));
    } finally {
        loading.value = false;
    }
}

let searchTimer = null;
watch(searchQuery, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => fetchContacts(1), 250);
});

onBeforeUnmount(() => clearTimeout(searchTimer));
onMounted(() => fetchContacts(1));

// --------------------------------------------------------------------------
// Add / Edit / Delete Modals
// --------------------------------------------------------------------------
const modalOpen = ref(false);
const editingContact = ref(null);
const submitting = ref(false);
const formError = ref('');

const form = reactive({
    name: '',
    phone_number: '',
});

const errors = reactive({
    name: '',
    phone_number: '',
});

const normalizedPhone = computed(() => normalizeKenyanPhone(form.phone_number));

function clearErrors() {
    formError.value = '';
    errors.name = '';
    errors.phone_number = '';
}

function openContactModal(contact = null) {
    editingContact.value = contact;
    clearErrors();
    form.name = contact?.name || '';
    form.phone_number = contact?.phone_number || '';
    modalOpen.value = true;
}

function closeContactModal() {
    modalOpen.value = false;
    editingContact.value = null;
}

async function submitContactForm() {
    clearErrors();
    submitting.value = true;

    const payload = {
        name: form.name.trim(),
        phone_number: form.phone_number.trim(),
    };

    try {
        if (editingContact.value) {
            await api.put(`/api/v1/contacts/${editingContact.value.id}`, payload);
            toast.success('Contact updated', payload.name);
        } else {
            await api.post('/api/v1/contacts', payload);
            toast.success('Contact added', payload.name);
        }

        closeContactModal();
        await fetchContacts(pagination.value.current_page);
    } catch (err) {
        const res = err.response;
        if (res?.status === 422 && res.data?.errors) {
            errors.name = res.data.errors.name?.[0] || '';
            errors.phone_number = res.data.errors.phone_number?.[0] || '';
        } else {
            formError.value = getSafeErrorMessage(err, 'Unable to save contact.');
        }
    } finally {
        submitting.value = false;
    }
}

const deleteTarget = ref(null);
const deleting = ref(false);
const deleteError = ref('');

function switchToDelete() {
    if (!editingContact.value) return;
    deleteError.value = '';
    deleteTarget.value = editingContact.value;
    closeContactModal();
}

async function confirmDeleteContact() {
    if (!deleteTarget.value) return;
    deleteError.value = '';
    deleting.value = true;

    const targetName = deleteTarget.value.name;
    try {
        await api.delete(`/api/v1/contacts/${deleteTarget.value.id}`);
        deleteTarget.value = null;
        toast.success('Contact deleted', targetName);
        await fetchContacts(1);
    } catch (err) {
        deleteError.value = getSafeErrorMessage(err, 'Unable to delete contact.');
    } finally {
        deleting.value = false;
    }
}

// --------------------------------------------------------------------------
// Actions & Formatters
// --------------------------------------------------------------------------
function chargeContact(contact) {
    router.push({
        path: '/',
        query: {
            phone: contact.phone_number,
            name: contact.name,
        },
    });
}

function formatKes(value) {
    const num = Number(value || 0);
    const hasFraction = Math.abs(num % 1) > 0.001;
    return `KES ${num.toLocaleString('en-KE', {
        minimumFractionDigits: hasFraction ? 2 : 0,
        maximumFractionDigits: 2,
    })}`;
}

function formatDate(isoString) {
    if (!isoString) return '—';
    try {
        return new Date(isoString).toLocaleDateString('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        });
    } catch {
        return '—';
    }
}
</script>

<style scoped>
.contacts-container {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.contacts-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.contacts-title {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.contacts-subtitle {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--text-secondary);
}

.contacts-name {
    font-weight: 600;
    color: var(--text-primary);
}

.contacts-phone {
    color: var(--text-primary);
}

.contacts-spent {
    font-weight: 700;
    color: var(--text-primary);
}

.contacts-muted {
    font-size: 13px;
    color: var(--text-secondary);
}

.contacts-row-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}

.contacts-modal-form {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.contacts-modal-error {
    margin: 0;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 13px;
    background-color: var(--status-failed-bg);
    color: var(--status-failed-fg);
}

.contacts-modal-footer {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.contacts-modal-footer__right {
    display: flex;
    align-items: center;
    gap: 10px;
}

.contacts-confirm-body {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.contacts-confirm-text {
    margin: 0;
    font-size: 14px;
    color: var(--text-primary);
    line-height: 1.5;
}
</style>
