<template>
  <DashboardLayout
    portalName="Super Admin"
    homeRoute="/superadmin/dashboard"
    profileRoute="/superadmin/settings"
    :navItems="superAdminNavItems"
    theme="superadmin"
  >
    <slot />
  </DashboardLayout>
</template>

<script setup>
import DashboardLayout from '../../../core/layouts/DashboardLayout.vue';
import { useAdminIdleGuard } from '../../../core/security/useAdminIdleGuard';
import { superAdminNavItems } from '../navItems';

useAdminIdleGuard('/superadmin/login');
</script>
