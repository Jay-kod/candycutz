<template>
  <CustomerLayout>
    <section
      data-testid="customer-profile-container"
      class="animate-fade-in mx-auto w-full max-w-4xl min-w-0 space-y-4 sm:space-y-6 pb-6 sm:pb-12"
    >
      <!-- Profile Header Banner -->
      <div
        v-if="showCompletePhoneBanner"
        class="flex flex-col gap-2 rounded-2xl border border-gold/40 bg-gold/10 px-4 py-3 text-xs sm:flex-row sm:items-center sm:justify-between sm:text-sm"
      >
        <div>
          <p class="font-bold text-theme-text">Your Google account is connected!</p>
          <p class="mt-0.5 text-theme-muted">
            Google didn't share a mobile number for your account. Add your phone number below so we can send appointment updates.
          </p>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-center">
          <button
            type="button"
            class="shrink-0 rounded-lg bg-[var(--color-accent)] px-3 py-1.5 text-xs font-bold text-white hover:brightness-110 cursor-pointer"
            @click="startEditing('phone')"
          >
            Add Phone
          </button>
          <button
            type="button"
            class="shrink-0 rounded-lg border border-theme-border bg-theme-surface px-3 py-1.5 text-xs font-semibold text-theme-muted hover:text-theme-text cursor-pointer"
            @click="dismissPhoneBanner = true"
          >
            Dismiss
          </button>
        </div>
      </div>

      <!-- Unified Profile Header + Personal Information / In-Place Edit Form -->
      <CustomerProfileHeader
        :avatar-preview="avatarPreview"
        :initials="initials"
        :name="form.name"
        :email="form.email"
        :username="form.username"
        :phone="form.phone"
        :gender="form.gender"
        :bio="form.bio"
        :member-since="memberSince"
        :is-email-verified="isEmailVerified"
        :total-bookings="totalBookings"
        :uploading="saving"
        :is-editing="isEditing"
        @pick-avatar="openAvatarPicker"
        @avatar-error="avatarPreview = null"
        @edit="startEditing()"
        @open-settings="scrollToPreferences"
      >
        <template #editor>
          <div ref="editFormRef">
            <CustomerProfileFormCard
              :form="form"
              :avatar-preview="avatarPreview"
              :saving="saving"
              :status="status"
              :is-email-verified="isEmailVerified"
              :can-change-username="canChangeUsername"
              :can-change-email="canChangeEmail"
              :username-change-countdown="usernameChangeCountdown"
              :username-error="usernameError"
              @submit="submit"
              @cancel="cancelEditing"
              @pick-avatar="openAvatarPicker"
              @remove-avatar="removeAvatar"
              @avatar-error="avatarPreview = null"
              @update:field="updateFormField"
            />
          </div>
        </template>
      </CustomerProfileHeader>
      <input ref="avatarInput" type="file" accept="image/*" @change="handleFile" class="hidden" />

      <!-- Structured Lower Grid: Collapsible Email & Privacy Dropdowns on Left, Recent Activity on Right -->
      <div ref="preferencesRef" class="grid w-full min-w-0 grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-2 items-start">
        <div class="w-full min-w-0 space-y-3 sm:space-y-4">
          <!-- Email Verification & Security Dropdown -->
          <div class="w-full max-w-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] dark:border-white/[0.08] bg-[var(--color-bg-secondary)] dark:bg-[#101116] shadow-sm">
            <button
              type="button"
              data-testid="toggle-email-card-btn"
              :aria-expanded="openPanels.email"
              aria-controls="profile-email-panel"
              class="flex w-full min-h-[60px] items-center justify-between gap-3 px-4 py-3.5 sm:px-5 text-left transition-colors hover:bg-[var(--color-bg-tertiary)]/50 dark:hover:bg-white/[0.03] cursor-pointer"
              @click="openPanels.email = !openPanels.email"
            >
              <div class="flex min-w-0 flex-1 items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[var(--color-accent)]/25 bg-[var(--color-accent)]/10 text-[var(--color-accent)]">
                  <EnvelopeIcon class="h-4.5 w-4.5" aria-hidden="true" />
                </span>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-bold text-slate-900 dark:text-white text-left-forced">
                    Email Verification &amp; Security
                  </p>
                  <p class="mt-0.5 truncate text-xs text-[var(--color-text-secondary)] text-left-forced">
                    {{ form.email || 'Not set yet' }}
                  </p>
                </div>
              </div>
              <div class="flex shrink-0 items-center gap-2">
                <span
                  class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                  :class="isEmailVerified
                    ? 'border border-emerald-500/25 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                    : 'border border-amber-500/25 bg-amber-500/10 text-amber-600 dark:text-amber-400'"
                >
                  {{ isEmailVerified ? 'Verified' : 'Unverified' }}
                </span>
                <ChevronDownIcon
                  class="h-4.5 w-4.5 text-[var(--color-text-muted)] transition-transform duration-200"
                  :class="{ 'rotate-180': openPanels.email }"
                  aria-hidden="true"
                />
              </div>
            </button>
            <div
              v-if="openPanels.email"
              id="profile-email-panel"
              data-testid="profile-email-panel"
              class="min-w-0 overflow-x-hidden border-t border-[var(--color-border-subtle)] dark:border-white/[0.06] p-4 sm:p-5"
            >
              <EmailVerificationCard :email="form.email" embedded />
            </div>
          </div>

          <!-- Cookie & Tracking Privacy Preferences Dropdown -->
          <div
            v-if="!hasConsented"
            data-testid="customer-cookie-preferences-section"
            class="w-full max-w-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] dark:border-white/[0.08] bg-[var(--color-bg-secondary)] dark:bg-[#101116] shadow-sm"
          >
            <button
              type="button"
              data-testid="toggle-privacy-card-btn"
              :aria-expanded="openPanels.privacy"
              aria-controls="profile-privacy-panel"
              class="flex w-full min-h-[60px] items-center justify-between gap-3 px-4 py-3.5 sm:px-5 text-left transition-colors hover:bg-[var(--color-bg-tertiary)]/50 dark:hover:bg-white/[0.03] cursor-pointer"
              @click="openPanels.privacy = !openPanels.privacy"
            >
              <div class="flex min-w-0 flex-1 items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-indigo-500/25 bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                  <ShieldCheckIcon class="h-4.5 w-4.5" aria-hidden="true" />
                </span>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-bold text-slate-900 dark:text-white text-left-forced">
                    Cookie &amp; Tracking Preferences
                  </p>
                  <p class="mt-0.5 truncate text-xs text-[var(--color-text-secondary)] text-left-forced">
                    Manage privacy, analytics &amp; cookie consent
                  </p>
                </div>
              </div>
              <div class="flex shrink-0 items-center gap-2">
                <span class="rounded-full border border-[var(--color-border)] dark:border-white/10 bg-[var(--color-bg-tertiary)]/70 dark:bg-white/[0.04] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-secondary)]">
                  Privacy
                </span>
                <ChevronDownIcon
                  class="h-4.5 w-4.5 text-[var(--color-text-muted)] transition-transform duration-200"
                  :class="{ 'rotate-180': openPanels.privacy }"
                  aria-hidden="true"
                />
              </div>
            </button>
            <div
              v-if="openPanels.privacy"
              id="profile-privacy-panel"
              data-testid="profile-privacy-panel"
              class="min-w-0 overflow-x-hidden border-t border-[var(--color-border-subtle)] dark:border-white/[0.06] p-4 sm:p-5"
            >
              <UserProfileCookiePreferencesCard embedded />
            </div>
          </div>
        </div>

        <CustomerProfileActivityCard
          class="w-full min-w-0"
          :is-dark="isDark"
          :latest-bookings="history.appointments || []"
          :security-activities="history.account_activities || []"
        />
      </div>
    </section>
  </CustomerLayout>
