<template>
  <BarberLayout>
    <div class="space-y-3.5 sm:space-y-5 animate-fade-in pb-24 lg:pb-12 w-full min-w-0">
      <WalkInSkeleton v-if="loading" />

      <template v-else>
        <WalkInHeader
          :daily-counter="dailyCounter"
          :active-section="activeSection"
          :recent-count="recentWalkIns.length"
          :unpaid-count="logCounts.unpaid"
          :is-refreshing="isRefreshing"
          @refresh="refresh"
          @update:active-section="activeSection = $event"
        />

        <WalkInSummary
          :daily-counter="dailyCounter"
          :active-section="activeSection"
          :log-filter="logFilter"
          @select-intake="handleSelectIntake"
          @select-log="handleSelectLog"
        />

        <!-- Instant Check-In Confirmed Banner -->
        <div
          v-if="lastCreatedWalkIn"
          data-test="walkin-created-banner"
          class="rounded-2xl border border-emerald-400/55 bg-emerald-50/85 dark:bg-emerald-500/12 p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div class="flex items-start gap-2.5 min-w-0">
            <CheckBadgeIcon class="h-5 w-5 text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" aria-hidden="true" />
            <div class="min-w-0">
              <p
                class="text-xs sm:text-sm font-bold text-[var(--color-text-primary)] truncate"
                style="text-align: left; hyphens: none;"
              >
                Checked in {{ lastCreatedWalkIn.walk_in_counter || `#${lastCreatedWalkIn.id}` }} · {{ lastCreatedWalkIn.service?.name || 'Walk-In Service' }}
              </p>
              <p
                class="text-[11px] text-[var(--color-text-secondary)] truncate"
                style="text-align: left; hyphens: none;"
              >
                {{ lastCreatedWalkIn.client_name }} · {{ lastCreatedWalkIn.payment_status === 'paid' ? 'Paid' : 'Unpaid (Pay After Cut)' }}
              </p>
            </div>
          </div>

          <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
            <button
              v-if="lastCreatedWalkIn.payment_status !== 'paid'"
              type="button"
              :disabled="settlingId === lastCreatedWalkIn.id"
              @click="markWalkInPaid(lastCreatedWalkIn.id, 'cash')"
              class="min-h-[34px] px-3 py-1 rounded-xl bg-emerald-600 text-white text-[11px] font-bold cursor-pointer disabled:opacity-50"
            >
              Collect Cash
            </button>
            <button
              v-if="lastCreatedWalkIn.status !== 'completed'"
              type="button"
              :disabled="settlingId === lastCreatedWalkIn.id"
              @click="completeWalkInCut(lastCreatedWalkIn.id)"
              class="min-h-[34px] px-3 py-1 rounded-xl bg-[var(--color-accent)] text-[var(--color-accent-foreground)] text-[11px] font-bold cursor-pointer disabled:opacity-50"
            >
              Complete Cut
            </button>
            <button
              type="button"
              @click="dismissLastCreated"
              aria-label="Dismiss confirmation"
              class="min-h-[34px] px-2 py-1 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-xs font-bold text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)] cursor-pointer"
            >
              ×
            </button>
          </div>
        </div>

        <!-- Focused Log-Only View (when Log tab is active) -->
        <WalkInRecentList
          v-if="activeSection === 'log'"
          :recent-walk-ins="filteredRecentWalkIns"
          :log-filter="logFilter"
          :log-counts="logCounts"
          :settling-id="settlingId"
          @update:log-filter="logFilter = $event"
          @mark-paid="markWalkInPaid"
          @complete="completeWalkInCut"
        />

        <!-- Default Split View or Intake View -->
        <div
          v-else
          class="grid grid-cols-1 gap-4 sm:gap-6 items-start"
          :class="activeSection === 'all' ? 'lg:grid-cols-[1fr_380px]' : 'lg:grid-cols-[1fr_380px]'"
        >
          <!-- Primary Column: Service First for 2-Tap Speed, Then Optional Client Info -->
          <div class="space-y-4 sm:space-y-5 min-w-0">
            <WalkInServiceCard
              :form="form"
              :services-list="servicesList"
              @update:service_id="form.service_id = $event"
              @update:appointment_date="handleDateUpdate"
              @update:appointment_time="form.appointment_time = $event"
              @update:payment_method="form.payment_method = $event"
              @update:take_immediately="form.take_immediately = $event"
              @set-now="setNow"
            />

            <WalkInCustomerCard
              :form="form"
              :daily-counter="dailyCounter"
              :express-preview-label="expressPreviewLabel"
              @update:walk_in_mode="form.walk_in_mode = $event"
              @update:customer_name="form.customer_name = $event"
              @update:customer_phone="form.customer_phone = $event"
              @update:customer_email="form.customer_email = $event"
              @update:notes="form.notes = $event"
            />
          </div>

          <!-- Secondary Column: Live Voucher & Today's Log -->
          <div class="space-y-4 sm:space-y-5 lg:sticky lg:top-6 min-w-0">
            <WalkInTicketSummary
              :form="form"
              :current-date-formatted="currentDateFormatted"
              :selected-service-name="selectedServiceName"
              :selected-service-price="selectedServicePrice"
              :selected-service-duration="selectedServiceDuration"
              :is-form-valid="isFormValid"
              :submitting="submitting"
              :daily-counter="dailyCounter"
              :resolved-display-name="resolvedDisplayName"
              @reset="resetForm"
              @submit="submitWalkIn"
            />

            <WalkInRecentList
              v-if="activeSection === 'all'"
              :recent-walk-ins="filteredRecentWalkIns"
              :log-filter="logFilter"
              :log-counts="logCounts"
              :settling-id="settlingId"
              @update:log-filter="logFilter = $event"
              @mark-paid="markWalkInPaid"
              @complete="completeWalkInCut"
            />
          </div>
        </div>
      </template>

      <WalkInQuickConfirmBar
        :visible="!loading && isFormValid && activeSection !== 'log'"
        :submitting="submitting"
        :service-name="selectedServiceName"
        :service-price="selectedServicePrice"
        :payment-method="form.payment_method"
        @submit="submitWalkIn"
      />
    </div>
  </BarberLayout>
