<template>
  <BarberLayout>
    <section class="space-y-3.5 sm:space-y-5 lg:space-y-6 pb-4 sm:pb-8 animate-fade-in w-full min-w-0">
      <!-- Loading Skeleton -->
      <BarberDashboardSkeleton v-if="loading" />

      <template v-else>
        <BarberWelcomeBanner
          :currentTime="currentTime"
          :currentDate="currentDate"
          :myStatus="myStatus"
          :formatStatus="formatStatus"
          @toggle-status="toggleMyStatus"
        />

        <BarberKpiGrid :stats="dashboard.stats" />

        <div class="grid grid-cols-1 gap-3.5 sm:gap-5 lg:grid-cols-3 lg:items-start">
          <!-- Left Column (2/3) - Pending Payments & Today's Appointments -->
          <div class="min-w-0 lg:col-span-2 space-y-3.5 sm:space-y-5">
            <BarberPendingPayments
              :payments="dashboard.pending_payments"
              @view-receipt="viewReceipt"
            />

            <BarberTodayAppointments
              :appointments="dashboard.today_appointments"
              @complete="promptComplete"
              @no-show="markNoShow"
            />
          </div>

          <!-- Right Column (1/3) - Progress & Quick Actions -->
          <div class="min-w-0 space-y-3.5 sm:space-y-5 lg:sticky lg:top-8">
            <BarberQuickActions
              :stats="dashboard.stats"
              :progressWidth="progressWidth"
              :currentDate="currentDate"
              @open-notification="showNotificationModal = true"
            />
          </div>
        </div>
      </template>

      <!-- Broadcast Modal -->
      <BroadcastNotificationModal
        :show="showNotificationModal"
        :sending="sendingNotification"
        :form="notificationForm"
        @close="showNotificationModal = false"
        @send="sendNotification"
      />

      <!-- Receipt Viewer Modal -->
      <ReceiptViewer
        v-if="selectedReceipt"
        :booking="selectedReceipt"
        @close="selectedReceipt = null"
        @approve="onPaymentVerified"
        @reject="onPaymentVerified"
        portal="barber"
      />

      <!-- Service Verification Modal -->
      <ServiceVerificationModal
        :open="Boolean(completingBooking)"
        :booking="completingBooking"
        :is-verifying="isVerifying"
        :error-message="verificationError"
        @close="closeCompleteModal"
        @submit="submitComplete"
        @clear-error="verificationError = ''"
      />
    </section>
  </BarberLayout>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue';
import ReceiptViewer from '@/core/components/ReceiptViewer.vue';
import ServiceVerificationModal from '@/features/appointments/components/ServiceVerificationModal.vue';
import { extractVerificationError } from '@/features/appointments/utils/verificationCode';

import BarberWelcomeBanner from '@/features/barber/components/dashboard/BarberWelcomeBanner.vue';
import BarberKpiGrid from '@/features/barber/components/dashboard/BarberKpiGrid.vue';
import BarberPendingPayments from '@/features/barber/components/dashboard/BarberPendingPayments.vue';
import BarberTodayAppointments from '@/features/barber/components/dashboard/BarberTodayAppointments.vue';
import BarberQuickActions from '@/features/barber/components/dashboard/BarberQuickActions.vue';
import BroadcastNotificationModal from '@/features/barber/components/dashboard/BroadcastNotificationModal.vue';
import BarberDashboardSkeleton from '@/features/barber/components/dashboard/BarberDashboardSkeleton.vue';

import {
  useBarberDashboard,
  useBarberStatus,
  useBarberNotification,
} from '@/features/barber/composables/useDashboard';

const {
  dashboard,
  barberStatus,
  loading,
  progressWidth,
  loadDashboard,
  completeAppointment,
  markNoShow,
} = useBarberDashboard();

const { myStatus, setInitialStatus, loadMyStatus, formatStatus, toggleMyStatus } = useBarberStatus();
const { showNotificationModal, sendingNotification, notificationForm, sendNotification } =
  useBarberNotification();

const selectedReceipt = ref(null);
const completingBooking = ref(null);
const isVerifying = ref(false);
const verificationError = ref('');

const promptComplete = async (id) => {
  const list = dashboard.value.today_appointments || [];
  const appointment = list.find((a) => a.id === id);
  if (appointment && appointment.booking_type === 'walk_in') {
    isVerifying.value = true;
    try {
      await completeAppointment(id, '');
    } catch {
      // Handled via toast
    } finally {
      isVerifying.value = false;
    }
    return;
  }
  verificationError.value = '';
  completingBooking.value = appointment || { id };
};

const closeCompleteModal = () => {
  completingBooking.value = null;
  verificationError.value = '';
};

const submitComplete = async (code) => {
  if (!completingBooking.value?.id) return;
  verificationError.value = '';
  isVerifying.value = true;
  try {
    await completeAppointment(completingBooking.value.id, code || '');
    closeCompleteModal();
  } catch (err) {
    verificationError.value = extractVerificationError(err, 'Invalid verification code. Please try again.');
  } finally {
    isVerifying.value = false;
  }
};

const currentTime = ref('');
const currentDate = ref('');
let clockInterval = null;

const updateClock = () => {
  const now = new Date();
  currentTime.value = now.toLocaleTimeString('en-US', {
    hour: '2-digit',
    minute: '2-digit',
  });
  currentDate.value = now.toLocaleDateString('en-US', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
  });
};

const viewReceipt = (booking) => {
  selectedReceipt.value = booking;
};

const onPaymentVerified = () => {
  selectedReceipt.value = null;
  loadDashboard();
};

onMounted(async () => {
  updateClock();
  clockInterval = setInterval(updateClock, 30000);
  await loadDashboard();
  if (barberStatus.value) {
    setInitialStatus(barberStatus.value);
  } else {
    loadMyStatus();
  }
});

onUnmounted(() => {
  if (clockInterval) clearInterval(clockInterval);
});
</script>
