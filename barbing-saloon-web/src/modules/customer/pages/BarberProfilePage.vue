<template>
  <CustomerLayout>
    <section class="w-full min-w-0 pb-4 sm:pb-8 animate-fade-in">
      <BarberProfileContent
        :barber-id="route.params.id"
        back-to="/customer/dashboard/barbers"
        back-label="Back to All Barbers"
      />
    </section>
  </CustomerLayout>
</template>

<script setup>
import { onMounted } from 'vue';
import { useRoute } from 'vue-router';
import CustomerLayout from '@/portals/customer/layouts/CustomerLayout.vue';
import BarberProfileContent from '@/features/barbers/components/BarberProfileContent.vue';

const route = useRoute();

onMounted(() => {
  window.scrollTo(0, 0);
});
</script>
