<template>
  <BarberLayout>
    <section class="space-y-3.5 sm:space-y-5 lg:space-y-6 pb-4 sm:pb-8 animate-fade-in w-full min-w-0">
      <!-- Compact Mobile-First Header -->
      <div
        class="relative w-full min-w-0 overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm space-y-3.5 sm:space-y-4"
        style="background-image: radial-gradient(circle at 96% 4%, rgba(245, 158, 11, 0.08), transparent 52%);"
      >
        <div class="flex items-start justify-between gap-3 min-w-0">
          <div class="min-w-0 flex-1">
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[var(--color-accent)]/10 border border-[var(--color-accent)]/25 mb-2">
              <PresentationChartLineIcon class="h-3.5 w-3.5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
              <span class="text-[10px] font-bold text-[var(--color-accent)] tracking-widest uppercase">Telemetry &amp; Metrics</span>
            </div>
            <h1 class="text-xl sm:text-2xl lg:text-3xl font-display font-semibold text-[var(--color-text-primary)] leading-tight">
              Performance <span class="text-[var(--color-accent)]">Analytics</span>
            </h1>
            <p
              class="mt-1 text-xs sm:text-sm text-[var(--color-text-secondary)] max-w-xl leading-snug"
              style="text-align: left; hyphens: none;"
            >
              Revenue trends, completion rates, top services, and busiest chair days.
            </p>
          </div>

          <!-- Top-Right Compact Utility Controls -->
          <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <button
              type="button"
              @click="fetchAnalytics()"
              :disabled="loading"
              class="inline-flex min-h-[38px] min-w-[38px] sm:min-h-[40px] sm:px-3 items-center justify-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 py-1.5 text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 transition-colors disabled:opacity-50 cursor-pointer"
              data-test="refresh-analytics-btn"
              title="Refresh analytics"
              aria-label="Refresh analytics"
            >
              <ArrowPathIcon class="h-4 w-4 text-[var(--color-accent)] shrink-0" :class="loading ? 'animate-spin' : ''" aria-hidden="true" />
              <span class="hidden sm:inline">Refresh</span>
            </button>

            <router-link
              to="/barber/reports"
              class="inline-flex min-h-[38px] sm:min-h-[40px] items-center justify-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2.5 sm:px-3 py-1.5 text-xs font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/50 hover:text-[var(--color-accent)] transition-colors whitespace-nowrap"
            >
              <DocumentChartBarIcon class="h-4 w-4 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
              <span class="hidden xs:inline">Reports</span>
            </router-link>
          </div>
        </div>

        <!-- Balanced 4-Column Segmented Range Bar -->
        <div class="pt-3 border-t border-[var(--color-border-subtle)] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
          <div class="grid grid-cols-4 gap-1 w-full lg:w-auto lg:inline-flex bg-[var(--color-bg-tertiary)] p-1 rounded-xl border border-[var(--color-border)]">
            <button
              v-for="r in ranges"
              :key="r.value"
              type="button"
              @click="setRange(r.value)"
              class="min-h-[34px] px-2 sm:px-3.5 py-1.5 rounded-lg text-[11px] sm:text-xs font-bold uppercase tracking-wider transition-colors cursor-pointer whitespace-nowrap text-center"
              :class="
                range === r.value
                  ? 'bg-[var(--color-accent)] text-white shadow-sm'
                  : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
              "
              :data-test="`analytics-range-${r.value}`"
            >
              <span class="sm:hidden">{{ r.shortLabel }}</span>
              <span class="hidden sm:inline">{{ r.label }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Loading Skeleton -->
      <div v-if="loading" class="grid gap-2.5 sm:gap-4 grid-cols-2 lg:grid-cols-4">
        <div v-for="i in 4" :key="i" class="h-24 sm:h-28 rounded-2xl bg-[var(--color-bg-secondary)] animate-pulse border border-[var(--color-border)]"></div>
      </div>

      <!-- Error State -->
      <div
        v-else-if="error"
        class="rounded-2xl border border-red-500/25 bg-red-500/5 p-6 sm:p-8 text-center space-y-3"
      >
        <p class="text-sm font-medium text-red-500 dark:text-red-400 text-center" style="text-align: center; hyphens: none;">
          Failed to load analytics data.
        </p>
        <button
          type="button"
          @click="fetchAnalytics()"
          class="inline-flex min-h-[40px] items-center justify-center rounded-xl bg-[var(--color-accent)] px-4 py-2 text-xs font-bold text-white hover:brightness-110 transition-all cursor-pointer"
        >
          Retry
        </button>
      </div>

      <template v-else>
        <!-- Stats Grid -->
        <div class="grid gap-2.5 sm:gap-4 grid-cols-2 lg:grid-cols-4 w-full min-w-0">
          <DashboardStatCard
            label="Total Revenue"
            :value="analytics.performance_metrics?.total_revenue || 0"
            :icon="BanknotesIcon"
            colorClass="text-emerald-500"
            prefix="₦"
          />

          <DashboardStatCard
            label="Clients Served"
            :value="analytics.performance_metrics?.clients_served || 0"
            :icon="UsersIcon"
            colorClass="text-blue-500"
          />

          <DashboardStatCard
            label="Completion Rate"
            :value="analytics.performance_metrics?.completion_rate || 0"
            :icon="CheckBadgeIcon"
            colorClass="text-indigo-500"
            suffix="%"
          />

          <DashboardStatCard
            label="Avg Rating"
            :value="formattedAvgRating"
            :icon="StarIcon"
            colorClass="text-amber-500"
            :formatNumber="false"
          />
        </div>

        <div class="grid gap-3.5 sm:gap-5 lg:grid-cols-3 min-w-0">
          <!-- Revenue Trends Chart -->
          <article class="lg:col-span-2 min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm">
            <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] mb-3 sm:mb-5">
              Revenue <span class="text-[var(--color-accent)]">Trends</span>
            </h2>
            <TrendsLineChart
              :trends="analytics.revenue_trends || []"
              valueKey="revenue"
              labelKey="month"
              tooltipPrefix="₦"
              emptyMessage="No revenue data available for this range."
            />
          </article>

          <!-- Status Breakdown Donut Chart -->
          <article class="min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm flex flex-col items-center">
            <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] mb-4 w-full text-left">
              Appointment <span class="text-[var(--color-accent)]">Status</span>
            </h2>

            <StatusDonutChart
              :donutSegments="donutSegments"
              :total="totalDonutCount"
              label="Total"
              containerClass="w-36 h-36 sm:w-44 sm:h-44"
            />

            <div class="w-full space-y-2 mt-2">
              <div v-for="legend in legendItems" :key="legend.label" class="flex items-center justify-between text-xs sm:text-sm">
                <div class="flex items-center gap-2 min-w-0">
                  <div class="w-2.5 h-2.5 rounded-full shrink-0" :class="legend.bgClass"></div>
                  <span class="text-[var(--color-text-secondary)] capitalize truncate">{{ legend.label.replace('_', ' ') }}</span>
                </div>
                <span class="font-bold text-[var(--color-text-primary)] tabular-nums shrink-0">{{ legend.count }}</span>
              </div>
              <p
                v-if="legendItems.length === 0"
                class="text-xs text-[var(--color-text-muted)] text-center pt-2"
                style="text-align: center; hyphens: none;"
              >
                No bookings recorded in this period.
              </p>
            </div>
          </article>
        </div>

        <div class="grid gap-3.5 sm:gap-5 lg:grid-cols-2 min-w-0">
          <!-- Top Services -->
          <article class="min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm">
            <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] mb-3.5 sm:mb-5">
              Top <span class="text-[var(--color-accent)]">Services</span>
            </h2>

            <!-- Mobile Card List -->
            <div class="sm:hidden space-y-2.5" v-if="analytics.top_services?.length">
              <div
                v-for="(service, idx) in analytics.top_services"
                :key="`mobile-${service.name}`"
                class="flex items-center justify-between gap-3 rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-bg-tertiary)]/55 p-3 min-w-0"
              >
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 text-xs font-bold text-[var(--color-accent)] tabular-nums">
                    #{{ idx + 1 }}
                  </span>
                  <div class="min-w-0">
                    <p class="text-xs font-semibold text-[var(--color-text-primary)] truncate" style="text-align: left; hyphens: none;">
                      {{ service.name }}
                    </p>
                    <p class="text-[11px] text-[var(--color-text-muted)] tabular-nums" style="text-align: left; hyphens: none;">
                      {{ service.count }} {{ service.count === 1 ? 'booking' : 'bookings' }}
                    </p>
                  </div>
                </div>
                <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 tabular-nums shrink-0">
                  ₦{{ Number(service.revenue).toLocaleString() }}
                </span>
              </div>
            </div>
            <p
              v-else
              class="sm:hidden py-6 text-center text-xs text-[var(--color-text-muted)]"
              style="text-align: center; hyphens: none;"
            >
              No service data available.
            </p>

            <!-- Desktop Table -->
            <div class="hidden sm:block overflow-x-auto custom-scrollbar rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40">
              <table class="w-full text-left text-sm">
                <thead class="bg-[var(--color-bg-tertiary)] text-[var(--color-text-muted)] border-b border-[var(--color-border)] text-xs uppercase tracking-wider">
                  <tr>
                    <th class="p-3.5 font-semibold">Service</th>
                    <th class="p-3.5 font-semibold text-center">Bookings</th>
                    <th class="p-3.5 font-semibold text-right">Revenue</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-border-subtle)]">
                  <tr v-for="service in analytics.top_services" :key="service.name" class="hover:bg-[var(--color-bg-tertiary)]/50 transition-colors">
                    <td class="p-3.5 font-medium text-[var(--color-text-primary)]">
                      <div class="flex items-center gap-2.5 min-w-0">
                        <div class="h-8 w-8 shrink-0 rounded-full bg-[var(--color-accent)]/10 flex items-center justify-center border border-[var(--color-accent)]/25 text-[var(--color-accent)]">
                          <SparklesIcon class="h-4 w-4" aria-hidden="true" />
                        </div>
                        <span class="truncate">{{ service.name }}</span>
                      </div>
                    </td>
                    <td class="p-3.5 text-center text-[var(--color-text-primary)] tabular-nums">{{ service.count }}</td>
                    <td class="p-3.5 text-right text-emerald-600 dark:text-emerald-400 font-semibold tabular-nums">₦{{ Number(service.revenue).toLocaleString() }}</td>
                  </tr>
                  <tr v-if="!analytics.top_services?.length">
                    <td colspan="3" class="p-8 text-center text-[var(--color-text-muted)] text-sm">No service data available.</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </article>

          <!-- Busiest Days Chart -->
          <article class="min-w-0 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm">
            <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] mb-3.5 sm:mb-5">
              Busiest <span class="text-[var(--color-accent)]">Days</span>
            </h2>
            <ProgressBarsChart
              :items="analytics.busiest_days || []"
              labelKey="day"
              valueKey="count"
              unit="appts"
              emptyMessage="No day data available."
              valueClass="text-[var(--color-accent)]"
              barClass="bg-gradient-to-r from-[var(--color-accent)] to-amber-400"
            />
          </article>
        </div>
      </template>
    </section>
  </BarberLayout>
