import { ref, computed } from 'vue';
import client from '@/shared/api/client';
import { useToast } from '@/core/composables/useToast';
import { extractVerificationError } from '@/features/appointments/utils/verificationCode';

export function useBarberDashboard() {
  const toast = useToast();
  const dashboard = ref({ stats: {}, today_appointments: [], pending_payments: [] });
  const barberStatus = ref(null);
  const loading = ref(true);

  const progressWidth = computed(() => {
    const total = Number(dashboard.value.stats?.today_bookings ?? 0);
    const completed = Number(dashboard.value.stats?.completed_bookings ?? 0);
    if (total <= 0) return 0;
    return Math.min(100, Math.round((completed / total) * 100));
  });

  async function loadDashboard() {
    try {
      loading.value = true;
      const res = await client.get('/barber/dashboard');
      const d = res.data?.data || {};

      const stats = d.stats || {
        today_bookings: 0,
        upcoming_bookings: 0,
        completed_bookings: 0,
        no_show_count: 0,
      };

      const todayAppointments = (Array.isArray(d.today_appointments) ? d.today_appointments : []).map((a) => ({
        id: a.id,
        booking_reference: a.booking_reference,
        booking_type: a.booking_type || 'online',
        client_name: a.client_name || a.customer?.name || 'Client',
        customer_name: a.customer_name || a.client_name || a.customer?.name || 'Client',
        appointment_date: a.appointment_date,
        appointment_time: a.appointment_time,
        status: a.status,
        service_name: a.service_name || a.service?.name || 'General',
        service: a.service || { name: a.service_name || 'General' },
      }));

      const pendingPayments = (Array.isArray(d.pending_payments) ? d.pending_payments : []).map((p) => ({
        id: p.id,
        customer_name: p.customer_name || p.client_name || 'Client',
        customer_email: p.customer_email || '',
        customer_phone: p.customer_phone || '',
        price: Number(p.price || 0),
        service_name: p.service_name || p.service?.name || 'General Service',
        duration_minutes: p.duration_minutes ?? 30,
        receipt_image: p.receipt_image || null,
        appointment_date: p.appointment_date,
        appointment_time: p.appointment_time,
        status: p.status,
        payment_status: p.payment_status || 'awaiting_verification',
      }));

      if (typeof d.barber_status === 'string' && d.barber_status.trim() !== '') {
        barberStatus.value = d.barber_status;
      }

      dashboard.value = {
        stats,
        today_appointments: todayAppointments,
        pending_payments: pendingPayments,
      };
    } catch (e) {
      console.error('Error loading barber dashboard:', e);
    } finally {
      loading.value = false;
    }
  }

  async function completeAppointment(id, verificationCode = '') {
    try {
      await client.patch(`/barber/appointments/${id}/complete`, {
        verification_code: verificationCode,
      });
      await loadDashboard();
      toast.success('Booking verified and marked as completed!');
    } catch (e) {
      toast.error(extractVerificationError(e));
      throw e;
    }
  }

  async function markNoShow(id) {
    try {
      await client.patch(`/barber/appointments/${id}/no-show`);
      await loadDashboard();
    } catch (e) {
      console.error('Error marking appointment as no-show:', e);
    }
  }

  return {
    dashboard,
    barberStatus,
    loading,
    progressWidth,
    loadDashboard,
    completeAppointment,
    markNoShow,
  };
}

export function useBarberStatus() {
  const toast = useToast();
  const myStatus = ref('active');

  function setInitialStatus(status) {
    if (typeof status === 'string' && status.trim() !== '') {
      myStatus.value = status;
    }
  }

  async function loadMyStatus() {
    try {
      const res = await client.get('/barber/account');
      if (res.data?.data?.status) {
        myStatus.value = res.data.data.status;
      }
    } catch (e) {
      console.error('Error loading barber profile status:', e);
    }
  }

  function formatStatus(status) {
    switch (status) {
      case 'active': return 'Available';
      case 'on_leave': return 'On Break';
      case 'pending_approval': return 'Pending';
      case 'suspended': return 'Suspended';
      default: return status;
    }
  }

  async function toggleMyStatus(status) {
    if (myStatus.value === 'suspended' || myStatus.value === 'pending_approval') {
      toast.error(`You cannot change your status while your account is ${formatStatus(myStatus.value)}`);
      return;
    }

    try {
      await client.patch('/barber/my-status', { status, is_available: status === 'active' });
      myStatus.value = status;
      toast.success(`Status updated to ${status === 'active' ? 'Available' : 'On Break'}`);
    } catch (error) {
      toast.error(error.response?.data?.error || 'Failed to update status');
    }
  }

  return {
    myStatus,
    setInitialStatus,
    loadMyStatus,
    formatStatus,
    toggleMyStatus,
  };
}

export function useBarberNotification() {
  const toast = useToast();
  const showNotificationModal = ref(false);
  const sendingNotification = ref(false);
  const notificationForm = ref({ title: '', message: '' });

  async function sendNotification() {
    if (!notificationForm.value.title || !notificationForm.value.message) {
      toast.error('Please enter a title and message');
      return;
    }

    sendingNotification.value = true;
    try {
      await client.post('/barber/notifications', notificationForm.value);
      toast.success('Notification sent successfully!');
      showNotificationModal.value = false;
      notificationForm.value = { title: '', message: '' };
    } catch {
      toast.error('Failed to send notification');
    } finally {
      sendingNotification.value = false;
    }
  }

  return {
    showNotificationModal,
    sendingNotification,
    notificationForm,
    sendNotification,
  };
}
