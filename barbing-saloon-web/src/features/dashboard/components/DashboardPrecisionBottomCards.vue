<template>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- Card 1: Top Services with Dashed Leader Lines -->
    <div class="rounded-xl border border-theme-border bg-theme-surface/90 p-5 relative overflow-hidden group hover:border-admin/40 transition-all flex flex-col justify-between">
      <span class="absolute top-1.5 left-1.5 w-1.5 h-1.5 border-t border-l border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 border-t border-r border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute bottom-1.5 left-1.5 w-1.5 h-1.5 border-b border-l border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute bottom-1.5 right-1.5 w-1.5 h-1.5 border-b border-r border-admin/30 group-hover:border-admin transition-colors"></span>

      <div class="flex items-center justify-between pb-4 border-b border-theme-border">
        <div class="flex items-center gap-2 text-xs font-medium text-theme-text-muted">
          <SparklesIcon class="h-3.5 w-3.5 text-admin-dark dark:text-admin-light" />
          <span>Top Salon Services</span>
        </div>
        <span class="text-[10px] text-theme-text-muted font-mono">By appointments</span>
      </div>

      <div class="py-3 space-y-3.5 flex-1 flex flex-col justify-center">
        <div 
          v-for="service in displayedServices" 
          :key="service.id || service.name"
          class="flex items-center justify-between text-xs group/line"
        >
          <span class="text-theme-text-muted group-hover/line:text-admin-dark dark:text-admin-light transition-colors shrink-0 truncate max-w-[140px]">
            {{ service.name }}
          </span>
          <span class="flex-1 mx-2 border-b border-dashed border-theme-border"></span>
          <span class="text-theme-text font-mono font-semibold tabular-nums shrink-0">
            {{ service.bookings || service.count || 0 }} cuts
          </span>
        </div>

        <div v-if="!displayedServices.length" class="text-xs text-theme-text-muted text-center py-6 font-mono">
          No service bookings recorded yet
        </div>
      </div>
    </div>

    <!-- Card 2: Barber Team Card with Real Barber Data -->
    <div class="rounded-xl border border-theme-border bg-theme-surface/90 p-5 relative overflow-hidden group hover:border-admin/40 transition-all flex flex-col justify-between text-center">
      <span class="absolute top-1.5 left-1.5 w-1.5 h-1.5 border-t border-l border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 border-t border-r border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute bottom-1.5 left-1.5 w-1.5 h-1.5 border-b border-l border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute bottom-1.5 right-1.5 w-1.5 h-1.5 border-b border-r border-admin/30 group-hover:border-admin transition-colors"></span>

      <div class="flex items-center justify-between pb-3 border-b border-theme-border text-left">
        <div class="flex items-center gap-2 text-xs font-medium text-theme-text-muted">
          <UserGroupIcon class="h-3.5 w-3.5 text-admin-dark dark:text-admin-light" />
          <span>Barbers & Stylists</span>
        </div>
        <span class="text-[10px] text-theme-text-muted font-mono">{{ barberCount }} active staff</span>
      </div>

      <div class="py-4 flex flex-col items-center justify-center flex-1">
        <div class="flex items-center -space-x-2.5 mb-3">
          <div
            v-for="(barber, bIdx) in displayedBarbers"
            :key="barber.id || bIdx"
            class="relative h-10 w-10 overflow-hidden rounded-full bg-gradient-to-br from-admin/40 to-admin/10 border-2 border-theme-border flex items-center justify-center text-xs font-bold text-theme-text shadow"
            :title="barber.name"
          >
            <img
              v-if="canShowBarberAvatar(barber, bIdx)"
              :src="getBarberAvatarUrl(barber)"
              :alt="`${barber.name || 'Barber'} profile`"
              class="absolute inset-0 h-full w-full object-cover"
              @error="markBarberAvatarFailed(barber.id || bIdx)"
            />
            <span v-else>{{ getInitials(barber.name) }}</span>
          </div>
          <div v-if="!displayedBarbers.length" class="h-10 w-10 rounded-full bg-theme-surface border-2 border-theme-border flex items-center justify-center text-xs font-bold text-theme-text">
            CC
          </div>
        </div>

        <p class="text-xs font-bold text-theme-text">
          {{ barberCount > 0 ? `${barberCount} Active Barbers` : 'No Barbers Enrolled' }}
        </p>
        <p class="text-[11px] text-theme-text-muted max-w-[180px] mt-1 leading-snug">
          Manage chairs, rosters, commissions and appointments.
        </p>

        <RouterLink
          :to="portalPath('barbers')"
          class="mt-3.5 inline-flex items-center gap-1.5 rounded-lg border border-admin/30 bg-admin/10 hover:bg-admin hover:text-white px-3 py-1.5 text-[11px] font-semibold text-admin-dark dark:text-admin-light transition-all shadow-sm"
        >
          <PlusIcon class="h-3 w-3 text-admin-dark dark:text-admin-light group-hover:text-theme-text" />
          <span>Manage Barbers</span>
        </RouterLink>
      </div>
    </div>

    <!-- Card 3: Hourly Booking Heatmap Matrix -->
    <div class="rounded-xl border border-theme-border bg-theme-surface/90 p-5 relative overflow-hidden group hover:border-admin/40 transition-all flex flex-col justify-between">
      <span class="absolute top-1.5 left-1.5 w-1.5 h-1.5 border-t border-l border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 border-t border-r border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute bottom-1.5 left-1.5 w-1.5 h-1.5 border-b border-l border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute bottom-1.5 right-1.5 w-1.5 h-1.5 border-b border-r border-admin/30 group-hover:border-admin transition-colors"></span>

      <div class="flex items-center justify-between pb-3 border-b border-theme-border">
        <div class="flex items-center gap-2 text-xs font-medium text-theme-text-muted">
          <ClockIcon class="h-3.5 w-3.5 text-admin-dark dark:text-admin-light" />
          <span>Appointment Density</span>
        </div>
        <span class="text-[10px] text-theme-text-muted font-mono">Hourly traffic</span>
      </div>

      <div class="pt-2 flex items-baseline justify-between">
        <div>
          <span class="text-xl font-bold text-theme-text tabular-nums tracking-tight font-sans">
            ₦{{ formatCurrency(stats?.today_revenue || 0) }}
          </span>
          <p class="text-[10px] text-theme-text-muted">Today's Revenue</p>
        </div>
        <div class="text-right">
          <span class="text-xs font-bold text-admin-dark dark:text-admin-light tabular-nums">
            {{ peakHoursText }}
          </span>
          <p class="text-[10px] text-theme-text-muted">Peak Salon Hours</p>
        </div>
      </div>

      <div class="py-2.5">
        <div class="flex items-center gap-1.5">
          <div class="flex flex-col justify-between h-[84px] text-[8px] font-mono text-theme-text-muted/60 shrink-0 leading-none">
            <span>Mon</span>
            <span>Tue</span>
            <span>Wed</span>
            <span>Thu</span>
            <span>Fri</span>
            <span>Sat</span>
            <span>Sun</span>
          </div>

          <div class="flex-1 flex flex-col gap-[2px]">
            <div v-for="d in 7" :key="'hrow-' + d" class="flex justify-between gap-[2px]">
              <span
                v-for="h in 24"
                :key="'hcell-' + d + '-' + h"
                class="flex-1 h-[9px] rounded-[1px] transition-colors"
                :class="getSalonCellColor(d, h - 1)"
              ></span>
            </div>
          </div>
        </div>

        <div class="flex justify-between text-[8px] text-theme-text-muted/60 font-mono pl-5 pt-1.5">
          <span>12a</span>
          <span>6a</span>
          <span>12p</span>
          <span>6p</span>
          <span>12a</span>
        </div>
      </div>

      <div class="flex items-center justify-start gap-1 text-[9px] text-theme-text-muted font-mono pt-1 border-t border-theme-border">
        <span>Lower</span>
        <span class="h-2 w-2 rounded-[1px] bg-slate-200 dark:bg-[#16181F]"></span>
        <span class="h-2 w-2 rounded-[1px] bg-amber-200 dark:bg-[#4A2600]"></span>
        <span class="h-2 w-2 rounded-[1px] bg-amber-400 dark:bg-[#803300]"></span>
        <span class="h-2 w-2 rounded-[1px] bg-amber-500 dark:bg-[#CC5200]"></span>
        <span class="h-2 w-2 rounded-[1px] bg-[#FF6700]"></span>
        <span>Higher</span>
      </div>
    </div>

    <!-- Card 4: Quick Actions with Direct Salon Routes -->
    <div class="rounded-xl border border-theme-border bg-theme-surface/90 p-5 relative overflow-hidden group hover:border-admin/40 transition-all flex flex-col justify-between">
      <span class="absolute top-1.5 left-1.5 w-1.5 h-1.5 border-t border-l border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 border-t border-r border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute bottom-1.5 left-1.5 w-1.5 h-1.5 border-b border-l border-admin/30 group-hover:border-admin transition-colors"></span>
      <span class="absolute bottom-1.5 right-1.5 w-1.5 h-1.5 border-b border-r border-admin/30 group-hover:border-admin transition-colors"></span>

      <div class="flex items-center justify-between pb-3 border-b border-theme-border">
        <div class="flex items-center gap-2 text-xs font-medium text-theme-text-muted">
          <BoltIcon class="h-3.5 w-3.5 text-admin-dark dark:text-admin-light" />
          <span>Salon Operations</span>
        </div>
      </div>

      <div class="py-2 space-y-2.5 flex-1 flex flex-col justify-center">
        <RouterLink
          v-for="action in quickActions"
          :key="action.title"
          :to="action.to"
          class="flex items-center justify-between p-1.5 rounded-lg hover:bg-admin/10 transition-colors group/item"
        >
          <div class="flex items-center gap-2.5 min-w-0">
            <component :is="action.icon" class="h-4 w-4 text-admin-dark dark:text-admin-light group-hover/item:text-admin-dark transition-colors shrink-0" />
            <div class="min-w-0">
              <p class="text-xs font-semibold text-theme-text group-hover/item:text-admin-dark dark:text-admin-light transition-colors truncate leading-snug">
                {{ action.title }}
              </p>
              <p class="text-[10px] text-theme-text-muted truncate">
                {{ action.desc }}
              </p>
            </div>
          </div>
          <ChevronRightIcon class="h-3.5 w-3.5 text-theme-text-muted/50 group-hover/item:text-admin-dark dark:text-admin-light group-hover/item:translate-x-0.5 transition-all shrink-0 ml-2" />
        </RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { 
  SparklesIcon, UserGroupIcon, ClockIcon, BoltIcon, 
  PlusIcon, ChevronRightIcon,
  CalendarDaysIcon, DocumentChartBarIcon, Cog6ToothIcon, UserPlusIcon
} from '@heroicons/vue/24/outline';
import { getStorageUrl } from '@/core/utils/url';
import { usePortalPrefix } from '@/core/composables/usePortalPrefix';