</template>

<script setup>
import { computed, onMounted } from 'vue';
import BarberLayout from '@/portals/barber/layouts/BarberLayout.vue';
import {
  ArrowPathIcon,
  BanknotesIcon,
  UsersIcon,
  CheckBadgeIcon,
  DocumentChartBarIcon,
  StarIcon,
  SparklesIcon,
  PresentationChartLineIcon,
} from '@heroicons/vue/24/outline';
import { useDashboardAnalytics } from '../composables/useDashboardAnalytics';
import DashboardStatCard from '../components/DashboardStatCard.vue';
import TrendsLineChart from '../components/TrendsLineChart.vue';
import StatusDonutChart from '../components/StatusDonutChart.vue';
import ProgressBarsChart from '../components/ProgressBarsChart.vue';

const {
  analytics,
  loading,
  error,
  range,
  ranges,
  fetchAnalytics,
  setRange,
  legendItems,
  totalDonutCount,
  donutSegments,
} = useDashboardAnalytics('barber');

const formattedAvgRating = computed(() => {
  const raw = analytics.value?.performance_metrics?.avg_rating ?? analytics.value?.performance_metrics?.average_rating ?? 0;
  return Number(raw || 0).toFixed(1);
});

onMounted(() => {
  fetchAnalytics();
});
</script>
