<template>
  <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 space-y-4">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
      <div class="space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="text-base font-bold text-zinc-900 dark:text-white">
            Paystack Refund Gateway
          </h2>
          <span
            class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
            :class="modeBadgeClass"
          >
            {{ modeLabel }}
          </span>
          <span
            v-if="status?.circuit_state"
            class="rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase"
            :class="status.circuit_state === 'closed'
              ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
              : 'border-rose-500/35 bg-rose-500/10 text-rose-700 dark:text-rose-400'"
          >
            Breaker: {{ status.circuit_state }}
          </span>
          <span v-if="status?.latency_ms" class="text-[11px] tabular-nums text-zinc-500 dark:text-zinc-400">
            {{ status.latency_ms }} ms
          </span>
        </div>
        <p class="text-xs text-zinc-500 dark:text-zinc-400">
          {{ status?.status_label || 'Checking Paystack balance and refund readiness…' }}
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          :disabled="syncingAll"
          class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60 cursor-pointer"
          @click="$emit('sync-all')"
        >
          <span>{{ syncingAll ? 'Syncing…' : 'Sync All Paystack Refunds' }}</span>
          <span
            v-if="(status?.processing_paystack_count || 0) > 0"
            class="rounded-full bg-white/20 px-1.5 py-0.5 text-[10px] font-mono"
          >
            {{ status.processing_paystack_count }}
          </span>
        </button>

        <button
          type="button"
          :disabled="loading"
          class="rounded-xl border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 disabled:opacity-60 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800 cursor-pointer"
          @click="$emit('refresh')"
        >
          {{ loading ? 'Checking…' : 'Refresh Balance' }}
        </button>

        <RouterLink
          :to="bankDetailsRoute"
          class="rounded-xl border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 hover:border-amber-500/50 hover:text-amber-600 dark:border-zinc-700 dark:text-zinc-200"
        >
          Configure Keys
        </RouterLink>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
      <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-950/60">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Paystack NGN Balance</p>
        <p class="mt-1 text-base font-bold tabular-nums text-zinc-900 dark:text-white">
          {{ balanceLabel }}
        </p>
      </div>
      <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-950/60">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Processing on Paystack</p>
        <p class="mt-1 text-base font-bold tabular-nums text-sky-600 dark:text-sky-400">
          {{ status?.processing_paystack_count ?? 0 }}
        </p>
      </div>
      <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-950/60">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Queued / Failed</p>
        <p class="mt-1 text-base font-bold tabular-nums text-amber-600 dark:text-amber-400">
          {{ (status?.queued_paystack_count ?? 0) + (status?.failed_paystack_count ?? 0) }}
        </p>
      </div>
      <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-800 dark:bg-zinc-950/60">
        <p class="text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Pending Paystack Exposure</p>
        <p class="mt-1 text-base font-bold tabular-nums text-zinc-900 dark:text-white">
          ₦{{ pendingExposureNaira.toLocaleString() }}
        </p>
      </div>
    </div>

    <div
      v-if="hasBalanceShortfall"
      class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-800 dark:text-amber-300"
    >
      <strong>Balance heads-up:</strong> Available Paystack NGN balance (₦{{ Number(status.balance_ngn).toLocaleString() }}) is lower than pending Paystack refunds (₦{{ pendingExposureNaira.toLocaleString() }}). Paystack may reject new refunds until balance settles or is topped up.
    </div>

    <div
      v-if="status?.webhook_url"
      class="flex flex-col gap-2 rounded-xl border border-zinc-200 bg-zinc-50 px-3.5 py-2.5 text-xs sm:flex-row sm:items-center sm:justify-between dark:border-zinc-800 dark:bg-zinc-950/60"
    >
      <div class="min-w-0">
        <span class="font-semibold text-zinc-700 dark:text-zinc-300">Paystack Refund Webhook URL: </span>
        <code class="break-all font-mono text-[11px] text-zinc-600 dark:text-zinc-400">{{ status.webhook_url }}</code>
      </div>
      <button
        type="button"
        class="shrink-0 rounded-lg border border-zinc-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 cursor-pointer"
        @click="copyWebhookUrl"
      >
        {{ copied ? 'Copied' : 'Copy URL' }}
      </button>
    </div>

    <div class="border-t border-zinc-200 pt-3 dark:border-zinc-800">
      <button
        type="button"
        class="text-xs font-semibold text-amber-600 hover:underline dark:text-amber-400 cursor-pointer"
        @click="showGuide = !showGuide"
      >
        {{ showGuide ? 'Hide' : 'Show' }} how Paystack refunds work (4-step flow)
      </button>
      <ol
        v-if="showGuide"
        class="mt-2.5 grid gap-2 text-xs text-zinc-600 sm:grid-cols-2 lg:grid-cols-4 dark:text-zinc-300"
      >
        <li class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-800">
          <strong class="block text-zinc-900 dark:text-white">1. Approve with 2FA</strong>
          Review the booking, barber note, and payout preview. Approval requires Admin 2FA Step-Up.
        </li>
        <li class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-800">
          <strong class="block text-zinc-900 dark:text-white">2. Paystack API Call</strong>
          CandyCutz sends <code>POST /refund</code> with amount, customer note, and booking reference.
        </li>
        <li class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-800">
          <strong class="block text-zinc-900 dark:text-white">3. Webhook or Sync</strong>
          Paystack settles asynchronously via <code>refund.processed</code> webhook, or click <strong>Sync Paystack</strong>.
        </li>
        <li class="rounded-xl border border-zinc-200 p-3 dark:border-zinc-800">
          <strong class="block text-zinc-900 dark:text-white">4. Retry on Failure</strong>
          If Paystack declines (e.g. low balance), top up and click <strong>Retry Paystack</strong> directly from the queue.
        </li>
      </ol>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  status: { type: Object, default: null },
  loading: { type: Boolean, default: false },
  syncingAll: { type: Boolean, default: false },
  bankDetailsRoute: { type: String, default: '/admin/bank-details' },
})