</template>

<script setup>
import { nextTick, onMounted, reactive, ref, computed } from 'vue';
import { useRoute } from 'vue-router';
import CustomerLayout from '@/portals/customer/layouts/CustomerLayout.vue';
import { client } from '@/shared/api/client';
import { useToast } from '../../../core/composables/useToast';
import { useAuthStore } from '../../auth/store/auth.store';
import { getStorageUrl } from '@/core/utils/url';
import { compressImageFile } from '@/shared/utils/compressImage';
import { ChevronDownIcon, EnvelopeIcon, ShieldCheckIcon } from '@heroicons/vue/24/outline';
import EmailVerificationCard from '@/shared/components/EmailVerificationCard.vue';
import UserProfileCookiePreferencesCard from '@/shared/components/UserProfileCookiePreferencesCard.vue';
import { useCookieConsent } from '@/shared/composables/useCookieConsent';
import CustomerProfileHeader from '../components/profile/CustomerProfileHeader.vue';
import CustomerProfileFormCard from '../components/profile/CustomerProfileFormCard.vue';
import CustomerProfileActivityCard from '../components/profile/CustomerProfileActivityCard.vue';
import { useTheme } from '@/core/composables/useTheme';

const route = useRoute?.() || {};
const toast = useToast();
const authStore = useAuthStore();
const { isDark } = useTheme();
const { hasConsented } = useCookieConsent();
const cachedUser = authStore.user || {};
const cachedPhone = String(cachedUser.phone || '').trim();
const form = reactive({
  name: cachedUser.name || '',
  username: formatUsernameForDisplay(cachedUser.username),
  email: cachedUser.email || '',
  phone: cachedPhone && cachedPhone.toUpperCase() !== 'N/A' ? cachedPhone : '',
  gender: cachedUser.gender || '',
  bio: '',
  avatar: null,
});
const isEditing = ref(false);
const openPanels = reactive({
  email: false,
  privacy: false,
});
const dismissPhoneBanner = ref(false);
const showCompletePhoneBanner = computed(
  () => !dismissPhoneBanner.value && route?.query?.complete === 'phone' && !String(form.phone || '').trim()
);
const status = ref('');
const usernameError = ref('');
const saving = ref(false);
const history = ref({});
const originalProfile = ref({});
const initialAvatarUrl = cachedUser.avatar_url || cachedUser.avatar;
const avatarPreview = ref(initialAvatarUrl ? getStorageUrl(initialAvatarUrl) : null);
const avatarInput = ref(null);
const editFormRef = ref(null);
const preferencesRef = ref(null);
const removeAvatarRequested = ref(false);

