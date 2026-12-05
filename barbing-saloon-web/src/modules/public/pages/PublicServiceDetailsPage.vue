<template>
  <PublicLayout>
    <main class="mx-auto max-w-7xl px-4 md:px-6 pt-24 sm:pt-28 pb-16 sm:pb-24 min-h-screen">
      <ServiceDetailsContent
        :service-id="route.params.id"
        back-to="/services"
        back-label="Back to Services"
        barber-base-path="/barbers"
        :use-book-button="true"
        :book-label="bookLabel"
        fallback-home-to="/services"
        fallback-home-label="All Services"
        @book="handleBookService"
      />
    </main>
  </PublicLayout>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import PublicLayout from '@/core/layouts/PublicLayout.vue';
import ServiceDetailsContent from '@/features/services/components/ServiceDetailsContent.vue';
import { usePublicBookingGate } from '@/core/composables/usePublicBookingGate';

const route = useRoute();
const { isVerifiedCustomer, isUnverifiedCustomer, navigateToBooking } = usePublicBookingGate();

const bookLabel = computed(() => {
  if (isUnverifiedCustomer.value) return 'Verify Email to Book';
  if (isVerifiedCustomer.value) return 'Book Appointment Now';
  return 'Book Appointment';
});

function handleBookService(service) {
  if (!service?.id) return;
  navigateToBooking(`/customer/dashboard/book/${service.id}`);
}
</script>
