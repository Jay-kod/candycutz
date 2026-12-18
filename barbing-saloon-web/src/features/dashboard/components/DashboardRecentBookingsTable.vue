<template>
  <div class="space-y-3">
    <DataTable
      :columns="tableColumns"
      :items="formattedAppointments"
      :loading="loading"
      title="Recent Appointments"
      subtitle="Live queue of latest customer appointments and walk-in visits"
      empty-message="No recent appointment activity recorded"
      empty-subtext="New bookings and walk-ins will appear here in real time."
    >
      <template #header>
        <RouterLink
          :to="portalPath('appointments')"
          class="inline-flex items-center gap-1.5 text-xs font-semibold text-admin-dark dark:text-admin-light hover:text-admin-dark/80 dark:hover:text-admin-light/80 transition-colors"
        >
          <span>View All</span>
          <ArrowRightIcon class="h-3.5 w-3.5" />
        </RouterLink>
      </template>

      <!-- Client Column -->
      <template #cell(client)="{ row }">
        <div class="flex items-center gap-3">
          <div class="relative h-9 w-9 overflow-hidden rounded-xl bg-gradient-to-br from-admin/25 to-admin/5 border border-admin/20 flex items-center justify-center shrink-0 text-admin-dark dark:text-admin-light font-bold text-xs shadow-sm">
            <img
              v-if="canShowCustomerAvatar(row)"
              :src="getCustomerAvatarUrl(row)"
              :alt="`${row.customer?.name || row.client_name || 'Customer'} profile`"
              class="absolute inset-0 h-full w-full object-cover"
              @error="markCustomerAvatarFailed(row.id)"
            />
            <span v-else>{{ getInitials(row.client_name) }}</span>
          </div>
          <div class="min-w-0">
            <p class="font-semibold text-xs sm:text-sm text-[var(--color-text-primary)] truncate">
              {{ row.client_name || 'Walk-In Client' }}
            </p>
            <p class="text-[11px] text-[var(--color-text-muted)] truncate">
              {{ row.customer?.name ? 'Registered Client' : 'In-Store Walk-In' }}
            </p>
          </div>
        </div>
      </template>

      <!-- Service Column -->
      <template #cell(service)="{ row }">
        <div class="min-w-0">
          <p class="font-medium text-xs text-[var(--color-text-primary)] truncate">
            {{ row.service?.name || 'General Grooming' }}
          </p>
          <p class="text-[11px] text-[var(--color-text-muted)] flex items-center gap-1 mt-0.5 truncate">
            <span>Barber:</span>
            <span class="font-semibold text-admin-dark dark:text-admin-light">{{ row.barber?.name || 'Assigned Staff' }}</span>
          </p>
        </div>
      </template>

      <!-- Schedule Column -->
      <template #cell(schedule)="{ row }">
        <div class="text-xs">
          <p class="font-mono font-medium text-[var(--color-text-primary)] tabular-nums">
            {{ row.appointment_time || '--:--' }}
          </p>
          <p class="text-[11px] text-[var(--color-text-muted)] mt-0.5">
            {{ formatDate(row.appointment_date) }}
          </p>
        </div>
      </template>

      <!-- Amount Column -->
      <template #cell(amount)="{ row }">
        <span class="font-mono font-bold text-xs text-emerald-600 dark:text-emerald-400">
          ₦{{ formatCurrency(row.total_price || row.price || 0) }}
        </span>
      </template>

      <!-- Status Column -->
      <template #cell(status)="{ row }">
        <StatusBadge :status="row.status || 'pending'" size="sm" />
      </template>

      <!-- Actions Column -->
      <template #cell(actions)>
        <div class="flex items-center justify-end">
          <ActionDropdown
            :items="getActionItems()"
            align="right"
            @select="onActionSelect"
          />
        </div>
      </template>
    </DataTable>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { ArrowRightIcon } from '@heroicons/vue/24/outline';
import DataTable from '@/shared/ui/DataTable.vue';
import StatusBadge from '@/shared/ui/StatusBadge.vue';
import ActionDropdown from '@/shared/ui/ActionDropdown.vue';
import { getStorageUrl } from '@/core/utils/url';
import { usePortalPrefix } from '@/core/composables/usePortalPrefix';

const { portalPath } = usePortalPrefix();

const props = defineProps({
  appointments: {
    type: Array,
    default: () => [],
  },
  loading: {
    type: Boolean,
    default: false,
  },
});

const router = useRouter();
const failedCustomerAvatarIds = ref(new Set());

const tableColumns = [
  { key: 'client', label: 'Client', sortable: false },
  { key: 'service', label: 'Service & Barber', sortable: false },
  { key: 'schedule', label: 'Time & Date', sortable: false },
  { key: 'amount', label: 'Price', align: 'right', sortable: false },
  { key: 'status', label: 'Status', align: 'center', sortable: false },
  { key: 'actions', label: '', align: 'right', sortable: false },
];

const formattedAppointments = computed(() => {
  return props.appointments || [];
});

const getCustomerAvatarUrl = (row) => {
  const path = row.customer?.avatar_url || row.customer?.avatar || row.customer_avatar_url || row.customer_avatar;
  return typeof path === 'string' && path ? getStorageUrl(path) : '';
};

const canShowCustomerAvatar = (row) => {
  return Boolean(getCustomerAvatarUrl(row)) && !failedCustomerAvatarIds.value.has(String(row.id));
};

const markCustomerAvatarFailed = (id) => {
  failedCustomerAvatarIds.value = new Set([...failedCustomerAvatarIds.value, String(id)]);
};

const getInitials = (name) => {
  if (!name) return 'WI';
  return name
    .split(' ')
    .filter(Boolean)
    .map((n) => n[0])
    .join('')
    .substring(0, 2)
    .toUpperCase();
};

const formatDate = (dateStr) => {
  if (!dateStr) return 'Today';
  const d = new Date(dateStr);
  return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
};

const formatCurrency = (val) => {
  return new Intl.NumberFormat('en-NG', { maximumFractionDigits: 0 }).format(Number(val || 0));
};

const getActionItems = () => [
  {
    label: 'View Appointments',
    action: () => router.push(portalPath('appointments')),
  },
  {
    label: 'Create Walk-In',
    action: () => router.push(portalPath('walk-in')),
  },
  {
    divider: true,
  },
  {
    label: 'Customer Profiles',
    action: () => router.push(portalPath('customers')),
  },
];

const onActionSelect = (item) => {
  if (item?.action) {
    item.action();
  }
};
</script>

