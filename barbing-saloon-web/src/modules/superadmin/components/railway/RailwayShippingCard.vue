<template>
  <section
    data-test="railway-shipping-section"
    class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden w-full min-w-0"
  >
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-amber-500/12 border border-amber-500/25 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
          <RocketLaunchIcon class="h-4.5 w-4.5" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base font-semibold text-[var(--color-text-primary)] truncate">
            Railway Shipments
          </h2>
          <p class="text-[11px] text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
            Count of releases shipped to Railway across services
          </p>
        </div>
      </div>

      <span
        data-test="shipping-total-pill"
        class="rounded-lg border border-amber-500/30 bg-amber-500/12 px-2.5 py-1 text-[11px] font-mono font-bold tabular-nums text-amber-800 dark:text-amber-300 shrink-0"
      >
        {{ totalLabel }} shipped
      </span>
    </div>

    <div class="p-4 sm:p-5 space-y-4">
      <div
        v-if="!hasShipments"
        data-test="shipping-empty-state"
        class="rounded-xl border border-dashed border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/40 p-6 text-center"
      >
        <p class="text-xs font-medium text-[var(--color-text-muted)]" style="text-align: center; hyphens: none;">
          No Railway deployments recorded for this project yet.
        </p>
      </div>

      <template v-else>
        <!-- 4-Tile Release Counter Grid -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3 w-full min-w-0">
          <div
            data-test="shipping-kpi-total"
            class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/45 p-3 min-w-0"
          >
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Total Shipped
            </p>
            <p class="mt-0.5 text-lg sm:text-2xl font-mono font-bold text-[var(--color-text-primary)] tabular-nums" style="text-align: left; hyphens: none;">
              {{ totalLabel }}
            </p>
            <p class="text-[11px] leading-tight text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              {{ completedCount }} delivered · {{ failedCount }} failed
            </p>
          </div>

          <div
            data-test="shipping-kpi-7d"
            class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/45 p-3 min-w-0"
          >
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Last 7 Days
            </p>
            <p class="mt-0.5 text-lg sm:text-2xl font-mono font-bold text-sky-600 dark:text-sky-400 tabular-nums" style="text-align: left; hyphens: none;">
              {{ Number(shippingStats.last_7d_ships ?? 0) }}
            </p>
            <p class="text-[11px] leading-tight text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              {{ Number(shippingStats.today_ships ?? 0) }} shipped today
            </p>
          </div>

          <div
            data-test="shipping-kpi-30d"
            class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/45 p-3 min-w-0"
          >
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Last 30 Days
            </p>
            <p class="mt-0.5 text-lg sm:text-2xl font-mono font-bold text-purple-600 dark:text-purple-400 tabular-nums" style="text-align: left; hyphens: none;">
              {{ Number(shippingStats.last_30d_ships ?? 0) }}
            </p>
            <p class="text-[11px] leading-tight text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              {{ Number(shippingStats.this_month_ships ?? 0) }} this month
            </p>
          </div>

          <div
            data-test="shipping-kpi-rate"
            class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/45 p-3 min-w-0"
          >
            <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
              Delivery Rate
            </p>
            <p class="mt-0.5 text-lg sm:text-2xl font-mono font-bold text-emerald-600 dark:text-emerald-400 tabular-nums" style="text-align: left; hyphens: none;">
              {{ rateDisplay }}
            </p>
            <p class="text-[11px] leading-tight text-[var(--color-text-muted)] truncate" style="text-align: left; hyphens: none;">
              Last: {{ shippingStats.last_shipped_service || '—' }}<span v-if="lastShippedShort"> · {{ lastShippedShort }}</span>
            </p>
          </div>
        </div>

        <!-- 14-Day Cadence & Per-Service Breakdown -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start min-w-0">
          <!-- 14-Day Daily Shipping Cadence -->
          <div
            v-if="dailyTrend.length > 0"
            data-test="shipping-cadence-chart"
            class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/35 p-3.5 space-y-2.5 min-w-0"
          >
            <div class="flex items-center justify-between gap-2 text-[11px]">
              <span class="font-bold uppercase tracking-wider text-[var(--color-text-muted)]">
                14-Day Release Cadence
              </span>
              <span class="font-mono text-[10px] text-[var(--color-text-muted)]">
                Peak {{ maxDailyShips }}/day
              </span>
            </div>

            <div class="h-20 flex items-end gap-1 sm:gap-1.5 pt-2">
              <div
                v-for="day in dailyTrend"
                :key="day.date"
                :title="`${day.label}: ${day.total} ship(s)${day.failed ? `, ${day.failed} failed` : ''}`"
                class="flex-1 h-full flex flex-col justify-end min-w-0"
              >
                <div
                  class="w-full rounded-t-sm transition-all"
                  :class="barClasses(day)"
                  :style="{ height: barHeight(day.total) }"
                ></div>
              </div>
            </div>

            <div class="flex items-center justify-between text-[10px] font-mono text-[var(--color-text-muted)] pt-0.5">
              <span>{{ dailyTrend[0]?.label }}</span>
              <span>{{ dailyTrend[Math.floor(dailyTrend.length / 2)]?.label }}</span>
              <span>Today</span>
            </div>
          </div>

          <!-- Shipments by Service -->
          <div
            v-if="byService.length > 0"
            data-test="shipping-by-service"
            class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/35 p-3.5 space-y-2.5 min-w-0"
            :class="{ 'lg:col-span-2': dailyTrend.length === 0 }"
          >
            <div class="flex items-center justify-between gap-2 text-[11px]">
              <span class="font-bold uppercase tracking-wider text-[var(--color-text-muted)]">
                Shipments by Service
              </span>
              <span class="font-mono text-[10px] text-[var(--color-text-muted)]">
                {{ byService.length }} services
              </span>
            </div>

            <div class="space-y-2.5">
              <div
                v-for="row in byService"
                :key="row.service_id || row.service_name"
                data-test="shipping-service-row"
                class="space-y-1 min-w-0"
              >
                <div class="flex items-center justify-between gap-2 min-w-0">
                  <span class="text-xs font-bold text-[var(--color-text-primary)] truncate">
                    {{ row.service_name }}
                  </span>
                  <div class="flex items-center gap-1.5 shrink-0 font-mono text-[11px]">
                    <span
                      v-if="row.failed_ships > 0"
                      class="px-1.5 py-0.5 rounded bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25 text-[10px] font-bold"
                    >
                      {{ row.failed_ships }} failed
                    </span>
                    <span class="font-bold text-[var(--color-text-primary)]">
                      {{ row.total_ships }} {{ row.total_ships === 1 ? 'ship' : 'ships' }}
                    </span>
                    <span class="text-[10px] text-[var(--color-text-muted)]">
                      ({{ Number(row.share_percent || 0).toFixed(0) }}%)
                    </span>
                  </div>
                </div>
                <div class="h-1.5 w-full rounded-full bg-[var(--color-bg-secondary)] overflow-hidden">
                  <div
                    class="h-full rounded-full bg-gradient-to-r from-amber-500 to-rose-500 transition-all"
                    :style="{ width: `${Math.min(100, Number(row.share_percent || 0))}%` }"
                  ></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { RocketLaunchIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  shippingStats: { type: Object, default: () => ({}) },
});

