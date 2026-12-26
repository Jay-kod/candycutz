import { ref, computed, onMounted } from 'vue';
import api from '@/shared/api/client';
import { useToast } from '@/core/composables/useToast';

function getLocalDateString(date = new Date()) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function getLocalTimeString(date = new Date()) {
  const hours = String(date.getHours()).padStart(2, '0');
  const minutes = String(date.getMinutes()).padStart(2, '0');
  return `${hours}:${minutes}`;
}

export function useBarberWalkIn() {
  const toast = useToast();

  const loading = ref(true);
  const isRefreshing = ref(false);
  const submitting = ref(false);
  const settlingId = ref(null);
  const activeSection = ref('all');
  const logFilter = ref('all');
  const servicesList = ref([]);
  const recentWalkIns = ref([]);
  const lastCreatedWalkIn = ref(null);
  const dailyCounter = ref({
    date: getLocalDateString(),
    daily_sequence: 1,
    formatted_counter: '#001',
    preview_label: '',
    today_count: 0,
    today_paid_count: 0,
    today_unpaid_count: 0,
    today_paid_revenue: 0,
  });

  const getInitialForm = () => ({
    walk_in_mode: 'express',
    customer_name: '',
    customer_phone: '',
    customer_email: '',
    service_id: '',
    appointment_date: getLocalDateString(),
    appointment_time: getLocalTimeString(),
    payment_method: 'cash',
    take_immediately: true,
    notes: '',
  });

  const form = ref(getInitialForm());

  const currentDateFormatted = computed(() => {
    const rawDate = form.value.appointment_date;
    const parsed = rawDate ? new Date(`${rawDate}T00:00:00`) : new Date();
    const target = Number.isNaN(parsed.getTime()) ? new Date() : parsed;
    return target.toLocaleDateString('en-US', {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric',
    });
  });

  const selectedService = computed(() => {
    if (!form.value.service_id) return null;
    return servicesList.value.find((s) => s.id === Number(form.value.service_id)) || null;
  });

  const selectedServiceName = computed(() => selectedService.value?.name || '');

  const selectedServicePrice = computed(() => {
    return selectedService.value ? Number(selectedService.value.price) : 0;
  });

  const selectedServiceDuration = computed(() => {
    return Number(selectedService.value?.duration_minutes || 30);
  });

  const expressPreviewLabel = computed(() => {
    const date = form.value.appointment_date || dailyCounter.value.date || getLocalDateString();
    const time = form.value.appointment_time || getLocalTimeString();
    const seq = dailyCounter.value.formatted_counter || '#001';
    return `CUS/WALK-IN/${date}/${time} ${seq}`;
  });

  const resolvedDisplayName = computed(() => {
    const custom = form.value.customer_name?.trim();
    if (form.value.walk_in_mode === 'detailed' && custom) {
      return custom;
    }
    return custom || expressPreviewLabel.value;
  });

  // In Express mode, only service selection is required (2 taps).
  // Even in Detailed mode, details remain optional so a busy barber is never slowed down.
  const isFormValid = computed(() => {
    return Boolean(form.value.service_id);
  });

  const logCounts = computed(() => {
    const items = recentWalkIns.value;
    return {
      all: items.length,
      unpaid: items.filter((w) => w.payment_status !== 'paid').length,
      active: items.filter((w) => !['completed', 'cancelled', 'no_show'].includes(w.status)).length,
      completed: items.filter((w) => w.status === 'completed').length,
    };
  });

  const filteredRecentWalkIns = computed(() => {
    const items = recentWalkIns.value;
    if (logFilter.value === 'unpaid') {
      return items.filter((w) => w.payment_status !== 'paid');
    }
    if (logFilter.value === 'active') {
      return items.filter((w) => !['completed', 'cancelled', 'no_show'].includes(w.status));
    }
    if (logFilter.value === 'completed') {
      return items.filter((w) => w.status === 'completed');
    }
    return items;
  });

  async function loadServices() {
    const filterActive = (list) =>
      Array.isArray(list) ? list.filter((s) => s && s.is_active !== false) : [];

    try {
      const res = await api.get('/barber/services');
      servicesList.value = filterActive(res.data?.data || []);
    } catch {
      try {
        const fallback = await api.get('/services');
        servicesList.value = filterActive(fallback.data?.data || []);
      } catch {
        servicesList.value = [];
      }
    }
  }

  async function loadNextTicket() {
    try {
      const res = await api.get('/barber/appointments/walk-in/next-ticket', {
        params: { date: form.value.appointment_date },
      });
      const data = res.data?.data;
      if (data) {
        dailyCounter.value = data;
      }
    } catch {
      // keep existing counter fallback
    }
  }

  async function loadRecentWalkIns() {
    try {
      const res = await api.get('/barber/appointments', {
        params: { source: 'walk_in', per_page: 25 },
      });
      const payload = res.data?.data || [];
      const items = Array.isArray(payload) ? payload : (payload.items || []);

      recentWalkIns.value = items
        .filter((a) => a.booking_type === 'walk_in' || a.source === 'walk_in' || a.is_walk_in)
        .sort((a, b) => (b.id || 0) - (a.id || 0))
        .slice(0, 20);
    } catch {
      recentWalkIns.value = [];
    }
  }

  async function init() {
    loading.value = true;
    try {
      await Promise.all([loadServices(), loadRecentWalkIns(), loadNextTicket()]);
    } finally {
      loading.value = false;
    }
  }

  async function refresh() {
    isRefreshing.value = true;
    try {
      await Promise.all([loadServices(), loadRecentWalkIns(), loadNextTicket()]);
    } finally {
      isRefreshing.value = false;
    }
  }

  function setNow() {
    const prevDate = form.value.appointment_date;
    const nextDate = getLocalDateString();
    form.value.appointment_date = nextDate;
    form.value.appointment_time = getLocalTimeString();
    if (nextDate !== prevDate) {
      loadNextTicket();
    }
  }

  function resetForm() {
    const keepMode = form.value.walk_in_mode;
    const keepChairMode = form.value.take_immediately;
    form.value = {
      ...getInitialForm(),
      walk_in_mode: keepMode,
      take_immediately: keepChairMode,
    };
  }

  function dismissLastCreated() {
    lastCreatedWalkIn.value = null;
  }

  async function submitWalkIn() {
    if (!isFormValid.value) {
      toast.error('Please select a haircut/service first.');
      return;
    }

    const isPending = form.value.payment_method === 'pending';
    const isExpress = form.value.walk_in_mode !== 'detailed';

    submitting.value = true;
    try {
      const payload = {
        walk_in_mode: form.value.walk_in_mode,
        customer_name: isExpress ? null : (form.value.customer_name?.trim() || null),
        client_name: isExpress ? null : (form.value.customer_name?.trim() || null),
        customer_phone: isExpress ? null : (form.value.customer_phone?.trim() || null),
        client_phone: isExpress ? null : (form.value.customer_phone?.trim() || null),
        customer_email: isExpress ? null : (form.value.customer_email?.trim() || null),
        service_id: Number(form.value.service_id),
        appointment_date: form.value.appointment_date,
        appointment_time: form.value.appointment_time,
        payment_method: form.value.payment_method,
        payment_status: isPending ? 'unpaid' : 'paid',
        notes: form.value.notes?.trim() || null,
        take_immediately: Boolean(form.value.take_immediately),
      };

      const res = await api.post('/barber/appointments/walk-in', payload);
      const created = res.data?.data || null;
      lastCreatedWalkIn.value = created;
      const counterTag = created?.walk_in_counter || dailyCounter.value.formatted_counter;
      toast.success(`Walk-in ${counterTag} checked in (${isPending ? 'Unpaid / Pay After Cut' : 'Paid'})!`);
      resetForm();
      await Promise.all([loadRecentWalkIns(), loadNextTicket()]);
    } catch (err) {
      const msg = err.response?.data?.message || err.response?.data?.error || 'Failed to register walk-in';
      toast.error(msg);
    } finally {
      submitting.value = false;
    }
  }

  async function markWalkInPaid(walkInId, method = 'cash') {
    settlingId.value = walkInId;
    try {
      await api.post(`/barber/appointments/${walkInId}/collect-payment`, { payment_method: method });
      if (lastCreatedWalkIn.value?.id === walkInId) {
        lastCreatedWalkIn.value = {
          ...lastCreatedWalkIn.value,
          payment_status: 'paid',
          payment_method: method,
        };
      }
      toast.success(`Payment (${method.toUpperCase()}) recorded and synced to ledger.`);
      await Promise.all([loadRecentWalkIns(), loadNextTicket()]);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Failed to collect payment.');
    } finally {
      settlingId.value = null;
    }
  }

  async function completeWalkInCut(walkInId) {
    settlingId.value = walkInId;
    try {
      await api.patch(`/barber/appointments/${walkInId}/complete`);
      if (lastCreatedWalkIn.value?.id === walkInId) {
        lastCreatedWalkIn.value = {
          ...lastCreatedWalkIn.value,
          status: 'completed',
        };
      }
      toast.success('Walk-in cut marked completed.');
      await Promise.all([loadRecentWalkIns(), loadNextTicket()]);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Failed to update status.');
    } finally {
      settlingId.value = null;
    }
  }

  onMounted(() => {
    init();
  });

  return {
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
    selectedService,
    selectedServiceName,
    selectedServicePrice,
    selectedServiceDuration,
    expressPreviewLabel,
    resolvedDisplayName,
    isFormValid,
    init,
    refresh,
    setNow,
    loadNextTicket,
    resetForm,
    dismissLastCreated,
    submitWalkIn,
    markWalkInPaid,
    completeWalkInCut,
  };
}
