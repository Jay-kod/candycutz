<template>
  <CustomerLayout>
    <section class="animate-fade-in space-y-4 sm:space-y-6 lg:space-y-8 pb-6 sm:pb-12">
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

      <!-- Structured Lower Grid: Verification & Privacy on Left, Recent Activity on Right -->
      <div ref="preferencesRef" class="grid gap-4 sm:gap-6 lg:grid-cols-2 items-start">
        <div class="space-y-4 sm:space-y-6">
          <EmailVerificationCard :email="form.email" />
          <UserProfileCookiePreferencesCard />
        </div>
        <CustomerProfileActivityCard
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
import EmailVerificationCard from '@/shared/components/EmailVerificationCard.vue';
import UserProfileCookiePreferencesCard from '@/shared/components/UserProfileCookiePreferencesCard.vue';
import CustomerProfileHeader from '../components/profile/CustomerProfileHeader.vue';
import CustomerProfileFormCard from '../components/profile/CustomerProfileFormCard.vue';
import CustomerProfileActivityCard from '../components/profile/CustomerProfileActivityCard.vue';
import { useTheme } from '@/core/composables/useTheme';

const route = useRoute?.() || {};
const toast = useToast();
const authStore = useAuthStore();
const { isDark } = useTheme();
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

  try {
    const response = await client.post('/customer/profile', payload);
    status.value = response.data?.message || 'Profile updated successfully!';
    toast.success('Profile updated');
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
    toast.error(fieldUsernameError || extractApiError(error, 'Failed to update profile'));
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