defineEmits(['refresh', 'sync-all'])

const showGuide = ref(false)
const copied = ref(false)

const modeLabel = computed(() => {
  const mode = String(props.status?.mode || 'unconfigured').toLowerCase()
  if (mode === 'live') return 'LIVE'
  if (mode === 'test') return 'TEST'
  if (mode === 'configured') return 'CONFIGURED'
  return 'UNCONFIGURED'
})

const modeBadgeClass = computed(() => {
  const mode = String(props.status?.mode || 'unconfigured').toLowerCase()
  if (mode === 'live') return 'border-emerald-500/35 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
  if (mode === 'test') return 'border-amber-500/35 bg-amber-500/10 text-amber-700 dark:text-amber-400'
  return 'border-rose-500/35 bg-rose-500/10 text-rose-700 dark:text-rose-400'
})

const balanceLabel = computed(() => {
  if (props.status?.balance_ngn !== null && props.status?.balance_ngn !== undefined) {
    return `₦${Number(props.status.balance_ngn).toLocaleString()}`
  }
  return props.status?.configured ? 'Restricted / N/A' : '—'
})

const pendingExposureNaira = computed(() => Math.round(Number(props.status?.pending_paystack_minor || 0) / 100))

const hasBalanceShortfall = computed(() => {
  if (props.status?.balance_ngn === null || props.status?.balance_ngn === undefined) return false
  return pendingExposureNaira.value > 0 && Number(props.status.balance_ngn) < pendingExposureNaira.value
})

async function copyWebhookUrl() {
  const url = props.status?.webhook_url
  if (!url || typeof navigator === 'undefined' || !navigator.clipboard) return
  try {
    await navigator.clipboard.writeText(url)
    copied.value = true
    setTimeout(() => { copied.value = false }, 2000)
  } catch {
    copied.value = false
  }
}
</script>
