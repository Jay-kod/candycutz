<template>
  <section class="space-y-3">
    <div>
      <h2 class="font-display text-lg font-bold text-[var(--color-text-primary)]">
        Business Effectiveness &amp; Component Dependencies
      </h2>
      <p class="text-xs text-[var(--color-text-muted)]">
        Shows how each technical component drives core salon workflows. Click any component pill to inspect it below.
      </p>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
      <article
        v-for="pillar in pillars"
        :key="pillar.id"
        class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5"
      >
        <div class="flex items-start justify-between gap-3">
          <div>
            <h3 class="text-sm font-bold text-[var(--color-text-primary)] sm:text-base">
              {{ pillar.name }}
            </h3>
            <p class="mt-0.5 text-xs text-[var(--color-text-muted)]">
              {{ pillar.description }}
            </p>
          </div>
          <span
            class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-bold tabular-nums"
            :class="pillarBadgeClass(pillar.status)"
          >
            {{ pillar.score }}%
          </span>
        </div>

        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-[var(--color-bg-primary)]">
          <div
            class="h-full rounded-full transition-all duration-300"
            :class="pillarBarClass(pillar.status)"
            :style="{ width: `${pillar.score}%` }"
          />
        </div>

        <div class="mt-3 flex flex-wrap gap-1.5">
          <button
            v-for="comp in pillar.components"
            :key="comp.id"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg border px-2 py-1 text-[11px] font-medium transition-colors cursor-pointer hover:border-rose-500/40"
            :class="compPillClass(comp.status)"
            @click="$emit('focus-component', comp.id)"
          >
            <span class="h-1.5 w-1.5 rounded-full" :class="compDotClass(comp.status)" />
            <span>{{ comp.name }}</span>
            <span class="tabular-nums opacity-80">{{ comp.score }}%</span>
          </button>
        </div>

        <p
          v-if="pillar.bottleneck"
          class="mt-3 rounded-lg border border-amber-500/30 bg-amber-500/5 px-2.5 py-1.5 text-[11px] text-amber-700 dark:text-amber-300"
        >
          <span class="font-bold">Bottleneck:</span> {{ pillar.bottleneck }}
        </p>
      </article>
    </div>
  </section>
</template>

<script setup>
defineProps({
  pillars: { type: Array, default: () => [] },
});

defineEmits(['focus-component']);

function pillarBadgeClass(status) {
  if (status === 'optimal') return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
  if (status === 'degraded') return 'border-rose-500/30 bg-rose-500/10 text-rose-600 dark:text-rose-400';
  return 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-400';
}

function pillarBarClass(status) {
  if (status === 'optimal') return 'bg-emerald-500';
  if (status === 'degraded') return 'bg-rose-500';
  return 'bg-amber-500';
}

function compPillClass(status) {
  if (status === 'healthy') return 'border-emerald-500/25 bg-emerald-500/5 text-emerald-700 dark:text-emerald-300';
  if (status === 'critical') return 'border-rose-500/35 bg-rose-500/10 text-rose-700 dark:text-rose-300';
  return 'border-amber-500/35 bg-amber-500/10 text-amber-700 dark:text-amber-300';
}

function compDotClass(status) {
  if (status === 'healthy') return 'bg-emerald-500';
  if (status === 'critical') return 'bg-rose-500';
  return 'bg-amber-500';
}
</script>
