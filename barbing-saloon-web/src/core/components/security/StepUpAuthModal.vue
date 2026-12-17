<template>
  <Teleport to="body">
    <div
      v-if="stepUpState.isOpen"
      class="fixed inset-0 z-[120] flex items-center justify-center bg-black/70 p-4 backdrop-blur-sm"
      role="dialog"
      aria-modal="true"
      aria-labelledby="step-up-modal-title"
    >
      <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-zinc-800 dark:bg-zinc-950">
        <div class="flex items-start justify-between gap-3">
          <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">
              Admin 2FA Security Check
            </span>
            <h2 id="step-up-modal-title" class="mt-2 text-lg font-bold text-zinc-900 dark:text-white">
              Verify Sensitive Action
            </h2>
            <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">
              {{ stepUpState.message }}
            </p>
          </div>
          <button
            type="button"
            class="rounded-lg p-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-900 dark:hover:text-zinc-200"
            aria-label="Close security verification"
            @click="onCancel"
          >
            ✕
          </button>
        </div>

        <div v-if="errorMsg" class="mt-4 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2.5 text-xs font-medium text-rose-600 dark:text-rose-400">
          {{ errorMsg }}
        </div>

        <div class="mt-4 space-y-4">
          <div class="flex items-center justify-between gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-900/70">
            <div class="text-xs">
              <p class="font-semibold text-zinc-900 dark:text-white">Email 2FA Code</p>
              <p class="text-[11px] text-zinc-500 dark:text-zinc-400">
                {{ otpSent ? `Sent to ${maskedEmail || 'your admin email'}` : 'Request a 6-digit one-time code' }}
              </p>
            </div>
            <button
              type="button"
              :disabled="sendingOtp || verifying"
              class="shrink-0 rounded-lg bg-zinc-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-zinc-800 disabled:opacity-50 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200"
              @click="sendOtp"
            >
              {{ sendingOtp ? 'Sending...' : otpSent ? 'Resend Code' : 'Send 2FA Code' }}
            </button>
          </div>

          <form class="space-y-3" @submit.prevent="submitVerify">
            <div class="flex gap-2">
              <button
                type="button"
                class="flex-1 rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                :class="mode === 'otp'
                  ? 'border-amber-500 bg-amber-500/15 text-amber-700 dark:text-amber-300'
                  : 'border-zinc-200 text-zinc-600 dark:border-zinc-800 dark:text-zinc-400'"
                @click="mode = 'otp'"
              >
                6-Digit 2FA Code
              </button>
              <button
                v-if="passwordFallbackAllowed"
                type="button"
                class="flex-1 rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                :class="mode === 'password'
                  ? 'border-amber-500 bg-amber-500/15 text-amber-700 dark:text-amber-300'
                  : 'border-zinc-200 text-zinc-600 dark:border-zinc-800 dark:text-zinc-400'"
                @click="mode = 'password'"
              >
                Confirm Password
              </button>
            </div>

            <div v-if="mode === 'otp'">
              <label for="step-up-otp-input" class="mb-1 block text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                Verification Code
              </label>
              <input
                id="step-up-otp-input"
                v-model="code"
                type="text"
                inputmode="numeric"
                maxlength="6"
                placeholder="6-digit code"
                class="w-full rounded-xl border border-zinc-300 bg-white px-4 py-2.5 text-center font-mono text-base tracking-[0.35em] text-zinc-900 focus:border-amber-500 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
              />
            </div>

            <div v-else>
              <label for="step-up-password-input" class="mb-1 block text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                Current Admin Password
              </label>
              <input
                id="step-up-password-input"
                v-model="password"
                type="password"
                autocomplete="current-password"
                placeholder="Enter your password"
                class="w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-amber-500 focus:outline-none dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
              />
            </div>

            <div class="flex justify-end gap-2 pt-2">
              <button
                type="button"
                class="rounded-xl border border-zinc-300 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-900"
                @click="onCancel"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="verifying || (mode === 'otp' ? code.trim().length < 4 : !password)"
                class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-bold text-black hover:bg-amber-400 disabled:opacity-50"
              >
                {{ verifying ? 'Verifying...' : 'Verify & Continue' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue';
import { authApi } from '@/shared/api/old_authApi';
import {
  stepUpState,
  completeStepUpVerification,
  cancelStepUpVerification,
} from '@/core/security/stepUpStore';

const mode = ref('otp');
const code = ref('');
const password = ref('');
const maskedEmail = ref('');
const otpSent = ref(false);
const sendingOtp = ref(false);
const verifying = ref(false);
const passwordFallbackAllowed = ref(true);
const errorMsg = ref('');

watch(
  () => stepUpState.isOpen,
  (open) => {
    if (open) {
      errorMsg.value = '';
      code.value = '';
      password.value = '';
      if (!otpSent.value) {
        sendOtp();
      }
    }
  }
);

async function sendOtp() {
  sendingOtp.value = true;
  errorMsg.value = '';
  try {
    const res = await authApi.requestStepUpOtp();
    const data = res.data?.data ?? {};
    maskedEmail.value = data.masked_email || '';
    passwordFallbackAllowed.value = Boolean(data.password_fallback_allowed ?? true);
    otpSent.value = Boolean(data.mail_configured);
    if (!data.mail_configured && passwordFallbackAllowed.value) {
      mode.value = 'password';
    }
  } catch (err) {
    errorMsg.value = err?.message || 'Could not send 2FA verification code.';
  } finally {
    sendingOtp.value = false;
  }
}

async function submitVerify() {
  verifying.value = true;
  errorMsg.value = '';
  try {
    const payload = mode.value === 'otp' ? { code: code.value.trim() } : { password: password.value };
    const res = await authApi.verifyStepUp(payload);
    const data = res.data?.data ?? {};
    if (!data.step_up_token) {
      throw new Error('Verification did not return a step-up token.');
    }
    completeStepUpVerification(data.step_up_token, data.expires_in || 600);
  } catch (err) {
    errorMsg.value = err?.message || 'Verification failed. Please try again.';
  } finally {
    verifying.value = false;
  }
}

function onCancel() {
  cancelStepUpVerification();
}
</script>
