<template>
  <div v-if="refund" class="fixed inset-0 z-[9998] flex items-center justify-center bg-black/45 dark:bg-black/75 p-4 backdrop-blur-[3px]">
    <div class="mx-auto w-full max-w-[360px] md:max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-[28px] md:rounded-2xl border border-neutral-200/85 dark:border-white/[0.11] bg-white dark:bg-[#181920] px-6 pt-7 pb-6 md:p-6 shadow-[0_24px_56px_-14px_rgba(17,24,39,0.24)] dark:shadow-[0_28px_68px_-14px_rgba(0,0,0,0.88)]">
      <div class="flex flex-col items-center text-center md:items-start md:text-left">
        <AlertIconBadge type="info" tone="primary" category="payment" size="lg" class="mb-3.5 md:hidden" />
        <h3 class="text-[19px] md:text-lg font-bold tracking-tight text-neutral-900 dark:text-white">
          {{ mode === 'manual' ? 'Complete Manual Bank Refund' : 'Review Refund Request' }}
        </h3>
        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
          {{ refund.appointment?.booking_reference }} • {{ refund.customer?.name }} • Paid ₦{{ Number(refund.original_amount || 0).toLocaleString() }}
        </p>
      </div>

      <div v-if="refund.reason_text" class="mt-4 rounded-lg bg-zinc-50 p-3 text-xs text-zinc-700 dark:bg-zinc-800/60 dark:text-zinc-300">
        <span class="font-semibold uppercase text-zinc-500">{{ refund.reason_category }}:</span>
        {{ refund.reason_text }}
      </div>

      <!-- Barber Statement -->
      <div
        v-if="refund.barber_recommendation || refund.barber_note"
        class="mt-3 rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-xs dark:border-zinc-700/70 dark:bg-zinc-800/50 space-y-1"
      >
        <div class="flex items-center justify-between gap-2">
          <span class="font-semibold text-zinc-800 dark:text-zinc-200">Assigned Barber Statement</span>
          <span
            v-if="refund.barber_recommendation"
            class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
            :class="refund.barber_recommendation === 'confirm_refund'
              ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
              : refund.barber_recommendation === 'dispute'
                ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300'
                : 'bg-zinc-200 text-zinc-700 dark:bg-zinc-700 dark:text-zinc-200'"
          >
            {{ String(refund.barber_recommendation).replace(/_/g, ' ') }}
          </span>
        </div>
        <p v-if="refund.barber_note" class="text-zinc-600 dark:text-zinc-300">{{ refund.barber_note }}</p>
      </div>

      <!-- Payout Channel Preview -->
      <div
        v-if="isPaystack && mode === 'review'"
        class="mt-3 rounded-xl border border-sky-500/30 bg-sky-500/5 p-3 text-xs space-y-1"
      >
        <p class="font-semibold text-sky-700 dark:text-sky-300">Paystack Automated Reversal Preview</p>
        <p class="text-[11px] text-zinc-600 dark:text-zinc-300">
          Reference: <code class="font-mono">{{ refund.payment?.reference || '—' }}</code>
        </p>
        <p class="text-[11px] text-zinc-600 dark:text-zinc-300">
          {{ autoExecutePaystack
            ? 'Approving sends POST /refund to Paystack immediately from your NGN settlement balance.'
            : 'Auto-execute is OFF: approval queues this refund for manual trigger via "Send via Paystack".' }}
        </p>
        <p v-if="paystackWarning" class="mt-1 rounded-lg bg-amber-500/15 px-2 py-1 text-[11px] font-medium text-amber-800 dark:text-amber-300">
          {{ paystackWarning }}
        </p>
      </div>

      <!-- Customer Encrypted Payout Bank Details (Manual Transfers) -->
      <div
        v-else-if="refund.has_payout_details"
        class="mt-3 rounded-xl border border-emerald-500/30 bg-emerald-500/5 p-3 text-xs space-y-1"
      >
        <p class="font-semibold text-emerald-700 dark:text-emerald-300">Customer Refund Payout Bank (Decrypted for Admin)</p>
        <div class="grid grid-cols-2 gap-1 text-[11px] text-zinc-700 dark:text-zinc-300">
          <span>Bank: <strong>{{ refund.payout_bank_name }}</strong></span>
          <span class="font-mono text-right font-bold">{{ refund.payout_account_number }}</span>
          <span class="col-span-2">Account Name: <strong>{{ refund.payout_account_name }}</strong></span>
        </div>
      </div>
      <div
        v-else-if="mode === 'manual'"
        class="mt-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-300"
      >
        Customer has not added a refund destination bank account yet. Ask customer to add it from My Refunds before marking transfer completed.
      </div>

      <form class="mt-4 space-y-4" @submit.prevent="handleSubmit">
        <div v-if="mode === 'review'">
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Decision</label>
          <div class="mt-1 grid grid-cols-2 gap-2">
            <button
              type="button"
              :class="decision === 'approve' ? 'border-emerald-600 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'border-zinc-300 dark:border-zinc-700'"
              class="rounded-lg border px-3 py-2 text-xs font-semibold cursor-pointer"
              @click="decision = 'approve'"
            >
              Approve Refund
            </button>
            <button
              type="button"
              :class="decision === 'reject' ? 'border-rose-600 bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300' : 'border-zinc-300 dark:border-zinc-700'"
              class="rounded-lg border px-3 py-2 text-xs font-semibold cursor-pointer"
              @click="decision = 'reject'"
            >
              Decline Request
            </button>
          </div>
        </div>

        <div v-if="mode === 'review' && decision === 'approve'" class="space-y-1.5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Refund Amount (₦)</label>
            <div class="flex flex-wrap gap-1">
              <button
                type="button"
                class="rounded-md border border-zinc-300 px-2 py-0.5 text-[10px] font-semibold text-zinc-600 hover:border-amber-500 dark:border-zinc-700 dark:text-zinc-300 cursor-pointer"
                @click="amountNaira = Number(refund.refund_amount ?? 0)"
              >
                Policy Tier
              </button>
              <button
                type="button"
                class="rounded-md border border-zinc-300 px-2 py-0.5 text-[10px] font-semibold text-zinc-600 hover:border-amber-500 dark:border-zinc-700 dark:text-zinc-300 cursor-pointer"
                @click="amountNaira = servicePrincipalNaira"
              >
                100% Service
              </button>
              <button
                type="button"
                class="rounded-md border border-zinc-300 px-2 py-0.5 text-[10px] font-semibold text-zinc-600 hover:border-amber-500 dark:border-zinc-700 dark:text-zinc-300 cursor-pointer"
                @click="amountNaira = Math.round(servicePrincipalNaira * 0.5)"
              >
                50% Service
              </button>
            </div>
          </div>
          <input
            v-model.number="amountNaira"
            type="number"
            min="1"
            :max="refund.original_amount"
            step="0.01"
            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          />
          <p class="text-[11px] text-zinc-500">Default tier amount: ₦{{ Number(refund.refund_amount || 0).toLocaleString() }}</p>
        </div>

        <div v-if="mode === 'manual'">
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Bank Transfer Reference</label>
          <input
            v-model="transferReference"
            type="text"
            placeholder="e.g. NIP-20261126-9910"
            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          />
        </div>

        <div>
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Decision / Audit Note</label>
          <textarea
            v-model="note"
            rows="3"
            placeholder="Add reason or transfer confirmation note..."
            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          />
        </div>

        <div class="grid grid-cols-2 gap-3 pt-2 md:flex md:justify-end md:gap-2">
          <button
            type="button"
            class="w-full md:w-auto rounded-full md:rounded-xl bg-neutral-100 hover:bg-neutral-200/80 dark:bg-white/[0.08] dark:hover:bg-white/[0.14] px-4 py-3 md:py-2 text-xs font-semibold text-neutral-800 dark:text-neutral-200 transition-colors cursor-pointer"
            @click="$emit('close')"
          >
            Cancel
          </button>
          <button
            type="submit"
            :disabled="submitting"
            class="w-full md:w-auto rounded-full md:rounded-xl bg-[#18181B] hover:bg-[#27272A] dark:bg-white dark:hover:bg-neutral-100 px-4 py-3 md:py-2 text-xs font-semibold text-white dark:text-[#111827] disabled:opacity-60 transition-colors cursor-pointer"
          >
            {{ submitting ? 'Processing...' : mode === 'manual' ? 'Confirm Transfer Completed' : 'Submit Decision' }}
          </button>
        </div>
        <p class="text-[10px] text-center md:text-right text-zinc-500">
          Protected action: Admin 2FA Step-Up verification may be required.
        </p>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import AlertIconBadge from '@/core/components/AlertIconBadge.vue'

