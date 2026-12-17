<template>
  <div v-if="booking" class="fixed inset-0 z-[9998] flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
    <div class="mx-auto w-full max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-2xl border border-zinc-200 bg-white p-5 sm:p-6 shadow-xl dark:border-zinc-800 dark:bg-zinc-900">
      <h3 class="text-lg font-bold text-zinc-900 dark:text-white">Request Compassionate Refund</h3>
      <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
        For illness or emergencies affecting booking {{ booking.booking_reference || `#${booking.id}` }}.
      </p>

      <form class="mt-4 space-y-4" @submit.prevent="submitForm">
        <div>
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Circumstance</label>
          <select
            v-model="reasonCategory"
            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          >
            <option value="illness">Medical / Unwell</option>
            <option value="emergency">Urgent Emergency</option>
          </select>
        </div>

        <div>
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Explanation</label>
          <textarea
            v-model="reasonText"
            required
            rows="3"
            placeholder="Describe what happened so our team can review..."
            class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
          />
        </div>

        <div>
          <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Supporting Evidence (Optional JPG, PNG, PDF up to 5MB)</label>
          <input
            type="file"
            accept=".jpg,.jpeg,.png,.pdf,.webp"
            class="mt-1 block w-full text-xs text-zinc-600 file:mr-3 file:rounded-lg file:border-0 file:bg-amber-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-amber-700 hover:file:bg-amber-100 dark:text-zinc-400"
            @change="evidenceFile = $event.target?.files?.[0] ?? null"
          />
        </div>

        <div
          v-if="!isPaystackPayment"
          class="rounded-xl border border-zinc-200 bg-zinc-50 p-3.5 space-y-2.5 dark:border-zinc-700/70 dark:bg-zinc-800/40"
        >
          <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-semibold text-zinc-900 dark:text-white">
              Payout Bank Details ({{ isManualTransfer ? 'Required for Bank Transfer Refund' : 'Optional for Manual Transfers' }})
            </p>
            <a
              href="/refund-policy"
              target="_blank"
              rel="noopener noreferrer"
              class="text-[11px] font-semibold text-amber-600 underline hover:text-amber-700 dark:text-amber-400"
            >
              Refund Policy
            </a>
          </div>
          <p class="text-[11px] text-zinc-500 dark:text-zinc-400">Encrypted with AES-256 at rest if your booking was paid by bank transfer.</p>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <input
              v-model="payoutBankName"
              type="text"
              placeholder="Bank name (e.g. Zenith Bank)"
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

        <div class="flex justify-end gap-2 pt-2">
          <button
            type="button"
            class="rounded-lg border border-zinc-300 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
            @click="$emit('close')"
          >
            Close
          </button>
          <button
            type="submit"
            :disabled="submitting"
            class="rounded-lg bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700 disabled:opacity-60"
          >
            {{ submitting ? 'Submitting...' : 'Submit Refund Request' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  booking: { type: Object, default: null },
  submitting: { type: Boolean, default: false },
})

const emit = defineEmits(['close', 'submit'])

const reasonCategory = ref('illness')
const reasonText = ref('')
const evidenceFile = ref(null)
const payoutBankName = ref('')
const payoutAccountNumber = ref('')
const payoutAccountName = ref('')
const payoutError = ref('')

const paymentProvider = computed(() => {
  return String(
    props.booking?.payment?.provider ||
    props.booking?.payment?.payment_method ||
    props.booking?.payment_method ||
    ''
  ).toLowerCase()
})

const isPaystackPayment = computed(() => paymentProvider.value === 'paystack')
const isManualTransfer = computed(() => paymentProvider.value === 'manual_transfer' || paymentProvider.value === 'bank_transfer')

watch(
  () => props.booking?.id,
  () => {
    reasonCategory.value = 'illness'
    reasonText.value = ''
    evidenceFile.value = null
    payoutBankName.value = ''
    payoutAccountNumber.value = ''
    payoutAccountName.value = ''
    payoutError.value = ''
  }
)

function submitForm() {
  if (!props.booking) return
  payoutError.value = ''
  const acctNum = payoutAccountNumber.value.replace(/\D/g, '')
  if (isManualTransfer.value) {
    if (!payoutBankName.value.trim() || acctNum.length !== 10 || !payoutAccountName.value.trim()) {
      payoutError.value = 'Enter bank name, 10-digit account number, and account holder name for bank transfer refund.'
      return
    }
  } else if (payoutAccountNumber.value.trim() && acctNum.length !== 10) {
    payoutError.value = 'Payout account number must be 10 digits.'
    return
  }

  const payload = new FormData()
  payload.append('appointment_id', String(props.booking.id))
  payload.append('reason_category', reasonCategory.value)
  payload.append('reason_text', reasonText.value.trim())
  payload.append('is_compassionate', '1')
  if (evidenceFile.value) {
    payload.append('evidence', evidenceFile.value)
  }
  if (payoutBankName.value.trim() && acctNum.length === 10 && payoutAccountName.value.trim()) {
    payload.append('payout_bank_name', payoutBankName.value.trim())
    payload.append('payout_account_number', acctNum)
    payload.append('payout_account_name', payoutAccountName.value.trim())
  }
  emit('submit', payload)
}
</script>
