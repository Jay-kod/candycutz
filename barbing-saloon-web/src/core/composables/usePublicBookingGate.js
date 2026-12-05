import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/modules/auth/store/auth.store';
import { useToast } from '@/core/composables/useToast';

export function usePublicBookingGate() {
  const router = useRouter();
  const authStore = useAuthStore();
  const toast = useToast();

  const isVerifiedCustomer = computed(
    () => authStore.isAuthenticated && authStore.isCustomer && authStore.isEmailVerified
  );
  const isUnverifiedCustomer = computed(
    () => authStore.isAuthenticated && authStore.isCustomer && !authStore.isEmailVerified
  );

  async function navigateToBooking(bookingTarget, { notifyLogin = false } = {}) {
    if (!bookingTarget) return;

    if (authStore.status === 'booting' && authStore.token) {
      await authStore.bootstrap();
    }

    if (!authStore.isAuthenticated || !authStore.isCustomer) {
      authStore.setIntendedRoute(bookingTarget);
      if (notifyLogin) {
        toast.info('Please sign in with a verified customer account to book.');
      }
      await router.push({
        path: '/customer/login',
        query: { redirect: bookingTarget },
      });
      return;
    }

    if (!authStore.isEmailVerified) {
      authStore.setIntendedRoute(bookingTarget);
      toast.warning('Please verify your email address before booking.');
      await router.push({
        path: '/customer/dashboard/verify-email',
        query: { redirect: bookingTarget, reason: 'verification_required' },
      });
      return;
    }

    await router.push(bookingTarget);
  }

  return {
    isVerifiedCustomer,
    isUnverifiedCustomer,
    navigateToBooking,
  };
}
