<template>
  <article class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden min-w-0">
    <!-- Header Bar -->
    <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-[var(--color-border)] px-4 sm:px-5 py-3.5 sm:py-4 bg-[var(--color-bg-tertiary)]/55">
      <div class="flex items-center gap-2.5 min-w-0">
        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25 text-[var(--color-accent)] shrink-0">
          <ClockIcon class="h-4 w-4" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] leading-tight">
            Weekly Roster
          </h2>
          <p
            class="text-[11px] text-[var(--color-text-muted)]"
            style="text-align: left; hyphens: none;"
          >
            Toggle a day switch to open or close your chair.
          </p>
        </div>
      </div>

      <button
        type="button"
        data-test="copy-weekdays-btn"
        @click="$emit('apply-weekdays')"
        class="min-h-[36px] px-3 py-1.5 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] text-[11px] font-semibold text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/45 hover:text-[var(--color-accent)] transition-colors inline-flex items-center gap-1.5 whitespace-nowrap cursor-pointer"
        title="Copy Monday hours to Tuesday through Friday"
      >
        <DocumentDuplicateIcon class="h-3.5 w-3.5 shrink-0 text-[var(--color-accent)]" />
        <span>Copy Mon → Fri</span>
      </button>
    </div>

    <!-- 7 Day Tinted Rows -->
    <div class="p-3 sm:p-4 space-y-2.5">
      <div
        v-for="hour in workingHours"
        :key="hour.day_of_week"
        data-test="day-row"
        class="rounded-2xl border p-3.5 sm:p-4 transition-colors flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 min-w-0"
        :class="
          hour.is_closed
            ? 'bg-slate-100/85 border-slate-200/90 dark:bg-slate-800/45 dark:border-slate-600/35'
            : 'bg-emerald-50/75 border-emerald-200/80 dark:bg-emerald-950/25 dark:border-emerald-500/25'
        "
      >
        <!-- Left: Switch + Day Identity -->
        <div class="flex items-center justify-between sm:justify-start gap-3 min-w-0">
          <div class="flex items-center gap-3 min-w-0">
            <button
              type="button"
              role="switch"
              :aria-checked="!hour.is_closed"
              :aria-label="`Toggle ${dayName(hour.day_of_week)} open status`"
              data-test="toggle-day-closed"
              @click="hour.is_closed = !hour.is_closed"
              class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full border transition-colors cursor-pointer focus:outline-none"
              :class="
                hour.is_closed
                  ? 'border-slate-300 bg-slate-200 dark:border-slate-600 dark:bg-slate-700'
                  : 'border-emerald-500/40 bg-emerald-500'
              "
            >
              <span
                class="inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition-transform"
                :class="hour.is_closed ? 'translate-x-1' : 'translate-x-6'"
              />
            </button>

            <div class="min-w-0">
              <div class="flex items-center gap-1.5 flex-wrap">
                <span class="font-display text-sm sm:text-base font-semibold text-[var(--color-text-primary)]">
                  {{ dayName(hour.day_of_week) }}
                </span>
                <span
                  v-if="hour.day_of_week === todayDayOfWeek"
                  class="rounded-md bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[var(--color-accent)]"
                >
                  Today
                </span>
              </div>
              <p
                class="text-[11px] font-semibold"
                :class="hour.is_closed ? 'text-[var(--color-text-muted)]' : 'text-emerald-700 dark:text-emerald-400'"
                style="text-align: left; hyphens: none;"
              >
                {{ hour.is_closed ? 'Day Off / Closed' : 'Chair Open' }}
              </p>
            </div>
          </div>

          <span
            v-if="!hour.is_closed && shiftDuration(hour)"
            class="sm:hidden inline-flex items-center rounded-lg border border-[var(--color-border)] bg-white/75 dark:bg-black/25 px-2 py-0.5 font-mono text-[10px] font-bold text-[var(--color-text-secondary)] tabular-nums shrink-0"
          >
            {{ shiftDuration(hour) }}
          </span>
        </div>

        <!-- Right: Time Range Inputs or Closed Pill -->
        <div v-if="!hour.is_closed" class="grid grid-cols-[1fr_auto_1fr] sm:flex items-center gap-2 w-full sm:w-auto min-w-0">
          <input
            v-model="hour.open_time"
            type="time"
            :aria-label="`${dayName(hour.day_of_week)} opening time`"
            class="min-h-[40px] w-full sm:w-[118px] min-w-0 rounded-xl border border-[var(--color-border)] bg-white/80 dark:bg-black/25 px-2.5 sm:px-3 py-1.5 text-sm sm:text-xs font-mono font-semibold tabular-nums text-[var(--color-text-primary)] outline-none focus:border-[var(--color-accent)] transition-colors"
          />
          <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] text-center px-0.5">
            to
          </span>
          <input
            v-model="hour.close_time"
            type="time"
            :aria-label="`${dayName(hour.day_of_week)} closing time`"
            class="min-h-[40px] w-full sm:w-[118px] min-w-0 rounded-xl border border-[var(--color-border)] bg-white/80 dark:bg-black/25 px-2.5 sm:px-3 py-1.5 text-sm sm:text-xs font-mono font-semibold tabular-nums text-[var(--color-text-primary)] outline-none focus:border-[var(--color-accent)] transition-colors"
          />
          <span
            v-if="shiftDuration(hour)"
            class="hidden sm:inline-flex items-center rounded-lg border border-[var(--color-border)] bg-white/75 dark:bg-black/25 px-2 py-1 font-mono text-[10px] font-bold text-[var(--color-text-secondary)] tabular-nums shrink-0"
          >
            {{ shiftDuration(hour) }}
          </span>
        </div>

        <div v-else class="flex items-center justify-end">
          <span class="inline-flex items-center gap-1.5 rounded-xl border border-[var(--color-border)] bg-white/70 dark:bg-black/20 px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-[var(--color-text-muted)]">
            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
            <span>Closed</span>
          </span>
        </div>
      </div>
    </div>
  </article>
</template>

<script setup>
import { ClockIcon, DocumentDuplicateIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  workingHours: {
    type: Array,
    required: true,
  },
  dayName: {
    type: Function,
    required: true,
  },
  formatShiftDuration: {
    type: Function,
    default: null,
  },
});

defineEmits(['apply-weekdays']);

const todayDayOfWeek = new Date().getDay();

function shiftDuration(hour) {
  if (typeof props.formatShiftDuration === 'function') {
    return props.formatShiftDuration(hour.open_time, hour.close_time);
  }
  return '';
}
</script>
