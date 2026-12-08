<template>
    <AppShell
        page-title="Branches & Team"
        active-route="admin-team"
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

        <div class="team-container">
            <!-- Header -->
            <header class="team-header">
                <div>
                    <h1 class="team-title">Branches &amp; Team</h1>
                    <p class="team-subtitle">
                        Manage store locations, till shortcode overrides, and teller POS PIN access
                    </p>
                </div>

                <BaseButton variant="secondary" size="md" @click="handlePrimaryCreate">
                    <template #icon-left>
                        <Plus :size="16" />
                    </template>
                    {{ activeTab === 'branches' ? 'New Branch' : 'New Staff Member' }}
                </BaseButton>
            </header>

            <!-- Tab Switcher -->
            <div class="team-tabs">
                <BaseSegmentedControl
                    v-model="activeTab"
                    :options="tabOptions"
                />
            </div>

            <!-- Tab 1: Branches -->
            <section v-if="activeTab === 'branches'" class="team-section">
                <div class="team-filters team-filters--branches">
                    <BaseInput
                        v-model="branchSearch"
                        type="text"
                        placeholder="Search by branch name or location..."
                    >
                        <template #icon-left>
                            <Search :size="16" />
                        </template>
                    </BaseInput>
                </div>

                <BaseTable
                    :columns="branchColumns"
                    :rows="branches"
                    :loading="branchesLoading"
                    :pagination="branchPagination"
                    empty-title="No branches found"
                    empty-description="Create a branch or adjust your search query."
                    @page-change="fetchBranches"
                >
                    <template #cell-name="{ row }">
                        <span class="team-primary-text">{{ row.name }}</span>
                    </template>

                    <template #cell-location="{ row }">
                        <span class="team-secondary-text">{{ row.location || '—' }}</span>
                    </template>

                    <template #cell-shortcode="{ row }">
                        <span
                            v-if="row.mpesa_shortcode_override_nullable"
                            class="team-shortcode-override tabular-nums"
                        >
                            {{ row.mpesa_shortcode_override_nullable }}
                        </span>
                        <span v-else class="team-secondary-text tabular-nums">
                            {{ defaultShortcode ? `Default (${defaultShortcode})` : 'Default' }}
                        </span>
                    </template>

                    <template #cell-users_count="{ row }">
                        <span class="team-primary-text tabular-nums">
                            {{ Number(row.users_count ?? 0) }}
                        </span>
                    </template>

                    <template #cell-state>
                        <span class="team-state-active">Active</span>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="team-row-actions">
                            <BaseButton
                                variant="outline"
                                size="sm"
                                @click="openBranchModal(row)"
                            >
                                <template #icon-left>
                                    <Pencil :size="13" />
                                </template>
                                Edit
                            </BaseButton>
                            <BaseButton
                                variant="ghost"
                                size="sm"
                                @click="openArchiveBranchModal(row)"
                            >
                                <template #icon-left>
                                    <Trash2 :size="13" />
                                </template>
                                Archive
                            </BaseButton>
                        </div>
                    </template>
                </BaseTable>
            </section>

            <!-- Tab 2: Staff & Tellers -->
            <section v-else class="team-section">
                <div class="team-filters team-filters--users">
                    <BaseInput
                        v-model="userSearch"
                        type="text"
                        placeholder="Search by staff name or email..."
                    >
                        <template #icon-left>
                            <Search :size="16" />
                        </template>
                    </BaseInput>

                    <BaseSelect
                        v-model="userBranchFilter"
                        :options="branchFilterOptions"
                        placeholder="All Branches"
                    />

                    <BaseSelect
                        v-model="userRoleFilter"
                        :options="roleFilterOptions"
                        placeholder="All Roles"
                    />
                </div>

                <BaseTable
                    :columns="userColumns"
                    :rows="users"
                    :loading="usersLoading"
                    :pagination="userPagination"
                    empty-title="No staff members found"
                    empty-description="Add a teller, manager, or admin, or adjust your filters."
                    @page-change="fetchUsers"
                >
                    <template #cell-member="{ row }">
                        <div class="team-member-cell">
                            <span class="team-avatar">{{ initials(row.name) }}</span>
                            <div class="team-member-meta">
                                <span class="team-primary-text">{{ row.name }}</span>
                                <span class="team-member-email">{{ row.email }}</span>
                            </div>
                        </div>
                    </template>

                    <template #cell-role="{ row }">
                        <BaseBadge :variant="roleBadgeVariant(row.role?.name)">
                            {{ formatRole(row.role?.name) }}
                        </BaseBadge>
                    </template>

                    <template #cell-branch="{ row }">
                        <span class="team-secondary-text">
                            {{ row.branch?.name || 'Unassigned' }}
                        </span>
                    </template>

                    <template #cell-pos_pin="{ row }">
                        <BaseBadge :variant="row.has_pos_pin ? 'success' : 'neutral'">
                            {{ row.has_pos_pin ? 'PIN Set' : 'Not Set' }}
                        </BaseBadge>
                    </template>

                    <template #cell-actions="{ row }">
                        <div class="team-row-actions">
                            <BaseButton
                                variant="outline"
                                size="sm"
                                @click="openUserModal(row)"
                            >
                                <template #icon-left>
                                    <Pencil :size="13" />
                                </template>
                                Edit
                            </BaseButton>
                            <BaseButton
                                variant="ghost"
                                size="sm"
                                :disabled="isSelf(row)"
                                :title="isSelf(row) ? 'You cannot remove your own account' : 'Remove staff member'"
                                @click="openDeleteUserModal(row)"
                            >
                                <template #icon-left>
                                    <Trash2 :size="13" />
                                </template>
                                Remove
                            </BaseButton>
                        </div>
                    </template>
                </BaseTable>
            </section>
        </div>

        <!-- Modal 1: Create / Edit Branch -->
        <BaseModal
            :open="branchModalOpen"
            :title="editingBranch ? 'Edit Branch' : 'New Branch'"
            subtitle="Configure store branch details and optional M-Pesa till/paybill shortcode override."
            @close="closeBranchModal"
        >
            <form id="branch-form" class="team-modal-form" @submit.prevent="submitBranchForm">
                <BaseInput
                    v-model="branchForm.name"
                    type="text"
                    label="Branch Name"
                    placeholder="e.g. Westlands Branch"
                    :error="branchErrors.name"
                    autofocus
                />

                <BaseInput
                    v-model="branchForm.location"
                    type="text"
                    label="Location"
                    placeholder="e.g. Waiyaki Way, Sarit Centre"
                    :error="branchErrors.location"
                />

                <BaseInput
                    v-model="branchForm.mpesa_shortcode_override_nullable"
                    type="text"
                    label="M-Pesa Shortcode Override (Optional)"
                    placeholder="e.g. 600991"
                    inputmode="numeric"
                    tabular-nums
                    hint="Leave blank to inherit the tenant default Daraja shortcode."
                    :error="branchErrors.mpesa_shortcode_override_nullable"
                />

                <p v-if="branchFormError" class="team-modal-error">{{ branchFormError }}</p>
            </form>

            <template #footer>
                <BaseButton variant="outline" size="md" @click="closeBranchModal">
                    Cancel
                </BaseButton>
                <BaseButton
                    type="submit"
                    form="branch-form"
                    variant="secondary"
                    size="md"
                    :loading="branchSubmitting"
                >
                    {{ editingBranch ? 'Save Changes' : 'Create Branch' }}
                </BaseButton>
            </template>
        </BaseModal>

        <!-- Modal 2: Archive Branch Confirmation -->
        <BaseModal
            :open="Boolean(archiveTarget)"
            title="Archive Branch"
            size="sm"
            @close="archiveTarget = null"
        >
            <div v-if="archiveTarget" class="team-confirm-body">
                <p class="team-confirm-text">
                    Are you sure you want to archive <strong>{{ archiveTarget.name }}</strong>?
                </p>

                <div
                    v-if="Number(archiveTarget.users_count ?? 0) > 0"
                    class="team-warning-box"
                >
                    <AlertTriangle :size="16" class="team-warning-icon" />
                    <span>
                        This branch still has <strong>{{ archiveTarget.users_count }}</strong> assigned staff
                        member(s). Reassign them in the Staff &amp; Tellers tab before archiving.
                    </span>
                </div>

                <p v-if="archiveError" class="team-modal-error">{{ archiveError }}</p>
            </div>

            <template #footer>
                <BaseButton variant="outline" size="md" @click="archiveTarget = null">
                    Cancel
                </BaseButton>
                <BaseButton
                    variant="danger"
                    size="md"
                    :loading="archiveSubmitting"
                    @click="confirmArchiveBranch"
                >
                    Archive Branch
                </BaseButton>
            </template>
        </BaseModal>

        <!-- Modal 3: Create / Edit Staff Member -->
        <BaseModal
            :open="userModalOpen"
            :title="editingUser ? 'Edit Staff Member' : 'New Staff Member'"
            subtitle="Assign branch access, role permissions, and optional 4–6 digit POS PIN."
            @close="closeUserModal"
        >
            <form id="user-form" class="team-modal-form" @submit.prevent="submitUserForm">
                <BaseInput
                    v-model="userForm.name"
                    type="text"
                    label="Full Name"
                    placeholder="e.g. Jane Wanjiku"
                    :error="userErrors.name"
                    autofocus
                />

                <BaseInput
                    v-model="userForm.email"
                    type="email"
                    label="Email Address"
                    placeholder="jane@store.co.ke"
                    :error="userErrors.email"
                />

                <div class="team-modal-split">
                    <BaseSelect
                        v-model="userForm.role"
                        label="Role"
                        :options="roleFormOptions"
                        :error="userErrors.role"
                    />

                    <BaseSelect
                        v-model="userForm.branch_id"
                        label="Assigned Branch"
                        :options="branchFilterOptions"
                        placeholder="Unassigned"
                        :error="userErrors.branch_id"
                    />
                </div>

                <BaseInput
                    v-model="userForm.password"
                    :type="showUserPassword ? 'text' : 'password'"
                    :label="editingUser ? 'New Password (Optional)' : 'Password'"
                    :placeholder="editingUser ? 'Leave blank to keep current password' : 'Minimum 6 characters'"
                    :error="userErrors.password"
                    autocomplete="new-password"
                >
                    <template #suffix>
                        <button
                            type="button"
                            class="team-eye-btn"
                            :aria-label="showUserPassword ? 'Hide password' : 'Show password'"
                            @click="showUserPassword = !showUserPassword"
                        >
                            <EyeOff v-if="showUserPassword" :size="15" />
                            <Eye v-else :size="15" />
                        </button>
                    </template>
                </BaseInput>

                <div class="team-pin-group">
                    <BaseInput
                        v-model="userForm.pos_pin"
                        :type="showUserPin ? 'text' : 'password'"
                        label="POS PIN (Optional)"
                        :placeholder="editingUser?.has_pos_pin ? 'Enter 4–6 digits to replace existing PIN' : '4–6 digits for fast counter unlock'"
                        inputmode="numeric"
                        tabular-nums
                        :disabled="userForm.clear_pos_pin"
                        :error="userErrors.pos_pin"
                        autocomplete="off"
                    >
                        <template #suffix>
                            <button
                                v-if="!userForm.clear_pos_pin"
                                type="button"
                                class="team-eye-btn"
                                :aria-label="showUserPin ? 'Hide PIN' : 'Show PIN'"
                                @click="showUserPin = !showUserPin"
                            >
                                <EyeOff v-if="showUserPin" :size="15" />
                                <Eye v-else :size="15" />
                            </button>
                        </template>
                    </BaseInput>

                    <label v-if="editingUser?.has_pos_pin" class="team-checkbox">
                        <input v-model="userForm.clear_pos_pin" type="checkbox" />
                        <span>Clear existing POS PIN</span>
                    </label>
                </div>

                <p v-if="userFormError" class="team-modal-error">{{ userFormError }}</p>
            </form>

            <template #footer>
                <BaseButton variant="outline" size="md" @click="closeUserModal">
                    Cancel
                </BaseButton>
                <BaseButton
                    type="submit"
                    form="user-form"
                    variant="secondary"
                    size="md"
                    :loading="userSubmitting"
                >
                    {{ editingUser ? 'Save Changes' : 'Create Staff Member' }}
                </BaseButton>
            </template>
        </BaseModal>

        <!-- Modal 4: Remove Staff Member Confirmation -->
        <BaseModal
            :open="Boolean(deleteUserTarget)"
            title="Remove Staff Member"
            size="sm"
            @close="deleteUserTarget = null"
        >
            <div v-if="deleteUserTarget" class="team-confirm-body">
                <p class="team-confirm-text">
                    Remove <strong>{{ deleteUserTarget.name }}</strong> ({{ deleteUserTarget.email }})?
                    Any active POS sessions and API tokens for this account will be revoked immediately.
                </p>

                <p v-if="deleteUserError" class="team-modal-error">{{ deleteUserError }}</p>
            </div>

            <template #footer>
                <BaseButton variant="outline" size="md" @click="deleteUserTarget = null">
                    Cancel
                </BaseButton>
                <BaseButton
                    variant="danger"
                    size="md"
                    :loading="deleteUserSubmitting"
                    @click="confirmDeleteUser"
                >
                    Remove Staff Member
                </BaseButton>
            </template>
        </BaseModal>
    </AppShell>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount } from 'vue';
