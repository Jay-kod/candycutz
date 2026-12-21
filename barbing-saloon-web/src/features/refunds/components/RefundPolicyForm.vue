<template>
  <form class="space-y-5 rounded-2xl border border-zinc-200 bg-white p-5 shadow-xs dark:border-zinc-800 dark:bg-zinc-900" @submit.prevent="handleSubmit">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-base font-bold text-zinc-900 dark:text-white">Refund Policy Settings</h2>
        <p class="text-xs text-zinc-500 dark:text-zinc-400">Configure cancellation tiers, Paystack fee handling, claim windows, and automatic gateway execution.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          v-for="preset in presets"
          :key="preset.id"
          type="button"
          class="rounded-lg border border-zinc-300 px-2.5 py-1.5 text-[11px] font-semibold text-zinc-700 hover:border-amber-500/50 hover:text-amber-600 dark:border-zinc-700 dark:text-zinc-300 cursor-pointer"
          @click="applyPreset(preset.values)"
        >
          {{ preset.label }}
        </button>
        <button
          type="submit"
          :disabled="saving"
          class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-amber-700 disabled:opacity-60 cursor-pointer"
        >
          {{ saving ? 'Saving...' : 'Save Policy' }}
        </button>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
      <div>
        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Full Cutoff (Hours)</label>
        <input
          v-model.number="form.refund_full_hours"
          type="number"
          min="1"
          max="336"
          class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
        />
        <p class="mt-1 text-[11px] text-zinc-500">100% refund at or above notice.</p>
      </div>

      <div>
        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Partial Cutoff (Hours)</label>
        <input
          v-model.number="form.refund_partial_hours"
          type="number"
          min="0"
          max="168"
          class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
        />
        <p class="mt-1 text-[11px] text-zinc-500">Must be ≤ full cutoff.</p>
      </div>

      <div>
        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Partial Rate (%)</label>
        <input
          v-model.number="form.refund_partial_percent"
          type="number"
          min="0"
          max="100"
          class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
        />
        <p class="mt-1 text-[11px] text-zinc-500">Between partial &amp; full cutoff.</p>
      </div>

      <div>
        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Review SLA (Hours)</label>
        <input
          v-model.number="form.refund_sla_hours"
          type="number"
          min="1"
          max="720"
          class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
        />
        <p class="mt-1 text-[11px] text-zinc-500">Target processing turnaround.</p>
      </div>

      <div>
        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Claim Window (Days)</label>
        <input
          v-model.number="form.refund_window_days_after_payment"
          type="number"
          min="1"
          max="180"
          class="mt-1 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
        />
        <p class="mt-1 text-[11px] text-zinc-500">Standard claim age limit.</p>
      </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
      <div class="space-y-2 rounded-xl border border-zinc-200 bg-zinc-50 p-3.5 dark:border-zinc-800 dark:bg-zinc-950/60">
        <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">Paystack Fee Policy (Customer Cancels)</p>
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
          <button
            type="button"
            class="rounded-lg border px-3 py-2 text-left text-xs font-semibold transition cursor-pointer"
            :class="form.refund_paystack_fee_policy === 'customer_bears_fee'
              ? 'border-amber-500 bg-amber-500/10 text-amber-800 dark:text-amber-300'
              : 'border-zinc-300 text-zinc-600 dark:border-zinc-700 dark:text-zinc-300'"
            @click="form.refund_paystack_fee_policy = 'customer_bears_fee'"
          >
            Customer bears Paystack fee
            <span class="block text-[10px] font-normal opacity-80">Refunds service principal only</span>
          </button>
          <button
            type="button"
            class="rounded-lg border px-3 py-2 text-left text-xs font-semibold transition cursor-pointer"
            :class="form.refund_paystack_fee_policy === 'salon_absorbs_fee'
              ? 'border-amber-500 bg-amber-500/10 text-amber-800 dark:text-amber-300'
              : 'border-zinc-300 text-zinc-600 dark:border-zinc-700 dark:text-zinc-300'"
            @click="form.refund_paystack_fee_policy = 'salon_absorbs_fee'"
          >
            Salon absorbs Paystack fee
            <span class="block text-[10px] font-normal opacity-80">Includes gateway processing charge</span>
          </button>
        </div>
      </div>

      <div class="flex flex-col justify-center gap-2.5 rounded-xl border border-zinc-200 bg-zinc-50 p-3.5 dark:border-zinc-800 dark:bg-zinc-950/60">
        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-zinc-700 dark:text-zinc-300">
          <input v-model="form.refund_auto_execute_paystack" type="checkbox" class="rounded border-zinc-300 text-amber-600 focus:ring-amber-500" />
          Automatically send approved Paystack refunds via API
        </label>
        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-zinc-700 dark:text-zinc-300">
          <input v-model="form.refund_compassionate_enabled" type="checkbox" class="rounded border-zinc-300 text-amber-600 focus:ring-amber-500" />
          Allow compassionate refunds (illness / emergency)
        </label>
        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-zinc-700 dark:text-zinc-300">
          <input v-model="form.refund_require_evidence_for_compassionate" type="checkbox" class="rounded border-zinc-300 text-amber-600 focus:ring-amber-500" />
          Require uploaded evidence for compassionate claims
        </label>
      </div>
    </div>

    <!-- Live Payout Simulator -->
    <div class="rounded-xl border border-dashed border-zinc-300 p-3.5 dark:border-zinc-700">
      <p class="text-[11px] font-bold uppercase tracking-wider text-zinc-500">
        Live Policy Simulator (Example: ₦5,000 service + ₦175 Paystack fee = ₦5,175 paid)
      </p>
      <div class="mt-2 grid grid-cols-2 gap-2.5 text-xs sm:grid-cols-4">
        <div class="rounded-lg bg-emerald-500/10 p-2.5">
          <span class="block text-[10px] font-semibold text-emerald-700 dark:text-emerald-400">≥ {{ form.refund_full_hours }}h notice</span>
          <strong class="tabular-nums text-zinc-900 dark:text-white">₦{{ simFull.toLocaleString() }}</strong>
        </div>
        <div class="rounded-lg bg-amber-500/10 p-2.5">
          <span class="block text-[10px] font-semibold text-amber-700 dark:text-amber-400">{{ form.refund_partial_hours }}–{{ form.refund_full_hours }}h ({{ form.refund_partial_percent }}%)</span>
          <strong class="tabular-nums text-zinc-900 dark:text-white">₦{{ simPartial.toLocaleString() }}</strong>
        </div>
        <div class="rounded-lg bg-zinc-100 p-2.5 dark:bg-zinc-800">
          <span class="block text-[10px] font-semibold text-zinc-600 dark:text-zinc-400">&lt; {{ form.refund_partial_hours }}h notice</span>
          <strong class="tabular-nums text-zinc-900 dark:text-white">₦0{{ form.refund_compassionate_enabled ? ' (review)' : '' }}</strong>
        </div>
        <div class="rounded-lg bg-sky-500/10 p-2.5">
          <span class="block text-[10px] font-semibold text-sky-700 dark:text-sky-400">Barber / Salon Cancel</span>
          <strong class="tabular-nums text-zinc-900 dark:text-white">₦5,175</strong>
        </div>
      </div>
    </div>
  </form>
