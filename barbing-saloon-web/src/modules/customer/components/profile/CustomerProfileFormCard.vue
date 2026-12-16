<template>
  <form
    class="rounded-2xl border border-[var(--color-border)] dark:border-white/[0.08] bg-[var(--color-bg-tertiary)]/40 dark:bg-white/[0.03] p-4 sm:p-5"
    @submit.prevent="$emit('submit')"
  >
    <div
      class="flex items-center justify-between gap-2 pb-3.5 border-b border-[var(--color-border-subtle)] dark:border-white/[0.06]"
    >
      <h2 class="font-display text-base sm:text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
        <UserCircleIcon class="w-5 h-5 text-[var(--color-accent)] shrink-0" />
        <span>Edit Personal Information</span>
      </h2>
      <button
        type="button"
        data-testid="profile-edit-cancel-btn"
        :disabled="saving"
        class="rounded-lg border border-[var(--color-border)] dark:border-white/10 px-3 py-1.5 text-xs font-semibold text-[var(--color-text-secondary)] hover:text-slate-900 dark:hover:text-white transition-colors disabled:opacity-50 cursor-pointer"
        @click="$emit('cancel')"
      >
        Cancel
      </button>
    </div>

    <!-- Avatar Preview Row -->
    <div
      v-if="avatarPreview"
      class="mt-4 sm:mt-5 rounded-xl md:rounded-2xl border border-[var(--color-border)] md:border-slate-200 md:dark:border-white/[0.06] bg-[var(--color-bg-tertiary)]/50 md:bg-slate-50 md:dark:bg-white/[0.03] p-3 sm:p-3.5 flex items-center gap-3 sm:gap-4"
    >
      <img
        :src="avatarPreview"
        @error="$emit('avatar-error')"
        alt="Profile picture"
        class="h-11 w-11 sm:h-12 sm:w-12 rounded-lg md:rounded-xl object-cover border border-[var(--color-accent)]/30 shrink-0"
      />
      <div class="flex-1 min-w-0">
        <p class="text-xs font-bold text-slate-900 dark:text-white truncate text-left-forced">
          {{ form.name || form.username || 'Custom Avatar' }}
        </p>
        <p class="text-[11px] text-[var(--color-text-secondary)] text-left-forced">
          Tap avatar above to change photo
        </p>
      </div>
      <button
        type="button"
        @click="$emit('remove-avatar')"
        :disabled="saving"
        class="min-h-[36px] shrink-0 text-xs font-semibold text-red-500 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 transition-colors px-3 py-1.5 rounded-lg border border-red-500/20 hover:bg-red-50 dark:hover:bg-red-500/10 disabled:opacity-50"
      >
        Remove
      </button>
    </div>

    <button
      v-else
      type="button"
      class="mt-4 sm:mt-5 w-full text-left rounded-xl md:rounded-2xl border border-dashed border-[var(--color-border)] md:border-slate-200 md:dark:border-white/10 bg-[var(--color-bg-tertiary)]/40 md:bg-slate-50/50 md:dark:bg-white/[0.02] p-3.5 sm:p-4 flex items-center gap-3 sm:gap-3.5 cursor-pointer hover:border-amber-400/50 dark:hover:border-white/20 transition-colors"
      @click="$emit('pick-avatar')"
    >
      <div
        class="h-10 w-10 sm:h-11 sm:w-11 rounded-lg md:rounded-xl bg-[var(--color-bg-secondary)] md:bg-slate-100 md:dark:bg-white/[0.04] border border-[var(--color-border)] md:border-slate-200 md:dark:border-white/10 flex items-center justify-center shrink-0 text-[var(--color-accent)]"
      >
        <CameraIcon class="w-5 h-5" />
      </div>
      <div class="min-w-0 flex-1">
        <p class="text-xs font-bold text-slate-900 dark:text-white text-left-forced">
          Upload Profile Photo
        </p>
        <p class="text-[11px] text-[var(--color-text-secondary)] text-left-forced">
          PNG, JPG or WebP (max 5MB)
        </p>
      </div>
    </button>

    <div class="mt-4 sm:mt-5 space-y-3.5 sm:space-y-4">
      <div class="space-y-1.5">
        <label
          for="profile-username"
          class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]"
        >
          Username
        </label>
        <input
          id="profile-username"
          :value="form.username || '@'"
          @input="handleUsernameInput"
          @keydown="handleUsernameKeydown"
          placeholder="@yourname"
          :disabled="!canChangeUsername"
          :class="[
            'w-full min-h-[44px] rounded-lg md:rounded-xl border bg-[var(--color-bg-primary)] md:bg-slate-50 md:dark:bg-white/[0.04] px-3.5 sm:px-4 py-2.5 text-base md:text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-white/30 outline-none transition-colors focus:bg-white dark:focus:bg-black/40 disabled:opacity-50 disabled:cursor-not-allowed',
            usernameError
              ? 'border-red-500 focus:border-red-500'
              : 'border-[var(--color-border)] md:border-slate-200 md:dark:border-white/[0.08] focus:border-[var(--color-accent)]',
          ]"
        />
        <p
          v-if="usernameError"
          data-test="username-error"
          class="text-xs font-medium text-red-600 dark:text-red-400 text-left-forced"
        >
          {{ usernameError }}
        </p>
        <p
          v-else-if="!canChangeUsername"
          class="text-[11px] sm:text-[10px] text-amber-500 dark:text-amber-400 text-left-forced"
        >
          Username can be updated once every 60 days. {{ usernameChangeCountdown }} day(s) remaining.
        </p>
        <p
          v-else
          class="text-[11px] sm:text-[10px] text-[var(--color-text-secondary)] text-left-forced"
        >
          Must start with @ followed by 3–30 letters, numbers, underscores, or hyphens.
        </p>
      </div>

      <div class="space-y-1.5">
        <label
          for="profile-name"
          class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]"
        >
          Full Name
        </label>
        <input
          id="profile-name"
          :value="form.name"
          @input="$emit('update:field', { key: 'name', value: $event.target.value })"
          placeholder="Not set"
          class="w-full min-h-[44px] rounded-lg md:rounded-xl border border-[var(--color-border)] md:border-slate-200 md:dark:border-white/[0.08] bg-[var(--color-bg-primary)] md:bg-slate-50 md:dark:bg-white/[0.04] px-3.5 sm:px-4 py-2.5 text-base md:text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-white/30 outline-none transition-colors focus:border-[var(--color-accent)] focus:bg-white dark:focus:bg-black/40"
        />
      </div>

      <div class="space-y-1.5">
        <span
          id="profile-gender-label"
          class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]"
        >
          Gender
        </span>
        <div
          role="radiogroup"
          aria-labelledby="profile-gender-label"
          class="grid grid-cols-3 gap-2"
        >
          <button
            v-for="option in genderOptions"
            :key="option.value"
            type="button"
            role="radio"
            :aria-checked="form.gender === option.value"
            :data-testid="`gender-option-${option.value}`"
            class="min-h-[44px] rounded-lg md:rounded-xl border px-2.5 py-2 text-xs font-semibold transition-all cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]"
            :class="form.gender === option.value
              ? 'border-[var(--color-accent)] bg-[var(--color-accent)]/15 text-[var(--color-accent)] shadow-sm'
              : 'border-[var(--color-border)] md:border-slate-200 md:dark:border-white/[0.08] bg-[var(--color-bg-primary)] md:bg-slate-50 md:dark:bg-white/[0.04] text-slate-700 dark:text-white/75 hover:border-[var(--color-accent)]/40'"
            @click="$emit('update:field', { key: 'gender', value: form.gender === option.value ? '' : option.value })"
          >
            {{ option.label }}
          </button>
        </div>
        <p class="text-[11px] sm:text-[10px] text-[var(--color-text-secondary)] text-left-forced">
          Helps our barbers tailor grooming, cuts, and styling to you.
        </p>
      </div>

      <div class="space-y-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <label
            for="profile-email"
            class="text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]"
          >
            Email Address
          </label>
          <span
            v-if="isEmailVerified"
            class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-md md:rounded-full border border-emerald-500/20"
          >
            <CheckCircleIcon class="w-3 h-3 shrink-0" />
            <span>Verified &amp; Protected</span>
          </span>
          <router-link
            v-else
            to="/customer/dashboard/verify-email"
            class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-600 dark:text-amber-400 bg-amber-500/10 px-2 py-0.5 rounded-md md:rounded-full border border-amber-500/20 hover:bg-amber-500/20 transition-colors"
          >
            <ClockIcon class="w-3 h-3 shrink-0" />
            <span>Unverified — Verify Now</span>
          </router-link>
        </div>
        <input
          id="profile-email"
          :value="form.email"
          @input="$emit('update:field', { key: 'email', value: $event.target.value })"
          type="email"
          placeholder="Not set"
          :disabled="!canChangeEmail"
          class="w-full min-h-[44px] rounded-lg md:rounded-xl border border-[var(--color-border)] md:border-slate-200 md:dark:border-white/[0.08] bg-[var(--color-bg-primary)] md:bg-slate-50 md:dark:bg-white/[0.04] px-3.5 sm:px-4 py-2.5 text-base md:text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-white/30 outline-none transition-colors focus:border-[var(--color-accent)] focus:bg-white dark:focus:bg-black/40 disabled:opacity-50 disabled:cursor-not-allowed"
        />
        <p
          v-if="!canChangeEmail"
          class="text-[11px] sm:text-[10px] text-amber-500 dark:text-amber-400 text-left-forced"
        >
          Email address can only be changed once every 30 days.
        </p>
      </div>

      <div class="space-y-1.5">
        <label
          for="profile-phone"
          class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]"
        >
          Phone Number
        </label>
        <input
          id="profile-phone"
          :value="form.phone"
          @input="$emit('update:field', { key: 'phone', value: $event.target.value })"
          type="tel"
          placeholder="+234..."
          class="w-full min-h-[44px] rounded-lg md:rounded-xl border border-[var(--color-border)] md:border-slate-200 md:dark:border-white/[0.08] bg-[var(--color-bg-primary)] md:bg-slate-50 md:dark:bg-white/[0.04] px-3.5 sm:px-4 py-2.5 text-base md:text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-white/30 outline-none transition-colors focus:border-[var(--color-accent)] focus:bg-white dark:focus:bg-black/40"
        />
      </div>

      <div class="space-y-1.5">
        <label
          for="profile-bio"
          class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-text-secondary)]"
        >
          Grooming &amp; Style Preferences
        </label>
        <textarea
          id="profile-bio"
          :value="form.bio"
          @input="$emit('update:field', { key: 'bio', value: $event.target.value })"
          rows="3"
          placeholder="Notes for your barbers (e.g. skin sensitivities, preferred blade lengths, parting styles)..."
          class="w-full rounded-lg md:rounded-xl border border-[var(--color-border)] md:border-slate-200 md:dark:border-white/[0.08] bg-[var(--color-bg-primary)] md:bg-slate-50 md:dark:bg-white/[0.04] px-3.5 sm:px-4 py-2.5 text-base md:text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-white/30 outline-none transition-colors focus:border-[var(--color-accent)] focus:bg-white dark:focus:bg-black/40 resize-none leading-relaxed"
        ></textarea>
      </div>
    </div>

    <div class="mt-5 sm:mt-6 flex flex-col-reverse gap-2.5 sm:flex-row">
      <button
        type="button"
        :disabled="saving"
        class="w-full sm:w-auto sm:min-w-[110px] min-h-[44px] rounded-lg md:rounded-xl border border-[var(--color-border)] dark:border-white/10 bg-[var(--color-bg-secondary)] dark:bg-white/[0.04] px-4 py-2.5 text-sm md:text-xs font-semibold text-slate-700 dark:text-white/80 transition-colors hover:bg-black/5 dark:hover:bg-white/[0.08] disabled:opacity-50 cursor-pointer"
        @click="$emit('cancel')"
      >
        Cancel
      </button>
      <button
        type="submit"
        :disabled="saving"
        class="flex-1 min-h-[44px] rounded-lg md:rounded-xl bg-[var(--color-accent)] py-3 text-sm md:text-xs font-bold text-white shadow-sm md:shadow-lg md:shadow-[var(--color-accent)]/20 transition-all hover:brightness-110 active:scale-[0.98] disabled:opacity-50 cursor-pointer"
      >
        {{ saving ? 'Saving Profile...' : 'Save Profile Changes' }}
      </button>
    </div>
    <p
      v-if="status"
      class="mt-3 text-center text-xs font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 py-2 px-3 rounded-lg border border-emerald-500/20"
    >
      {{ status }}
    </p>
  </form>
