<template>
  <AuthPortalShell
    title="Customer Portal"
    subtitle="Sign in to book appointments, track visits, and manage your profile."
    portal-badge="Customer"
    hero-heading-top="Your style,"
    hero-heading-bottom="our expertise."
    :hero-description="`Sign in to book appointments, save favourite styles, and enjoy effortless grooming at ${brandName}.`"
  >
    <AuthLoginForm
      v-model:email="email"
      v-model:password="password"
      v-model:remember-me="rememberMe"
      :loading="loading"
      :general-error="generalError"
      :errors="errors"
      :notice="staffBookingNotice"
      @clear-error="clearFieldError"
      @submit="submitForm"
    />

    <!-- Social Auth -->
    <div class="w-full">
      <SocialAuthButtons label="Or continue with" button-text="Sign in with Google" portal="customer" />
    </div>

    <!-- Register Link -->
    <div class="mt-2.5 sm:mt-4 pt-2.5 sm:pt-3 border-t border-theme-border/60 text-center text-xs sm:text-sm text-theme-muted">
      New to {{ brandName }}?
      <RouterLink :to="registerLink" class="font-bold text-gold hover:text-gold-dark transition-colors ml-1">
        Create an account
      </RouterLink>
    </div>
  </AuthPortalShell>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useBrandIdentity } from '@/shared/composables/useBrandIdentity';
import { useRoute, useRouter } from 'vue-router';
import { object, string } from 'yup';
import { useAuth } from '../composables/useAuth';
import { useToast } from '@/core/composables/useToast';
import { sanitizeInternalRedirect } from '../store/auth.store';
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

const route = useRoute?.() || {};
const router = useRouter();
const toast = useToast();
const { auth, login, redirectAfterLogin, setIntendedRoute } = useAuth();

const redirectTarget = computed(() => sanitizeInternalRedirect(route?.query?.redirect) || auth?.intendedRoute || null);
const registerLink = computed(() =>
  redirectTarget.value
    ? { path: '/customer/register', query: { redirect: redirectTarget.value } }
    : '/customer/register'
);
const staffBookingNotice = computed(() => {
  if (auth?.isAuthenticated && !auth?.isCustomer && redirectTarget.value) {
    return 'You are currently signed in with a staff account. Sign in with a customer account to continue booking.';
  }
  return '';
});

onMounted(() => {
  const explicit = sanitizeInternalRedirect(route?.query?.redirect);
  if (explicit) {
    setIntendedRoute?.(explicit);
  }
});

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
    await login({ email: email.value.trim(), password: password.value, portal: 'customer' });
    if (auth?.user && normalizeUserRole(auth.user) !== 'customer') {
      await auth.logout?.();
      generalError.value = await handlePortalForbiddenRedirect(router, toast);
      return;
    }
    const destination = redirectAfterLogin('/customer/dashboard', redirectTarget.value) || '/customer/dashboard';
    const isBookingFlow = destination.startsWith('/customer/dashboard/book') || destination.includes('barber_id=');
    if (auth?.isCustomer && isBookingFlow && !auth?.isEmailVerified) {
      setIntendedRoute?.(destination);
      await router.push({
        path: '/customer/dashboard/verify-email',
        query: { redirect: destination, reason: 'verification_required' },
      });
    } else {
      await router.push(destination);
    }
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
