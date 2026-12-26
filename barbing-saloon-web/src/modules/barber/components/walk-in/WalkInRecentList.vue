<template>
  <section
    class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden"
    data-test="walkin-recent-list"
  >
    <!-- Header -->
    <div class="border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5 space-y-3">
      <div class="flex items-center justify-between gap-2">
        <h3 class="font-display text-sm sm:text-base font-semibold text-[var(--color-text-primary)] flex items-center gap-2">
          <ClockIcon class="h-4.5 w-4.5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
          <span>Today&apos;s Walk-Ins</span>
          <span class="rounded-md bg-[var(--color-bg-tertiary)] border border-[var(--color-border)] px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-[var(--color-text-muted)]">
            {{ logCounts.all }}
          </span>
        </h3>

        <component
          :is="hasRouter ? 'router-link' : 'a'"
          :to="hasRouter ? '/barber/appointments' : undefined"
          :href="hasRouter ? undefined : '/barber/appointments'"
          class="text-xs font-semibold text-[var(--color-accent)] hover:underline whitespace-nowrap"
        >
          View All →
        </component>
      </div>

      <!-- Filter Pills -->
      <div class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar">
        <button
          v-for="tab in filterTabs"
          :key="tab.key"
          type="button"
          :data-test="`walkin-log-filter-${tab.key}`"
          @click="$emit('update:logFilter', tab.key)"
          class="shrink-0 min-h-[30px] px-2.5 py-1 rounded-xl border text-[11px] font-semibold inline-flex items-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            logFilter === tab.key
              ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-foreground)]'
              : 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>{{ tab.label }}</span>
          <span
            class="rounded px-1 py-0.5 text-[10px] font-bold tabular-nums leading-none"
            :class="logFilter === tab.key ? 'bg-black/20 text-[var(--color-accent-foreground)]' : 'bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]'"
          >
            {{ logCounts[tab.key] ?? 0 }}
          </span>
        </button>
      </div>
    </div>

    <!-- List Body -->
    <div class="p-3.5 sm:p-4">
      <div
        v-if="recentWalkIns.length === 0"
        class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40 px-4 py-6 text-center"
      >
        <p class="text-xs font-medium text-[var(--color-text-muted)]" style="text-align: center; hyphens: none;">
          No walk-in bookings match this filter yet.
        </p>
      </div>

      <div v-else class="space-y-2.5">
        <article
          v-for="walkIn in recentWalkIns"
          :key="walkIn.id"
          data-test="walkin-log-card"
          class="p-3 sm:p-3.5 rounded-2xl border transition-colors space-y-2.5"
          :class="getCardSurfaceClasses(walkIn)"
        >
          <div class="flex items-start justify-between gap-2.5 min-w-0">
            <div class="flex items-start gap-2.5 min-w-0 flex-1">
              <span class="px-2 py-1 rounded-lg bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 text-[11px] font-mono font-bold text-[var(--color-accent)] shrink-0">
                {{ walkIn.walk_in_counter || `#${walkIn.id}` }}
              </span>
              <div class="min-w-0 flex-1">
                <p
                  class="text-xs sm:text-sm font-bold text-[var(--color-text-primary)] truncate"
                  style="text-align: left; hyphens: none;"
                >
                  {{ walkIn.client_name || walkIn.customer?.name || walkIn.customer_name || 'Walk-In' }}
                </p>
                <p
                  class="text-[11px] text-[var(--color-text-secondary)] truncate"
                  style="text-align: left; hyphens: none;"
                >
                  {{ walkIn.service?.name || 'Walk-In Cut' }} · {{ (walkIn.appointment_time || '').substring(0, 5) }}
                </p>
              </div>
            </div>

            <p
              class="text-xs sm:text-sm font-bold text-[var(--color-accent)] font-mono tabular-nums shrink-0"
              style="text-align: right; hyphens: none;"
            >
              ₦{{ Number(walkIn.grand_total || walkIn.service?.price || walkIn.total_price || walkIn.price || 0).toLocaleString() }}
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-1.5">
            <span
              class="inline-block text-[9px] uppercase tracking-wider font-bold px-1.5 py-0.5 rounded-md border"
              :class="getStatusPillClasses(walkIn.status)"
            >
              {{ formatStatusLabel(walkIn.status) }}
            </span>
            <span
              class="inline-block text-[9px] uppercase tracking-wider font-bold px-1.5 py-0.5 rounded-md border"
              :class="
                walkIn.payment_status === 'paid'
                  ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/25'
                  : 'bg-amber-500/15 text-amber-800 dark:text-amber-300 border-amber-500/30'
              "
            >
              {{ formatPaymentBadge(walkIn) }}
            </span>
          </div>

          <p
            v-if="hasCustomNote(walkIn)"
            class="text-[11px] text-[var(--color-text-secondary)] bg-white/50 dark:bg-black/20 rounded-lg px-2.5 py-1.5"
            style="text-align: left; hyphens: none;"
          >
            <span class="font-semibold text-[var(--color-text-primary)]">Note:</span> {{ walkIn.notes }}
          </p>

          <!-- Settlement Picker or Action Buttons -->
          <div
            v-if="walkIn.payment_status !== 'paid' || (walkIn.status !== 'completed' && walkIn.status !== 'cancelled' && walkIn.status !== 'no_show')"
            class="pt-2 border-t border-black/10 dark:border-white/10 space-y-2"
          >
            <!-- Inline Method Picker when Collecting Payment -->
            <div
              v-if="collectingForId === walkIn.id && walkIn.payment_status !== 'paid'"
              data-test="collect-method-picker"
              class="flex flex-wrap items-center justify-between gap-1.5 rounded-xl bg-white/75 dark:bg-black/30 p-2 border border-emerald-500/30"
            >
              <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 pl-1">
                Collect via:
              </span>
              <div class="flex items-center gap-1.5">
                <button
                  v-for="method in settlementMethods"
                  :key="method.key"
                  type="button"
                  :data-test="`collect-method-${method.key}`"
                  :disabled="settlingId === walkIn.id"
                  @click="selectSettlementMethod(walkIn.id, method.key)"
                  class="min-h-[30px] px-2.5 py-1 rounded-lg bg-emerald-600 text-white hover:brightness-110 text-[10px] font-bold uppercase tracking-wider cursor-pointer disabled:opacity-50"
                >
                  {{ method.label }}
                </button>
                <button
                  type="button"
                  @click="collectingForId = null"
                  aria-label="Cancel payment picker"
                  class="min-h-[30px] px-2 py-1 rounded-lg border border-[var(--color-border)] text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)] text-xs font-bold cursor-pointer"
                >
                  ×
                </button>
              </div>
            </div>

            <div class="flex items-center justify-end gap-2">
              <button
                v-if="walkIn.payment_status !== 'paid'"
                type="button"
                data-test="collect-payment-trigger"
                :disabled="settlingId === walkIn.id"
                @click="collectingForId = collectingForId === walkIn.id ? null : walkIn.id"
                class="min-h-[34px] px-3 py-1 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/35 text-emerald-800 dark:text-emerald-300 text-[11px] font-bold cursor-pointer disabled:opacity-50"
              >
                {{ settlingId === walkIn.id ? 'Saving...' : 'Collect Payment' }}
              </button>

              <button
                v-if="walkIn.status !== 'completed' && walkIn.status !== 'cancelled' && walkIn.status !== 'no_show'"
                type="button"
                data-test="complete-walkin-btn"
                :disabled="settlingId === walkIn.id"
                @click="$emit('complete', walkIn.id)"
                class="min-h-[34px] px-3 py-1 rounded-xl bg-[var(--color-accent)]/15 hover:bg-[var(--color-accent)]/25 border border-[var(--color-accent)]/35 text-[var(--color-accent)] text-[11px] font-bold cursor-pointer disabled:opacity-50"
              >
                Complete Cut
              </button>
            </div>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, getCurrentInstance, ref } from 'vue';