import {
    Zap,
    Plus,
    Search,
    Pencil,
    Trash2,
    Eye,
    EyeOff,
    AlertTriangle,
} from 'lucide-vue-next';
import {
    BaseBadge,
    BaseButton,
    BaseInput,
    BaseModal,
    BaseSegmentedControl,
    BaseSelect,
    BaseTable,
} from '../components/ui';
import api, { getSafeErrorMessage } from '../services/api';
import { useAuth } from '../composables/useAuth';
import { useShellNavigation } from '../composables/useShellNavigation';
import { useToast } from '../composables/useToast';

const { user: currentUser } = useAuth();
const { handleNavigate, goToPos, handleLock } = useShellNavigation();
const toast = useToast();

const activeTab = ref('branches');
const defaultShortcode = ref('');

// --------------------------------------------------------------------------
// Branches State
// --------------------------------------------------------------------------
const branches = ref([]);
const allBranches = ref([]);
const branchesLoading = ref(true);
const branchSearch = ref('');
const branchPagination = ref({
    current_page: 1,
    last_page: 1,
    from: 0,
    to: 0,
    total: 0,
});

const branchColumns = [
    { key: 'name', label: 'Branch Name' },
    { key: 'location', label: 'Location' },
    { key: 'shortcode', label: 'Shortcode Override', tabular: true },
    { key: 'users_count', label: 'Staff', align: 'right', tabular: true },
    { key: 'state', label: 'State' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

// --------------------------------------------------------------------------
// Staff / Users State
// --------------------------------------------------------------------------
const users = ref([]);
const usersLoading = ref(true);
const userSearch = ref('');
const userBranchFilter = ref('');
const userRoleFilter = ref('');
const userPagination = ref({
    current_page: 1,
    last_page: 1,
    from: 0,
    to: 0,
    total: 0,
});

const userColumns = [
    { key: 'member', label: 'Staff Member' },
    { key: 'role', label: 'Role' },
    { key: 'branch', label: 'Branch' },
    { key: 'pos_pin', label: 'POS PIN' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const roleFilterOptions = [
    { value: 'admin', label: 'Admin' },
    { value: 'manager', label: 'Manager' },
    { value: 'teller', label: 'Teller' },
];

const roleFormOptions = [
    { value: 'teller', label: 'Teller' },
    { value: 'manager', label: 'Manager' },
    { value: 'admin', label: 'Admin' },
];

const branchFilterOptions = computed(() =>
    allBranches.value.map((branch) => ({
        value: branch.id,
        label: branch.name,
    }))
);

const tabOptions = computed(() => [
    { value: 'branches', label: 'Branches', count: branchPagination.value.total },
    { value: 'users', label: 'Staff & Tellers', count: userPagination.value.total },
]);

// --------------------------------------------------------------------------
// Data Fetching
// --------------------------------------------------------------------------
async function fetchDefaultShortcode() {
    try {
        const { data } = await api.get('/api/v1/admin/settings/mpesa');
        if (data?.configured && data?.data?.shortcode) {
            defaultShortcode.value = data.data.shortcode;
        }
    } catch {
        // Non-blocking: settings may not be configured yet
    }
}

async function fetchAllBranches() {
    try {
        const { data } = await api.get('/api/v1/admin/branches', {
            params: { all: 1 },
        });
        allBranches.value = data.data || [];
    } catch {
        // Handled by main fetch if needed
    }
}

async function fetchBranches(page = 1) {
    branchesLoading.value = true;
    try {
        const params = { page };
        if (branchSearch.value.trim()) {
            params.search = branchSearch.value.trim();
        }

        const { data } = await api.get('/api/v1/admin/branches', { params });
        branches.value = data.data || [];
        branchPagination.value = {
            current_page: data.current_page || 1,
            last_page: data.last_page || 1,
            from: data.from || 0,
            to: data.to || 0,
            total: data.total || 0,
        };
    } catch (err) {
        toast.error('Failed to load branches', getSafeErrorMessage(err));
    } finally {
        branchesLoading.value = false;
    }
}

async function fetchUsers(page = 1) {
    usersLoading.value = true;
    try {
        const params = { page };
        if (userSearch.value.trim()) {
            params.search = userSearch.value.trim();
        }
        if (userBranchFilter.value) {
            params.branch_id = userBranchFilter.value;
        }
        if (userRoleFilter.value) {
            params.role = userRoleFilter.value;
        }

        const { data } = await api.get('/api/v1/admin/users', { params });
        users.value = data.data || [];
        userPagination.value = {
            current_page: data.current_page || 1,
            last_page: data.last_page || 1,
            from: data.from || 0,
            to: data.to || 0,
            total: data.total || 0,
        };
    } catch (err) {
        toast.error('Failed to load staff', getSafeErrorMessage(err));
    } finally {
        usersLoading.value = false;
    }
}

let branchSearchTimer = null;
watch(branchSearch, () => {
    clearTimeout(branchSearchTimer);
    branchSearchTimer = setTimeout(() => fetchBranches(1), 250);
});

let userSearchTimer = null;
watch(userSearch, () => {
    clearTimeout(userSearchTimer);
    userSearchTimer = setTimeout(() => fetchUsers(1), 250);
});

watch([userBranchFilter, userRoleFilter], () => {
    fetchUsers(1);
});

onBeforeUnmount(() => {
    clearTimeout(branchSearchTimer);
    clearTimeout(userSearchTimer);
});

onMounted(() => {
    fetchDefaultShortcode();
    fetchAllBranches();
    fetchBranches(1);
    fetchUsers(1);
});

// --------------------------------------------------------------------------
// Branch Create / Edit / Archive Modals
// --------------------------------------------------------------------------
const branchModalOpen = ref(false);
const editingBranch = ref(null);
const branchSubmitting = ref(false);
const branchFormError = ref('');

const branchForm = reactive({
    name: '',
    location: '',
    mpesa_shortcode_override_nullable: '',
});

const branchErrors = reactive({
    name: '',
    location: '',
    mpesa_shortcode_override_nullable: '',
});

function clearBranchErrors() {
    branchFormError.value = '';
    branchErrors.name = '';
    branchErrors.location = '';
    branchErrors.mpesa_shortcode_override_nullable = '';
}

function openBranchModal(branch = null) {
    editingBranch.value = branch;
    clearBranchErrors();
    branchForm.name = branch?.name || '';
    branchForm.location = branch?.location || '';
    branchForm.mpesa_shortcode_override_nullable = branch?.mpesa_shortcode_override_nullable || '';
    branchModalOpen.value = true;
}

function closeBranchModal() {
    branchModalOpen.value = false;
    editingBranch.value = null;
}

async function submitBranchForm() {
    clearBranchErrors();
    branchSubmitting.value = true;

    const payload = {
        name: branchForm.name.trim(),
        location: branchForm.location.trim() || null,
        mpesa_shortcode_override_nullable: branchForm.mpesa_shortcode_override_nullable.trim() || null,
    };

    try {
        if (editingBranch.value) {
            await api.put(`/api/v1/admin/branches/${editingBranch.value.id}`, payload);
            toast.success('Branch updated', payload.name);
        } else {
            await api.post('/api/v1/admin/branches', payload);
            toast.success('Branch created', payload.name);
        }

        closeBranchModal();
        await Promise.all([
            fetchBranches(branchPagination.value.current_page),
            fetchAllBranches(),
            fetchUsers(userPagination.value.current_page),
        ]);
    } catch (err) {
        const res = err.response;
        if (res?.status === 422 && res.data?.errors) {
            branchErrors.name = res.data.errors.name?.[0] || '';
            branchErrors.location = res.data.errors.location?.[0] || '';
            branchErrors.mpesa_shortcode_override_nullable =
                res.data.errors.mpesa_shortcode_override_nullable?.[0] || '';
        } else {
            branchFormError.value = getSafeErrorMessage(err, 'Unable to save branch.');
        }
    } finally {
        branchSubmitting.value = false;
    }
}

const archiveTarget = ref(null);
const archiveSubmitting = ref(false);
const archiveError = ref('');

function openArchiveBranchModal(branch) {
    archiveError.value = '';
    archiveTarget.value = branch;
}

async function confirmArchiveBranch() {
    if (!archiveTarget.value) return;
    archiveError.value = '';
    archiveSubmitting.value = true;

    const targetName = archiveTarget.value.name;
    try {
        await api.delete(`/api/v1/admin/branches/${archiveTarget.value.id}`);
        archiveTarget.value = null;
        toast.success('Branch archived', targetName);
        await Promise.all([
            fetchBranches(1),
            fetchAllBranches(),
        ]);
    } catch (err) {
        archiveError.value = getSafeErrorMessage(err, 'Unable to archive branch.');
    } finally {
        archiveSubmitting.value = false;
    }
}

// --------------------------------------------------------------------------
// Staff Create / Edit / Remove Modals
// --------------------------------------------------------------------------
const userModalOpen = ref(false);
const editingUser = ref(null);
const userSubmitting = ref(false);
const userFormError = ref('');
const showUserPassword = ref(false);
const showUserPin = ref(false);

const userForm = reactive({
    name: '',
    email: '',
    role: 'teller',
    branch_id: '',
    password: '',
    pos_pin: '',
    clear_pos_pin: false,
});

const userErrors = reactive({
    name: '',
    email: '',
    role: '',
    branch_id: '',
    password: '',
    pos_pin: '',
});

function clearUserErrors() {
    userFormError.value = '';
    userErrors.name = '';
    userErrors.email = '';
    userErrors.role = '';
    userErrors.branch_id = '';
    userErrors.password = '';
    userErrors.pos_pin = '';
}

function openUserModal(staff = null) {
    editingUser.value = staff;
    clearUserErrors();
    showUserPassword.value = false;
    showUserPin.value = false;

    userForm.name = staff?.name || '';
    userForm.email = staff?.email || '';
    userForm.role = staff?.role?.name || 'teller';
    userForm.branch_id = staff?.branch_id || (allBranches.value[0]?.id || '');
    userForm.password = '';
    userForm.pos_pin = '';
    userForm.clear_pos_pin = false;
    userModalOpen.value = true;
}

function closeUserModal() {
    userModalOpen.value = false;
    editingUser.value = null;
}

async function submitUserForm() {
    clearUserErrors();
    userSubmitting.value = true;

    const payload = {
        name: userForm.name.trim(),
        email: userForm.email.trim(),
        role: userForm.role,
        branch_id: userForm.branch_id || null,
    };

    if (!editingUser.value || userForm.password) {
        payload.password = userForm.password;
    }

    if (editingUser.value && userForm.clear_pos_pin) {
        payload.pos_pin = null;
    } else if (userForm.pos_pin.trim()) {
        payload.pos_pin = userForm.pos_pin.trim();
    }

    try {
        if (editingUser.value) {
            await api.put(`/api/v1/admin/users/${editingUser.value.id}`, payload);
            toast.success('Staff member updated', payload.name);
        } else {
            await api.post('/api/v1/admin/users', payload);
            toast.success('Staff member added', payload.name);
        }

        closeUserModal();
        await Promise.all([
            fetchUsers(userPagination.value.current_page),
            fetchBranches(branchPagination.value.current_page),
        ]);
    } catch (err) {
        const res = err.response;
        if (res?.status === 422 && res.data?.errors) {
            userErrors.name = res.data.errors.name?.[0] || '';
            userErrors.email = res.data.errors.email?.[0] || '';
            userErrors.role = res.data.errors.role?.[0] || '';
            userErrors.branch_id = res.data.errors.branch_id?.[0] || '';
            userErrors.password = res.data.errors.password?.[0] || '';
            userErrors.pos_pin = res.data.errors.pos_pin?.[0] || '';
        } else {
            userFormError.value = getSafeErrorMessage(err, 'Unable to save staff member.');
        }
    } finally {
        userSubmitting.value = false;
    }
}

const deleteUserTarget = ref(null);
const deleteUserSubmitting = ref(false);
const deleteUserError = ref('');

function openDeleteUserModal(staff) {
    deleteUserError.value = '';
    deleteUserTarget.value = staff;
}

async function confirmDeleteUser() {
    if (!deleteUserTarget.value) return;
    deleteUserError.value = '';
    deleteUserSubmitting.value = true;

    const targetName = deleteUserTarget.value.name;
    try {
        await api.delete(`/api/v1/admin/users/${deleteUserTarget.value.id}`);
        deleteUserTarget.value = null;
        toast.success('Staff member removed', targetName);
        await Promise.all([
            fetchUsers(1),
            fetchBranches(branchPagination.value.current_page),
        ]);
    } catch (err) {
        deleteUserError.value = getSafeErrorMessage(err, 'Unable to remove staff member.');
    } finally {
        deleteUserSubmitting.value = false;
    }
}

// --------------------------------------------------------------------------
// Helpers
// --------------------------------------------------------------------------
function handlePrimaryCreate() {
    if (activeTab.value === 'branches') {
        openBranchModal();
    } else {
        openUserModal();
    }
}

function isSelf(staff) {
    return String(staff?.id || '') === String(currentUser.value?.id || '');
}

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

function roleBadgeVariant(role) {
    if (role === 'admin') return 'accent';
    if (role === 'manager') return 'pending';
    return 'neutral';
}
</script>

<style scoped>
.team-container {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.team-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}

.team-title {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.team-subtitle {
    margin: 4px 0 0;
    font-size: 13px;
    color: var(--text-secondary);
}

.team-tabs {
    display: flex;
    align-items: center;
}

.team-section {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.team-filters--branches {
    max-width: 380px;
}

.team-filters--users {
    display: grid;
    grid-template-columns: 1fr 200px 160px;
    gap: 12px;
}

.team-primary-text {
    font-weight: 600;
    color: var(--text-primary);
}

.team-secondary-text {
    color: var(--text-secondary);
    font-size: 13px;
}

.team-shortcode-override {
    font-weight: 600;
    color: var(--accent-highlight);
}

.team-state-active {
    font-size: 13px;
    font-weight: 600;
    color: var(--status-success-fg);
}

.team-row-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
}

.team-member-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.team-avatar {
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

.team-member-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.team-member-email {
    font-size: 12px;
    color: var(--text-secondary);
}

.team-modal-form {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.team-modal-split {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.team-pin-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.team-checkbox {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    color: var(--text-secondary);
    cursor: pointer;
}

.team-checkbox input {
    accent-color: var(--cta-primary);
    width: 15px;
    height: 15px;
}

.team-eye-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    background: transparent;
    color: var(--text-secondary);
    cursor: pointer;
    padding: 4px;
}

.team-modal-error {
    margin: 0;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 13px;
    background-color: var(--status-failed-bg);
    color: var(--status-failed-fg);
}

.team-confirm-body {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.team-confirm-text {
    margin: 0;
    font-size: 14px;
    color: var(--text-primary);
    line-height: 1.5;
}

.team-warning-box {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px;
    border-radius: 8px;
    font-size: 13px;
    background-color: var(--status-pending-bg);
    color: var(--status-pending-fg);
}

.team-warning-icon {
    flex-shrink: 0;
    margin-top: 2px;
}

@media (max-width: 768px) {
    .team-filters--branches {
        max-width: none;
    }

    .team-filters--users {
        grid-template-columns: 1fr;
    }

    .team-modal-split {
        grid-template-columns: 1fr;
    }
}
</style>