const memberSince = computed(() => originalProfile.value.created_at || authStore.user?.created_at || '');

const totalBookings = computed(() => {
  if (typeof originalProfile.value.appointments_count === 'number') {
    return originalProfile.value.appointments_count;
  }
  return Array.isArray(history.value?.appointments) ? history.value.appointments.length : 0;
});

const startEditing = async (focusField = 'name') => {
  usernameError.value = '';
  status.value = '';
  isEditing.value = true;
  await nextTick();
  const selector = focusField === 'phone' ? '#profile-phone' : '#profile-name';
  editFormRef.value?.querySelector?.(selector)?.focus?.({ preventScroll: false });
};

const cancelEditing = () => {
  const profile = originalProfile.value || {};
  const savedPhone = String(profile.phone || '').trim();
  form.name = profile.name || '';
  form.username = formatUsernameForDisplay(profile.username);
  form.email = profile.email || '';
  form.phone = savedPhone && savedPhone.toUpperCase() !== 'N/A' ? savedPhone : '';
  form.gender = profile.gender || '';
  form.bio = profile.bio || '';
  form.avatar = null;
  removeAvatarRequested.value = false;
  usernameError.value = '';
  status.value = '';
  isEditing.value = false;
};

const scrollToPreferences = () => {
  if (!isEmailVerified.value) {
    openPanels.email = true;
  }
  preferencesRef.value?.scrollIntoView?.({ behavior: 'smooth', block: 'start' });
};