const totalCount = computed(() => Number(props.shippingStats?.total_ships ?? 0));
const hasShipments = computed(() => totalCount.value > 0);
const totalLabel = computed(() => (
  props.shippingStats?.has_more ? `${totalCount.value}+` : String(totalCount.value)
));
const completedCount = computed(() => Number(props.shippingStats?.completed_ships ?? 0));
const failedCount = computed(() => Number(props.shippingStats?.failed_ships ?? 0));

const rateDisplay = computed(() => {
  const rate = props.shippingStats?.success_rate_percent;
  return rate === null || rate === undefined ? '—' : `${Number(rate).toFixed(1)}%`;
});

const lastShippedShort = computed(() => {
  const raw = props.shippingStats?.last_shipped_at;
  if (!raw) return '';
  const d = new Date(raw);
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
});

const dailyTrend = computed(() => (
  Array.isArray(props.shippingStats?.daily_trend) ? props.shippingStats.daily_trend : []
));

const byService = computed(() => (
  Array.isArray(props.shippingStats?.by_service) ? props.shippingStats.by_service : []
));

const maxDailyShips = computed(() => {
  const counts = dailyTrend.value.map((d) => Number(d?.total ?? 0));
  return Math.max(1, ...counts);
});

function barHeight(count) {
  const n = Number(count || 0);
  if (n <= 0) return '4px';
  const pct = Math.max(16, Math.round((n / maxDailyShips.value) * 100));
  return `${pct}%`;
}

function barClasses(day) {
  if (Number(day?.total || 0) <= 0) {
    return 'bg-[var(--color-border)] opacity-60';
  }
  if (Number(day?.failed || 0) > 0) {
    return 'bg-rose-500/85 dark:bg-rose-400/85';
  }
  return 'bg-emerald-500/85 dark:bg-emerald-400/85';
}
</script>
