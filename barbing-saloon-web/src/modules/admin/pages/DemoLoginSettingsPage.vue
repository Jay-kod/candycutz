<template>
  <AdminLayout>
    <div class="mx-auto max-w-4xl space-y-6 px-4 py-6 sm:px-6 lg:px-8 pb-12">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.24em] text-admin-dark dark:text-admin-light">
            Authentication
          </p>
          <h1 class="mt-1 text-2xl font-bold text-theme-text sm:text-3xl">
            Demo Login Visibility
          </h1>
          <p class="mt-1.5 max-w-2xl text-sm text-theme-muted">
            Control demo credential autofill separately for Customer and Barber sign-in. Admin and Super Admin do not have demo autofill.
          </p>
        </div>

        <button
          type="button"
          :disabled="loading"
          class="inline-flex items-center justify-center rounded-xl border border-theme-border bg-theme-surface px-4 py-2.5 text-xs font-bold text-theme-text hover:border-admin/40 transition-colors disabled:opacity-60 cursor-pointer shrink-0"
          @click="loadSetting"
        >
          {{ loading ? 'Refreshing...' : 'Refresh' }}
        </button>
      </div>

      <section class="rounded-2xl border border-theme-border bg-theme-surface p-5 sm:p-6 space-y-5">
        <div class="flex items-center justify-between gap-4 border-b border-theme-border pb-4">
          <div>
            <h2 class="text-base sm:text-lg font-bold text-theme-text">Customer &amp; Barber Controls</h2>
            <p class="mt-0.5 text-xs text-theme-muted">
              Choose which sign-in pages show demo credentials.
            </p>
          </div>
        </div>

        <div class="flex items-center justify-between gap-4 rounded-xl border border-theme-border bg-theme-bg px-4 py-4">
          <div class="min-w-0">
            <p class="text-sm font-bold text-theme-text">Customer Demo Login</p>
            <p class="mt-1 text-xs text-theme-muted leading-relaxed">
              {{ customerDemoLoginEnabled
                ? 'Show the Demo Login button on the Customer sign-in page.'
                : 'Hide the Demo Login button on the Customer sign-in page.' }}
            </p>
          </div>

          <button
            type="button"
            role="switch"
            aria-label="Customer Demo Login"
            data-testid="customer-demo-login-toggle"
            :aria-checked="customerDemoLoginEnabled"
            :disabled="loading || saving"
            class="relative h-7 w-12 shrink-0 rounded-full border transition-colors cursor-pointer disabled:opacity-60"
            :class="customerDemoLoginEnabled ? 'border-green-500/40 bg-green-500' : 'border-theme-border bg-theme-surface'"
            @click="toggleDemoLogin('customer')"
          >
            <span
              class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-transform"
              :class="customerDemoLoginEnabled ? 'left-6' : 'left-1'"
            ></span>
          </button>
        </div>

        <div class="flex items-center justify-between gap-4 rounded-xl border border-theme-border bg-theme-bg px-4 py-4">
          <div class="min-w-0">
            <p class="text-sm font-bold text-theme-text">Barber Demo Login</p>
            <p class="mt-1 text-xs text-theme-muted leading-relaxed">
              {{ barberDemoLoginEnabled
                ? 'Show the Demo Login button on the Barber sign-in page.'
                : 'Hide the Demo Login button on the Barber sign-in page.' }}
            </p>
          </div>

          <button
            type="button"
            role="switch"
            aria-label="Barber Demo Login"
            data-testid="barber-demo-login-toggle"
            :aria-checked="barberDemoLoginEnabled"
            :disabled="loading || saving"
            class="relative h-7 w-12 shrink-0 rounded-full border transition-colors cursor-pointer disabled:opacity-60"
            :class="barberDemoLoginEnabled ? 'border-green-500/40 bg-green-500' : 'border-theme-border bg-theme-surface'"
            @click="toggleDemoLogin('barber')"
          >
            <span
              class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-transform"
              :class="barberDemoLoginEnabled ? 'left-6' : 'left-1'"
            ></span>
          </button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
          <p class="text-xs text-theme-muted">
            Changes save automatically. Admin and Super Admin demo login is always disabled.
          </p>
        </div>
      </section>
    </div>
  </AdminLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import AdminLayout from '@/portals/admin/layouts/AdminLayout.vue';
import client from '@/shared/api/client';
import { useToast } from '@/core/composables/useToast';
import { usePublicContentStore } from '@/core/stores/publicContent.store';
import { parseDemoLoginSetting } from '@/modules/auth/composables/useDemoLoginVisibility';

const toast = useToast();
const publicContentStore = usePublicContentStore();

const customerDemoLoginEnabled = ref(true);
const barberDemoLoginEnabled = ref(true);
const loading = ref(true);
const saving = ref(false);

async function loadSetting() {
  loading.value = true;
  try {
    const res = await client.get('/admin/settings');
    const settings = res?.data?.data || res?.data || {};
    const legacyDefault = parseDemoLoginSetting(settings.demo_login_enabled);
    customerDemoLoginEnabled.value = parseDemoLoginSetting(settings.demo_login_customer_enabled, legacyDefault);
    barberDemoLoginEnabled.value = parseDemoLoginSetting(settings.demo_login_barber_enabled, legacyDefault);
  } catch {
    toast.error('Failed to load demo login setting');
  } finally {
    loading.value = false;
  }
}

async function toggleDemoLogin(role) {
  if (loading.value || saving.value) return;

  const previousCustomerValue = customerDemoLoginEnabled.value;
  const previousBarberValue = barberDemoLoginEnabled.value;

  if (role === 'customer') {
    customerDemoLoginEnabled.value = !previousCustomerValue;
  } else {
    barberDemoLoginEnabled.value = !previousBarberValue;
  }

  saving.value = true;
  try {
    await client.post('/admin/settings', {
      settings: {
        demo_login_customer_enabled: customerDemoLoginEnabled.value ? 'true' : 'false',
        demo_login_barber_enabled: barberDemoLoginEnabled.value ? 'true' : 'false',
      },
    });
    publicContentStore.invalidateSettings?.();
    toast.success(`${role === 'customer' ? 'Customer' : 'Barber'} Demo Login setting saved`);
  } catch {
    customerDemoLoginEnabled.value = previousCustomerValue;
    barberDemoLoginEnabled.value = previousBarberValue;
    toast.error(`Failed to save ${role} Demo Login setting`);
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadSetting();
});
</script>
