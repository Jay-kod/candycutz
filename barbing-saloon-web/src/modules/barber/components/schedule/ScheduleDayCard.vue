<template>
  <div
    data-test="day-row"
    class="rounded-2xl border p-3.5 sm:p-4 space-y-3 transition-colors min-w-0"
    :class="
      hour.is_closed
        ? 'bg-slate-100/85 border-slate-200/90 dark:bg-slate-800/45 dark:border-slate-600/35'
        : 'bg-emerald-50/75 border-emerald-200/80 dark:bg-emerald-950/25 dark:border-emerald-500/25'
    "
  >
    <!-- Top Row: Day Emblem + Identity + Tactile OPEN/OFF Toggle -->
    <div class="flex items-center justify-between gap-2.5 min-w-0">
      <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
        <div
          class="h-10 w-10 rounded-xl border flex items-center justify-center font-mono text-[11px] font-extrabold uppercase tracking-wider shrink-0 transition-colors"
          :class="
            hour.is_closed
              ? 'border-slate-300/80 bg-white/70 text-[var(--color-text-muted)] dark:border-slate-600/50 dark:bg-black/25'
              : 'border-emerald-300/80 bg-emerald-500/15 text-emerald-700 dark:border-emerald-500/35 dark:text-emerald-300'
          "
        >
          {{ monogram }}
        </div>

        <div class="min-w-0">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="font-display text-sm sm:text-base font-semibold text-[var(--color-text-primary)] leading-tight">
              {{ dayLabel }}
            </span>
            <span
              v-if="isToday"
              class="rounded-md bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 px-1.5 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-[var(--color-accent)]"
            >
              Today
            </span>
            <span
              v-if="!hour.is_closed && durationLabel"
              class="inline-flex items-center rounded-md border border-emerald-500/25 bg-white/75 dark:bg-black/25 px-1.5 py-0.5 font-mono text-[10px] font-bold text-emerald-700 dark:text-emerald-300 tabular-nums"
            >
              {{ durationLabel }}
            </span>
          </div>

          <p
            class="text-[11px] font-semibold leading-snug"
            :class="hour.is_closed ? 'text-[var(--color-text-muted)]' : 'text-emerald-700 dark:text-emerald-400'"
            style="text-align: left; hyphens: none;"
          >
            {{ hour.is_closed ? 'Day Off / Closed' : 'Chair Open' }}
          </p>
        </div>
      </div>

      <!-- Tactile Labeled Active / Non-Active Switch -->
      <button
        type="button"
        role="switch"
        :aria-checked="!hour.is_closed"
        :aria-label="`Toggle ${dayLabel} open status`"
        data-test="toggle-day-closed"
        @click="$emit('toggle')"
        class="day-switch relative inline-flex items-center w-[78px] h-[30px] p-[3px] rounded-full border shrink-0 transition-all duration-300 cursor-pointer select-none focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]"
        :class="
          hour.is_closed
            ? 'bg-slate-200/95 border-slate-300/90 dark:bg-slate-700/85 dark:border-slate-600 shadow-inner'
            : 'bg-gradient-to-r from-emerald-500 to-teal-500 border-emerald-400/70 shadow-sm'
        "
      >
        <span
          class="absolute left-2.5 text-[9px] font-extrabold uppercase tracking-[0.1em] text-white transition-all duration-200 pointer-events-none select-none"
          :class="!hour.is_closed ? 'opacity-100 translate-x-0' : 'opacity-0 -translate-x-1'"
        >
          OPEN
        </span>
        <span
          class="absolute right-2.5 text-[9px] font-extrabold uppercase tracking-[0.1em] text-slate-600 dark:text-slate-300 transition-all duration-200 pointer-events-none select-none"
          :class="hour.is_closed ? 'opacity-100 translate-x-0' : 'opacity-0 translate-x-1'"
        >
          OFF
        </span>

        <span
          class="relative z-10 flex items-center justify-center size-[22px] rounded-full bg-white shadow-sm transition-transform duration-300 ease-[cubic-bezier(0.34,1.56,0.64,1)] pointer-events-none"
          :class="!hour.is_closed ? 'translate-x-[48px]' : 'translate-x-0'"
        >
          <Check
            v-if="!hour.is_closed"
            class="size-3 text-emerald-600"
            :stroke-width="2.6"
            aria-hidden="true"
          />
          <Moon
            v-else
            class="size-3 text-slate-500"
            :stroke-width="2.2"
            aria-hidden="true"
          />
        </span>
      </button>
    </div>

    <!-- Bottom Zone: Morning Cloud & Evening Cloud Time Cards vs Closed Rest Banner -->
    <div v-if="!hour.is_closed" class="grid grid-cols-2 gap-2 sm:gap-2.5 w-full min-w-0">
      <!-- Morning / Open Tile -->
      <div
        data-test="morning-shift-card"
        class="rounded-xl border border-amber-200/85 dark:border-amber-500/25 bg-gradient-to-br from-amber-50/95 via-orange-50/70 to-sky-50/70 dark:from-amber-950/35 dark:via-orange-950/20 dark:to-sky-950/25 p-2.5 sm:p-3 space-y-2 min-w-0"
      >
        <div class="flex items-center justify-between gap-1.5 min-w-0">
          <div class="flex items-center gap-1.5 min-w-0">
            <span class="h-6 w-6 rounded-lg bg-amber-400/20 border border-amber-400/35 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
              <CloudSun class="w-3.5 h-3.5" aria-hidden="true" />
            </span>
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-800 dark:text-amber-300 truncate">
              Morning
            </span>
          </div>
          <span class="text-[9px] font-bold uppercase tracking-wider text-amber-700/80 dark:text-amber-400/80 shrink-0">
            Open
          </span>
        </div>

        <input
          :value="hour.open_time"
          @input="$emit('update:openTime', $event.target.value)"
          type="time"
          :aria-label="`${dayLabel} opening time`"
          class="min-h-[38px] w-full min-w-0 rounded-lg border border-amber-200/80 dark:border-amber-500/25 bg-white/85 dark:bg-black/30 px-2 sm:px-2.5 py-1 text-xs sm:text-sm font-mono font-bold tabular-nums text-[var(--color-text-primary)] outline-none focus:border-amber-500 transition-colors"
        />
      </div>

      <!-- Evening / Close Tile -->
      <div
        data-test="evening-shift-card"
        class="rounded-xl border border-indigo-200/85 dark:border-indigo-400/25 bg-gradient-to-br from-indigo-50/95 via-purple-50/65 to-slate-100/80 dark:from-indigo-950/40 dark:via-purple-950/25 dark:to-slate-900/40 p-2.5 sm:p-3 space-y-2 min-w-0"
      >
        <div class="flex items-center justify-between gap-1.5 min-w-0">
          <div class="flex items-center gap-1.5 min-w-0">
            <span class="h-6 w-6 rounded-lg bg-indigo-500/15 border border-indigo-400/35 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
              <CloudMoon class="w-3.5 h-3.5" aria-hidden="true" />
            </span>
            <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-800 dark:text-indigo-300 truncate">
              Evening
            </span>
          </div>
          <span class="text-[9px] font-bold uppercase tracking-wider text-indigo-700/80 dark:text-indigo-300/80 shrink-0">
            Close
          </span>
        </div>

        <input
          :value="hour.close_time"
          @input="$emit('update:closeTime', $event.target.value)"
          type="time"
          :aria-label="`${dayLabel} closing time`"
          class="min-h-[38px] w-full min-w-0 rounded-lg border border-indigo-200/80 dark:border-indigo-400/25 bg-white/85 dark:bg-black/30 px-2 sm:px-2.5 py-1 text-xs sm:text-sm font-mono font-bold tabular-nums text-[var(--color-text-primary)] outline-none focus:border-indigo-500 transition-colors"
        />
      </div>
    </div>

    <!-- Closed Rest Banner -->
    <div
      v-else
      data-test="closed-rest-banner"
      class="rounded-xl border border-dashed border-slate-300/80 dark:border-slate-600/50 bg-white/65 dark:bg-black/20 px-3 py-2 flex items-center justify-between gap-2"
    >
      <div class="flex items-center gap-2 min-w-0">
        <CloudMoon class="w-4 h-4 text-slate-400 shrink-0" aria-hidden="true" />
        <span class="text-xs font-medium text-[var(--color-text-muted)] truncate">
          Chair closed for bookings
        </span>
      </div>
      <span class="rounded-lg border border-slate-200/90 dark:border-slate-600/50 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] shrink-0">
        Closed
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Check, CloudMoon, CloudSun, Moon } from 'lucide-vue-next';

const props = defineProps({
  hour: {
    type: Object,
    required: true,
  },
  dayLabel: {
    type: String,
    required: true,
  },
  isToday: {
    type: Boolean,
    default: false,
  },
  durationLabel: {
    type: String,
    default: '',
  },
});

defineEmits(['toggle', 'update:openTime', 'update:closeTime']);

const monogram = computed(() => String(props.dayLabel || 'DAY').slice(0, 3).toUpperCase());
</script>

<style scoped>
.day-switch::after {
  content: '';
  position: absolute;
  inset: -8px -4px;
  border-radius: 9999px;
}
</style>
