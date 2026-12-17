<template>
  <CustomerLayout>
    <div class="mx-auto max-w-5xl space-y-6 p-4 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">My Refunds</h1>
          <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Track automatic cancellation refunds, payout status, and encrypted transfer destinations.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <RouterLink
            to="/refund-policy"
            class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-3.5 py-2 text-xs font-semibold text-amber-700 hover:bg-amber-500/20 dark:text-amber-300"
          >
            Refund Policy
          </RouterLink>
          <RouterLink
            to="/customer/dashboard/bookings"
            class="rounded-lg border border-zinc-300 px-3.5 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800"
          >
            Back to Bookings
          </RouterLink>
        </div>
      </div>

      <div v-if="loading" class="rounded-xl border border-zinc-200 bg-white p-8 text-center text-sm text-zinc-500 dark:border-zinc-800 dark:bg-zinc-900">
        Loading your refunds...
      </div>

      <div v-else-if="!refunds.length" class="rounded-xl border border-zinc-200 bg-white p-8 text-center dark:border-zinc-800 dark:bg-zinc-900">
        <p class="text-sm font-semibold text-zinc-900 dark:text-white">No refund requests yet</p>
        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">Refunds triggered when you cancel an eligible paid appointment or submit a compassionate claim will appear here.</p>
      </div>

      <div v-else class="space-y-4">
        <div
          v-for="item in refunds"
          :key="item.id"
          class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900 space-y-4"
        >
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <p class="text-sm font-bold text-zinc-900 dark:text-white">
                {{ item.appointment?.booking_reference || `#${item.appointment_id}` }} • {{ item.appointment?.service_name || 'Grooming Service' }}
              </p>
              <p class="mt-0.5 text-xs text-zinc-500">
                Type: <span class="font-medium capitalize">{{ formatType(item.type) }}</span> • Reason: <span class="capitalize">{{ item.reason_category?.replace(/_/g, ' ') }}</span>
              </p>
            </div>
            <div class="flex items-center gap-2">
              <span
                v-if="item.barber_responded_at"
                class="rounded-full border border-zinc-200 bg-zinc-50 px-2.5 py-0.5 text-[10px] font-semibold text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300"
              >
                Barber Reviewed
              </span>
              <span :class="badgeClass(item.status)" class="rounded-full px-2.5 py-1 text-[11px] font-semibold capitalize">
                {{ item.status }}
              </span>
            </div>
          </div>

          <!-- 4-Step Progress Tracker -->
          <div v-if="!['rejected', 'failed'].includes(item.status)" class="grid grid-cols-4 gap-2 pt-1">
            <div v-for="(step, idx) in progressSteps" :key="step.key" class="space-y-1">
              <div
                class="h-1.5 w-full rounded-full transition-colors"
                :class="stepIndex(item) >= idx ? 'bg-amber-500' : 'bg-zinc-200 dark:bg-zinc-800'"
              />
              <p
                class="text-[10px] font-semibold truncate"
                :class="stepIndex(item) >= idx ? 'text-zinc-900 dark:text-white' : 'text-zinc-400 dark:text-zinc-500'"
              >
                {{ step.label }}
              </p>
            </div>
          </div>
          <div
            v-else
            class="rounded-xl border border-rose-200 bg-rose-50/70 px-3 py-2 text-xs font-medium text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300"
          >
            {{ item.status === 'rejected' ? 'Refund request was declined by salon administration.' : 'Automatic payout attempt failed; admin team has been notified for manual review.' }}
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 border-t border-zinc-100 pt-3 text-xs dark:border-zinc-800">
            <div class="space-y-0.5">
              <div>
                <span class="font-semibold text-zinc-900 dark:text-white">
                  ₦{{ Number(item.refund_amount || 0).toLocaleString() }} ({{ item.refund_percentage }}%)
                </span>
                <span class="text-zinc-500"> of ₦{{ Number(item.original_amount || 0).toLocaleString() }} paid</span>
              </div>
              <p v-if="Number(item.gateway_fee || 0) > 0" class="text-[11px] text-zinc-500">
                Includes ₦{{ Number(item.gateway_fee || 0).toLocaleString() }} gateway processing fee at checkout
              </p>
            </div>
            <div class="text-right space-y-0.5">
              <div v-if="item.gateway_refund_ref" class="font-mono text-[11px] text-zinc-500">
                Ref: {{ item.gateway_refund_ref }}
              </div>
              <p v-if="item.sla_deadline_at && ['pending', 'processing'].includes(item.status)" class="text-[10px] text-zinc-500">
                Target SLA: {{ new Date(item.sla_deadline_at).toLocaleDateString() }}
              </p>
            </div>
          </div>

          <!-- Encrypted Bank Destination for Manual Refunds -->
          <div
            v-if="isManualTransfer(item)"
            class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-xs dark:border-zinc-800 dark:bg-zinc-950/60 space-y-2.5"
          >
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <p class="font-semibold text-zinc-900 dark:text-white">Payout Bank Account (Encrypted)</p>
                <p v-if="item.has_payout_details" class="text-[11px] text-zinc-600 dark:text-zinc-400">
                  {{ item.payout_bank_name }} • <span class="font-mono">{{ item.payout_account_number_masked }}</span> • {{ item.payout_account_name }}
                </p>
                <p v-else class="text-[11px] text-amber-600 dark:text-amber-400">
                  Add your bank account so Admin can remit your manual bank transfer refund.
                </p>
              </div>
              <button
                v-if="['pending', 'processing', 'failed'].includes(item.status)"
                type="button"
                class="rounded-lg border border-zinc-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800"
                @click="toggleBankForm(item)"
              >
                {{ activeBankEditId === item.id ? 'Cancel' : item.has_payout_details ? 'Update Bank Account' : 'Add Bank Account' }}
              </button>
            </div>

            <form
              v-if="activeBankEditId === item.id"
              class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1"
              @submit.prevent="saveBankDetails(item.id)"
            >
              <input
                v-model="bankForm.payout_bank_name"
                type="text"
                required
                placeholder="Bank name"
                class="rounded-lg border border-zinc-300 bg-white px-2.5 py-1.5 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
              />
              <input
                v-model="bankForm.payout_account_number"
                type="text"
                required
                inputmode="numeric"
                maxlength="10"
                placeholder="10-digit account no."
                class="rounded-lg border border-zinc-300 bg-white px-2.5 py-1.5 text-xs font-mono text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
              />
              <input
                v-model="bankForm.payout_account_name"
                type="text"
                required
                placeholder="Account holder name"
                class="rounded-lg border border-zinc-300 bg-white px-2.5 py-1.5 text-xs text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
              />
              <div class="sm:col-span-3 flex justify-end">
                <button
                  type="submit"
                  :disabled="savingBank"
                  class="rounded-lg bg-amber-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-amber-700 disabled:opacity-50"
                >
                  {{ savingBank ? 'Encrypting & Saving...' : 'Save Encrypted Bank Details' }}
                </button>
              </div>
            </form>
          </div>

          <p v-if="item.decision_note" class="rounded-lg bg-zinc-50 p-2.5 text-xs text-zinc-600 dark:bg-zinc-800/50 dark:text-zinc-300">
            Admin Note: {{ item.decision_note }}
          </p>
        </div>
      </div>
    </div>
  </CustomerLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import CustomerLayout from '@/portals/customer/layouts/CustomerLayout.vue'
