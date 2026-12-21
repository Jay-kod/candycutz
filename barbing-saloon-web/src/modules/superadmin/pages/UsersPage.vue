<template>
  <SuperAdminLayout>
    <section class="space-y-8 animate-fade-in">
      <!-- Command Banner -->
      <div :class="['rounded-2xl border p-4 xs:p-6 sm:p-8', bannerClass]">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
          <div>
            <p :class="['text-sm uppercase tracking-[0.3em] font-semibold', mutedText]">Super Admin Governance</p>
            <h1 :class="['mt-2 font-display text-4xl font-bold', headingText]">User Directory</h1>
            <p :class="['mt-1 text-sm', mutedText]">Create accounts, change roles, reset passwords, suspend, or remove users</p>
          </div>
          <div class="flex flex-wrap items-center gap-3">
            <button
              type="button"
              data-testid="create-user-btn"
              @click="openCreateModal"
              :class="['flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition-all duration-200 shadow-sm cursor-pointer', primaryBtnClass]"
            >
              <UserPlusIcon class="h-4 w-4" />
              Create User
            </button>
            <button
              type="button"
              @click="loadUsers"
              :disabled="loading"
              :class="['flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm font-semibold transition-all duration-200 cursor-pointer disabled:opacity-50', refreshBtnClass]"
            >
              <ArrowPathIcon :class="['h-4 w-4', loading ? 'animate-spin' : '']" />
              {{ loading ? 'Updating…' : 'Refresh' }}
            </button>
          </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="mt-6 flex flex-col md:flex-row items-center gap-4">
          <div class="relative flex-1 w-full">
            <MagnifyingGlassIcon :class="['absolute left-3.5 top-1/2 -translate-y-1/2 h-5 w-5', mutedText]" />
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Search by name, email, or username..."
              :class="['w-full rounded-xl border pl-11 pr-4 py-2.5 text-sm outline-none transition-all', inputClass]"
            />
          </div>

          <!-- Role Filter Tabs -->
          <div :class="['flex items-center rounded-xl p-1 border gap-1 self-stretch md:self-auto overflow-x-auto', tabContainerClass]">
            <button
              v-for="tab in roleTabs"
              :key="tab.value"
              type="button"
              @click="selectedRole = tab.value"
              :class="[
                'px-3.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-all cursor-pointer',
                selectedRole === tab.value ? activeTabClass : inactiveTabClass
              ]"
            >
              {{ tab.label }}
              <span class="ml-1 opacity-70">({{ getRoleCount(tab.value) }})</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="loading && !userList.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div v-for="i in 6" :key="i" :class="['h-40 rounded-2xl animate-pulse border', skeletonClass]"></div>
      </div>

      <!-- Empty State -->
      <div v-else-if="!filteredUsers.length" :class="['rounded-2xl border p-6 sm:p-12 text-center', cardClass]">
        <UsersIcon :class="['mx-auto h-12 w-12 opacity-30', mutedText]" />
        <h3 :class="['mt-4 font-display text-xl font-bold', headingText]">No Users Found</h3>
        <p :class="['mt-1 text-sm', mutedText]">Try adjusting your search query or selected role filter.</p>
      </div>

      <!-- Users Table -->
      <div v-else :class="['rounded-2xl border overflow-hidden', cardClass]">
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm whitespace-nowrap">
            <thead :class="['text-xs uppercase tracking-wider border-b', dividerClass, mutedText]">
              <tr>
                <th class="px-6 py-4 font-semibold">User</th>
                <th class="px-6 py-4 font-semibold">Role</th>
                <th class="px-6 py-4 font-semibold">Contact</th>
                <th class="px-6 py-4 font-semibold">Status</th>
                <th class="px-6 py-4 font-semibold text-right">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y" :class="dividerClass">
              <tr
                v-for="user in filteredUsers"
                :key="user.id"
                :class="['transition-colors group', isDark ? 'hover:bg-red-500/[0.02]' : 'hover:bg-emerald-50/30']"
              >
                <!-- User Column -->
                <td class="px-6 py-4">
                  <div class="flex items-center gap-3">
                    <div :class="['flex h-10 w-10 shrink-0 items-center justify-center rounded-xl font-display font-bold text-sm border overflow-hidden', avatarClass]">
                      <img
                        v-if="resolveUserAvatar(user)"
                        :src="resolveUserAvatar(user)"
                        :alt="user.name"
                        class="h-full w-full object-cover"
                        @error="handleAvatarError(user.id)"
                      />
                      <span v-else>{{ getInitials(user.name) }}</span>
                    </div>
                    <div class="min-w-0">
                      <div :class="['font-display font-bold leading-tight flex items-center gap-2', valueText]">
                        <span>{{ user.name }}</span>
                        <span
                          v-if="isSelf(user)"
                          class="rounded-md bg-rose-500/15 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-rose-500"
                        >
                          You
                        </span>
                      </div>
                      <div :class="['text-xs mt-0.5', mutedText]">{{ user.email }}</div>
                    </div>
                  </div>
                </td>

                <!-- Role Column -->
                <td class="px-6 py-4">
                  <span :class="['inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold border uppercase tracking-wider', getRoleBadgeClass(normalizeRole(user.role))]">
                    {{ formatRole(normalizeRole(user.role)) }}
                  </span>
                </td>

                <!-- Contact Column -->
                <td class="px-6 py-4">
                  <span v-if="user.phone" :class="['text-xs font-mono', mutedText]">{{ user.phone }}</span>
                  <span v-else :class="['text-xs italic', mutedText]">N/A</span>
                </td>

                <!-- Status Column -->
                <td class="px-6 py-4">
                  <div :class="['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold border uppercase tracking-wider', user.is_active ? activeBadgeClass : inactiveBadgeClass]">
                    <span :class="['h-1.5 w-1.5 rounded-full', user.is_active ? 'bg-emerald-400' : 'bg-red-400']"></span>
                    {{ user.is_active ? 'Active' : 'Suspended' }}
                  </div>
                </td>

                <!-- Actions Column -->
                <td class="px-6 py-4 text-right">
                  <div class="flex items-center justify-end gap-1 opacity-80 group-hover:opacity-100 transition-opacity">
                    <!-- Edit User -->
                    <button
                      type="button"
                      :data-testid="`edit-user-${user.id}`"
                      @click="openEditModal(user)"
                      title="Edit Profile & Role"
                      class="p-2 rounded-lg transition-colors duration-200 hover:bg-blue-500/10 hover:text-blue-500 cursor-pointer"
                      :class="isDark ? 'text-white/60' : 'text-slate-500'"
                    >
                      <PencilSquareIcon class="h-4 w-4" />
                    </button>

                    <!-- Change Role -->
                    <button
                      type="button"
                      :data-testid="`role-user-${user.id}`"
                      @click="openEditModal(user)"
                      title="Change Role"
                      class="p-2 rounded-lg transition-colors duration-200 hover:bg-purple-500/10 hover:text-purple-500 cursor-pointer"
                      :class="isDark ? 'text-white/60' : 'text-slate-500'"
                    >
                      <ShieldCheckIcon class="h-4 w-4" />
                    </button>

                    <!-- Reset Password -->
                    <button
                      type="button"
                      :data-testid="`reset-password-${user.id}`"
                      @click="openPasswordModal(user)"
                      title="Reset Password"
                      class="p-2 rounded-lg transition-colors duration-200 hover:bg-amber-500/10 hover:text-amber-500 cursor-pointer"
                      :class="isDark ? 'text-white/60' : 'text-slate-500'"
                    >
                      <KeyIcon class="h-4 w-4" />
                    </button>

                    <div class="w-px h-4 mx-1" :class="isDark ? 'bg-white/10' : 'bg-slate-200'"></div>

                    <!-- Suspend / Unsuspend -->
                    <button
                      v-if="user.is_active"
                      type="button"
                      @click="deactivate(user.id)"
                      :disabled="actionInProgress === user.id || isSelf(user)"
                      :title="isSelf(user) ? 'Cannot suspend your own active account' : 'Suspend Account'"
                      class="p-2 rounded-lg transition-colors duration-200 hover:bg-red-500/10 hover:text-red-500 disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
                      :class="isDark ? 'text-white/60' : 'text-slate-500'"
                    >
                      <NoSymbolIcon class="h-4 w-4" :class="actionInProgress === user.id ? 'animate-spin' : ''" />
                    </button>

                    <button
                      v-else
                      type="button"
                      @click="activate(user.id)"
                      :disabled="actionInProgress === user.id"
                      title="Unsuspend Account"
                      class="p-2 rounded-lg transition-colors duration-200 hover:bg-emerald-500/10 hover:text-emerald-500 cursor-pointer"
                      :class="isDark ? 'text-white/60' : 'text-slate-500'"
                    >
                      <CheckCircleIcon class="h-4 w-4" :class="actionInProgress === user.id ? 'animate-spin' : ''" />
                    </button>

                    <!-- Delete -->
                    <button
                      type="button"
                      :data-testid="`delete-user-${user.id}`"
                      @click="confirmDeleteUser(user)"
                      :disabled="actionInProgress === user.id || isSelf(user)"
                      :title="isSelf(user) ? 'Cannot delete your own active account' : 'Delete User'"
                      class="p-2 rounded-lg transition-colors duration-200 hover:bg-red-500/15 text-red-500 disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
                    >
                      <TrashIcon class="h-4 w-4" />
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Create / Edit User Modal -->
      <div
        v-if="showUserModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
        @click.self="closeUserModal"
      >
        <div
          role="dialog"
          aria-modal="true"
          :aria-label="editingUser ? 'Edit User' : 'Create User'"
          :class="['w-full max-w-lg max-h-[90dvh] overflow-y-auto rounded-2xl border p-5 sm:p-6 shadow-2xl space-y-5', modalSurfaceClass]"
        >
          <div class="flex items-start justify-between gap-4 border-b pb-4" :class="dividerClass">
            <div>
              <h2 :class="['font-display text-xl font-bold', headingText]">
                {{ editingUser ? 'Edit User & Role' : 'Create Platform User' }}
              </h2>
              <p :class="['text-xs mt-1', mutedText]">
                {{ editingUser ? 'Update profile details or assign a new access role.' : 'Provision a new account with explicit role permissions.' }}
              </p>
            </div>
            <button
              type="button"
              class="rounded-lg p-1.5 text-theme-muted hover:text-theme-text cursor-pointer"
              aria-label="Close modal"
              @click="closeUserModal"
            >
              <XMarkIcon class="h-5 w-5" />
            </button>
          </div>

          <form class="space-y-4" @submit.prevent="submitUserForm">
            <div class="space-y-1.5">
              <label for="sa-user-name" :class="['text-xs font-semibold uppercase tracking-wider', mutedText]">Full Name</label>
              <input
                id="sa-user-name"
                v-model="userForm.name"
                type="text"
                required
                minlength="2"
                placeholder="Jane Doe"
                :class="['w-full rounded-xl border px-4 py-2.5 text-sm outline-none', inputClass]"
              />
            </div>

            <div class="space-y-1.5">
              <label for="sa-user-email" :class="['text-xs font-semibold uppercase tracking-wider', mutedText]">Email Address</label>
              <input
                id="sa-user-email"
                v-model="userForm.email"
                type="email"
                required
                placeholder="jane@candycutz.com"
                :class="['w-full rounded-xl border px-4 py-2.5 text-sm outline-none', inputClass]"
              />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
              <div class="space-y-1.5">
                <label for="sa-user-phone" :class="['text-xs font-semibold uppercase tracking-wider', mutedText]">Phone (Optional)</label>
                <input
                  id="sa-user-phone"
                  v-model="userForm.phone"
                  type="text"
                  placeholder="+234 800 000 0000"
                  :class="['w-full rounded-xl border px-4 py-2.5 text-sm outline-none', inputClass]"
                />
              </div>

              <div class="space-y-1.5">
                <label for="sa-user-role" :class="['text-xs font-semibold uppercase tracking-wider', mutedText]">Role</label>
                <select
                  id="sa-user-role"
                  v-model="userForm.role"
                  required
                  :class="['w-full rounded-xl border px-4 py-2.5 text-sm outline-none', inputClass]"
                >
                  <option value="customer">Customer</option>
                  <option value="barber">Barber</option>
                  <option value="admin">Admin</option>
                  <option value="super_admin">Super Admin</option>
                </select>
              </div>
            </div>

            <div v-if="!editingUser" class="space-y-1.5">
              <label for="sa-user-password" :class="['text-xs font-semibold uppercase tracking-wider', mutedText]">Temporary Password</label>
              <input
                id="sa-user-password"
                v-model="userForm.password"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Minimum 8 characters"
                :class="['w-full rounded-xl border px-4 py-2.5 text-sm outline-none', inputClass]"
              />
            </div>

            <p v-if="userFormError" role="alert" class="rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-xs text-rose-500 font-medium">
              {{ userFormError }}
            </p>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
              <button
                type="button"
                class="rounded-xl border px-4 py-2.5 text-sm font-semibold cursor-pointer"
                :class="refreshBtnClass"
                @click="closeUserModal"
              >
                Cancel
              </button>
              <button
                type="submit"
                data-testid="submit-user-modal"
                :disabled="savingUser"
                class="rounded-xl px-5 py-2.5 text-sm font-bold disabled:opacity-50 cursor-pointer"
                :class="primaryBtnClass"
              >
                {{ savingUser ? 'Saving…' : (editingUser ? 'Save Changes' : 'Create User') }}
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Reset Password Modal -->
      <div
        v-if="showPasswordModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
        @click.self="closePasswordModal"
      >
        <div
          role="dialog"
          aria-modal="true"
          aria-label="Reset Password"
          :class="['w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl border p-5 sm:p-6 shadow-2xl space-y-5', modalSurfaceClass]"
        >
          <div class="flex items-start justify-between gap-4 border-b pb-4" :class="dividerClass">
            <div>
              <h2 :class="['font-display text-xl font-bold', headingText]">Reset Password</h2>
              <p :class="['text-xs mt-1', mutedText]">
                Set a new password for <strong>{{ passwordTarget?.name }}</strong>
              </p>
            </div>
            <button
              type="button"
              class="rounded-lg p-1.5 text-theme-muted hover:text-theme-text cursor-pointer"
              aria-label="Close modal"
              @click="closePasswordModal"
            >
              <XMarkIcon class="h-5 w-5" />
            </button>
          </div>

          <form class="space-y-4" @submit.prevent="submitPasswordReset">
            <div class="space-y-1.5">
              <label for="sa-reset-password" :class="['text-xs font-semibold uppercase tracking-wider', mutedText]">New Password</label>
              <input
                id="sa-reset-password"
                v-model="passwordForm.password"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Minimum 8 characters"
                :class="['w-full rounded-xl border px-4 py-2.5 text-sm outline-none', inputClass]"
              />
            </div>

            <div class="space-y-1.5">
              <label for="sa-reset-confirm" :class="['text-xs font-semibold uppercase tracking-wider', mutedText]">Confirm Password</label>
              <input
                id="sa-reset-confirm"
                v-model="passwordForm.password_confirmation"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                placeholder="Repeat new password"
                :class="['w-full rounded-xl border px-4 py-2.5 text-sm outline-none', inputClass]"
              />
            </div>

            <p v-if="passwordFormError" role="alert" class="rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-xs text-rose-500 font-medium">
              {{ passwordFormError }}
            </p>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
              <button
                type="button"
                class="rounded-xl border px-4 py-2.5 text-sm font-semibold cursor-pointer"
                :class="refreshBtnClass"
                @click="closePasswordModal"
              >
                Cancel
              </button>
              <button
                type="submit"
                data-testid="submit-password-modal"
                :disabled="savingPassword"
                class="rounded-xl px-5 py-2.5 text-sm font-bold disabled:opacity-50 cursor-pointer"
                :class="primaryBtnClass"
              >
                {{ savingPassword ? 'Updating…' : 'Update Password' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </SuperAdminLayout>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useTheme } from '@/core/composables/useTheme';
import { useConfirm } from '@/core/composables/useConfirm';
import { useAuthStore } from '@/modules/auth/store/auth.store';
import { getStorageUrl } from '@/core/utils/url';
import SuperAdminLayout from '@/portals/superadmin/layouts/SuperAdminLayout.vue';
import { superadminApi } from '@/shared/api/old_superadminApi';
import { useToast } from '@/core/composables/useToast';
import {
  UsersIcon,
  UserPlusIcon,
  ArrowPathIcon,
  MagnifyingGlassIcon,
  PencilSquareIcon,
  KeyIcon,
  ShieldCheckIcon,
  NoSymbolIcon,
  CheckCircleIcon,
  TrashIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline';

const toast = useToast();
const { confirm } = useConfirm();
const authStore = useAuthStore();
const { isDark } = useTheme();

const users = ref([]);
const failedAvatarIds = ref(new Set());
const loading = ref(true);
const actionInProgress = ref(null);
const searchQuery = ref('');
const selectedRole = ref('all');

const showUserModal = ref(false);
const editingUser = ref(null);
const savingUser = ref(false);
const userFormError = ref('');
const userForm = reactive({
  name: '',
  email: '',
  phone: '',
  role: 'customer',
  password: '',
});

const showPasswordModal = ref(false);
const passwordTarget = ref(null);
const savingPassword = ref(false);
const passwordFormError = ref('');
const passwordForm = reactive({
  password: '',
  password_confirmation: '',
});

const roleTabs = [
  { label: 'All Users', value: 'all' },
  { label: 'Super Admins', value: 'super_admin' },
  { label: 'Admins', value: 'admin' },
  { label: 'Barbers', value: 'barber' },
  { label: 'Customers', value: 'customer' },
];

const normalizeRole = (role) => String(role?.value ?? role ?? '').trim().toLowerCase();

const isSelf = (user) => Boolean(authStore?.user?.id && Number(authStore.user.id) === Number(user?.id));

const userList = computed(() => {
  const data = users.value;
  return Array.isArray(data) ? data : (data?.data || []);
});

const filteredUsers = computed(() => {
  let list = userList.value;

  if (selectedRole.value !== 'all') {
    list = list.filter((u) => normalizeRole(u.role) === selectedRole.value);
  }

  if (searchQuery.value.trim()) {
    const q = searchQuery.value.toLowerCase().trim();
    list = list.filter((u) =>
      (u.name && u.name.toLowerCase().includes(q)) ||
      (u.email && u.email.toLowerCase().includes(q)) ||
      (u.username && u.username.toLowerCase().includes(q))
    );
  }

  return list;
});

const getRoleCount = (role) => {
  const list = userList.value;
  if (role === 'all') return list.length;
  return list.filter((u) => normalizeRole(u.role) === role).length;
};

const getInitials = (name) => {
  if (!name) return 'U';
  return name
    .split(' ')
    .map((n) => n[0])
    .join('')
    .toUpperCase()
    .slice(0, 2);
};

const formatRole = (role) => {
  if (role === 'super_admin') return 'Super Admin';
  if (role === 'admin') return 'Admin';
  if (role === 'barber') return 'Barber';
  if (role === 'customer') return 'Customer';
  return role || 'User';
};

const resolveUserAvatar = (user) => {
  if (!user || failedAvatarIds.value.has(user.id)) return null;
  const raw = user.avatar_url || user.avatar;
  if (!raw) return null;
  return getStorageUrl(raw);
};

const handleAvatarError = (userId) => {
  failedAvatarIds.value = new Set([...failedAvatarIds.value, userId]);
};

async function loadUsers() {
  loading.value = true;
  try {
    const response = await superadminApi.users({ per_page: 100 });
    users.value = response.data?.data || response.data || [];
    failedAvatarIds.value = new Set();
  } catch (err) {
    console.error('Failed to load users:', err);
    toast.error('Failed to load users');
  } finally {
    loading.value = false;
  }
}

function openCreateModal() {
  editingUser.value = null;
  userForm.name = '';
  userForm.email = '';
  userForm.phone = '';
  userForm.role = 'customer';
  userForm.password = '';
  userFormError.value = '';
  showUserModal.value = true;
}

function openEditModal(user) {
  editingUser.value = user;
  userForm.name = user.name || '';
  userForm.email = user.email || '';
  userForm.phone = user.phone || '';
  userForm.role = normalizeRole(user.role) || 'customer';
  userForm.password = '';
  userFormError.value = '';
  showUserModal.value = true;
}

function closeUserModal() {
  showUserModal.value = false;
  editingUser.value = null;
  userFormError.value = '';
}

async function submitUserForm() {
  userFormError.value = '';
  const payload = {
    name: userForm.name.trim(),
    email: userForm.email.trim(),
    phone: userForm.phone.trim() || null,
    role: userForm.role,
  };

  if (!editingUser.value) {
    if (userForm.password.length < 8) {
      userFormError.value = 'Password must be at least 8 characters.';
      return;
    }
    payload.password = userForm.password;
  }

  savingUser.value = true;
  try {
    if (editingUser.value) {
      await superadminApi.updateUser(editingUser.value.id, payload);
      toast.success(`Updated ${payload.name} successfully.`);
    } else {
      await superadminApi.createUser(payload);
      toast.success(`Created ${payload.name} (${formatRole(payload.role)}).`);
    }
    closeUserModal();
    await loadUsers();
  } catch (err) {
    userFormError.value = err?.response?.data?.message || err?.message || 'Unable to save user.';
  } finally {
    savingUser.value = false;
  }
}

function openPasswordModal(user) {
  passwordTarget.value = user;
  passwordForm.password = '';
  passwordForm.password_confirmation = '';
  passwordFormError.value = '';
  showPasswordModal.value = true;
}

function closePasswordModal() {
  showPasswordModal.value = false;
  passwordTarget.value = null;
  passwordFormError.value = '';
}

async function submitPasswordReset() {
  passwordFormError.value = '';
  if (!passwordTarget.value) return;
  if (passwordForm.password.length < 8) {
    passwordFormError.value = 'Password must be at least 8 characters.';
    return;
  }
  if (passwordForm.password !== passwordForm.password_confirmation) {
    passwordFormError.value = 'Passwords do not match.';
    return;
  }

  savingPassword.value = true;
  try {
    await superadminApi.resetPassword(
      passwordTarget.value.id,
      passwordForm.password,
      passwordForm.password_confirmation
    );
    toast.success(`Password for ${passwordTarget.value.name} reset successfully.`);
    closePasswordModal();
  } catch (err) {
    passwordFormError.value = err?.response?.data?.message || err?.message || 'Failed to reset password.';
  } finally {
    savingPassword.value = false;
  }
}

async function activate(id) {
  actionInProgress.value = id;
  try {
    await superadminApi.activateUser(id);
    toast.success('User activated successfully');
    await loadUsers();
  } catch (err) {
    console.error('Failed to activate user:', err);
    toast.error(err?.response?.data?.message || 'Failed to activate user');
  } finally {
    actionInProgress.value = null;
  }
}

async function deactivate(id) {
  actionInProgress.value = id;
  try {
    await superadminApi.deactivateUser(id);
    toast.success('User deactivated');
    await loadUsers();
  } catch (err) {
    console.error('Failed to deactivate user:', err);
    toast.error(err?.response?.data?.message || 'Failed to deactivate user');
  } finally {
    actionInProgress.value = null;
  }
}

async function confirmDeleteUser(user) {
  if (isSelf(user)) {
    toast.error('You cannot delete your own active Super Admin account.');
    return;
  }

  const confirmed = await confirm({
    title: 'Delete User Account',
    message: `Are you sure you want to delete ${user.name} (${user.email})? This revokes their access immediately.`,
    confirmText: 'Delete User',
    cancelText: 'Cancel',
    variant: 'danger',
  });
  if (!confirmed) return;

  actionInProgress.value = user.id;
  try {
    await superadminApi.deleteUser(user.id);
    toast.success(`${user.name} deleted.`);
    await loadUsers();
  } catch (err) {
    toast.error(err?.response?.data?.message || err?.message || 'Failed to delete user');
  } finally {
    actionInProgress.value = null;
  }
}

onMounted(loadUsers);

// Theme-Aware Computed Classes
const bannerClass = computed(() =>
  isDark.value
    ? 'bg-gradient-to-br from-red-950/60 via-black to-black border-red-500/20'
    : 'bg-gradient-to-br from-emerald-50 via-white to-white border-emerald-500/20'
);

const headingText = computed(() => (isDark.value ? 'text-red-400' : 'text-emerald-700'));
const valueText = computed(() => (isDark.value ? 'text-white' : 'text-slate-900'));
const mutedText = computed(() => (isDark.value ? 'text-white/50' : 'text-slate-500'));

const primaryBtnClass = computed(() =>
  isDark.value
    ? 'bg-red-600 text-white hover:bg-red-500'
    : 'bg-emerald-600 text-white hover:bg-emerald-500'
);

const refreshBtnClass = computed(() =>
  isDark.value
    ? 'bg-red-500/10 border-red-500/30 text-red-400 hover:bg-red-500/20'
    : 'bg-emerald-500/10 border-emerald-500/30 text-emerald-700 hover:bg-emerald-500/20'
);

const inputClass = computed(() =>
  isDark.value
    ? 'bg-black/60 border-red-500/20 text-white placeholder-white/30 focus:border-red-500/60 focus:ring-1 focus:ring-red-500/40'
    : 'bg-white border-emerald-500/20 text-slate-900 placeholder-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-500/40'
);

const modalSurfaceClass = computed(() =>
  isDark.value
    ? 'bg-[#0f0606] border-red-500/25 text-white'
    : 'bg-white border-emerald-500/25 text-slate-900'
);

const tabContainerClass = computed(() =>
  isDark.value ? 'bg-black/60 border-red-500/20' : 'bg-slate-100 border-emerald-500/20'
);

const activeTabClass = computed(() =>
  isDark.value
    ? 'bg-red-600 text-white shadow-lg shadow-red-600/30'
    : 'bg-emerald-600 text-white shadow-lg shadow-emerald-600/30'
);

const inactiveTabClass = computed(() =>
  isDark.value ? 'text-white/60 hover:text-white' : 'text-slate-600 hover:text-slate-900'
);

const cardClass = computed(() =>
  isDark.value
    ? 'bg-[#0a0202]/80 border-red-500/15'
    : 'bg-white border-emerald-500/15 shadow-sm'
);

const skeletonClass = computed(() =>
  isDark.value ? 'bg-red-500/5 border-red-500/10' : 'bg-emerald-500/5 border-emerald-500/10'
);

const avatarClass = computed(() =>
  isDark.value
    ? 'bg-red-500/15 border-red-500/30 text-red-400'
    : 'bg-emerald-500/15 border-emerald-500/30 text-emerald-700'
);

const activeBadgeClass = computed(() =>
  isDark.value
    ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400'
    : 'bg-emerald-50 border-emerald-200 text-emerald-700'
);

const inactiveBadgeClass = computed(() =>
  isDark.value
    ? 'bg-red-500/15 border-red-500/30 text-red-400'
    : 'bg-red-50 border-red-200 text-red-700'
);

const dividerClass = computed(() =>
  isDark.value ? 'border-red-500/10' : 'border-emerald-500/10'
);

const getRoleBadgeClass = (role) => {
  const dark = isDark.value;
  if (role === 'super_admin' || role === 'admin') {
    return dark
      ? 'bg-red-500/15 text-red-400 border-red-500/30'
      : 'bg-emerald-100 text-emerald-800 border-emerald-200';
  }
  if (role === 'barber') {
    return dark
      ? 'bg-amber-500/15 text-amber-400 border-amber-500/30'
      : 'bg-amber-50 text-amber-700 border-amber-200';
  }
  return dark
    ? 'bg-blue-500/15 text-blue-400 border-blue-500/30'
    : 'bg-blue-50 text-blue-700 border-blue-200';
};
</script>
