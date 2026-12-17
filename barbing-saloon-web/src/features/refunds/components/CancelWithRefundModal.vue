<template>
  <div v-if="booking" class="fixed inset-0 z-[9998] flex items-center justify-center bg-black/45 dark:bg-black/75 p-4 backdrop-blur-[3px]">
    <div class="mx-auto w-full max-w-[360px] md:max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-[28px] md:rounded-2xl border border-neutral-200/85 dark:border-white/[0.11] bg-white dark:bg-[#181920] px-6 pt-7 pb-6 md:p-6 shadow-[0_24px_56px_-14px_rgba(17,24,39,0.24)] dark:shadow-[0_28px_68px_-14px_rgba(0,0,0,0.88)]">
      <div class="flex flex-col items-center text-center md:items-start md:text-left">
        <AlertIconBadge type="error" tone="danger" category="booking" size="lg" class="mb-3.5 md:hidden" />
        <h3 class="text-[19px] md:text-lg font-bold tracking-tight text-neutral-900 dark:text-white">Cancel Appointment &amp; Refund Preview</h3>
        <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
          {{ booking.booking_reference || `#${booking.id}` }} • {{ booking.service?.name || 'Service' }} on {{ booking.appointment_date }} at {{ booking.appointment_time }}
        </p>
      </div>

      <div class="mt-4 rounded-xl border p-3.5 text-xs" :class="eligibilityBannerClass">
        <div v-if="loadingPreview" class="text-zinc-500">Checking refund eligibility...</div>
        <div v-else-if="eligibility" class="space-y-1">
          <p class="font-semibold">
            <span v-if="!eligibility.is_paid">No Paid Deposit Attached</span>
            <span v-else-if="eligibility.eligible">
              Eligible Refund: ₦{{ Number(eligibility.refund_amount || 0).toLocaleString() }} ({{ eligibility.percentage }}%)
            </span>
            <span v-else>No Automatic Refund Eligible (0%)</span>
          </p>
          <p class="opacity-90">{{ eligibility.reason }}</p>
          <div
            v-if="eligibility.is_paid"
            class="mt-2 pt-2 border-t border-current/15 grid grid-cols-2 gap-1 text-[11px]"
          >
            <span class="opacity-75">Service Principal</span>
            <span class="text-right font-mono font-semibold">₦{{ Number(eligibility.service_principal_amount ?? eligibility.paid_amount ?? 0).toLocaleString() }}</span>
            <template v-if="Number(eligibility.gateway_fee_amount || 0) > 0">
              <span class="opacity-75">Paystack Fee (Non-refundable)</span>
              <span class="text-right font-mono">₦{{ Number(eligibility.gateway_fee_amount || 0).toLocaleString() }}</span>
            </template>
          </div>
          <p v-if="eligibility.requires_approval" class="text-[11px] font-medium">
            Compassionate requests are reviewed by our salon team before payout.
          </p>
          <div class="pt-1">
            <a
              href="/refund-policy"
              target="_blank"
              rel="noopener noreferrer"
              class="text-[11px] font-semibold underline underline-offset-2 opacity-85 hover:opacity-100"
            >
              View Refund &amp; Fee Policy
            </a>
          </div>
        </div>
      </div>

      <form class="mt-4 space-y-4" @submit.prevent="submitCancel">
        <div>
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Cancellation Reason</label>
          <select
            v-model="reasonCategory"
            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          >
            <option value="changed_mind">Schedule Change / Personal Plan</option>
            <option value="illness">Medical / Unwell (Compassionate Review)</option>
            <option value="emergency">Family / Urgent Emergency (Compassionate Review)</option>
            <option value="other">Other Reason</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Details (Optional)</label>
          <textarea
            v-model="reasonText"
            rows="3"
            placeholder="Tell us briefly why you need to cancel..."
            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          />
        </div>

        <div v-if="isCompassionate">
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Supporting Evidence (Optional JPG, PNG, PDF up to 5MB)</label>
          <input
            type="file"
            accept=".jpg,.jpeg,.png,.pdf,.webp"
            class="mt-1 block w-full text-xs text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-amber-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-amber-700 hover:file:bg-amber-100 dark:text-zinc-400"
            @change="onFileChange"
          />
          <p v-if="fileError" class="mt-1 text-xs font-medium text-rose-600">{{ fileError }}</p>
        </div>

        <div
          v-if="eligibility?.is_paid && (eligibility?.eligible || isCompassionate) && eligibility?.payment_provider === 'manual_transfer'"
          class="rounded-xl border border-zinc-200 bg-zinc-50 p-3.5 space-y-2.5 dark:border-zinc-700/70 dark:bg-zinc-800/40"
        >
          <div>
            <p class="text-xs font-semibold text-zinc-900 dark:text-white">Refund Destination Bank Account (Required for Bank Transfer Refund)</p>
            <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Encrypted with AES-256 at rest so Admin can remit your manual transfer refund promptly.</p>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <input
              v-model="payoutBankName"
              type="text"
              placeholder="Bank name (e.g. GTBank)"
              class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
            />
            <input
              v-model="payoutAccountNumber"
              type="text"
              inputmode="numeric"
              maxlength="10"
              placeholder="10-digit account number"
              class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs font-mono text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
            />
          </div>
          <input
            v-model="payoutAccountName"
            type="text"
            placeholder="Account holder full name"
            class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          />
          <p v-if="payoutError" class="text-[11px] font-medium text-rose-600">{{ payoutError }}</p>
        </div>

        <div class="grid grid-cols-2 gap-3 pt-2 md:flex md:justify-end md:gap-2">
          <button
            type="button"
            class="w-full md:w-auto rounded-full md:rounded-xl bg-neutral-100 hover:bg-neutral-200/80 dark:bg-white/[0.08] dark:hover:bg-white/[0.14] px-4 py-3 md:py-2 text-xs font-semibold text-neutral-800 dark:text-neutral-200 transition-colors cursor-pointer"
            @click="$emit('close')"
          >
            Keep Booking
          </button>
          <button
            type="submit"
            :disabled="submitting"
            class="w-full md:w-auto rounded-full md:rounded-xl bg-rose-600 px-4 py-3 md:py-2 text-xs font-semibold text-white hover:bg-rose-500 disabled:opacity-60 transition-colors cursor-pointer"
          >
            {{ submitting ? 'Cancelling...' : 'Confirm Cancellation' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { refundApi } from '../api/refundApi'
import AlertIconBadge from '@/core/components/AlertIconBadge.vue'

const props = defineProps({
  booking: { type: Object, default: null },
  submitting: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'confirm'])

const reasonCategory = ref('changed_mind')
const reasonText = ref('')
const evidenceFile = ref(null)
const fileError = ref('')
const payoutBankName = ref('')
const payoutAccountNumber = ref('')
const payoutAccountName = ref('')
const payoutError = ref('')
const eligibility = ref(null)
const loadingPreview = ref(false)
let previewSeq = 0

const isCompassionate = computed(() => ['illness', 'emergency'].includes(reasonCategory.value))

const eligibilityBannerClass = computed(() => {
  if (!eligibility.value || !eligibility.value.is_paid) {
    return 'border-zinc-200 bg-zinc-50 text-zinc-700 dark:border-zinc-800 dark:bg-zinc-800/50 dark:text-zinc-300'
  }
  if (eligibility.value.eligible) {
    return eligibility.value.requires_approval
      ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/30 dark:text-amber-200'
      : 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/30 dark:text-emerald-200'
  }
  return 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800/60 dark:bg-rose-950/30 dark:text-rose-200'
})

async function loadEligibility() {
  if (!props.booking?.id) return
  const seq = ++previewSeq
  loadingPreview.value = true
  try {
    const res = await refundApi.getRefundEligibility(props.booking.id, {
      reason_category: reasonCategory.value,
      compassionate: isCompassionate.value ? 1 : 0,
    })
    if (seq === previewSeq) {
      eligibility.value = res
    }
  } catch {
    if (seq === previewSeq) {
      eligibility.value = null
    }
  } finally {
    if (seq === previewSeq) {
      loadingPreview.value = false
    }
  }
}

watch(
  () => props.booking?.id,
  (id) => {
    if (!id) return
    reasonCategory.value = 'changed_mind'
    reasonText.value = ''
    evidenceFile.value = null
    fileError.value = ''
    payoutBankName.value = ''
    payoutAccountNumber.value = ''
    payoutAccountName.value = ''
    payoutError.value = ''
    loadEligibility()
  },
  { immediate: true }
)

watch(reasonCategory, () => {
  if (!isCompassionate.value) {
    evidenceFile.value = null
    fileError.value = ''
  }
  loadEligibility()
})

function onFileChange(event) {
  fileError.value = ''
  const selected = event.target?.files?.[0] ?? null
  if (selected && selected.size > 5 * 1024 * 1024) {
    fileError.value = 'Selected file exceeds the 5MB limit.'
    evidenceFile.value = null
    return
  }
  evidenceFile.value = selected
}

function submitCancel() {
  if (!props.booking || fileError.value) return
  payoutError.value = ''

  const requiresManualPayoutBank =
    Boolean(eligibility.value?.is_paid) &&
    (Boolean(eligibility.value?.eligible) || isCompassionate.value) &&
    eligibility.value?.payment_provider === 'manual_transfer';

  const acctNum = payoutAccountNumber.value.replace(/\D/g, '')
  if (requiresManualPayoutBank) {
    if (!payoutBankName.value.trim() || acctNum.length !== 10 || !payoutAccountName.value.trim()) {
      payoutError.value = 'Enter bank name, 10-digit account number, and account holder name for bank transfer refund.'
      return
    }
  } else if (payoutAccountNumber.value.trim() && acctNum.length !== 10) {
    payoutError.value = 'Payout account number must be 10 digits.'
    return
  }

  const payload = new FormData()
  payload.append('reason_category', reasonCategory.value)
  if (reasonText.value.trim()) {
    payload.append('reason', reasonText.value.trim())
  }
  if (isCompassionate.value) {
    payload.append('request_compassionate', '1')
  }
  if (evidenceFile.value) {
    payload.append('evidence', evidenceFile.value)
  }
  if (payoutBankName.value.trim() && acctNum.length === 10 && payoutAccountName.value.trim()) {
    payload.append('payout_bank_name', payoutBankName.value.trim())
    payload.append('payout_account_number', acctNum)
    payload.append('payout_account_name', payoutAccountName.value.trim())
  }
  emit('confirm', { appointmentId: props.booking.id, payload })
}
</script>