import { ClockIcon } from '@heroicons/vue/24/outline';

defineProps({
  recentWalkIns: { type: Array, default: () => [] },
  logFilter: { type: String, default: 'all' },
  logCounts: {
    type: Object,
    default: () => ({ all: 0, unpaid: 0, active: 0, completed: 0 }),
  },
  settlingId: { type: [Number, String], default: null },
});

const emit = defineEmits(['mark-paid', 'complete', 'update:logFilter']);

const instance = getCurrentInstance();
const hasRouter = computed(() => Boolean(instance?.appContext?.config?.globalProperties?.$router));

const collectingForId = ref(null);

const filterTabs = [
  { key: 'all', label: 'All' },
  { key: 'unpaid', label: 'Unpaid' },
  { key: 'active', label: 'Active' },
  { key: 'completed', label: 'Done' },
];

const settlementMethods = [
  { key: 'cash', label: 'Cash' },
  { key: 'pos', label: 'POS' },
  { key: 'transfer', label: 'Transfer' },
];

function selectSettlementMethod(walkInId, method) {
  collectingForId.value = null;
  emit('mark-paid', walkInId, method);
}

function getCardSurfaceClasses(walkIn) {
  if (walkIn.status === 'cancelled' || walkIn.status === 'no_show') {
    return 'bg-slate-100/80 border-slate-300/70 dark:bg-slate-500/[0.08] dark:border-slate-500/25';
  }
  if (walkIn.payment_status !== 'paid') {
    return 'bg-amber-50/75 border-amber-300/70 dark:bg-amber-500/[0.09] dark:border-amber-500/30';
  }
  if (walkIn.status === 'completed') {
    return 'bg-emerald-50/70 border-emerald-300/60 dark:bg-emerald-500/[0.08] dark:border-emerald-500/25';
  }
  return 'bg-purple-50/70 border-purple-300/60 dark:bg-purple-500/[0.08] dark:border-purple-500/25';
}

function getStatusPillClasses(status) {
  if (status === 'completed') {
    return 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/25';
  }
  if (status === 'in_progress') {
    return 'bg-purple-500/12 text-purple-700 dark:text-purple-300 border-purple-500/25';
  }
  if (status === 'cancelled' || status === 'no_show') {
    return 'bg-slate-500/12 text-slate-600 dark:text-slate-400 border-slate-500/25';
  }
  return 'bg-sky-500/12 text-sky-700 dark:text-sky-300 border-sky-500/25';
}

function formatStatusLabel(status) {
  if (status === 'in_progress') return 'In Chair';
  if (status === 'confirmed') return 'Queued';
  if (status === 'completed') return 'Done';
  return (status || 'Active').replaceAll('_', ' ');
}

function formatPaymentBadge(walkIn) {
  if (walkIn.payment_status !== 'paid') return 'UNPAID';
  const method = String(walkIn.payment_method || '').toLowerCase();
  if (['cash', 'pos', 'transfer'].includes(method)) {
    return `PAID · ${method.toUpperCase()}`;
  }
  return 'PAID';
}

function hasCustomNote(walkIn) {
  const note = String(walkIn.notes || '').trim();
  return Boolean(note) && !/^Walk-in #\d+$/i.test(note);
}
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
  display: none;
}
.hide-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
