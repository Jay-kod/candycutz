import { computed, ref } from 'vue';
import api from '@/shared/api/client';
import { useToast } from '@/core/composables/useToast';
import { useConfirm } from '@/core/composables/useConfirm';
import { extractVerificationError } from '@/features/appointments/utils/verificationCode';

export function useBarberAppointments() {
  const toast = useToast();
  const { confirm } = useConfirm();

  const appointments = ref({ data: [] });
  const loading = ref(true);
  const isRefreshing = ref(false);
  const isLoadingMore = ref(false);
  const pagination = ref({
    current_page: 1,
    last_page: 1,
    per_page: 50,
    total: 0,
  });

  const hasMore = computed(() => pagination.value.current_page < pagination.value.last_page);

  const loadAppointments = async ({ silent = false, page = 1, append = false } = {}) => {
    if (append) {
      isLoadingMore.value = true;
    } else if (silent) {
      isRefreshing.value = true;
    } else {
      loading.value = true;
    }

    try {
      const response = await api.get('/barber/appointments', {
        params: { per_page: 50, page },
      });
      const rawData = response.data?.data ?? [];
      const incoming = Array.isArray(rawData) ? rawData : rawData.items || [];

      if (append) {
        const existing = appointments.value.data || [];
        const byId = new Map(existing.map((item) => [item.id, item]));
        for (const item of incoming) {
          byId.set(item.id, item);
        }
        appointments.value = { data: Array.from(byId.values()) };
      } else {
        appointments.value = { data: incoming };
      }

      if (response.data?.pagination) {
        pagination.value = {
          current_page: Number(response.data.pagination.current_page || page),
          last_page: Number(response.data.pagination.last_page || 1),
          per_page: Number(response.data.pagination.per_page || 50),
          total: Number(response.data.pagination.total ?? incoming.length),
        };
      } else {
        pagination.value = {
          current_page: 1,
          last_page: 1,
          per_page: 50,
          total: (appointments.value.data || []).length,
        };
      }
    } catch {
      toast.error('Failed to load appointments');
    } finally {
      loading.value = false;
      isRefreshing.value = false;
      isLoadingMore.value = false;
    }
  };

  const loadMore = async () => {
    if (!hasMore.value || isLoadingMore.value) return;
    await loadAppointments({ page: pagination.value.current_page + 1, append: true });
  };

  const approve = async (id) => {
    if (await confirm('Approve Booking', 'Are you sure you want to approve this booking manually?')) {
      try {
        await api.patch(`/barber/appointments/${id}/approve`);
        await loadAppointments({ silent: true });
        toast.success('Booking approved and confirmed!');
      } catch {
        toast.error('Failed to approve booking');
      }
    }
  };

  const cancel = async (id) => {
    if (await confirm('Cancel Booking', 'Are you sure you want to cancel this booking? This action cannot be undone.')) {
      try {
        await api.patch(`/barber/appointments/${id}/cancel`);
        await loadAppointments({ silent: true });
        toast.success('Booking cancelled');
      } catch {
        toast.error('Failed to cancel booking');
      }
    }
  };

  const complete = async (id, verificationCode = '') => {
    try {
      await api.patch(`/barber/appointments/${id}/complete`, { verification_code: verificationCode });
      await loadAppointments({ silent: true });
      toast.success('Booking verified and marked as completed!');
    } catch (err) {
      toast.error(extractVerificationError(err));
      throw err;
    }
  };

  const markNoShow = async (id) => {
    if (await confirm('Mark No-Show', 'Mark this client as a no-show? Their slot will be opened for other bookings.')) {
      try {
        await api.patch(`/barber/appointments/${id}/no-show`, { reason: 'Marked no-show by barber' });
        await loadAppointments({ silent: true });
        toast.success('Booking marked as no-show');
      } catch (err) {
        toast.error(err.response?.data?.message || 'Failed to mark as no-show');
      }
    }
  };

  const forfeitDeposit = async (id) => {
    if (await confirm('Forfeit Customer Deposit', 'Mark the customer\'s paid deposit as forfeited for this no-show?')) {
      try {
        await api.post(`/barber/appointments/${id}/forfeit-deposit`, { reason: 'Deposit forfeited by barber' });
        await loadAppointments({ silent: true });
        toast.success('Deposit marked as forfeited');
      } catch (err) {
        toast.error(err.response?.data?.message || 'Failed to forfeit deposit');
      }
    }
  };

  return {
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
  };
}
