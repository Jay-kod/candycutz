<template>
  <component :is="layoutComponent">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
      <WalkInSkeleton v-if="isLoading" />

      <div v-else class="space-y-8 animate-fade-in">
        <WalkInHeader :daily-counter="dailyCounter" />

        <div class="grid grid-cols-1 lg:grid-cols-[1fr_390px] gap-8 items-start">
          <div class="space-y-6">
            <WalkInClientSection
              v-model="form"
              :daily-counter="dailyCounter"
              :express-preview-label="expressPreviewLabel"
            />

            <WalkInServicePicker
              v-model="form.service_id"
              :services="services"
            />

            <WalkInBarberPicker
              v-model="form.barber_id"
              :barbers="barbers"
            />
          </div>

          <div class="lg:sticky lg:top-6 space-y-6">
            <WalkInTicketPreview
              :form="form"
              :service="selectedService"
              :barber="selectedBarber"
              :submitting="isSubmitting"
              :is-valid="isFormValid"
              :daily-counter="dailyCounter"
              :express-preview-label="expressPreviewLabel"
              @submit="handleSubmit"
              @reset="handleReset"
            />

            <WalkInRecentLedger
              :walk-ins="recentWalkIns"
              :settling-id="settlingId"
              @mark-paid="handleMarkPaid"
            />
          </div>
        </div>
      </div>
    </div>
  </component>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue';
import SuperAdminLayout from '@/portals/superadmin/layouts/SuperAdminLayout.vue';
import WalkInHeader from '@/features/walkin/components/WalkInHeader.vue';
import WalkInSkeleton from '@/features/walkin/components/WalkInSkeleton.vue';
import WalkInClientSection from '@/features/walkin/components/WalkInClientSection.vue';
import WalkInServicePicker from '@/features/walkin/components/WalkInServicePicker.vue';
import WalkInBarberPicker from '@/features/walkin/components/WalkInBarberPicker.vue';
import WalkInTicketPreview from '@/features/walkin/components/WalkInTicketPreview.vue';
import WalkInRecentLedger from '@/features/walkin/components/WalkInRecentLedger.vue';
import { adminApi } from '@/shared/api/old_adminApi';
import { useToast } from '../../../core/composables/useToast';

const route = useRoute();
const toast = useToast();

const layoutComponent = computed(() => {
  return route.path.startsWith('/superadmin') ? SuperAdminLayout : AdminLayout;
});

const isLoading = ref(true);
const isSubmitting = ref(false);
const settlingId = ref(null);
const services = ref([]);
const barbers = ref([]);
const recentWalkIns = ref([]);
const dailyCounter = ref({
  date: new Date().toISOString().split('T')[0],
  daily_sequence: 1,
  formatted_counter: '#001',
  today_count: 0,
  today_paid_revenue: 0,
  today_unpaid_count: 0,
});

const getInitialForm = () => {
  const now = new Date();
  return {
    walk_in_mode: 'express',
    customer_name: '',
    customer_phone: '',
    customer_email: '',
    service_id: '',
    barber_id: '',
    appointment_date: now.toISOString().split('T')[0],
    appointment_time: now.toTimeString().slice(0, 5),
    payment_method: 'cash',
    notes: '',
  };
};

const form = ref(getInitialForm());

const selectedService = computed(() => {
  if (!form.value.service_id) return null;
  return services.value.find(s => s.id === form.value.service_id) || null;
});

const selectedBarber = computed(() => {
  if (!form.value.barber_id) return null;
  return barbers.value.find(b => b.id === form.value.barber_id) || null;
});

const expressPreviewLabel = computed(() => {
  const date = form.value.appointment_date || dailyCounter.value.date;
  const time = form.value.appointment_time || new Date().toTimeString().slice(0, 5);
  const seq = dailyCounter.value.formatted_counter || '#001';
  return `CUS/WALK-IN/${date}/${time} ${seq}`;
});

const isFormValid = computed(() => Boolean(form.value.service_id));

async function refreshWalkInLedgerAndCounter() {
  const [aRes, cRes] = await Promise.all([
    adminApi.appointments(),
    adminApi.walkInNextTicket({ date: form.value.appointment_date }).catch(() => null),
  ]);
  const appts = aRes.data?.data || [];
  const list = Array.isArray(appts) ? appts : (appts.items || []);
  recentWalkIns.value = list
    .filter(a => a.booking_type === 'walk_in' || a.source === 'walk_in' || a.is_walk_in)
    .sort((a, b) => (b.id || 0) - (a.id || 0))
    .slice(0, 8);
  if (cRes?.data?.data) {
    dailyCounter.value = cRes.data.data;
  }
}

async function loadData() {
  isLoading.value = true;
  try {
    const [sRes, bRes] = await Promise.all([
      adminApi.services(),
      adminApi.barbers(),
    ]);

    services.value = sRes.data?.data || [];
    barbers.value = (bRes.data?.data || []).map(b => ({
      id: b.id,
      name: b.name || b.user?.name || 'Master Barber',
      rating: b.rating || 5.0,
    }));

    await refreshWalkInLedgerAndCounter();
  } catch {
    toast.error('Failed to load salon roster and services');
  } finally {
    isLoading.value = false;
  }
}

function handleReset() {
  const mode = form.value.walk_in_mode;
  form.value = { ...getInitialForm(), walk_in_mode: mode };
}

async function handleSubmit() {
  if (!isFormValid.value) {
    toast.error('Please select a service first');
    return;
  }

  const isPending = form.value.payment_method === 'pending';
  const isExpress = form.value.walk_in_mode !== 'detailed';

  const payload = {
    walk_in_mode: form.value.walk_in_mode,
    client_name: isExpress ? null : (form.value.customer_name?.trim() || null),
    client_phone: isExpress ? null : (form.value.customer_phone?.trim() || null),
    client_email: isExpress ? null : (form.value.customer_email?.trim() || null),
    service_id: Number(form.value.service_id),
    appointment_date: form.value.appointment_date,
    appointment_time: form.value.appointment_time,
    payment_method: form.value.payment_method,
    payment_status: isPending ? 'unpaid' : 'paid',
    notes: form.value.notes?.trim() || null,
    barber_id: form.value.barber_id || (barbers.value[0]?.id ?? 1),
    take_immediately: true,
  };

  isSubmitting.value = true;
  try {
    const res = await adminApi.createWalkIn(payload);
    const created = res.data?.data;
    const tag = created?.walk_in_counter || dailyCounter.value.formatted_counter;
    toast.success(`Walk-in ${tag} checked in!`);
    handleReset();
    await refreshWalkInLedgerAndCounter();
  } catch (err) {
    const msg = err.response?.data?.message || err.response?.data?.error || 'Failed to check in walk-in client';
    toast.error(msg);
  } finally {
    isSubmitting.value = false;
  }
}

async function handleMarkPaid(walkInId) {
  settlingId.value = walkInId;
  try {
    await adminApi.collectWalkInPayment(walkInId, { payment_method: 'cash' });
    toast.success('Walk-in payment marked paid and recorded!');
    await refreshWalkInLedgerAndCounter();
  } catch (err) {
    toast.error(err.response?.data?.message || 'Failed to mark payment settled');
  } finally {
    settlingId.value = null;
  }
}

onMounted(() => {
  loadData();
});
</script>
