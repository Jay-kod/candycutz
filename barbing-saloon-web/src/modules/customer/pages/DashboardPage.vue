<template>
  <CustomerLayout>
    <section class="space-y-3.5 sm:space-y-5 lg:space-y-6 animate-fade-in pb-4 sm:pb-8 max-w-[1600px] mx-auto">
      <!-- Welcome Header -->
      <CustomerWelcomeHeader />

      <!-- Active Draft Reservation Banner -->
      <DraftBookingBanner @discarded="loadData" @resumed="loadData" />

      <!-- Skeleton Loading State -->
      <div v-if="loading" class="space-y-3.5 sm:space-y-5">
        <div class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
          <div v-for="i in 4" :key="i" class="h-24 sm:h-28 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
        </div>
        <div class="grid gap-3.5 sm:gap-5 lg:grid-cols-[1.2fr_0.8fr]">
          <div class="h-64 sm:h-80 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
          <div class="h-64 sm:h-80 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
        </div>
      </div>

      <template v-else>
        <!-- Customer Purpose-Built KPI Cards Grid -->
        <CustomerDashboardStatsGrid
          :stats="dashboard.stats || {}"
          :upcoming-appointments="dashboard.upcoming_appointments || []"
          @navigate="(path) => router.push(path)"
        />

        <!-- Bookings & Shortcuts Grid -->
        <div class="grid grid-cols-1 gap-3.5 sm:gap-5 lg:grid-cols-[1.2fr_0.8fr] lg:items-start">
          <!-- Upcoming Appointments -->
          <CustomerUpcomingBookings
            class="lg:col-start-1 lg:row-start-1"
            :appointments="dashboard.upcoming_appointments || []"
            :fallback-bank="salonFallbackBank"
            @copy="copyCode"
          />

          <!-- Quick Navigation Hub -->
          <CustomerQuickLinks class="lg:col-start-2 lg:row-start-1 lg:row-span-2" />

          <!-- Recent Notifications & Alerts -->
          <CustomerRecentNotifications
            class="lg:col-start-1 lg:row-start-2"
            :notifications="notifications"
            :appointments="dashboard.recent_appointments || []"
            :account-activities="dashboard.account_activities || []"
          />
        </div>
      </template>
    </section>
  </CustomerLayout>
</template>

<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { client } from '@/shared/api/client';
import CustomerLayout from '@/portals/customer/layouts/CustomerLayout.vue';
import CustomerWelcomeHeader from '../components/dashboard/CustomerWelcomeHeader.vue';
import CustomerDashboardStatsGrid from '../components/dashboard/CustomerDashboardStatsGrid.vue';
import CustomerUpcomingBookings from '../components/dashboard/CustomerUpcomingBookings.vue';
import CustomerQuickLinks from '../components/dashboard/CustomerQuickLinks.vue';
import CustomerRecentNotifications from '../components/dashboard/CustomerRecentNotifications.vue';
import DraftBookingBanner from '../components/booking/DraftBookingBanner.vue';
import { useToast } from '../../../core/composables/useToast';

const router = useRouter();
const dashboard = ref({ stats: {}, upcoming_appointments: [] });
const notifications = ref([]);
const loading = ref(true);
const toast = useToast();
let pollInterval = null;

const salonFallbackBank = ref({
  bank_name: 'Zenith Bank',
  account_name: 'Candy Cutz Luxury Grooming',
  account_number: '1012345678',
});

async function loadData(silent = false) {
  if (!silent) loading.value = true;
  try {
    const [dashRes, notifRes] = await Promise.all([
      client.get('/customer/dashboard').catch(() => ({ data: { data: {} } })),
      client.get('/customer/notifications').catch(() => ({ data: { data: [] } })),
    ]);
    dashboard.value = dashRes.data?.data || dashRes.data || { stats: {}, upcoming_appointments: [] };
    const notificationData = notifRes.data?.data;
    notifications.value = Array.isArray(notificationData)
      ? notificationData
      : Array.isArray(notificationData?.data)
        ? notificationData.data
        : [];
  } catch (err) {
    console.error('Error loading customer dashboard data:', err);
  } finally {
    if (!silent) loading.value = false;
  }
}

async function copyCode(code) {
  if (!code) return;
  try {
    await navigator.clipboard.writeText(code);
    toast.success('Copied to clipboard!');
  } catch (err) {
    toast.error('Failed to copy');
  }
}

function onVisibilityChange() {
  if (typeof document !== 'undefined' && document.visibilityState === 'visible') {
    loadData(true);
  }
}

onMounted(async () => {
  loadData();
  pollInterval = setInterval(() => {
    if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;
    loadData(true);
  }, 30000);
  if (typeof document !== 'undefined') {
    document.addEventListener('visibilitychange', onVisibilityChange);
  }
  try {
    const res = await client.get('/settings');
    const data = res.data?.data || res.data || {};
    if (data.bank_name && data.account_number) {
      salonFallbackBank.value = {
        bank_name: data.bank_name,
        account_name: data.account_name || 'Candy Cutz Luxury Grooming',
        account_number: data.account_number,
      };
    }
  } catch (_) {
    // Non-blocking fallback
  }
});

onUnmounted(() => {
  if (pollInterval) {
    clearInterval(pollInterval);
    pollInterval = null;
  }
  if (typeof document !== 'undefined') {
    document.removeEventListener('visibilitychange', onVisibilityChange);
  }
});
</script>