const { portalPath } = usePortalPrefix();

const props = defineProps({
  stats: { type: Object, default: () => ({}) },
  topServices: { type: Array, default: () => [] },
  topBarbers: { type: Array, default: () => [] },
  recentAppointments: { type: Array, default: () => [] },
  hourlyDistribution: { type: Object, default: () => ({}) }
});

const failedBarberAvatarIds = ref(new Set());

const formatCurrency = (val) => {
  return new Intl.NumberFormat('en-NG', { maximumFractionDigits: 0 }).format(Number(val || 0));
};

const getInitials = (name) => {
  if (!name) return 'CC';
  return name.split(' ').map(n => n[0]).join('').substring(0, 2).toUpperCase();
};

const displayedServices = computed(() => {
  return (props.topServices || []).slice(0, 5);
});

const displayedBarbers = computed(() => {
  return (props.topBarbers || []).slice(0, 3);
});

const getBarberAvatarUrl = (barber) => {
  const path = barber.avatar_url || barber.avatar || barber.user?.avatar_url || barber.user?.avatar;
  return typeof path === 'string' && path ? getStorageUrl(path) : '';
};

const canShowBarberAvatar = (barber, index) => {
  return Boolean(getBarberAvatarUrl(barber))
    && !failedBarberAvatarIds.value.has(String(barber.id ?? index));
};