</template>

<script setup>
import { computed, reactive, watch } from 'vue'

const props = defineProps({
  policy: { type: Object, required: true },
  saving: { type: Boolean, default: false },
})

const emit = defineEmits(['save'])

const presets = [
  {
    id: 'balanced',
    label: 'Balanced Salon',
    values: { refund_full_hours: 24, refund_partial_hours: 6, refund_partial_percent: 50, refund_sla_hours: 48, refund_window_days_after_payment: 30, refund_paystack_fee_policy: 'customer_bears_fee', refund_compassionate_enabled: true },
  },
  {
    id: 'strict',
    label: 'Strict Protection',
    values: { refund_full_hours: 48, refund_partial_hours: 12, refund_partial_percent: 25, refund_sla_hours: 72, refund_window_days_after_payment: 14, refund_paystack_fee_policy: 'customer_bears_fee', refund_compassionate_enabled: true },
  },
  {
    id: 'flexible',
    label: 'Customer-First',
    values: { refund_full_hours: 12, refund_partial_hours: 2, refund_partial_percent: 75, refund_sla_hours: 24, refund_window_days_after_payment: 45, refund_paystack_fee_policy: 'salon_absorbs_fee', refund_compassionate_enabled: true },
  },
]

const form = reactive({
  refund_full_hours: 24,
  refund_partial_hours: 6,
  refund_partial_percent: 50,
  refund_sla_hours: 48,
  refund_compassionate_enabled: true,
  refund_require_evidence_for_compassionate: false,
  refund_auto_execute_paystack: true,
  refund_paystack_fee_policy: 'customer_bears_fee',
  refund_window_days_after_payment: 30,
})

const simBase = computed(() => (form.refund_paystack_fee_policy === 'salon_absorbs_fee' ? 5175 : 5000))
const simFull = computed(() => simBase.value)
const simPartial = computed(() => Math.round(simBase.value * (Math.max(0, Math.min(100, Number(form.refund_partial_percent || 0))) / 100)))

watch(
  () => props.policy,
  (val) => {
    if (!val) return
    form.refund_full_hours = Number(val.refund_full_hours ?? 24)
    form.refund_partial_hours = Number(val.refund_partial_hours ?? 6)
    form.refund_partial_percent = Number(val.refund_partial_percent ?? 50)
    form.refund_sla_hours = Number(val.refund_sla_hours ?? 48)
    form.refund_compassionate_enabled = Boolean(val.refund_compassionate_enabled ?? true)
    form.refund_require_evidence_for_compassionate = Boolean(val.refund_require_evidence_for_compassionate ?? false)
    form.refund_auto_execute_paystack = Boolean(val.refund_auto_execute_paystack ?? true)
    form.refund_paystack_fee_policy = val.refund_paystack_fee_policy === 'salon_absorbs_fee' ? 'salon_absorbs_fee' : 'customer_bears_fee'
    form.refund_window_days_after_payment = Number(val.refund_window_days_after_payment ?? 30)
  },
  { immediate: true, deep: true }
)

function applyPreset(values) {
  Object.assign(form, values)
}

function handleSubmit() {
  emit('save', { ...form })
}
</script>