const openAvatarPicker = () => {
  avatarInput.value?.click();
};

const updateFormField = ({ key, value }) => {
  if (key in form) {
    if (key === 'username') {
      form.username = `@${String(value ?? '').replace(/^@+/, '')}`;
      usernameError.value = '';
    } else {
      form[key] = value;
    }
  }
};

const isEmailVerified = computed(() => {
  return !!authStore.user?.is_email_verified || !!authStore.user?.email_verified_at;
});

const initials = computed(() => {
  const name = form.name || form.username || form.email || '?';
  return name.split(' ').map((w) => w[0]).join('').toUpperCase().slice(0, 2);
});

const usernameChangeCountdown = computed(() => {
  if (typeof originalProfile.value.username_cooldown_days_remaining === 'number') {
    return originalProfile.value.username_cooldown_days_remaining;
  }
  const lastChanged = originalProfile.value.last_username_change_at || originalProfile.value.last_username_change;
  if (!lastChanged) return 0;
  const targetDate = new Date(lastChanged);
  targetDate.setDate(targetDate.getDate() + 60);
  const diffDays = Math.ceil((targetDate.getTime() - Date.now()) / (1000 * 60 * 60 * 24));
  return diffDays > 0 ? diffDays : 0;
});

const canChangeUsername = computed(() => {
  if (typeof originalProfile.value.can_change_username === 'boolean') {
    return originalProfile.value.can_change_username;
  }
  const lastChanged = originalProfile.value.last_username_change_at || originalProfile.value.last_username_change;
  if (!originalProfile.value.username || !lastChanged) return true;
  return usernameChangeCountdown.value === 0;
});

const canChangeEmail = computed(() => {
  if (!originalProfile.value.email || !originalProfile.value.last_email_change) return true;
  const targetDate = new Date(originalProfile.value.last_email_change);
  targetDate.setDate(targetDate.getDate() + 30);
  return new Date() > targetDate;
});

function extractApiError(error, fallback) {
  return (
    error.response?.data?.message ||
    error.response?.data?.error?.message ||
    (typeof error.response?.data?.error === 'string' ? error.response?.data?.error : null) ||
    fallback
  );
}

async function handleFile(event) {
  const file = event.target.files?.[0];
  if (!file) return;
  if (file.size > 5 * 1024 * 1024) {
    toast.error('Image must be under 5MB');
    return;
  }

  removeAvatarRequested.value = false;
  const compressedFile = await compressImageFile(file).catch(() => file);
  form.avatar = compressedFile;
  const reader = new FileReader();
  reader.onload = (e) => {
    avatarPreview.value = e.target?.result || null;
  };
  reader.readAsDataURL(compressedFile);

  const uploadData = new FormData();
  uploadData.append('avatar', compressedFile);
  saving.value = true;
  try {
    const res = await client.post('/customer/avatar', uploadData);
    const updated = res.data?.data?.profile?.data ?? res.data?.data?.user ?? res.data?.data ?? {};
    const newAvatar = updated.avatar_url || updated.avatar;
    if (newAvatar) avatarPreview.value = getStorageUrl(newAvatar);
    form.avatar = null;
    await authStore.fetchUser();
    toast.success('Profile picture saved successfully');
  } catch (error) {
    toast.error(extractApiError(error, 'Failed to upload profile picture'));
  } finally {
    saving.value = false;
  }
}

async function removeAvatar() {
  saving.value = true;
  try {
    await client.delete('/customer/avatar');
    form.avatar = null;
    avatarPreview.value = null;
    removeAvatarRequested.value = false;
    if (avatarInput.value) avatarInput.value.value = '';
    await authStore.fetchUser();
    toast.success('Profile picture removed');
  } catch (error) {
    toast.error(extractApiError(error, 'Failed to remove profile picture'));
  } finally {
    saving.value = false;
  }
}

