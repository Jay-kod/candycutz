<template>
  <CustomerLayout>
    <ServiceDetailsContent
      :service-id="route.params.id"
      back-label="Back to Services"
      barber-base-path="/customer/dashboard/barber"
      fallback-home-to="/customer/dashboard"
      fallback-home-label="Dashboard"
    />
  </CustomerLayout>
</template>

<script setup>
import { useRoute } from 'vue-router';
import CustomerLayout from '@/portals/customer/layouts/CustomerLayout.vue';
import ServiceDetailsContent from '@/features/services/components/ServiceDetailsContent.vue';

const route = useRoute();
</script>
