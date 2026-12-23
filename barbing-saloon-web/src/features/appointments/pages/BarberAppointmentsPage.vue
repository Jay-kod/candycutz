<template>
  <BarberLayout>
    <section class="space-y-3.5 sm:space-y-5 animate-fade-in pb-8 w-full min-w-0">
      <!-- Header & Channel/Search Toolbar -->
      <BarberAppointmentsHeader
        v-model="search"
        v-model:channelFilter="channelFilter"
        :loading="loading"
        :is-refreshing="isRefreshing"
        :channel-counts="channelCounts"
        @refresh="loadAppointments({ silent: true })"
      />

      <!-- Compact 4-Card Summary Strip -->
      <BarberAppointmentsSummary
        :stats="summaryStats"
        :today-only="todayOnly"
        :current-filter="currentFilter"
        @toggle-today="todayOnly = !todayOnly"
        @select-status="currentFilter = $event"
      />

      <!-- Non-Clipping Horizontal Status Filter Pills -->
      <BarberAppointmentsFilters
        :tabs="tabs"
        v-model:currentFilter="currentFilter"
      />

      <!-- Appointments Grid / Skeleton / Empty -->
      <BarberAppointmentsGrid
        :appointments="filteredAppointments"
        :loading="loading"
        :has-active-filters="hasActiveFilters"
        @viewReceipt="viewReceipt"
        @approve="approve"
        @cancel="cancel"
        @promptComplete="promptComplete"
        @markNoShow="markNoShow"
        @forfeitDeposit="forfeitDeposit"
        @resetFilters="resetFilters"
      />

      <!-- Pagination Load More -->
      <div v-if="hasMore && !loading" class="pt-1 flex justify-center">
        <button
          type="button"
          data-test="load-more-appointments-btn"
          @click="loadMore"
          :disabled="isLoadingMore"
          class="min-h-[42px] px-5 py-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40 hover:text-[var(--color-accent)] transition-colors disabled:opacity-50 cursor-pointer"
        >
          {{ isLoadingMore ? 'Loading more...' : `Load More Appointments (${remainingCount} remaining)` }}
        </button>
      </div>
    </section>

    <!-- Receipt Viewer Modal -->
    <ReceiptViewer
      v-if="selectedBooking"
      :booking="selectedBooking"
      @close="selectedBooking = null"
      @approve="handleReceiptApproved"
      @reject="handleReceiptRejected"
      portal="barber"
    />

    <!-- Verification Code Modal -->
    <ServiceVerificationModal
      :open="Boolean(completingBooking)"
      :booking="completingBooking"
      :is-verifying="isVerifying"
      :error-message="verificationError"
      @close="closeCompleteModal"
      @submit="submitComplete"
      @clear-error="verificationError = ''"
    />
  </BarberLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue';
import { useToast } from '@/core/composables/useToast';
import ReceiptViewer from '@/core/components/ReceiptViewer.vue';

import BarberAppointmentsHeader from '@/features/appointments/components/BarberAppointmentsHeader.vue';
import BarberAppointmentsSummary from '@/features/appointments/components/BarberAppointmentsSummary.vue';
import BarberAppointmentsFilters from '@/features/appointments/components/BarberAppointmentsFilters.vue';
import BarberAppointmentsGrid from '@/features/appointments/components/BarberAppointmentsGrid.vue';
import ServiceVerificationModal from '@/features/appointments/components/ServiceVerificationModal.vue';

import { useBarberAppointments } from '@/features/appointments/composables/useBarberAppointments';
import { extractVerificationError } from '@/features/appointments/utils/verificationCode';
import {
  buildReceiptBookingPayload,
  isAppointmentToday,
  matchesAppointmentQuery,
  normalizeAppointment,
} from '@/features/appointments/utils/barberAppointmentHelpers';

const toast = useToast();

const {
  appointments,
  loading,
  isRefreshing,
  isLoadingMore,
  pagination,
  hasMore,
  loadAppointments,
  loadMore,
  approve,
  cancel,
  complete,
  markNoShow,
  forfeitDeposit,
} = useBarberAppointments();

const search = ref('');
const channelFilter = ref('all');
const todayOnly = ref(false);
const currentFilter = ref('all');
const selectedBooking = ref(null);

const completingBooking = ref(null);
const verificationError = ref('');
const isVerifying = ref(false);

const normalizedAppointments = computed(() => {
  const list = appointments.value?.data || appointments.value || [];
  if (!Array.isArray(list)) return [];
  return list.map(normalizeAppointment);
});

const dateScopedAppointments = computed(() =>
  todayOnly.value
    ? normalizedAppointments.value.filter((a) => isAppointmentToday(a.dateIso))
    : normalizedAppointments.value
);

