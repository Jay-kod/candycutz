<template>
  <div
    class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden h-fit"
    data-test="barber-specialties-card"
  >
    <!-- Header -->
    <div class="flex items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5 sm:py-4">
      <div class="flex items-center gap-3 min-w-0">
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
            Organized signature styles
          </p>
        </div>
      </div>

      <span
        data-test="specialties-count-pill"
        class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-[var(--color-accent)]/30 bg-[var(--color-accent)]/12 px-2.5 py-1 text-[11px] font-bold text-[var(--color-accent)] tabular-nums"
      >
        {{ specialties.length }} selected
      </span>
    </div>

    <div class="p-4 sm:p-5 space-y-4">
      <!-- Category Filter Tabs -->
      <div
        v-if="groupedCategories.length > 1"
        class="flex items-center gap-1.5 overflow-x-auto hide-scrollbar pb-1"
        role="tablist"
        aria-label="Specialty categories"
        data-test="specialty-category-tabs"
      >
        <button
          type="button"
          role="tab"
          data-test="specialty-category-all"
          :aria-selected="activeCategory === 'all'"
          @click="activeCategory = 'all'"
          class="shrink-0 min-h-[34px] px-2.5 py-1 rounded-xl border text-[11px] font-semibold inline-flex items-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            activeCategory === 'all'
              ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-foreground)]'
              : 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>All</span>
          <span
            class="rounded px-1 py-0.5 text-[10px] font-bold tabular-nums leading-none"
            :class="activeCategory === 'all' ? 'bg-black/20 text-[var(--color-accent-foreground)]' : 'bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]'"
          >
            {{ allStyles.length }}
          </span>
        </button>

        <button
          v-for="cat in groupedCategories"
          :key="cat.key"
          type="button"
          role="tab"
          :data-test="`specialty-category-${cat.key}`"
          :aria-selected="activeCategory === cat.key"
          @click="activeCategory = cat.key"
          class="shrink-0 min-h-[34px] px-2.5 py-1 rounded-xl border text-[11px] font-semibold inline-flex items-center gap-1.5 whitespace-nowrap transition-colors cursor-pointer"
          :class="
            activeCategory === cat.key
              ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-foreground)]'
              : 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)]/70 text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          <span>{{ cat.label }}</span>
          <span
            class="rounded px-1 py-0.5 text-[10px] font-bold tabular-nums leading-none"
            :class="
              activeCategory === cat.key
                ? 'bg-black/20 text-[var(--color-accent-foreground)]'
                : 'bg-[var(--color-bg-secondary)] text-[var(--color-text-muted)]'
            "
          >
            {{ cat.selectedCount }}
          </span>
        </button>
      </div>

      <!-- Categorized Uniform 2-Column Grids -->
      <div class="space-y-4">
        <section
          v-for="cat in visibleCategories"
          :key="cat.key"
          :data-test="`specialty-group-${cat.key}`"
          class="space-y-2"
        >
          <div class="flex items-center gap-2">
            <span class="text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-text-muted)] whitespace-nowrap">
              {{ cat.label }}
            </span>
            <div class="flex-1 h-px bg-[var(--color-border-subtle)]"></div>
            <span class="text-[10px] font-bold tabular-nums text-[var(--color-accent)]">
              {{ cat.selectedCount }}/{{ cat.styles.length }}
            </span>
          </div>

          <div class="grid grid-cols-2 gap-2">
            <button
              v-for="style in cat.styles"
              :key="style"
              type="button"
              data-test="specialty-option"
              :aria-pressed="isSelected(style)"
              @click="$emit('toggle', style)"
              class="min-h-[44px] px-2.5 sm:px-3 py-2 rounded-xl border text-left flex items-center justify-between gap-2 transition-colors cursor-pointer min-w-0"
              :class="
                isSelected(style)
                  ? 'bg-amber-50/90 border-amber-400/65 text-[var(--color-text-primary)] dark:bg-amber-500/15 dark:border-amber-400/50'
                  : 'bg-[var(--color-bg-tertiary)]/55 border-[var(--color-border)] text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:border-[var(--color-accent)]/40'
              "
            >
              <span class="text-[11px] sm:text-xs font-semibold leading-tight line-clamp-2 min-w-0">
                {{ style }}
              </span>

              <span
                class="h-4.5 w-4.5 rounded-full shrink-0 flex items-center justify-center border transition-colors"
                :class="
                  isSelected(style)
                    ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-accent-foreground)]'
                    : 'border-[var(--color-border)] bg-white/70 dark:bg-black/20 text-transparent'
                "
                aria-hidden="true"
              >
                <CheckIcon class="h-3 w-3" />
              </span>
            </button>
          </div>
        </section>
      </div>

      <!-- Selected Custom Styles -->
      <div
        v-if="customStyles.length > 0"
        data-test="custom-styles-list"
        class="pt-3 border-t border-[var(--color-border-subtle)] space-y-2"
      >
        <p
          class="text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--color-text-muted)]"
          style="text-align: left; hyphens: none;"
        >
          Custom styles ({{ customStyles.length }})
        </p>
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="style in customStyles"
            :key="`custom-${style}`"
            type="button"
            data-test="custom-style-chip"
            @click="$emit('toggle', style)"
            class="inline-flex min-h-[32px] items-center gap-1.5 rounded-xl border border-amber-400/55 bg-amber-50/90 dark:bg-amber-500/15 px-2.5 py-1 text-xs font-semibold text-[var(--color-text-primary)] hover:border-rose-400 transition-colors cursor-pointer"
            :title="`Remove ${style}`"
          >
            <span>{{ style }}</span>
            <XMarkIcon class="h-3.5 w-3.5 text-[var(--color-text-muted)] shrink-0" />
          </button>
        </div>
      </div>

      <!-- Custom Add Input -->
      <div class="pt-3 border-t border-[var(--color-border-subtle)]">
        <p
          class="text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-2"
          style="text-align: left; hyphens: none;"
        >
          Add custom style
        </p>
        <div class="flex items-center gap-2">
          <input
            v-model="newSpecialty"
            data-test="custom-specialty-input"
            @keydown.enter.prevent="handleAdd"
            class="flex-1 min-w-0 min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2 text-base sm:text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none transition-colors focus:border-[var(--color-accent)]"
            placeholder="Custom style name..."
          />
          <button
            type="button"
            data-test="add-specialty-btn"
            @click="handleAdd"
            :disabled="!newSpecialty.trim()"
            class="shrink-0 min-h-[42px] rounded-xl bg-[var(--color-accent)] text-[var(--color-accent-foreground)] px-4 py-2 text-xs font-bold hover:brightness-110 transition-all disabled:opacity-45 cursor-pointer"
          >
            Add
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { CheckIcon, SparklesIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  specialties: { type: Array, default: () => [] },
  allStyles: { type: Array, default: () => [] },
});

