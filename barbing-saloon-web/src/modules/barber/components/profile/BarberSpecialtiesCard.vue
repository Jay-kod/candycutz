<template>
  <div class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden h-fit">
    <div class="flex items-center gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5 sm:py-4">
      <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25">
        <SparklesIcon class="h-4.5 w-4.5 text-[var(--color-accent)]" aria-hidden="true" />
      </div>
      <div class="min-w-0">
        <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] truncate">
          Specialties
        </h2>
        <p
          class="text-[11px] font-medium text-[var(--color-text-muted)] truncate"
          style="text-align: left; hyphens: none;"
        >
          Your signature styles
        </p>
      </div>
    </div>

    <div class="p-4 sm:p-5">
      <p
        class="text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-3"
        style="text-align: left; hyphens: none;"
      >
        Tap to select / deselect
      </p>
      <div class="flex flex-wrap gap-2 mb-5">
        <button
          v-for="style in allStyles"
          :key="style"
          type="button"
          @click="$emit('toggle', style)"
          :class="[
            'inline-flex min-h-[34px] items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors border cursor-pointer',
            specialties.includes(style)
              ? 'bg-[var(--color-accent)]/15 border-[var(--color-accent)]/45 text-[var(--color-accent)]'
              : 'bg-[var(--color-bg-tertiary)]/60 border-[var(--color-border)] text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/35',
          ]"
        >
          <CheckIcon v-if="specialties.includes(style)" class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
          <span>{{ style }}</span>
        </button>
      </div>

      <!-- Custom Add Input -->
      <div class="pt-4 border-t border-[var(--color-border-subtle)]">
        <p
          class="text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-2.5"
          style="text-align: left; hyphens: none;"
        >
          Add custom style
        </p>
        <div class="flex items-center gap-2">
          <input
            v-model="newSpecialty"
            @keydown.enter.prevent="handleAdd"
            class="flex-1 min-w-0 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2.5 text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none transition-colors focus:border-[var(--color-accent)]"
            placeholder="Custom style name..."
          />
          <button
            type="button"
            @click="handleAdd"
            class="shrink-0 min-h-[42px] rounded-xl bg-[var(--color-accent)]/15 hover:bg-[var(--color-accent)] text-[var(--color-accent)] hover:text-white px-4 py-2 text-xs font-bold transition-colors border border-[var(--color-accent)]/30 cursor-pointer"
          >
            Add
          </button>
        </div>
      </div>

      <div class="mt-4 flex items-center gap-1.5 text-xs text-[var(--color-text-muted)]">
        <SparklesIcon class="h-3.5 w-3.5 text-[var(--color-accent)] shrink-0" aria-hidden="true" />
        <span class="tabular-nums"><strong class="text-[var(--color-accent)]">{{ specialties.length }}</strong> specialties selected</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { SparklesIcon, CheckIcon } from '@heroicons/vue/24/outline';

defineProps({
  specialties: { type: Array, default: () => [] },
  allStyles: { type: Array, default: () => [] },
});

const emit = defineEmits(['toggle', 'add']);

const newSpecialty = ref('');

function handleAdd() {
  const val = newSpecialty.value.trim();
  if (val) {
    emit('add', val);
    newSpecialty.value = '';
  }
}
</script>
