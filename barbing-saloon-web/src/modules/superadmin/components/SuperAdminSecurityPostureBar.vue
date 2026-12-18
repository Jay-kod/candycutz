<template>
  <div class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
      <div class="flex items-center gap-2">
        <ShieldCheckIcon class="h-4 w-4 text-rose-500" />
        <h2 class="text-xs uppercase tracking-wider font-bold text-[var(--color-text-muted)]">
          Security Posture &amp; Control Plane
        </h2>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <RouterLink
          v-for="link in controlLinks"
          :key="link.to"
          :to="link.to"
          class="inline-flex items-center gap-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-primary)]/40 px-2.5 py-1 text-[11px] font-semibold text-[var(--color-text-secondary)] hover:border-rose-500/40 hover:text-rose-500 transition-colors"
        >
          {{ link.label }}
        </RouterLink>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <!-- Audit Hash Chain -->
      <RouterLink
        to="/superadmin/audit-logs"
        class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)]/30 p-3.5 hover:border-rose-500/40 transition-colors"
      >
        <p class="text-[11px] font-medium text-[var(--color-text-muted)]">Audit Hash Chain</p>
        <div class="mt-1 flex items-center gap-2">
          <span
            class="h-2 w-2 rounded-full"
            :class="auditChainValid ? 'bg-emerald-500' : 'bg-rose-500'"
          ></span>
          <p class="text-sm font-bold text-[var(--color-text-primary)]">
            {{ auditChainValid ? 'Verified' : 'Integrity Alert' }}
          </p>
        </div>
        <p class="mt-1 text-[10px] font-mono text-[var(--color-text-muted)]">
          {{ auditChainEntries }} linked record{{ auditChainEntries === 1 ? '' : 's' }}
        </p>
      </RouterLink>

      <!-- Active Admin Sessions -->
      <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)]/30 p-3.5">
        <p class="text-[11px] font-medium text-[var(--color-text-muted)]">Active Admin Sessions</p>
        <p class="mt-1 text-sm font-bold tabular-nums text-[var(--color-text-primary)]">
          {{ activeSessions }} session{{ activeSessions === 1 ? '' : 's' }}
        </p>
        <p class="mt-1 text-[10px] font-mono text-[var(--color-text-muted)]">
          Token TTL: {{ tokenHours }}h
        </p>
      </div>

      <!-- Admin Login 2FA -->
      <RouterLink
        to="/superadmin/settings"
        class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)]/30 p-3.5 hover:border-rose-500/40 transition-colors"
      >
        <p class="text-[11px] font-medium text-[var(--color-text-muted)]">Admin Login 2FA</p>
        <div class="mt-1 flex items-center gap-2">
          <span
            class="h-2 w-2 rounded-full"
            :class="login2faEnabled ? 'bg-emerald-500' : 'bg-amber-500'"
          ></span>
          <p class="text-sm font-bold text-[var(--color-text-primary)]">
            {{ login2faEnabled ? 'Enforced' : 'Optional' }}
          </p>
        </div>
        <p class="mt-1 text-[10px] font-mono text-[var(--color-text-muted)]">
          1-to-1 portal lock active
        </p>
      </RouterLink>

      <!-- Step-Up Auth -->
      <div class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-primary)]/30 p-3.5">
        <p class="text-[11px] font-medium text-[var(--color-text-muted)]">Step-Up Verification</p>
        <div class="mt-1 flex items-center gap-2">
          <span
            class="h-2 w-2 rounded-full"
            :class="stepUpEnforced ? 'bg-emerald-500' : 'bg-amber-500'"
          ></span>
          <p class="text-sm font-bold text-[var(--color-text-primary)]">
            {{ stepUpEnforced ? 'Enforced' : 'Standard' }}
          </p>
        </div>
        <p class="mt-1 text-[10px] font-mono text-[var(--color-text-muted)]">
          {{ stepUpActive ? 'Token currently active' : 'Prompts on sensitive ops' }}
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { ShieldCheckIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  securityStatus: {
    type: Object,
    required: true,
  },
});

const auditChainValid = computed(() => {
  const chain = props.securityStatus?.audit_chain;
  if (typeof chain === 'boolean') return chain;
  return chain?.valid !== false;
});

const auditChainEntries = computed(() => {
  const chain = props.securityStatus?.audit_chain;
  return Number(chain?.checked ?? chain?.total ?? 0);
});

const activeSessions = computed(() => Number(props.securityStatus?.active_sessions ?? 0));
const tokenHours = computed(() => Number(props.securityStatus?.admin_token_hours ?? 4));
const login2faEnabled = computed(() => Boolean(props.securityStatus?.admin_login_2fa_enabled));
const stepUpEnforced = computed(() => Boolean(props.securityStatus?.step_up_enforced));
const stepUpActive = computed(() => Boolean(props.securityStatus?.step_up_active));

const controlLinks = [
  { label: 'Demo Login', to: '/superadmin/demo-login' },
  { label: 'Feature Flags', to: '/superadmin/feature-flags' },
  { label: 'Google Auth', to: '/superadmin/google-auth' },
  { label: 'Brevo Email', to: '/superadmin/brevo' },
  { label: 'Website CMS', to: '/superadmin/websites' },
];
</script>