const props = defineProps({
  refund: { type: Object, default: null },
  mode: { type: String, default: 'review' },
  submitting: { type: Boolean, default: false },
  paystackStatus: { type: Object, default: null },
  autoExecutePaystack: { type: Boolean, default: true },
})

const emit = defineEmits(['close', 'submit-decision', 'submit-manual'])

const decision = ref('approve')
const amountNaira = ref(0)
const transferReference = ref('')
const note = ref('')

const isPaystack = computed(() => {
  if (!props.refund) return false
  if (typeof props.refund.is_paystack === 'boolean') return props.refund.is_paystack
  return String(props.refund.payment?.provider || '').toLowerCase() === 'paystack'
})

const servicePrincipalNaira = computed(() => {
  const paid = Number(props.refund?.original_amount || 0)
  const fee = Number(props.refund?.gateway_fee || 0)
  return Math.max(0, paid - fee)
})

const paystackWarning = computed(() => {
  if (!isPaystack.value || !props.paystackStatus) return ''
  if (!props.paystackStatus.configured) return 'Paystack API keys are not fully configured.'
  if (props.paystackStatus.circuit_state && props.paystackStatus.circuit_state !== 'closed') {
    return 'Paystack circuit breaker is open — refund execution may fail until Paystack recovers.'
  }
  if (
    props.paystackStatus.balance_ngn !== null
    && props.paystackStatus.balance_ngn !== undefined
    && Number(props.paystackStatus.balance_ngn) < Number(amountNaira.value || 0)
  ) {
    return `Current Paystack NGN balance (₦${Number(props.paystackStatus.balance_ngn).toLocaleString()}) is below this refund amount.`
  }
  return ''
})

watch(
  () => props.refund,
  (val) => {
    if (!val) return
    decision.value = 'approve'
    amountNaira.value = Number(val.refund_amount ?? 0)
    transferReference.value = ''
    note.value = ''
  },
  { immediate: true }
)

function handleSubmit() {
  if (props.mode === 'manual') {
    emit('submit-manual', {
      transfer_reference: transferReference.value || undefined,
      note: note.value || undefined,
    })
    return
  }

  emit('submit-decision', {
    decision: decision.value,
    note: note.value || undefined,
    refund_amount_minor: decision.value === 'approve' ? Math.round(Number(amountNaira.value) * 100) : undefined,
  })
}
</script>
