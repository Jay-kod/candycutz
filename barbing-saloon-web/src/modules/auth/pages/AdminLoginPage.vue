<template>
  <AuthPortalShell
    :title="isSuperAdminPortal ? 'Super Admin Portal' : 'Admin Portal'"
    :subtitle="isSuperAdminPortal
      ? 'Sign in to manage platform settings, governance, and audit logs.'
      : 'Sign in to manage barbers, appointments, and shop operations.'"
    :portal-badge="isSuperAdminPortal ? 'S. Admin' : 'Admin'"
    accent-variant="admin"
    hero-heading-top="Built for"
    hero-heading-bottom="smooth operations."
    :hero-description="`Oversee barbers, appointments, payments, and ${brandName} shop activity from one place.`"
  >
    <DemoAccountSwitcher
      :visible="demoLoginEnabled"
      accent-variant="admin"
      @fill="fillDemoAccount"
    />

    <AuthLoginForm
      v-model:email="email"
      v-model:password="password"
      v-model:remember-me="rememberMe"
      :loading="loading"
      :general-error="generalError"
      :errors="errors"
      accent-variant="admin"
      @clear-error="clearFieldError"
      @submit="submitForm"
    />
  </AuthPortalShell>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useBrandIdentity } from '@/shared/composables/useBrandIdentity';
import { useRoute, useRouter } from 'vue-router';
import { object, string } from 'yup';
import { useAuth } from '../composables/useAuth';
import { useDemoLoginVisibility } from '../composables/useDemoLoginVisibility';
import { applyAuthFieldErrors } from '../utils/authErrorMapper';
import { DEMO_ACCOUNTS } from '../constants/demoAccounts';
import AuthPortalShell from '../components/AuthPortalShell.vue';
import DemoAccountSwitcher from '../components/DemoAccountSwitcher.vue';
import AuthLoginForm from '../components/AuthLoginForm.vue';

const { brandName } = useBrandIdentity();

const route = useRoute();
const router = useRouter();
const { login, redirectAfterLogin, user, logout } = useAuth();

const isSuperAdminPortal = computed(() => route?.path?.includes('superadmin') || false);
const { demoLoginEnabled } = useDemoLoginVisibility(
  computed(() => (isSuperAdminPortal.value ? 'super_admin' : 'admin'))
);

const email = ref('');
const password = ref('');
const rememberMe = ref(false);
const loading = ref(false);
const generalError = ref('');
const errors = reactive({
  email: '',
  password: '',
});

const schema = object({
  email: string().trim().required('Email or username is required'),
  password: string().required('Password is required'),
});

function clearFieldError(field) {
  errors[field] = '';
  generalError.value = '';
}

const fillDemoAccount = () => {
  const account = isSuperAdminPortal.value ? DEMO_ACCOUNTS.superadmin : DEMO_ACCOUNTS.admin;
  email.value = account.email;
  password.value = account.password;
  generalError.value = '';
  errors.email = '';
  errors.password = '';
};

async function submitForm() {
  loading.value = true;
  generalError.value = '';
  errors.email = '';
  errors.password = '';

  try {
    await schema.validate({ email: email.value, password: password.value }, { abortEarly: false });
    await login({ email: email.value.trim(), password: password.value });

    const role = user.value?.role?.value ?? user.value?.role;
    if (role !== 'admin' && role !== 'super_admin') {
      await logout();
      generalError.value = 'Access denied. Only administrators can access this portal.';
      return;
    }

    await router.push(redirectAfterLogin());
  } catch (error) {
    if (error.inner) {
      error.inner.forEach((item) => {
        errors[item.path] = item.message;
      });
      loading.value = false;
      return;
    }

    generalError.value = applyAuthFieldErrors(error, errors, {
      fallback: 'Unable to sign in. Please check your email, username, or password.',
    });
  } finally {
    loading.value = false;
  }
}
</script>
