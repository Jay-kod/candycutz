<template>
  <BarberLayout>
    <section class="max-w-7xl mx-auto pb-16 pt-4 px-4 sm:px-6 lg:px-8 space-y-6">
      <ProfileSkeleton v-if="loading" />

      <template v-else>
        <ProfileHeader
          :saving="saving"
          @save="saveProfile"
        />

        <form @submit.prevent="saveProfile" class="grid gap-6 lg:grid-cols-[1.3fr_0.7fr] items-start">
          <ProfilePersonalCard
            :form="form"
            @avatar-selected="onAvatarSelected"
            @cover-selected="onCoverSelected"
          />

          <div class="lg:sticky lg:top-8 space-y-6">
            <!-- Display & Appearance Theme Toggle -->
            <div
              data-test="barber-profile-theme-card"
              class="rounded-2xl border border-[var(--color-border)] dark:border-white/[0.08] bg-[var(--color-bg-secondary)] dark:bg-[#101116] p-4 sm:p-5 shadow-sm"
            >
              <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                    Display &amp; Appearance
                  </h3>
                  <p class="mt-0.5 text-xs text-[var(--color-text-secondary)]">
                    {{ isDark ? 'Dark appearance' : 'Light appearance' }}
                  </p>
                </div>
                <ThemeToggleSwitch />
              </div>
            </div>

            <EmailVerificationCard :email="form.email" />

            <BarberSpecialtiesCard
              :specialties="form.specialties"
              :all-styles="allStyles"
              @toggle="toggleSpecialty"
              @add="addSpecialty"
            />

            <UserProfileCookiePreferencesCard v-if="!hasConsented" />
          </div>
        </form>
      </template>
    </section>
  </BarberLayout>
</template>

<script setup>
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
import ProfileSkeleton from '../components/profile/ProfileSkeleton.vue';

const { isDark } = useTheme();
const { hasConsented } = useCookieConsent();

const {
  loading,
  saving,
  form,
  allStyles,
  toggleSpecialty,
  addSpecialty,
  onAvatarSelected,
  onCoverSelected,
  saveProfile,
} = useBarberProfile();
</script>
