<template>
  <CustomerLayout>
    <section class="space-y-4 sm:space-y-6 lg:space-y-8 animate-fade-in pb-4 sm:pb-8 max-w-[1600px] mx-auto">
      <!-- Welcome Header -->
      <CustomerWelcomeHeader />

      <!-- Active Draft Reservation Banner -->
      <DraftBookingBanner @discarded="loadData" @resumed="loadData" />

      <!-- Skeleton Loading State -->
      <div v-if="loading" class="space-y-4 sm:space-y-6">
        <div class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
          <div v-for="i in 4" :key="i" class="h-24 sm:h-28 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
        </div>
        <div class="grid gap-4 sm:gap-6 lg:grid-cols-[1.2fr_0.8fr]">
          <div class="h-64 sm:h-80 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
          <div class="h-64 sm:h-80 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
        </div>
      </div>

      <template v-else>
        <!-- Customer KPI Stats Grid -->
        <div class="grid grid-cols-2 gap-2.5 sm:gap-4 lg:grid-cols-4">
          <StatCard
            v-for="item in statsCards"
            :key="item.label"
            :title="item.label"
            :mobile-title="item.mobileLabel"
            :value="item.value"
            :icon="item.icon"
            :clickable="Boolean(item.to)"
            variant="customer"
            @click="item.to && router.push(item.to)"
          >
            <template #footer>
              <div class="flex w-full min-w-0 items-center justify-between gap-2">
                <span class="truncate text-[10px] font-medium text-[var(--color-text-muted)] sm:text-[11px]">
                  {{ item.caption }}
                </span>
                <svg
                  viewBox="0 0 96 24"
                  preserveAspectRatio="none"
                  aria-hidden="true"
                  class="h-7 w-16 shrink-0 overflow-visible sm:w-20"
                >
                  <path
                    :d="item.sparkline"
                    fill="none"
                    stroke="#f97316"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                  />
                </svg>
              </div>
            </template>
          </StatCard>
        </div>

        <!-- Bookings & Shortcuts Grid -->
        <div class="grid grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-[1.2fr_0.8fr]">
          <!-- Upcoming Appointments -->
          <CustomerUpcomingBookings
            :appointments="dashboard.upcoming_appointments || []"
            :fallback-bank="salonFallbackBank"
            @copy="copyCode"
          />

          <!-- Quick Navigation Hub -->
          <CustomerQuickLinks />

          <!-- Recent Notifications & Alerts -->
          <CustomerRecentNotifications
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
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { useRouter } from 'vue-router';
import { client } from '@/shared/api/client';
import CustomerLayout from '@/portals/customer/layouts/CustomerLayout.vue';
import StatCard from '@/shared/ui/StatCard.vue';
import CustomerWelcomeHeader from '../components/dashboard/CustomerWelcomeHeader.vue';
import CustomerUpcomingBookings from '../components/dashboard/CustomerUpcomingBookings.vue';
import CustomerQuickLinks from '../components/dashboard/CustomerQuickLinks.vue';
import CustomerRecentNotifications from '../components/dashboard/CustomerRecentNotifications.vue';
import DraftBookingBanner from '../components/booking/DraftBookingBanner.vue';
import { 
  CalendarIcon, 
  ClockIcon, 
  CheckCircleIcon, 
  StarIcon, 
} from '@heroicons/vue/24/outline';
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

const formatNumber = (val) => new Intl.NumberFormat('en-NG').format(Number(val || 0));

const statsCards = computed(() => [
  { label: 'Total Bookings', mobileLabel: 'Bookings', value: formatNumber(dashboard.value.stats?.total_bookings), icon: CalendarIcon, caption: 'All bookings', sparkline: 'M2 18 C11 16 13 9 22 12 S35 5 45 9 S58 15 68 7 S82 12 94 3', to: '/customer/dashboard/bookings' },
  { label: 'Upcoming', value: formatNumber(dashboard.value.stats?.upcoming_bookings), icon: ClockIcon, caption: 'On your schedule', sparkline: 'M2 18 C12 18 13 7 23 11 S37 14 46 7 S59 10 68 4 S82 11 94 5', to: '/customer/dashboard/bookings' },
  { label: 'Completed', value: formatNumber(dashboard.value.stats?.completed_bookings), icon: CheckCircleIcon, caption: 'Finished visits', sparkline: 'M2 19 C12 14 17 17 25 10 S38 14 47 7 S59 11 69 5 S83 8 94 3', to: '/customer/dashboard/bookings' },
  { label: 'Reviews Given', mobileLabel: 'Reviews', value: formatNumber(dashboard.value.stats?.reviews_count), icon: StarIcon, caption: 'Your feedback', sparkline: 'M2 17 C12 12 17 17 25 12 S38 8 47 11 S60 4 69 8 S82 6 94 3', to: '/customer/dashboard/reviews' },
]);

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

onMounted(async () => {
  loadData();
  pollInterval = setInterval(() => loadData(true), 30000);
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
  if (pollInterval) clearInterval(pollInterval);
});
</script>
