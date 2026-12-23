<template>
  <header
    class="relative w-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm space-y-4"
    style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
  >
    <div class="flex flex-col gap-3.5 lg:flex-row lg:items-start lg:justify-between min-w-0">
      <!-- Title & Live Meta -->
      <div class="space-y-2 min-w-0">
        <div class="flex flex-wrap items-center gap-2">
          <span
            class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10px] sm:text-[11px] font-bold uppercase tracking-widest border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/10 text-[var(--color-accent)]"
          >
            <span class="h-1.5 w-1.5 rounded-full bg-[var(--color-accent)]" aria-hidden="true"></span>
            <span>Executive Dossier</span>
          </span>
          <span class="inline-flex items-center gap-1 rounded-full border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 py-0.5 text-[10px] sm:text-[11px] font-medium text-[var(--color-text-muted)] tabular-nums">
            <ClockIcon class="h-3 w-3 shrink-0" aria-hidden="true" />
            <span>{{ currentTime }}</span>
          </span>
          <span v-if="lastRefreshed" class="text-[11px] text-[var(--color-text-muted)] tabular-nums">
            Updated {{ lastRefreshed }}
          </span>
        </div>

        <div>
          <h1 class="font-display text-xl sm:text-2xl lg:text-3xl font-semibold tracking-tight text-[var(--color-text-primary)] leading-tight">
            {{ title }} <span class="text-[var(--color-accent)]">{{ titleHighlight }}</span>
          </h1>
          <p
            class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] max-w-xl leading-snug"
            style="text-align: left; hyphens: none;"
          >
            {{ subtitle }}
          </p>
        </div>
      </div>

      <!-- Controls & Actions -->
      <div class="flex flex-col gap-2.5 w-full lg:w-auto lg:items-end min-w-0">
        <!-- Balanced 4-Column Range Selector -->
        <div class="grid grid-cols-4 gap-1 w-full lg:w-auto lg:inline-flex rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] p-1">
          <button
            v-for="option in safeRangeOptions"
            :key="option.value"
            type="button"
            @click="$emit('update:selectedRange', option.value)"
            :class="[
              'min-h-[34px] rounded-lg px-2 sm:px-3 py-1.5 text-[11px] sm:text-xs font-bold transition-colors cursor-pointer whitespace-nowrap text-center',
              selectedRange === option.value
                ? 'bg-[var(--color-accent)] text-white shadow-sm'
                : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]',
            ]"
          >
            <span class="sm:hidden">{{ option.shortLabel || compactRangeLabel(option) }}</span>
            <span class="hidden sm:inline">{{ option.label }}</span>
          </button>
        </div>

        <!-- Mobile 2-Column + Full-Width Primary CTA / Desktop Inline -->
        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 w-full lg:w-auto">
          <router-link
            :to="analyticsRoute"
            class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-3 py-2 text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40 hover:text-[var(--color-accent)] transition-colors whitespace-nowrap"
          >
            <ChartBarSquareIcon class="h-4 w-4 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
            <span>Live Analytics</span>
          </router-link>

          <button
            type="button"
            @click="$emit('export-csv')"
            :disabled="loading"
            class="inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-3 py-2 text-xs font-semibold text-[var(--color-text-primary)] hover:border-emerald-500/40 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors disabled:opacity-50 cursor-pointer whitespace-nowrap"
            title="Export report dataset as CSV spreadsheet"
          >
            <TableCellsIcon class="h-4 w-4 text-emerald-500 shrink-0" aria-hidden="true" />
            <span>Export CSV</span>
          </button>

          <button
            type="button"
            @click="$emit('print')"
            class="hidden md:inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-3 py-2 text-xs font-semibold text-[var(--color-text-primary)] hover:border-sky-500/40 hover:text-sky-600 dark:hover:text-sky-400 transition-colors cursor-pointer whitespace-nowrap"
            title="Print official report document"
          >
            <PrinterIcon class="h-4 w-4 text-sky-500 shrink-0" aria-hidden="true" />
            <span>Print</span>
          </button>

          <button
            type="button"
            @click="handleGenerate"
            :disabled="loading"
            class="col-span-2 sm:col-span-1 inline-flex min-h-[42px] sm:min-h-[40px] items-center justify-center gap-2 rounded-xl bg-[var(--color-accent)] px-4 py-2 text-xs font-bold text-white shadow-sm shadow-[var(--color-accent)]/20 hover:brightness-110 active:scale-[0.98] transition-all disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer whitespace-nowrap"
          >
            <DocumentArrowDownIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
            <span>Generate PDF</span>
          </button>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import {
  ClockIcon,
  DocumentArrowDownIcon,
  ChartBarSquareIcon,
  TableCellsIcon,
  PrinterIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps({
  loading: { type: Boolean, default: false },
  selectedRange: { type: String, required: true },
  rangeOptions: { type: Array, default: () => [] },
  lastRefreshed: { type: String, default: null },
  theme: { type: String, default: 'admin' },
  title: { type: String, default: 'Operational' },
  titleHighlight: { type: String, default: 'Reports' },
  subtitle: {
    type: String,
    default: 'Official financial ledger, barber throughput, and client retention summaries ready for export.',
  },
});

const emit = defineEmits(['update:selectedRange', 'generate', 'export', 'export-csv', 'print']);

const defaultRanges = [
  { label: '7 Days', shortLabel: '7D', value: '7d' },
  { label: '30 Days', shortLabel: '30D', value: '30d' },
  { label: 'This Month', shortLabel: 'Month', value: 'month' },
  { label: 'All Time', shortLabel: 'All', value: 'all' },
];

const safeRangeOptions = computed(() => {
  return props.rangeOptions && props.rangeOptions.length > 0 ? props.rangeOptions : defaultRanges;
});

function compactRangeLabel(option) {
  const map = { '7d': '7D', '30d': '30D', month: 'Month', all: 'All' };
  return map[option?.value] || option?.label || '';
}

const analyticsRoute = computed(() => {
  return props.theme === 'gold' ? '/barber/analytics' : '/admin/analytics';
});

const handleGenerate = () => {
  emit('generate');
  emit('export');
};

const currentTime = ref('');

const updateClock = () => {
  const now = new Date();
  currentTime.value = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

let clockInterval = null;

onMounted(() => {
  updateClock();
  clockInterval = setInterval(updateClock, 1000);
});

onUnmounted(() => {
  if (clockInterval) {
    clearInterval(clockInterval);
  }
});
</script>