const emit = defineEmits(['toggle', 'add']);

const activeCategory = ref('all');
const newSpecialty = ref('');

const CATEGORY_DEFINITIONS = [
  {
    key: 'cuts',
    label: 'Fades & Cuts',
    items: ['Classic Fade', 'High Fade', 'Taper Fade', 'Textured Crop', 'Men Executive Cut', 'Hair Styling', 'Hair Color'],
  },
  {
    key: 'beard',
    label: 'Beard & Care',
    items: ['Full Beard Trim', 'Beard Detail', 'Beard Conditioning', 'Hot Towel Shave', 'Scalp Treatment', 'Shampoo & Conditioning'],
  },
  {
    key: 'family',
    label: 'Family & Care',
    items: ['Kids Haircut', 'Kids Super Fade', 'Senior Cut', 'Women Pixie Cut', 'Accessible Care Cut'],
  },
  {
    key: 'vip',
    label: 'VIP & Events',
    items: ['Wedding Special', 'Home VIP Service'],
  },
];

function isSelected(style) {
  return props.specialties.includes(style);
}

const groupedCategories = computed(() => {
  const source = props.allStyles || [];
  const knownSet = new Set();
  const groups = [];

  for (const def of CATEGORY_DEFINITIONS) {
    const matched = source.filter((style) => def.items.includes(style));
    for (const style of matched) knownSet.add(style);
    if (matched.length > 0) {
      groups.push({
        key: def.key,
        label: def.label,
        styles: matched,
        selectedCount: matched.filter((s) => isSelected(s)).length,
      });
    }
  }

  const remaining = source.filter((style) => !knownSet.has(style));
  if (remaining.length > 0) {
    groups.push({
      key: 'other',
      label: 'More Styles',
      styles: remaining,
      selectedCount: remaining.filter((s) => isSelected(s)).length,
    });
  }

  return groups;
});

const visibleCategories = computed(() => {
  if (activeCategory.value === 'all') return groupedCategories.value;
  return groupedCategories.value.filter((cat) => cat.key === activeCategory.value);
});

const customStyles = computed(() => {
  const baseSet = new Set(props.allStyles || []);
  return (props.specialties || []).filter((style) => !baseSet.has(style));
});

function handleAdd() {
  const val = newSpecialty.value.trim();
  if (val) {
    emit('add', val);
    newSpecialty.value = '';
  }
}
</script>

<style scoped>
.hide-scrollbar::-webkit-scrollbar {
  display: none;
}
.hide-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}
</style>