const markBarberAvatarFailed = (id) => {
  failedBarberAvatarIds.value = new Set([...failedBarberAvatarIds.value, String(id)]);
};

const barberCount = computed(() => {
  return props.topBarbers?.length ?? props.stats?.barbers ?? 0;
});

const peakHoursText = computed(() => {
  if (props.hourlyDistribution && Object.keys(props.hourlyDistribution).length) {
    const sorted = Object.entries(props.hourlyDistribution).sort((a, b) => Number(b[1]) - Number(a[1]));
    if (sorted.length && Number(sorted[0][1]) > 0) {
      const hr = Number(sorted[0][0]);
      return `${hr}:00 - ${hr + 1}:00`;
    }
  }
  return '10:00 - 18:00';
});

const quickActions = computed(() => [
  { title: 'Walk-In Booking', desc: 'Register a walk-in client.', icon: UserPlusIcon, to: portalPath('walk-in') },
  { title: 'Salon Schedule', desc: 'Manage chairs & slots.', icon: CalendarDaysIcon, to: portalPath('appointments') },
  { title: 'Revenue & Reports', desc: 'Audit statements & ledger.', icon: DocumentChartBarIcon, to: portalPath('reports') },
  { title: 'Salon Settings', desc: 'Pricing, hours & CMS.', icon: Cog6ToothIcon, to: portalPath('settings') }
]);

const getSalonCellColor = (day, hour) => {
  const hrCount = Number(props.hourlyDistribution?.[hour] || 0);
  if (hrCount > 0) {
    if (hrCount >= 4) return 'bg-[#FF6700]';
    if (hrCount >= 2) return 'bg-amber-500 dark:bg-[#CC5200]';
    return 'bg-amber-400 dark:bg-[#803300]';
  }
  const isOperatingHour = hour >= 9 && hour <= 19;
  return isOperatingHour ? 'bg-amber-100/70 dark:bg-[#22160E]' : 'bg-slate-100 dark:bg-[#12141A]';
};
</script>
