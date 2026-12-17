import { ref, computed, onMounted } from 'vue';
import api from '@/shared/api/client';
import { useToast } from '@/core/composables/useToast';

export function useBarberWalkIn() {
  const toast = useToast();

  const loading = ref(true);
  const submitting = ref(false);
  const settlingId = ref(null);
  const servicesList = ref([]);
  const recentWalkIns = ref([]);
  const dailyCounter = ref({
    date: new Date().toISOString().split('T')[0],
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
    appointment_date: new Date().toISOString().split('T')[0],
    appointment_time: new Date().toTimeString().slice(0, 5),
    payment_method: 'cash',
    notes: '',
  });

  const form = ref(getInitialForm());

  const currentDateFormatted = computed(() => {
    return new Date().toLocaleDateString('en-US', {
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

  const expressPreviewLabel = computed(() => {
    const date = form.value.appointment_date || dailyCounter.value.date || new Date().toISOString().split('T')[0];
    const time = form.value.appointment_time || new Date().toTimeString().slice(0, 5);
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

  async function loadServices() {
    try {
      const res = await api.get('/barber/services');
      servicesList.value = res.data?.data || [];
    } catch {
      try {
        const fallback = await api.get('/services');
        servicesList.value = fallback.data?.data || [];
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
      const res = await api.get('/barber/appointments');
      const payload = res.data?.data || [];
      const items = Array.isArray(payload) ? payload : (payload.items || []);

      recentWalkIns.value = items
        .filter((a) => a.booking_type === 'walk_in' || a.source === 'walk_in' || a.is_walk_in)
        .sort((a, b) => (b.id || 0) - (a.id || 0))
        .slice(0, 8);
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

  function resetForm() {
    const keepMode = form.value.walk_in_mode;
    form.value = { ...getInitialForm(), walk_in_mode: keepMode };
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
        take_immediately: true,
      };

      const res = await api.post('/barber/appointments/walk-in', payload);
      const created = res.data?.data;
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
      toast.success('Walk-in payment recorded and synced to ledger.');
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
    submitting,
    settlingId,
    form,
    servicesList,
    recentWalkIns,
    dailyCounter,
    currentDateFormatted,
    selectedService,
    selectedServiceName,
    selectedServicePrice,
    expressPreviewLabel,
    resolvedDisplayName,
    isFormValid,
    init,
    loadNextTicket,
    resetForm,
    submitWalkIn,
    markWalkInPaid,
    completeWalkInCut,
  };
}