const channelCounts = computed(() => {
  const list = dateScopedAppointments.value;
  return {
    all: list.length,
    online: list.filter((a) => !a.isWalkIn).length,
    walk_in: list.filter((a) => a.isWalkIn).length,
  };
});

const channelScopedAppointments = computed(() => {
  const list = dateScopedAppointments.value;
  if (channelFilter.value === 'walk_in') return list.filter((a) => a.isWalkIn);
  if (channelFilter.value === 'online') return list.filter((a) => !a.isWalkIn);
  return list;
});

const summaryStats = computed(() => {
  const list = normalizedAppointments.value;
  return {
    today: list.filter((a) => isAppointmentToday(a.dateIso)).length,
    pending: list.filter((a) => a.status === 'pending').length,
    active: list.filter((a) => ['confirmed', 'checked_in', 'in_progress'].includes(a.status)).length,
    completed: list.filter((a) => a.status === 'completed').length,
  };
});

const tabs = computed(() => {
  const list = channelScopedAppointments.value;
  const inChairCount = list.filter((a) => ['checked_in', 'in_progress'].includes(a.status)).length;
  const items = [
    { label: 'All', value: 'all', count: list.length },
    { label: 'Pending', value: 'pending', count: list.filter((a) => a.status === 'pending').length },
    { label: 'Confirmed', value: 'confirmed', count: list.filter((a) => a.status === 'confirmed').length },
  ];
  if (inChairCount > 0) {
    items.push({ label: 'In Chair', value: 'in_chair', count: inChairCount });
  }
  items.push(
    { label: 'Completed', value: 'completed', count: list.filter((a) => a.status === 'completed').length },
    { label: 'No Show', value: 'no_show', count: list.filter((a) => a.status === 'no_show').length },
    { label: 'Cancelled', value: 'cancelled', count: list.filter((a) => a.status === 'cancelled').length }
  );
  return items;
});

const filteredAppointments = computed(() => {
  let list = channelScopedAppointments.value;
  if (currentFilter.value === 'in_chair') {
    list = list.filter((a) => ['checked_in', 'in_progress'].includes(a.status));
  } else if (currentFilter.value !== 'all') {
    list = list.filter((a) => a.status === currentFilter.value);
  }

  if (search.value.trim()) {
    list = list.filter((a) => matchesAppointmentQuery(a, search.value));
  }
  return list;
});

const hasActiveFilters = computed(
  () =>
    channelFilter.value !== 'all' ||
    todayOnly.value ||
    currentFilter.value !== 'all' ||
    Boolean(search.value.trim())
);

const remainingCount = computed(() =>
  Math.max(0, Number(pagination.value.total || 0) - normalizedAppointments.value.length)
);

function resetFilters() {
  search.value = '';
  channelFilter.value = 'all';
  todayOnly.value = false;
  currentFilter.value = 'all';
}

const viewReceipt = (booking) => {
  selectedBooking.value = buildReceiptBookingPayload(booking);
};

const handleReceiptApproved = async () => {
  selectedBooking.value = null;
  await loadAppointments({ silent: true });
  toast.success('Payment approved and booking confirmed!');
};

const handleReceiptRejected = async () => {
  selectedBooking.value = null;
  await loadAppointments({ silent: true });
  toast.error('Payment rejected and booking cancelled');
};

async function promptComplete(id) {
  const appointment = normalizedAppointments.value.find((a) => a.id === id);
  if (appointment?.isWalkIn) {
    isVerifying.value = true;
    try {
      await complete(id, '');
    } catch {
      // Handled by composable toast
    } finally {
      isVerifying.value = false;
    }
    return;
  }

  verificationError.value = '';
  completingBooking.value = appointment
    ? {
        ...appointment,
        customer_name: appointment.clientName,
        service_name: appointment.serviceName,
      }
    : { id };
}

function closeCompleteModal() {
  completingBooking.value = null;
  verificationError.value = '';
}

async function submitComplete(code) {
  if (!completingBooking.value?.id) return;
  verificationError.value = '';
  isVerifying.value = true;
  try {
    await complete(completingBooking.value.id, code || '');
    closeCompleteModal();
  } catch (err) {
    verificationError.value = extractVerificationError(err, 'Invalid verification code. Please try again.');
  } finally {
    isVerifying.value = false;
  }
}

let refreshInterval;

onMounted(() => {
  loadAppointments();
  refreshInterval = setInterval(() => {
    loadAppointments({ silent: true });
  }, 30000);
});

onUnmounted(() => {
  if (refreshInterval) {
    clearInterval(refreshInterval);
  }
});
</script>

<style scoped>
.animate-fade-in {
  animation: fadeIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style>
