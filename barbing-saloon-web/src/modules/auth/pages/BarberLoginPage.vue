<template>
  <AuthPortalShell
    title="Barber Portal"
    subtitle="Sign in to view your chair schedule, clients, and daily bookings."
    portal-badge="Barber"
    hero-heading-top="Precision in every cut."
    hero-heading-bottom="Craft in every detail."
    :hero-description="`Access your ${brandName} chair schedule, upcoming appointments, and daily performance.`"
  >
    <DemoAccountSwitcher
      :visible="demoLoginEnabled"
      @fill="fillDemoAccount"
    />

    <AuthLoginForm
      v-model:email="email"
      v-model:password="password"
      v-model:remember-me="rememberMe"
      :loading="loading"
      :general-error="generalError"
      :errors="errors"
      @clear-error="clearFieldError"
      @submit="submitForm"
    />

    <!-- Social Auth -->
    <div class="w-full">
      <SocialAuthButtons label="Or continue with" button-text="Sign in with Google" />
    </div>
  </AuthPortalShell>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useBrandIdentity } from '@/shared/composables/useBrandIdentity';
import { useRouter } from 'vue-router';
import { object, string } from 'yup';
import { useAuth } from '../composables/useAuth';
import { useDemoLoginVisibility } from '../composables/useDemoLoginVisibility';
import { applyAuthFieldErrors } from '../utils/authErrorMapper';
import { DEMO_ACCOUNTS } from '../constants/demoAccounts';
import AuthPortalShell from '../components/AuthPortalShell.vue';
import DemoAccountSwitcher from '../components/DemoAccountSwitcher.vue';
import AuthLoginForm from '../components/AuthLoginForm.vue';
import SocialAuthButtons from '../components/SocialAuthButtons.vue';

const { brandName } = useBrandIdentity();
const { demoLoginEnabled } = useDemoLoginVisibility('barber');

const router = useRouter();
const { login, redirectAfterLogin } = useAuth();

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
  email.value = DEMO_ACCOUNTS.barber.email;
  password.value = DEMO_ACCOUNTS.barber.password;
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
    await router.push(redirectAfterLogin('/barber/dashboard'));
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
