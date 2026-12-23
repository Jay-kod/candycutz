<template>
  <PublicLayout>
    <main class="mx-auto max-w-6xl px-3.5 sm:px-6 pt-24 sm:pt-28 pb-20 sm:pb-24 min-h-screen">
      <BarberProfileContent
        :barber-id="route.params.id"
        back-to="/about"
        back-label="Back to About & Barbers"
        :use-book-button="true"
        :book-label="bookButtonLabel"
        :reservation-hint="reservationHint"
        :verification-notice="verificationNotice"
        @book="handleBookBarber"
      />
    </main>
  </PublicLayout>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import PublicLayout from '@/core/layouts/PublicLayout.vue';
import BarberProfileContent from '@/features/barbers/components/BarberProfileContent.vue';
import { usePublicBookingGate } from '@/core/composables/usePublicBookingGate';

const route = useRoute();
const { isVerifiedCustomer, isUnverifiedCustomer, navigateToBooking } = usePublicBookingGate();

const bookButtonLabel = computed(() => {
  if (isUnverifiedCustomer.value) return 'Verify Email to Book';
  if (isVerifiedCustomer.value) return 'Select Services & Book';
  return 'Sign In to Book Barber';
});

const reservationHint = computed(() => {
  if (isVerifiedCustomer.value) {
    return 'Select your service and reserve an appointment directly with this master stylist.';
  }
  return 'Booking requires a registered and verified customer account.';
});

const verificationNotice = computed(() => {
  if (isUnverifiedCustomer.value) {
    return 'Your customer email is not verified yet. Complete email verification before booking.';
  }
  return '';
});

function handleBookBarber(barber) {
  if (!barber?.id) return;
  navigateToBooking(`/customer/dashboard/services?barber_id=${barber.id}`, { notifyLogin: true });
}
</script>
