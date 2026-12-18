<template>
  <AuthPortalShell
    title="Barber Portal"
    subtitle="Sign in to view your chair schedule, clients, and daily bookings."
    portal-badge="Barber"
    hero-heading-top="Precision in every cut."
    hero-heading-bottom="Craft in every detail."
    :hero-description="`Access your ${brandName} chair schedule, upcoming appointments, and daily performance.`"
  >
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
      <SocialAuthButtons label="Or continue with" button-text="Sign in with Google" portal="barber" />
    </div>
  </AuthPortalShell>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useBrandIdentity } from '@/shared/composables/useBrandIdentity';
import { useRouter } from 'vue-router';
import { object, string } from 'yup';
import { useAuth } from '../composables/useAuth';
import { useToast } from '@/core/composables/useToast';
import { applyAuthFieldErrors } from '../utils/authErrorMapper';
import {
  isPortalForbiddenError,
  handlePortalForbiddenRedirect,
  normalizeUserRole,
} from '../utils/portalAccess';
import AuthPortalShell from '../components/AuthPortalShell.vue';
import AuthLoginForm from '../components/AuthLoginForm.vue';
import SocialAuthButtons from '../components/SocialAuthButtons.vue';

const { brandName } = useBrandIdentity();

const router = useRouter();
const toast = useToast();
const { auth, login, redirectAfterLogin } = useAuth();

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

async function submitForm() {
  loading.value = true;
  generalError.value = '';
  errors.email = '';
  errors.password = '';

  try {
    await schema.validate({ email: email.value, password: password.value }, { abortEarly: false });
    await login({ email: email.value.trim(), password: password.value, portal: 'barber' });
    if (auth?.user && normalizeUserRole(auth.user) !== 'barber') {
      await auth.logout?.();
      generalError.value = await handlePortalForbiddenRedirect(router, toast);
      return;
    }
    await router.push(redirectAfterLogin('/barber/dashboard'));
  } catch (error) {
    if (error.inner) {
      error.inner.forEach((item) => {
        errors[item.path] = item.message;
      });
      loading.value = false;
      return;
    }

    if (isPortalForbiddenError(error)) {
      generalError.value = await handlePortalForbiddenRedirect(router, toast, error);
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