</template>

<script setup>
import { CheckBadgeIcon } from '@heroicons/vue/24/outline';
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue';
import { useBarberWalkIn } from '../composables/useBarberWalkIn';
import WalkInHeader from '../components/walk-in/WalkInHeader.vue';
import WalkInSummary from '../components/walk-in/WalkInSummary.vue';
import WalkInCustomerCard from '../components/walk-in/WalkInCustomerCard.vue';
import WalkInServiceCard from '../components/walk-in/WalkInServiceCard.vue';
import WalkInTicketSummary from '../components/walk-in/WalkInTicketSummary.vue';
import WalkInQuickConfirmBar from '../components/walk-in/WalkInQuickConfirmBar.vue';
import WalkInRecentList from '../components/walk-in/WalkInRecentList.vue';
import WalkInSkeleton from '../components/walk-in/WalkInSkeleton.vue';

const {
  loading,
  isRefreshing,
  submitting,
  settlingId,
  activeSection,
  logFilter,
  form,
  servicesList,
  recentWalkIns,
  filteredRecentWalkIns,
  logCounts,
  lastCreatedWalkIn,
  dailyCounter,
  currentDateFormatted,
  selectedServiceName,
  selectedServicePrice,
  selectedServiceDuration,
  expressPreviewLabel,
  resolvedDisplayName,
  isFormValid,
  refresh,
  setNow,
  loadNextTicket,
  resetForm,
  dismissLastCreated,
  submitWalkIn,
  markWalkInPaid,
  completeWalkInCut,
} = useBarberWalkIn();

function handleDateUpdate(val) {
  form.value.appointment_date = val;
  loadNextTicket();
}

function handleSelectIntake() {
  activeSection.value = activeSection.value === 'intake' ? 'all' : 'intake';
}

function handleSelectLog(filterKey = 'all') {
  if (activeSection.value === 'log' && logFilter.value === filterKey) {
    activeSection.value = 'all';
    return;
  }
  logFilter.value = filterKey;
  activeSection.value = 'log';
}
</script>
