<template>
  <div class="lg:col-span-8 space-y-3.5 sm:space-y-5 min-w-0">
    <!-- Bio -->
    <div class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm">
      <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] mb-2.5 flex items-center gap-2">
        <ScissorsIcon class="w-4.5 h-4.5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
        <span>About <span class="text-[var(--color-accent)]">{{ barber.name }}</span></span>
      </h2>
      <p
        class="text-xs sm:text-sm text-[var(--color-text-secondary)] leading-relaxed font-normal"
        style="text-align: left; hyphens: none;"
      >
        {{ barber.bio || 'Specializing in precision scissor cuts, skin fades, beard shaping, hot towel grooming, and customized luxury salon experiences.' }}
      </p>
    </div>

    <!-- Specialties -->
    <div
      v-if="barber.specialties && barber.specialties.length"
      class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm"
    >
      <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] mb-3">
        Signature Specialties &amp; Craft
      </h2>
      <div class="flex flex-wrap gap-2">
        <span
          v-for="spec in barber.specialties"
          :key="spec"
          class="rounded-xl border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/10 px-3 py-1.5 text-xs font-semibold text-[var(--color-accent)]"
        >
          {{ spec }}
        </span>
      </div>
    </div>

    <!-- Working Schedule -->
    <div
      v-if="barber.working_hours && barber.working_hours.length"
      class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm space-y-3.5"
    >
      <div class="flex items-center gap-2">
        <ClockIcon class="h-4.5 w-4.5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
        <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)]">
          Regular Chair Hours
        </h2>
      </div>
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-2.5">
        <div
          v-for="wh in barber.working_hours"
          :key="wh.day_of_week"
          class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] p-2.5 text-center"
        >
          <span class="text-[10px] uppercase font-bold text-[var(--color-text-muted)] block">{{ formatDay(wh.day_of_week) }}</span>
          <span
            v-if="!wh.is_closed && wh.is_working !== false"
            class="text-xs font-mono tabular-nums text-[var(--color-accent)] font-bold block mt-0.5"
          >
            {{ (wh.open_time || wh.start_time)?.slice(0, 5) }} - {{ (wh.close_time || wh.end_time)?.slice(0, 5) }}
          </span>
          <span v-else class="text-xs font-medium text-[var(--color-text-muted)] block mt-0.5">Off Day</span>
        </div>
      </div>
    </div>

    <!-- Client Feedback -->
    <div
      v-if="barber.testimonials && barber.testimonials.length"
      class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-6 shadow-sm space-y-3.5"
    >
      <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] flex items-center gap-2">
        <StarIcon class="h-4.5 w-4.5 text-amber-500 shrink-0" aria-hidden="true" />
        <span>Client Feedback &amp; Reviews</span>
      </h2>
      <div class="space-y-2.5">
        <div
          v-for="rev in barber.testimonials"
          :key="rev.id"
          class="rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] p-3.5 space-y-1.5"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-bold text-[var(--color-text-primary)] truncate">
              {{ rev.customer?.name || 'Verified Client' }}
            </span>
            <div class="flex text-amber-500 shrink-0">
              <StarIcon v-for="s in (rev.rating || 5)" :key="s" class="w-3.5 h-3.5 fill-current" aria-hidden="true" />
            </div>
          </div>
          <p
            class="text-xs text-[var(--color-text-secondary)] italic leading-relaxed"
            style="text-align: left; hyphens: none;"
          >
            "{{ rev.content || rev.comment }}"
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ClockIcon, ScissorsIcon, StarIcon } from '@heroicons/vue/24/outline';

defineProps({
  barber: { type: Object, required: true },
});

function formatDay(day) {
  const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
  return days[day] || `Day ${day}`;
}
</script>
