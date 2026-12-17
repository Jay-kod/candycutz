import { reactive } from 'vue';

// In-memory only: step-up verification tokens are never persisted to Web Storage
export const stepUpState = reactive({
  isOpen: false,
  message: '',
  token: null,
  expiresAt: 0,
});

let pendingPromise = null;
let resolvePending = null;
let rejectPending = null;

export function getActiveStepUpToken() {
  if (!stepUpState.token || Date.now() >= stepUpState.expiresAt) {
    stepUpState.token = null;
    stepUpState.expiresAt = 0;
    return null;
  }
  return stepUpState.token;
}

export function clearStepUpToken() {
  stepUpState.token = null;
  stepUpState.expiresAt = 0;
}

export function requestStepUpVerification(message = 'Verify your identity with a 2FA code before running this sensitive admin action.') {
  if (pendingPromise) {
    return pendingPromise;
  }

  stepUpState.message = message;
  stepUpState.isOpen = true;

  pendingPromise = new Promise((resolve, reject) => {
    resolvePending = resolve;
    rejectPending = reject;
  });

  return pendingPromise;
}

export function completeStepUpVerification(token, expiresInSeconds = 600) {
  const ttlMs = Math.max(60, Number(expiresInSeconds) || 600) * 1000;
  stepUpState.token = token;
  stepUpState.expiresAt = Date.now() + ttlMs;
  stepUpState.isOpen = false;

  if (resolvePending) {
    resolvePending(token);
  }
  pendingPromise = null;
  resolvePending = null;
  rejectPending = null;
}

export function cancelStepUpVerification() {
  stepUpState.isOpen = false;
  if (rejectPending) {
    rejectPending(new Error('Security verification cancelled.'));
  }
  pendingPromise = null;
  resolvePending = null;
  rejectPending = null;
}
