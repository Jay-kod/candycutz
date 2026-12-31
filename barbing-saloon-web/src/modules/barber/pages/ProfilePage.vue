<template>
  <BarberLayout>
    <section class="space-y-3.5 sm:space-y-5 lg:space-y-6 pb-4 sm:pb-8 animate-fade-in w-full min-w-0">
      <ProfileSkeleton v-if="loading" />

      <template v-else>
        <ProfileHeader :has-unsaved-changes="hasUnsavedChanges" />

        <form @submit.prevent="saveProfile" class="grid grid-cols-1 gap-3.5 sm:gap-5 lg:grid-cols-[1.3fr_0.7fr] items-start w-full min-w-0">
          <ProfilePersonalCard
            class="min-w-0 w-full"
            :form="form"
            @avatar-selected="onAvatarSelected"
            @cover-selected="onCoverSelected"
          />

          <div class="min-w-0 w-full lg:sticky lg:top-8 space-y-3.5 sm:space-y-5">
            <!-- Display & Appearance Theme Toggle -->
            <div
              data-test="barber-profile-theme-card"
              class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 shadow-sm"
            >
              <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <h3 class="text-sm font-bold text-[var(--color-text-primary)]">
                    Display &amp; Appearance
                  </h3>
                  <p
                    class="mt-0.5 text-xs text-[var(--color-text-secondary)]"
                    style="text-align: left; hyphens: none;"
                  >
                    {{ isDark ? 'Dark appearance' : 'Light appearance' }}
                  </p>
                </div>
                <ThemeToggleSwitch class="shrink-0" />
              </div>
            </div>

            <EmailVerificationCard :email="form.email" class="min-w-0 w-full" />

            <BarberSpecialtiesCard
              class="min-w-0 w-full"
              :specialties="form.specialties"
              :all-styles="allStyles"
              @toggle="toggleSpecialty"
              @add="addSpecialty"
            />

            <!-- Recent Account & Media Activity Log -->
            <div
              data-test="barber-profile-activity-card"
              class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 shadow-sm"
            >
              <div class="flex items-center justify-between gap-2 pb-3 border-b border-[var(--color-border)]">
                <h3 class="text-sm font-bold text-[var(--color-text-primary)]">
                  Recent Activity
                </h3>
                <span class="text-[11px] text-[var(--color-text-muted)]">
                  {{ safeActivities.length }} logged
                </span>
              </div>

              <div v-if="safeActivities.length === 0" class="py-5 text-center text-xs text-[var(--color-text-muted)]">
                No recent account or upload events yet.
              </div>

              <ul v-else class="mt-3 space-y-2.5 max-h-72 overflow-y-auto pr-1">
                <li
                  v-for="activity in safeActivities"
                  :key="activity.id"
                  class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)] p-3"
                >
                  <div class="flex items-start justify-between gap-2">
                    <p class="text-xs font-semibold text-[var(--color-text-primary)]">
                      {{ activity.title }}
                    </p>
                    <span v-if="activity.created_at" class="shrink-0 text-[10px] text-[var(--color-text-muted)]">
                      {{ new Date(activity.created_at).toLocaleDateString() }}
                    </span>
                  </div>
                  <p class="mt-1 text-[11px] text-[var(--color-text-secondary)]">
                    {{ activity.message }}
                  </p>
                </li>
              </ul>
            </div>

            <UserProfileCookiePreferencesCard v-if="!hasConsented" class="min-w-0 w-full" />
          </div>
        </form>

        <ProfileSaveBar
          :visible="hasUnsavedChanges"
          :saving="saving"
          @save="saveProfile"
          @discard="discardChanges"
        />
      </template>
    </section>
  </BarberLayout>
</template>

<script setup>
import { computed } from 'vue';
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue';
import EmailVerificationCard from '@/shared/components/EmailVerificationCard.vue';
import UserProfileCookiePreferencesCard from '@/shared/components/UserProfileCookiePreferencesCard.vue';
import { useCookieConsent } from '@/shared/composables/useCookieConsent';
import ThemeToggleSwitch from '@/components/ThemeToggleSwitch.vue';
import { useTheme } from '@/core/composables/useTheme';
import { useBarberProfile } from '../composables/useBarberProfile';
import ProfileHeader from '../components/profile/ProfileHeader.vue';
import ProfilePersonalCard from '../components/profile/ProfilePersonalCard.vue';
import BarberSpecialtiesCard from '../components/profile/BarberSpecialtiesCard.vue';
import ProfileSaveBar from '../components/profile/ProfileSaveBar.vue';
import ProfileSkeleton from '../components/profile/ProfileSkeleton.vue';

const { isDark } = useTheme();
const { hasConsented } = useCookieConsent();

const {
  loading,
  saving,
  hasUnsavedChanges,
  form,
  accountActivities,
  allStyles,
  toggleSpecialty,
  addSpecialty,
  onAvatarSelected,
  onCoverSelected,
  discardChanges,
  saveProfile,
} = useBarberProfile();

const safeActivities = computed(() => {
  const val = accountActivities?.value ?? accountActivities;
  return Array.isArray(val) ? val : [];
});
</script>