import { refundApi } from '../api/refundApi'
import { useToast } from '@/core/composables/useToast'

const toast = useToast()
const refunds = ref([])
const loading = ref(true)
const activeBankEditId = ref(null)
const savingBank = ref(false)
const bankForm = ref({
  payout_bank_name: '',
  payout_account_number: '',
  payout_account_name: '',
})

const progressSteps = [
  { key: 'requested', label: '1. Requested' },
  { key: 'review', label: '2. Review' },
  { key: 'processing', label: '3. Payout Queue' },
  { key: 'completed', label: '4. Completed' },
]

function stepIndex(item) {
  if (item.status === 'completed') return 3
  if (item.status === 'processing') return 2
  if (item.barber_responded_at || item.decided_at) return 1
  return 0
}

function isManualTransfer(item) {
  const provider = (item?.payment?.provider || 'manual_transfer').toLowerCase()
  return !['paystack', 'stripe'].includes(provider)
}

function formatType(type) {
  return String(type || 'standard').replace(/_/g, ' ')
}

function toggleBankForm(item) {
  if (activeBankEditId.value === item.id) {
    activeBankEditId.value = null
    return
  }
  activeBankEditId.value = item.id
  bankForm.value = {
    payout_bank_name: item.payout_bank_name || '',
    payout_account_number: '',
    payout_account_name: item.payout_account_name || '',
  }
}

async function saveBankDetails(refundId) {
  const digits = bankForm.value.payout_account_number.replace(/\D/g, '')
  if (digits.length !== 10) {
    toast.error('Please enter a valid 10-digit account number.')
    return
  }
  savingBank.value = true
  try {
    const updated = await refundApi.updatePayoutDetails(refundId, {
      payout_bank_name: bankForm.value.payout_bank_name.trim(),
      payout_account_number: digits,
      payout_account_name: bankForm.value.payout_account_name.trim(),
    })
    refunds.value = refunds.value.map((r) => (r.id === refundId && updated ? updated : r))
    activeBankEditId.value = null
    toast.success('Encrypted payout bank account saved.')
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Unable to save payout bank account.')
  } finally {
    savingBank.value = false
  }
}

onMounted(async () => {
  try {
    const data = await refundApi.listMyRefunds()
    refunds.value = data?.items ?? []
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Unable to load refunds.')
  } finally {
    loading.value = false
  }
})

function badgeClass(status) {
  switch (status) {
    case 'completed':
      return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
    case 'processing':
      return 'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300'
    case 'pending':
      return 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300'
    case 'rejected':
    case 'failed':
      return 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300'
    default:
      return 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'
  }
}
</script>
