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
    <template v-if="!challengeToken">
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
    </template>

    <form v-else class="space-y-4" @submit.prevent="submit2fa">
      <div class="rounded-xl border border-admin/30 bg-admin/10 p-3.5 text-xs text-theme-text">
        <p class="font-semibold text-admin-dark dark:text-admin-light">Two-Factor Verification Required</p>
        <p class="mt-1 text-theme-muted">
          Enter the 6-digit security code sent to <strong class="text-theme-text">{{ challengeEmail }}</strong>.
        </p>
      </div>

      <div v-if="generalError" class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs font-medium text-rose-600 dark:text-rose-400">
        {{ generalError }}
      </div>

      <div>
        <label for="admin-2fa-code" class="mb-1.5 block text-xs font-semibold text-theme-text">
          6-Digit Security Code
        </label>
        <input
          id="admin-2fa-code"
          v-model="otpCode"
          type="text"
          inputmode="numeric"
          maxlength="6"
          autocomplete="one-time-code"
          placeholder="000000"
          class="w-full rounded-xl border border-theme-border bg-theme-surface px-4 py-3 text-center font-mono text-lg tracking-[0.4em] text-theme-text focus:border-admin focus:outline-none focus:ring-2 focus:ring-admin/20"
        />
      </div>

      <button
        type="submit"
        :disabled="loading || otpCode.trim().length !== 6"
        class="w-full h-11 rounded-xl bg-admin text-obsidian text-sm font-bold shadow-lg shadow-admin/20 hover:bg-admin-light transition-all disabled:opacity-50"
      >
        {{ loading ? 'Verifying...' : 'Verify & Sign In' }}
      </button>

      <button
        type="button"
        class="w-full text-center text-xs font-semibold text-theme-muted hover:text-theme-text"
        @click="cancel2fa"
      >
        ← Back to password sign in
      </button>
    </form>
  </AuthPortalShell>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { useBrandIdentity } from '@/shared/composables/useBrandIdentity';
import { useRoute, useRouter } from 'vue-router';
import { object, string } from 'yup';
import { useAuth } from '../composables/useAuth';
import { useDemoLoginVisibility } from '../composables/useDemoLoginVisibility';
import { useToast } from '@/core/composables/useToast';
import { applyAuthFieldErrors } from '../utils/authErrorMapper';
import {
  isPortalForbiddenError,
  handlePortalForbiddenRedirect,
  normalizeUserRole,
} from '../utils/portalAccess';
import { DEMO_ACCOUNTS } from '../constants/demoAccounts';
import AuthPortalShell from '../components/AuthPortalShell.vue';
import DemoAccountSwitcher from '../components/DemoAccountSwitcher.vue';
import AuthLoginForm from '../components/AuthLoginForm.vue';

const { brandName } = useBrandIdentity();

const route = useRoute();
const router = useRouter();
const toast = useToast();
const { auth, login, redirectAfterLogin, user, logout } = useAuth();

const isSuperAdminPortal = computed(() => route?.path?.includes('superadmin') || false);
const expectedPortal = computed(() => (isSuperAdminPortal.value ? 'super_admin' : 'admin'));
const { demoLoginEnabled } = useDemoLoginVisibility(
  computed(() => (isSuperAdminPortal.value ? 'super_admin' : 'admin'))
);

const DEMO_MASK = '••••••••••••';
const email = ref('');
const password = ref('');
const rememberMe = ref(false);
const loading = ref(false);
const generalError = ref('');
const demoRoleSelected = ref('');
const challengeToken = ref('');
const challengeEmail = ref('');
const otpCode = ref('');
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
  demoRoleSelected.value = '';
}

const fillDemoAccount = () => {
  const account = isSuperAdminPortal.value ? DEMO_ACCOUNTS.superadmin : DEMO_ACCOUNTS.admin;
  email.value = account.email;
  password.value = DEMO_MASK;
  demoRoleSelected.value = account.role;
  generalError.value = '';
  errors.email = '';
  errors.password = '';
};

function cancel2fa() {
  challengeToken.value = '';
  challengeEmail.value = '';
  otpCode.value = '';
  generalError.value = '';
}

async function finishPortalRedirect() {
  const role = normalizeUserRole(user.value);
  if (role !== expectedPortal.value) {
    await logout();
    generalError.value = await handlePortalForbiddenRedirect(router, toast);
    return;
  }

  await router.push(redirectAfterLogin());
}

async function submitForm() {
  loading.value = true;
  generalError.value = '';
  errors.email = '';
  errors.password = '';

  try {
    const account = isSuperAdminPortal.value ? DEMO_ACCOUNTS.superadmin : DEMO_ACCOUNTS.admin;
    const isDemoSubmit =
      demoRoleSelected.value &&
      email.value.trim().toLowerCase() === account.email.toLowerCase() &&
      password.value === DEMO_MASK;

    if (isDemoSubmit) {
      await auth.demoLogin(demoRoleSelected.value, expectedPortal.value);
      await finishPortalRedirect();
      return;
    }

    await schema.validate({ email: email.value, password: password.value }, { abortEarly: false });
    const payload = await login({
      email: email.value.trim(),
      password: password.value,
      portal: expectedPortal.value,
    });

    if (payload?.requires_2fa && payload?.challenge_token) {
      challengeToken.value = payload.challenge_token;
      challengeEmail.value = payload.masked_email || email.value.trim();
      return;
    }

    await finishPortalRedirect();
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

async function submit2fa() {
  loading.value = true;
  generalError.value = '';
  try {
    await auth.verifyLogin2fa({
      challenge_token: challengeToken.value,
      code: otpCode.value.trim(),
      portal: expectedPortal.value,
    });
    await finishPortalRedirect();
  } catch (error) {
    if (isPortalForbiddenError(error)) {
      cancel2fa();
      generalError.value = await handlePortalForbiddenRedirect(router, toast, error);
      return;
    }
    generalError.value = error?.message || 'Invalid 6-digit verification code.';
  } finally {
    loading.value = false;
  }
}
</script>
