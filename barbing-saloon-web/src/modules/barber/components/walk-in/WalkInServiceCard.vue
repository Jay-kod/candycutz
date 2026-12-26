<template>
  <section
    class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden"
    data-test="walkin-service-card"
  >
    <!-- Header -->
    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5 sm:py-4">
      <div class="flex items-center gap-3 min-w-0">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25">
          <ScissorsIcon class="h-4.5 w-4.5 text-[var(--color-accent)]" aria-hidden="true" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] truncate">
            Service &amp; Settlement
          </h2>
          <p class="text-[11px] font-medium text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
            Tap cut and payment option
          </p>
        </div>
      </div>

      <span
        v-if="selectedService"
        class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/12 px-2.5 py-1 text-[11px] font-bold text-[var(--color-accent)] font-mono tabular-nums"
      >
        ₦{{ Number(selectedService.price || 0).toLocaleString() }}
      </span>
    </div>

    <div class="p-4 sm:p-5 space-y-5">
      <!-- Service Picker -->
      <div class="space-y-3">
        <div class="flex items-center justify-between gap-2">
          <span class="text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
            1. Select Service <span class="text-[var(--color-accent)]">*</span>
          </span>
          <span class="text-[11px] font-semibold text-[var(--color-text-muted)] tabular-nums">
            {{ filteredServices.length }} available
          </span>
        </div>

        <div v-if="servicesList.length > 6 || categoryNames.length > 1" class="space-y-2.5">
          <div v-if="servicesList.length > 6" class="relative">
            <MagnifyingGlassIcon class="h-4 w-4 text-[var(--color-text-muted)] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
            <input
              v-model="searchQuery"
              type="search"
              data-test="service-search-input"
              placeholder="Search service..."
              class="w-full min-h-[40px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] pl-9 pr-3 py-1.5 text-base sm:text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
            />
          </div>

          <div
            v-if="categoryNames.length > 1"
            class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-0.5"
            role="tablist"
            aria-label="Service categories"
          >
            <button
              v-for="cat in ['all', ...categoryNames]"
              :key="cat"
              type="button"
              role="tab"
              :aria-selected="activeCategory === cat"
              @click="activeCategory = cat"
              class="shrink-0 min-h-[32px] px-2.5 py-1 rounded-xl border text-[11px] font-semibold transition-colors cursor-pointer whitespace-nowrap"
              :class="activeCategory === cat
                ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-foreground)]'
                : 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'"
            >
              {{ cat === 'all' ? 'All' : cat }}
            </button>
          </div>
        </div>

        <div
          v-if="filteredServices.length === 0"
          class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40 p-5 text-center"
        >
          <p class="text-xs font-medium text-[var(--color-text-muted)]" style="text-align: center; hyphens: none;">
            {{ servicesList.length === 0 ? 'No active services loaded.' : 'No services match your search.' }}
          </p>
        </div>

        <!-- Uniform 2-Column Service Tiles -->
        <div v-else class="grid grid-cols-2 gap-2">
          <button
            v-for="svc in filteredServices"
            :key="svc.id"
            type="button"
            data-test="service-option"
            :aria-pressed="Number(form.service_id) === Number(svc.id)"
            @click="$emit('update:service_id', Number(svc.id))"
            class="min-h-[68px] p-2.5 sm:p-3 rounded-xl border text-left flex flex-col justify-between gap-1.5 transition-colors cursor-pointer min-w-0"
            :class="Number(form.service_id) === Number(svc.id)
              ? 'bg-amber-50/90 border-amber-400/75 text-[var(--color-text-primary)] dark:bg-amber-500/15 dark:border-amber-400/60 ring-1 ring-amber-400/30'
              : 'bg-[var(--color-bg-tertiary)]/55 border-[var(--color-border)] text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40'"
          >
            <div class="flex items-start justify-between gap-1.5 min-w-0">
              <span class="text-xs sm:text-[13px] font-semibold leading-snug text-[var(--color-text-primary)] line-clamp-2 min-w-0">
                {{ svc.name }}
              </span>
              <span
                class="h-4.5 w-4.5 rounded-full shrink-0 flex items-center justify-center border transition-colors mt-0.5"
                :class="Number(form.service_id) === Number(svc.id)
                  ? 'border-amber-500 bg-amber-500 text-white dark:border-amber-400 dark:bg-amber-400 dark:text-slate-950'
                  : 'border-[var(--color-border)] bg-white/70 dark:bg-black/20 text-transparent'"
                aria-hidden="true"
              >
                <CheckIcon class="h-3 w-3 stroke-[2.5]" />
              </span>
            </div>

            <div class="flex items-center justify-between gap-1 text-[11px] pt-0.5">
              <span class="font-mono font-bold text-[var(--color-accent)] tabular-nums">
                ₦{{ Number(svc.price || 0).toLocaleString() }}
              </span>
              <span class="font-medium text-[var(--color-text-muted)] tabular-nums">
                {{ svc.duration_minutes || 30 }}m
              </span>
            </div>
          </button>
        </div>
      </div>

      <!-- 4-Way Settlement Mode Grid -->
      <div class="pt-4 border-t border-[var(--color-border-subtle)] space-y-2.5">
        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-text-muted)]">
          2. Payment Mode <span class="text-[var(--color-accent)]">*</span>
        </span>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <button
            v-for="opt in paymentOptions"
            :key="opt.key"
            type="button"
            :data-test="`payment-option-${opt.key}`"
            :aria-pressed="form.payment_method === opt.key"
            @click="$emit('update:payment_method', opt.key)"
            class="min-h-[54px] px-2.5 py-2 rounded-xl border text-left flex items-center gap-2.5 transition-colors cursor-pointer min-w-0"
            :class="getPaymentOptionClasses(opt.key)"
          >
            <span class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0 border" :class="getPaymentIconClasses(opt.key)">
              <component :is="opt.icon" class="h-4 w-4" aria-hidden="true" />
            </span>
            <span class="min-w-0 flex-1">
              <span class="block text-xs font-bold text-[var(--color-text-primary)] truncate">{{ opt.label }}</span>
              <span class="block text-[10px] font-medium text-[var(--color-text-muted)] truncate">{{ opt.hint }}</span>
            </span>
          </button>
        </div>
      </div>

      <!-- Chair Mode & Timing Row -->
      <div class="pt-4 border-t border-[var(--color-border-subtle)] grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-end">
        <div>
          <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-text-muted)] mb-2">
            Chair Status
          </span>
          <div class="grid grid-cols-2 p-1 rounded-xl bg-[var(--color-bg-tertiary)] border border-[var(--color-border)]">
            <button
              type="button"
              data-test="chair-mode-now"
              :aria-pressed="form.take_immediately !== false"
              @click="$emit('update:take_immediately', true)"
              class="min-h-[36px] px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
              :class="form.take_immediately !== false
                ? 'bg-purple-50/95 text-purple-800 border border-purple-300/75 dark:bg-purple-500/20 dark:text-purple-200 dark:border-purple-400/40 shadow-xs'
                : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'"
            >
              Seat Now
            </button>
            <button
              type="button"
              data-test="chair-mode-queue"
              :aria-pressed="form.take_immediately === false"
              @click="$emit('update:take_immediately', false)"
              class="min-h-[36px] px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
              :class="form.take_immediately === false
                ? 'bg-sky-50/95 text-sky-800 border border-sky-300/75 dark:bg-sky-500/20 dark:text-sky-200 dark:border-sky-400/40 shadow-xs'
                : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'"
            >
              Waiting Queue
            </button>
          </div>
        </div>

        <div>
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-text-muted)]">Date &amp; Time</span>
            <button type="button" data-test="set-now-btn" @click="$emit('set-now')" class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-accent)] hover:underline cursor-pointer">
              Snap to Now
            </button>
          </div>
          <div class="grid grid-cols-2 gap-2">
            <input
              :value="form.appointment_date"
              @input="$emit('update:appointment_date', $event.target.value)"
              type="date"
              aria-label="Walk-in date"
              class="w-full min-h-[40px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-2.5 py-1.5 text-base sm:text-xs font-medium text-[var(--color-text-primary)] outline-none focus:border-[var(--color-accent)] transition-colors"
            />
            <input
              :value="form.appointment_time"
              @input="$emit('update:appointment_time', $event.target.value)"
              type="time"
              aria-label="Walk-in time"
              class="w-full min-h-[40px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-2.5 py-1.5 text-base sm:text-xs font-medium font-mono text-[var(--color-text-primary)] outline-none focus:border-[var(--color-accent)] transition-colors"
            />
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue';
import { BanknotesIcon, BuildingLibraryIcon, CheckIcon, ClockIcon, CreditCardIcon, MagnifyingGlassIcon, ScissorsIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  form: { type: Object, required: true },
  servicesList: { type: Array, default: () => [] },
});

