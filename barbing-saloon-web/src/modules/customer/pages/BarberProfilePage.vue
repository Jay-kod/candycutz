<template>
  <CustomerLayout>
    <main class="min-h-screen pb-32 animate-fade-in">
      <BarberProfileContent
        :barber-id="route.params.id"
        back-to="/customer/dashboard/barbers"
        back-label="Back to All Barbers"
      />
    </main>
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
