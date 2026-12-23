import { computed, ref, onMounted } from 'vue';
import api from '@/shared/api/client';
import { useToast } from '@/core/composables/useToast';

function toMinutes(timeStr) {
  if (!timeStr || typeof timeStr !== 'string') return null;
  const parts = timeStr.split(':');
  if (parts.length < 2) return null;
  const h = Number(parts[0]);
  const m = Number(parts[1]);
  if (Number.isNaN(h) || Number.isNaN(m)) return null;
  return h * 60 + m;
}

export function formatShiftDuration(openTime, closeTime) {
  const start = toMinutes(openTime);
  const end = toMinutes(closeTime);
  if (start === null || end === null || end <= start) return '';
  const diff = end - start;
  const hours = Math.floor(diff / 60);
  const mins = diff % 60;
  if (hours > 0 && mins > 0) return `${hours}h ${mins}m`;
  if (hours > 0) return `${hours}h`;
  return `${mins}m`;
}

export function useBarberSchedule() {
  const toast = useToast();

  const loading = ref(true);
  const isRefreshing = ref(false);
  const isSaving = ref(false);
  const appointments = ref([]);
  const workingHours = ref([]);
  const originalHours = ref([]);

  const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

  function dayName(dayNum) {
    return dayNames[dayNum] || `Day ${dayNum}`;
  }

  function getMonth(dateStr) {
    if (!dateStr) return '';
    const [year, month, day] = dateStr.split('-').map(Number);
    const d = new Date(year, month - 1, day);
    return d.toLocaleString('en-US', { month: 'short' });
  }

  function getDay(dateStr) {
    if (!dateStr) return '';
    return Number(dateStr.split('-')[2]);
  }

  function formatTimeDisplay(timeStr) {
    if (!timeStr) return '';
    const parts = timeStr.split(':');
    const d = new Date();
    d.setHours(Number(parts[0]) || 0, Number(parts[1]) || 0, 0);
    return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
  }

  const getDefaultHours = () => {
    return Array.from({ length: 7 }, (_, i) => ({
      day_of_week: i,
      open_time: '09:00',
      close_time: '17:00',
      is_closed: i === 0 || i === 6,
    }));
  };

  const hasUnsavedChanges = computed(() => {
    if (!originalHours.value.length || !workingHours.value.length) return false;
    return JSON.stringify(workingHours.value) !== JSON.stringify(originalHours.value);
  });

  const scheduleStats = computed(() => {
    const list = workingHours.value || [];
    let openDays = 0;
    let closedDays = 0;
    let totalMinutes = 0;

    for (const hour of list) {
      if (hour.is_closed) {
        closedDays += 1;
      } else {
        openDays += 1;
        const start = toMinutes(hour.open_time);
        const end = toMinutes(hour.close_time);
        if (start !== null && end !== null && end > start) {
          totalMinutes += end - start;
        }
      }
    }

    const rawHours = totalMinutes / 60;
    const weeklyHours = Number.isInteger(rawHours) ? rawHours : Number(rawHours.toFixed(1));

    return {
      openDays,
      closedDays,
      weeklyHours,
      upcomingCount: (appointments.value || []).length,
    };
  });

  function discardChanges() {
    if (!originalHours.value.length) return;
    workingHours.value = JSON.parse(JSON.stringify(originalHours.value));
  }

  function applyWeekdaysFromMonday() {
    const monday = workingHours.value.find((h) => h.day_of_week === 1);
    if (!monday) return;
    for (const hour of workingHours.value) {
      if (hour.day_of_week >= 2 && hour.day_of_week <= 5) {
        hour.open_time = monday.open_time;
        hour.close_time = monday.close_time;
        hour.is_closed = Boolean(monday.is_closed);
      }
    }
    toast.success('Applied Monday shift to Tue–Fri');
  }

  async function loadData({ silent = false } = {}) {
    if (silent) {
      isRefreshing.value = true;
    } else {
      loading.value = true;
    }

    try {
      const [scheduleResult, appointmentsResult] = await Promise.allSettled([
        api.get('/barber/schedule'),
        api.get('/barber/appointments', { params: { status: 'upcoming', per_page: 100 } }),
      ]);

      if (scheduleResult.status === 'fulfilled') {
        const scheduleData = scheduleResult.value.data?.data;
        const hours = Array.isArray(scheduleData) ? scheduleData : scheduleData?.working_hours || [];

        if (hours.length > 0) {
          const map = {};
          hours.forEach((hour) => {
            map[hour.day_of_week] = {
              ...hour,
              open_time: (hour.open_time || hour.start_time || '09:00').slice(0, 5),
              close_time: (hour.close_time || hour.end_time || '17:00').slice(0, 5),
              is_closed: Boolean(hour.is_closed ?? hour.is_off),
            };
          });
          workingHours.value = Array.from({ length: 7 }, (_, day) => (
            map[day] || {
              id: null,
              day_of_week: day,
              open_time: '09:00',
              close_time: '17:00',
              is_closed: true,
            }
          ));
        } else {
          workingHours.value = getDefaultHours();
        }
        originalHours.value = JSON.parse(JSON.stringify(workingHours.value));
      } else {
        toast.error('Failed to load working hours');
        workingHours.value = getDefaultHours();
        originalHours.value = JSON.parse(JSON.stringify(workingHours.value));
      }

      if (appointmentsResult.status === 'fulfilled') {
        const response = appointmentsResult.value.data;
        const appointmentData = response?.data;
        const bookings = Array.isArray(appointmentData)
          ? appointmentData
          : appointmentData?.items || response?.items || [];
        appointments.value = [...bookings].sort((a, b) => {
          const aDateTime = `${a.appointment_date || ''}T${a.appointment_time || ''}`;
          const bDateTime = `${b.appointment_date || ''}T${b.appointment_time || ''}`;
          return aDateTime.localeCompare(bDateTime);
        });
      } else {
        toast.error('Failed to load upcoming bookings');
        appointments.value = [];
      }
    } finally {
      loading.value = false;
      isRefreshing.value = false;
    }
  }

  async function saveSchedule() {
    for (const hour of workingHours.value) {
      if (!hour.is_closed && hour.open_time >= hour.close_time) {
        toast.error(`Invalid hours for ${dayName(hour.day_of_week)}: Open time must be earlier than close time.`);
        return;
      }
    }

    isSaving.value = true;
    try {
      await api.put('/barber/schedule', { working_hours: workingHours.value });
      toast.success('Roster schedule updated successfully');
      originalHours.value = JSON.parse(JSON.stringify(workingHours.value));
    } catch (e) {
      const msg = e.response?.data?.message || 'Failed to save schedule';
      toast.error(msg);
    } finally {
      isSaving.value = false;
    }
  }

  onMounted(() => {
    loadData();
  });

  return {
    loading,
    isRefreshing,
    isSaving,
    appointments,
    workingHours,
    hasUnsavedChanges,
    scheduleStats,
    dayName,
    getMonth,
    getDay,
    formatTimeDisplay,
    formatShiftDuration,
    applyWeekdaysFromMonday,
    discardChanges,
    loadData,
    saveSchedule,
  };
}