defineEmits(['update:service_id', 'update:appointment_date', 'update:appointment_time', 'update:payment_method', 'update:take_immediately', 'set-now']);

const activeCategory = ref('all');
const searchQuery = ref('');

const paymentOptions = [
  { key: 'cash', label: 'Cash', hint: 'Paid now', icon: BanknotesIcon },
  { key: 'pos', label: 'POS', hint: 'Card tap', icon: CreditCardIcon },
  { key: 'transfer', label: 'Transfer', hint: 'Bank alert', icon: BuildingLibraryIcon },
  { key: 'pending', label: 'Pay Later', hint: 'After cut', icon: ClockIcon },
];

const getServiceCategory = (svc) => svc?.category?.name || svc?.category_name || 'General';
const categoryNames = computed(() => [...new Set((props.servicesList || []).map(getServiceCategory))]);
const selectedService = computed(() => (props.form.service_id ? (props.servicesList || []).find((s) => Number(s.id) === Number(props.form.service_id)) || null : null));

const filteredServices = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  return (props.servicesList || []).filter((svc) => (activeCategory.value === 'all' || getServiceCategory(svc) === activeCategory.value) && (!q || String(svc.name || '').toLowerCase().includes(q)));
});

function getPaymentOptionClasses(key) {
  if (props.form.payment_method !== key) return 'bg-[var(--color-bg-tertiary)]/55 border-[var(--color-border)] hover:border-[var(--color-accent)]/40';
  return key === 'pending'
    ? 'bg-amber-50/90 border-amber-400/75 dark:bg-amber-500/15 dark:border-amber-400/60 ring-1 ring-amber-400/30'
    : 'bg-emerald-50/90 border-emerald-400/75 dark:bg-emerald-500/15 dark:border-emerald-400/60 ring-1 ring-emerald-400/30';
}

function getPaymentIconClasses(key) {
  if (props.form.payment_method !== key) return 'bg-[var(--color-bg-secondary)] border-[var(--color-border)] text-[var(--color-text-muted)]';
  return key === 'pending' ? 'bg-amber-500/15 border-amber-400/40 text-amber-700 dark:text-amber-400' : 'bg-emerald-500/15 border-emerald-400/40 text-emerald-700 dark:text-emerald-400';
}
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar { display: none; }
.hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>
