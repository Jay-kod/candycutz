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

    <!-- 7 Day Tinted Cards -->
    <div class="p-3 sm:p-4 space-y-2.5">
      <ScheduleDayCard
        v-for="hour in workingHours"
        :key="hour.day_of_week"
        :hour="hour"
        :day-label="dayName(hour.day_of_week)"
        :is-today="hour.day_of_week === todayDayOfWeek"
        :duration-label="shiftDuration(hour)"
        @toggle="hour.is_closed = !hour.is_closed"
        @update:open-time="hour.open_time = $event"
        @update:close-time="hour.close_time = $event"
      />
    </div>
  </article>
</template>

<script setup>
import { ClockIcon, DocumentDuplicateIcon } from '@heroicons/vue/24/outline';
import ScheduleDayCard from './ScheduleDayCard.vue';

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
