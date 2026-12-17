<template>
  <BarberLayout>
    <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Chair Refund Requests</h1>
          <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
            Review refund claims tied to your bookings and submit your chair attendance note for Admin review.
          </p>
        </div>
        <div class="flex items-center gap-2">
          <select
            v-model="statusFilter"
            class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs text-zinc-800 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"
            @change="loadRefunds(1)"
          >
            <option value="all">All Statuses</option>
            <option value="pending">Pending Review</option>
            <option value="processing">Processing Payout</option>
            <option value="completed">Completed</option>
            <option value="rejected">Rejected</option>
            <option value="failed">Failed</option>
          </select>
          <button
            type="button"
            class="rounded-lg border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800"
            @click="loadRefunds(meta.current_page)"
          >
            Refresh
          </button>
        </div>
      </div>

      <!-- Authority Banner -->
      <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-xs text-amber-800 dark:text-amber-200">
        Your chair statement helps verify attendance and service context. Salon Administration makes final refund approval and executes gateway or bank payouts.
      </div>

      <!-- KPI Cards -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
          <p class="text-xs font-medium text-zinc-500">Pending My Note</p>
          <p class="mt-1 text-2xl font-bold text-amber-600">{{ stats.pending_input }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
          <p class="text-xs font-medium text-zinc-500">Processing Payout</p>
          <p class="mt-1 text-2xl font-bold text-sky-600">{{ stats.processing }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
          <p class="text-xs font-medium text-zinc-500">Completed Refunds</p>
          <p class="mt-1 text-2xl font-bold text-emerald-600">{{ stats.completed }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
          <p class="text-xs font-medium text-zinc-500">Refunded Chair Impact</p>
          <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">
            ₦{{ Number((stats.total_refunded_impact_minor || 0) / 100).toLocaleString() }}
          </p>
        </div>
      </div>

      <!-- Table -->
      <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-xs dark:border-zinc-800 dark:bg-zinc-900">
        <div v-if="loading" class="p-8 text-center text-sm text-zinc-500">Loading chair refund requests...</div>
        <div v-else-if="!refunds.length" class="p-8 text-center text-sm text-zinc-500">No refund requests found for your bookings.</div>
        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-zinc-200 text-left text-xs dark:divide-zinc-800">
            <thead class="bg-zinc-50 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:bg-zinc-950 dark:text-zinc-400">
              <tr>
                <th class="px-4 py-3">Booking &amp; Client</th>
                <th class="px-4 py-3">Claim Details</th>
                <th class="px-4 py-3">Amount</th>
                <th class="px-4 py-3">My Statement</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
              <tr v-for="item in refunds" :key="item.id" class="hover:bg-zinc-50/70 dark:hover:bg-zinc-800/40">
                <td class="px-4 py-3">
                  <p class="font-semibold text-zinc-900 dark:text-white">{{ item.appointment?.booking_reference || `#${item.appointment_id}` }}</p>
                  <p class="text-[11px] text-zinc-500">{{ item.appointment?.service_name || 'Service' }}</p>
                  <p class="text-[11px] text-zinc-500">{{ item.customer?.name || 'Client' }}</p>
                </td>
                <td class="px-4 py-3">
                  <span class="inline-block rounded-full bg-zinc-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                    {{ formatLabel(item.type) }} • {{ formatLabel(item.reason_category) }}
                  </span>
                  <p v-if="item.reason_text" class="mt-1 max-w-xs text-[11px] text-zinc-600 dark:text-zinc-400">
                    {{ item.reason_text }}
                  </p>
                </td>
                <td class="px-4 py-3">
                  <p class="font-semibold text-zinc-900 dark:text-white">
                    ₦{{ Number(item.refund_amount || 0).toLocaleString() }} ({{ item.refund_percentage }}%)
                  </p>
                  <p class="text-[11px] text-zinc-500">Paid: ₦{{ Number(item.original_amount || 0).toLocaleString() }}</p>
                </td>
                <td class="px-4 py-3">
                  <template v-if="item.barber_recommendation">
                    <span :class="recommendationClass(item.barber_recommendation)" class="inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase">
                      {{ formatLabel(item.barber_recommendation) }}
                    </span>
                    <p v-if="item.barber_note" class="mt-1 max-w-xs truncate text-[11px] text-zinc-600 dark:text-zinc-400" :title="item.barber_note">
                      {{ item.barber_note }}
                    </p>
                  </template>
                  <span v-else class="text-[11px] italic text-zinc-400">No note submitted yet</span>
                </td>
                <td class="px-4 py-3">
                  <span :class="badgeClass(item.status)" class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize">
                    {{ item.status }}
                  </span>
                </td>
                <td class="px-4 py-3 text-right">
                  <button
                    v-if="item.can_barber_respond"
                    type="button"
                    class="rounded-lg bg-amber-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-amber-700"
                    @click="openModal(item)"
                  >
                    {{ item.barber_responded_at ? 'Update Note' : 'Submit Note' }}
                  </button>
                  <span v-else class="text-[11px] text-zinc-400">Admin Finalized</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Barber Statement Modal -->
      <div v-if="activeItem" class="fixed inset-0 z-[9998] flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-zinc-800 dark:bg-zinc-900">
          <h3 class="text-lg font-bold text-zinc-900 dark:text-white">Submit Chair Refund Statement</h3>
          <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
            {{ activeItem.appointment?.booking_reference || `#${activeItem.appointment_id}` }} • {{ activeItem.customer?.name }}
          </p>

          <form class="mt-4 space-y-4" @submit.prevent="submitResponse">
            <div>
              <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Recommendation for Admin Review</label>
              <select
                v-model="responseForm.barber_recommendation"
                class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
              >
                <option value="confirm_refund">Confirm Service Not Rendered / Support Refund</option>
                <option value="neutral">Neutral / Leave to Admin Discretion</option>
                <option value="dispute">Dispute Claim (Service Rendered or Client No-Show)</option>
              </select>
            </div>

            <div>
              <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Chair Attendance &amp; Context Note</label>
              <textarea
                v-model="responseForm.barber_note"
                required
                minlength="3"
                rows="3"
                placeholder="Share brief notes about timing, chair readiness, or communication with the guest..."
                class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
              />
            </div>

            <div class="flex justify-end gap-2 pt-2">
              <button
                type="button"
                class="rounded-lg border border-zinc-300 px-4 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                @click="activeItem = null"
              >
                Cancel
              </button>
              <button
                type="submit"
                :disabled="submitting"
                class="rounded-lg bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700 disabled:opacity-60"
              >
                {{ submitting ? 'Submitting...' : 'Send Statement to Admin' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </BarberLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue'
import { refundApi } from '../api/refundApi'
import { useToast } from '@/core/composables/useToast'

const toast = useToast()
const refunds = ref([])
const meta = ref({ current_page: 1, last_page: 1, total: 0 })
const stats = ref({
  pending_input: 0,
  processing: 0,
  completed: 0,
  total_refunded_impact_minor: 0,
})
const loading = ref(true)
const statusFilter = ref('all')
const activeItem = ref(null)
const submitting = ref(false)
const responseForm = ref({
  barber_recommendation: 'confirm_refund',
  barber_note: '',
})

async function loadRefunds(page = 1) {
  loading.value = true
  try {
    const data = await refundApi.listBarberRefunds({
      page,
      status: statusFilter.value,
    })
    refunds.value = data?.items ?? []
    meta.value = data?.meta ?? { current_page: 1, last_page: 1, total: 0 }
    stats.value = data?.stats ?? stats.value
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Unable to load chair refund requests.')
  } finally {
    loading.value = false
  }
}

function openModal(item) {
  activeItem.value = item
  responseForm.value = {
    barber_recommendation: item.barber_recommendation || 'confirm_refund',
    barber_note: item.barber_note || '',
  }
}

async function submitResponse() {
  if (!activeItem.value) return
  if (responseForm.value.barber_note.trim().length < 3) {
    toast.error('Please enter at least 3 characters in your note.')
    return
  }
  submitting.value = true
  try {
    await refundApi.respondAsBarber(activeItem.value.id, {
      barber_recommendation: responseForm.value.barber_recommendation,
      barber_note: responseForm.value.barber_note.trim(),
    })
    toast.success('Chair statement sent to Admin for review.')
    activeItem.value = null
    await loadRefunds(meta.value.current_page)
  } catch (err) {
    toast.error(err?.response?.data?.message || 'Failed to submit statement.')
  } finally {
    submitting.value = false
  }
}

function formatLabel(value) {
  return String(value || '').replace(/_/g, ' ')
}

function recommendationClass(rec) {
  if (rec === 'confirm_refund') return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
  if (rec === 'dispute') return 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300'
  return 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300'
}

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

onMounted(() => {
  loadRefunds(1)
})
</script>
