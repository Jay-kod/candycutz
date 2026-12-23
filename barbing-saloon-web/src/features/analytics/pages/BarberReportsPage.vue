<template>
  <BarberLayout>
    <section class="space-y-3.5 sm:space-y-5 lg:space-y-6 animate-fade-in pb-4 sm:pb-8 w-full min-w-0">
      <ReportsHeader
        title="Operational"
        titleHighlight="Reports"
        subtitle="Comprehensive overview of revenue, performance, and trends."
        theme="gold"
        :lastRefreshed="lastRefreshed"
        :selectedRange="selectedRange"
        :rangeOptions="rangeOptions"
        :loading="loading"
        @update:selectedRange="setRange"
        @generate="showReportPreview = true"
        @export="showReportPreview = true"
        @export-csv="exportCsv"
        @print="showReportPreview = true"
      />

      <div v-if="loading" class="flex justify-center items-center py-20">
        <div class="h-12 w-12 rounded-full border-4 border-[var(--color-accent)]/20 border-t-[var(--color-accent)] animate-spin"></div>
      </div>

      <div
        v-else-if="error"
        class="rounded-2xl border border-red-500/25 bg-red-500/5 p-6 sm:p-8 text-center space-y-3"
      >
        <p class="text-sm font-medium text-red-500 dark:text-red-400 text-center" style="text-align: center; hyphens: none;">
          Failed to load operational report data.
        </p>
        <button
          type="button"
          @click="fetchAnalytics"
          class="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-[var(--color-accent)] px-4 py-2 text-xs font-bold text-white hover:brightness-110 transition-all cursor-pointer"
          data-test="retry-reports-btn"
        >
          Retry
        </button>
      </div>

      <template v-else>
        <BarberReportsKPICards
          :performanceMetrics="performanceMetrics"
        />

        <div class="grid gap-4 sm:gap-6 lg:grid-cols-1 min-w-0">
          <BarberReportsTopServices
            :topServices="topServices"
          />
        </div>

        <ReportsStatusBreakdown
          :statusBreakdown="statusBreakdown"
        />
      </template>
    </section>

    <!-- PDF Report Preview Modal -->
    <BarberReportsPDFPreview
      :show="showReportPreview"
      :performanceMetrics="performanceMetrics"
      :topServices="topServices"
      :statusBreakdown="statusBreakdown"
      :activeRangeLabel="activeRangeLabel"
      :selectedRange="selectedRange"
      @close="showReportPreview = false"
    />
  </BarberLayout>
</template>

<script setup>
import { onMounted } from 'vue';
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue';
import ReportsHeader from '../components/ReportsHeader.vue';
import BarberReportsKPICards from '../components/BarberReportsKPICards.vue';
import BarberReportsTopServices from '../components/BarberReportsTopServices.vue';
import ReportsStatusBreakdown from '../components/ReportsStatusBreakdown.vue';
import BarberReportsPDFPreview from '../components/BarberReportsPDFPreview.vue';

import { useBarberAnalytics } from '../composables/useBarberAnalytics';

const {
  loading,
  error,
  showReportPreview,
  selectedRange,
  rangeOptions,
  activeRangeLabel,
  lastRefreshed,
  performanceMetrics,
  topServices,
  statusBreakdown,
  setRange,
  fetchAnalytics,
  exportCsv,
} = useBarberAnalytics();

onMounted(() => {
  fetchAnalytics();
});
</script>
