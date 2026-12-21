<template>
  <PublicLayout>
    <PageHero
      page-key="refund-policy"
      eyebrow="Booking Protection"
      fallback-title="Refund & Cancellation Policy"
      fallback-subtitle="Clear cancellation tiers, payment fee rules, and refund timelines."
    />

    <section class="bg-theme-surface py-16 sm:py-20">
      <div class="mx-auto max-w-4xl px-6 space-y-10 text-theme-text">
        <div
          v-if="loading"
          class="rounded-2xl border border-theme-border bg-theme-surface p-8 text-center text-sm text-theme-muted"
        >
          Loading refund policy details...
        </div>

        <template v-else>
          <!-- Tier Overview Cards -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="rounded-2xl border border-emerald-500/30 bg-emerald-500/5 p-6 space-y-2">
              <p class="text-xs font-bold uppercase tracking-wider text-emerald-500">Full Service Refund</p>
              <p class="font-display text-3xl font-bold text-theme-text">100%</p>
              <p class="text-sm text-theme-muted leading-relaxed">
                Cancel at least <strong class="text-theme-text">{{ policy.refund_full_hours }} hours</strong> before your appointment to receive 100% of the service price back.
              </p>
            </div>

            <div class="rounded-2xl border border-amber-500/30 bg-amber-500/5 p-6 space-y-2">
              <p class="text-xs font-bold uppercase tracking-wider text-amber-500">Partial Service Refund</p>
              <p class="font-display text-3xl font-bold text-theme-text">{{ policy.refund_partial_percent }}%</p>
              <p class="text-sm text-theme-muted leading-relaxed">
                Cancel between <strong class="text-theme-text">{{ policy.refund_partial_hours }} and {{ policy.refund_full_hours }} hours</strong> ahead to recover {{ policy.refund_partial_percent }}% of the service fee.
              </p>
            </div>

            <div class="rounded-2xl border border-gold/40 bg-gold/5 p-6 space-y-2">
              <p class="text-xs font-bold uppercase tracking-wider text-gold">Shop / Barber Cancel</p>
              <p class="font-display text-3xl font-bold text-theme-text">100% Paid</p>
              <p class="text-sm text-theme-muted leading-relaxed">
                If your barber or CandyCutz cancels, you receive a full <strong class="text-theme-text">100% refund including payment gateway fees</strong>.
              </p>
            </div>
          </div>

          <!-- Policy Breakdown -->
          <div class="rounded-3xl border border-theme-border bg-theme-surface p-6 sm:p-8 space-y-6 shadow-sm">
            <div>
              <h2 class="font-display text-2xl font-bold text-gold mb-2">1. Payment Processing Fees &amp; Claim Window</h2>
              <p class="text-sm text-theme-muted leading-relaxed">
                When paying online via Paystack (Card, USSD, or online channel), Paystack processing charges are itemised separately at checkout.
                <span v-if="policy.refund_paystack_fee_policy === 'salon_absorbs_fee'">
                  Under our current policy, eligible cancellations include the Paystack processing charge in the refunded amount.
                </span>
                <span v-else>
                  For customer-initiated cancellations, refunds apply to the service price portion only and third-party gateway processing charges are non-refundable.
                </span>
                Bank transfers to the salon account carry zero gateway fee. Standard refund claims must be submitted within <strong class="text-theme-text">{{ policy.refund_window_days_after_payment || 30 }} days</strong> of payment.
              </p>
            </div>

            <div>
              <h2 class="font-display text-2xl font-bold text-gold mb-2">2. Late Cancellations &amp; Compassionate Review</h2>
              <p class="text-sm text-theme-muted leading-relaxed">
                Cancellations made under <strong class="text-theme-text">{{ policy.refund_partial_hours }} hours</strong> before the scheduled slot do not qualify for an automatic refund.
                <span v-if="policy.refund_compassionate_enabled">
                  However, you may submit a <strong class="text-theme-text">Compassionate Refund Request</strong> directly from your bookings page for Admin review<span v-if="policy.refund_require_evidence_for_compassionate"> (supporting documentation required)</span>.
                </span>
              </p>
            </div>

            <div>
              <h2 class="font-display text-2xl font-bold text-gold mb-2">3. Review Workflow &amp; Payout SLA</h2>
              <p class="text-sm text-theme-muted leading-relaxed">
                Your assigned barber reviews the booking note for your request, and CandyCutz Administration makes the final refund approval and payout decision. Approved Paystack payments are reversed automatically to your original payment method; approved bank transfer refunds are remitted to your encrypted destination bank account within <strong class="text-theme-text">{{ policy.refund_sla_hours }} hours</strong>.
              </p>
            </div>

            <div class="pt-4 border-t border-theme-border flex flex-wrap items-center justify-between gap-4">
              <p class="text-xs text-theme-muted">
                All payout bank details and compassionate evidence files are encrypted at rest and in transit.
              </p>
              <RouterLink
                to="/customer/dashboard/bookings"
                class="inline-flex items-center rounded-xl bg-gold px-4 py-2.5 text-xs font-bold text-obsidian hover:brightness-110 transition-all"
              >
                Manage My Bookings
              </RouterLink>
            </div>
          </div>
        </template>
      </div>
    </section>
  </PublicLayout>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import PublicLayout from '@/core/layouts/PublicLayout.vue'
import PageHero from '@/shared/ui/PageHero.vue'
import { refundApi } from '@/features/refunds/api/refundApi'

const loading = ref(true)
const policy = ref({
  refund_full_hours: 24,
  refund_partial_hours: 6,
  refund_partial_percent: 50,
  refund_compassionate_enabled: true,
  refund_sla_hours: 48,
  refund_require_evidence_for_compassionate: true,
  refund_paystack_fee_policy: 'customer_bears_fee',
  refund_window_days_after_payment: 30,
})

onMounted(async () => {
  try {
    const res = await refundApi.getPublicPolicy()
    if (res && typeof res === 'object') {
      policy.value = { ...policy.value, ...res }
    }
  } catch (err) {
    console.warn('Using default refund policy preview values:', err)
  } finally {
    loading.value = false
  }
})
</script>