</template>

<script setup>
import { CameraIcon, CheckCircleIcon, ClockIcon, UserCircleIcon } from '@heroicons/vue/24/outline';

defineProps({
  form: { type: Object, required: true },
  avatarPreview: { type: String, default: null },
  saving: { type: Boolean, default: false },
  status: { type: String, default: '' },
  isEmailVerified: { type: Boolean, default: false },
  canChangeUsername: { type: Boolean, default: true },
  canChangeEmail: { type: Boolean, default: true },
  usernameChangeCountdown: { type: Number, default: 0 },
  usernameError: { type: String, default: '' },
});

const emit = defineEmits(['submit', 'cancel', 'pick-avatar', 'remove-avatar', 'avatar-error', 'update:field']);

const genderOptions = [
  { value: 'male', label: 'Male' },
  { value: 'female', label: 'Female' },
  { value: 'prefer_not_to_say', label: 'Prefer not to say' },
];

const handleUsernameInput = (event) => {
  const raw = String(event.target.value ?? '');
  const normalized = `@${raw.replace(/^@+/, '')}`;
  if (event.target.value !== normalized) {
    event.target.value = normalized;
  }
  emit('update:field', { key: 'username', value: normalized });
};

const handleUsernameKeydown = (event) => {
  const input = event.target;
  if (
    event.key === 'Backspace' &&
    input.selectionStart === 1 &&
    input.selectionEnd === 1
  ) {
    event.preventDefault();
  }
};
</script>