function formatUsernameForDisplay(raw) {
  const cleaned = String(raw || '').trim().replace(/^@+/, '');
  return `@${cleaned}`;
}

async function submit() {
  usernameError.value = '';
  status.value = '';

  const trimmedUsername = String(form.username || '').trim();
  const usernameToSubmit = trimmedUsername === '@' ? '' : trimmedUsername;
  if (canChangeUsername.value && usernameToSubmit !== '') {
    if (!usernameToSubmit.startsWith('@')) {
      usernameError.value = 'Username must start with @ (for example: @yourname).';
      toast.error(usernameError.value);
      return;
    }
    if (!/^@[a-zA-Z0-9_-]{3,30}$/.test(usernameToSubmit)) {
      usernameError.value = 'Username must start with @ followed by 3-30 letters, numbers, underscores, or hyphens.';
      toast.error(usernameError.value);
      return;
    }
  }

  saving.value = true;
  const payload = new FormData();
  payload.append('name', form.name);
  payload.append('phone', form.phone || '');
  payload.append('gender', form.gender || '');
  payload.append('username', usernameToSubmit);
  payload.append('email', form.email || '');
  payload.append('bio', form.bio || '');
  if (removeAvatarRequested.value) payload.append('remove_avatar', '1');
  else if (form.avatar instanceof File) payload.append('avatar', form.avatar);

  const loadingToastId =
    typeof toast.loading === 'function'
      ? toast.loading({
          category: 'profile',
          message: 'Updating your profile details...',
          loadingLabel: 'Saving...',
        })
      : null;

  try {
    const response = await client.post('/customer/profile', payload);
    status.value = response.data?.message || 'Profile updated successfully!';
    if (loadingToastId && typeof toast.update === 'function') {
      toast.update(loadingToastId, {
        type: 'success',
        category: 'profile',
        title: 'Profile updated',
        message: 'Your personal details have been saved successfully.',
      });
    } else {
      toast.success('Profile updated');
    }
    form.avatar = null;
    removeAvatarRequested.value = false;
    await loadProfile();
    await authStore.fetchUser();
    isEditing.value = false;
  } catch (error) {
    const fieldUsernameError =
      error.response?.data?.errors?.username?.[0] ||
      error.response?.data?.error?.details?.field_errors?.username?.[0] ||
      '';
    if (fieldUsernameError) {
      usernameError.value = fieldUsernameError;
    }
    const errMsg = fieldUsernameError || extractApiError(error, 'Failed to update profile');
    if (loadingToastId && typeof toast.update === 'function') {
      toast.update(loadingToastId, {
        type: 'error',
        category: 'profile',
        title: 'Could not save',
        message: errMsg,
        retryLabel: 'Try again',
        onRetry: () => {
          submit();
        },
      });
    } else {
      toast.error(errMsg);
    }
  } finally {
    saving.value = false;
  }
}

async function loadProfile() {
  try {
    const response = await client.get('/customer/profile');
    const profile = response.data?.data?.profile?.data ?? response.data?.data?.profile ?? {};
    originalProfile.value = profile;
    const loadedPhone = String(profile.phone || '').trim();
    form.name = profile.name || '';
    form.username = formatUsernameForDisplay(profile.username);
    form.email = profile.email || '';
    form.phone = loadedPhone && loadedPhone.toUpperCase() !== 'N/A' ? loadedPhone : '';
    form.gender = profile.gender || '';
    form.bio = profile.bio || '';
    history.value = response.data?.data?.history || {};
    const avatarUrl = profile.avatar_url || profile.avatar;
    avatarPreview.value = avatarUrl ? getStorageUrl(avatarUrl) : null;
  } catch (err) {
    console.error('Failed to load profile:', err);
  }
}

onMounted(() => {
  loadProfile();
});
</script>
