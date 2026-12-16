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
            Control demo credential autofill separately for Admin and Super Admin sign-in. Customer and Barber login pages do not show demo login.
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
            <h2 class="text-base sm:text-lg font-bold text-theme-text">Admin &amp; Super Admin Controls</h2>
            <p class="mt-0.5 text-xs text-theme-muted">
              Choose which administrator sign-in pages show the Demo Login button.
            </p>
          </div>
        </div>

        <div class="flex items-center justify-between gap-4 rounded-xl border border-theme-border bg-theme-bg px-4 py-4">
          <div class="min-w-0">
            <p class="text-sm font-bold text-theme-text">Admin Demo Login</p>
            <p class="mt-1 text-xs text-theme-muted leading-relaxed">
              {{ adminDemoLoginEnabled
                ? 'Show the Demo Login button on the Admin sign-in page.'
                : 'Hide the Demo Login button on the Admin sign-in page.' }}
            </p>
          </div>

          <button
            type="button"
            role="switch"
            aria-label="Admin Demo Login"
            data-testid="admin-demo-login-toggle"
            :aria-checked="adminDemoLoginEnabled"
            :disabled="loading || saving"
            class="relative h-7 w-12 shrink-0 rounded-full border transition-colors cursor-pointer disabled:opacity-60"
            :class="adminDemoLoginEnabled ? 'border-green-500/40 bg-green-500' : 'border-theme-border bg-theme-surface'"
            @click="toggleDemoLogin('admin')"
          >
            <span
              class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-transform"
              :class="adminDemoLoginEnabled ? 'left-6' : 'left-1'"
            ></span>
          </button>
        </div>

        <div class="flex items-center justify-between gap-4 rounded-xl border border-theme-border bg-theme-bg px-4 py-4">
          <div class="min-w-0">
            <p class="text-sm font-bold text-theme-text">Super Admin Demo Login</p>
            <p class="mt-1 text-xs text-theme-muted leading-relaxed">
              {{ superAdminDemoLoginEnabled
                ? 'Show the Demo Login button on the Super Admin sign-in page.'
                : 'Hide the Demo Login button on the Super Admin sign-in page.' }}
            </p>
          </div>

          <button
            type="button"
            role="switch"
            aria-label="Super Admin Demo Login"
            data-testid="super-admin-demo-login-toggle"
            :aria-checked="superAdminDemoLoginEnabled"
            :disabled="loading || saving"
            class="relative h-7 w-12 shrink-0 rounded-full border transition-colors cursor-pointer disabled:opacity-60"
            :class="superAdminDemoLoginEnabled ? 'border-green-500/40 bg-green-500' : 'border-theme-border bg-theme-surface'"
            @click="toggleDemoLogin('super_admin')"
          >
            <span
              class="absolute top-1 h-5 w-5 rounded-full bg-white shadow transition-transform"
              :class="superAdminDemoLoginEnabled ? 'left-6' : 'left-1'"
            ></span>
          </button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
          <p class="text-xs text-theme-muted">
            Changes save automatically. Customer and Barber portals do not expose demo login.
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

const adminDemoLoginEnabled = ref(true);
const superAdminDemoLoginEnabled = ref(true);
const loading = ref(true);
const saving = ref(false);

async function loadSetting() {
  loading.value = true;
  try {
    const res = await client.get('/admin/settings');
    const settings = res?.data?.data || res?.data || {};
    const legacyDefault = parseDemoLoginSetting(settings.demo_login_enabled);
    adminDemoLoginEnabled.value = parseDemoLoginSetting(settings.demo_login_admin_enabled, legacyDefault);
    superAdminDemoLoginEnabled.value = parseDemoLoginSetting(settings.demo_login_super_admin_enabled, legacyDefault);
  } catch {
    toast.error('Failed to load demo login setting');
  } finally {
    loading.value = false;
  }
}

async function toggleDemoLogin(role) {
  if (loading.value || saving.value) return;

  const previousAdminValue = adminDemoLoginEnabled.value;
  const previousSuperAdminValue = superAdminDemoLoginEnabled.value;

  if (role === 'admin') {
    adminDemoLoginEnabled.value = !previousAdminValue;
  } else {
    superAdminDemoLoginEnabled.value = !previousSuperAdminValue;
  }

  saving.value = true;
  try {
    await client.post('/admin/settings', {
      settings: {
        demo_login_admin_enabled: adminDemoLoginEnabled.value ? 'true' : 'false',
        demo_login_super_admin_enabled: superAdminDemoLoginEnabled.value ? 'true' : 'false',
      },
    });
    publicContentStore.invalidateSettings?.();
    toast.success(`${role === 'admin' ? 'Admin' : 'Super Admin'} Demo Login setting saved`);
  } catch {
    adminDemoLoginEnabled.value = previousAdminValue;
    superAdminDemoLoginEnabled.value = previousSuperAdminValue;
    toast.error(`Failed to save ${role === 'admin' ? 'admin' : 'super admin'} Demo Login setting`);
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  loadSetting();
});
</script>
