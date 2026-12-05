<template>
  <div class="space-y-3 py-2 px-2.5 custom-scrollbar">
    <div v-for="(group, gIdx) in groups" :key="gIdx" class="space-y-1">
      <!-- Section Label with Accordion Toggle -->
      <div
        v-if="group.label"
        class="flex items-center justify-between px-2.5 pt-2 pb-1 text-[10px] uppercase tracking-wider font-bold text-[var(--color-accent)] cursor-pointer select-none group/hdr"
        @click="toggleGroup(group.label)"
      >
        <span
          :class="[
            'transition-opacity duration-200',
            isCollapsed ? 'lg:opacity-0 lg:hidden' : 'opacity-80 group-hover/hdr:opacity-100'
          ]"
        >
          {{ group.label }}
        </span>
        <div v-if="!isCollapsed" class="flex items-center gap-1.5 ml-auto">
          <span
            v-if="group.items?.length"
            class="min-w-5 text-center text-[9px] px-1.5 py-0.2 rounded-full border border-[color-mix(in_srgb,var(--color-accent)_25%,transparent)] bg-[color-mix(in_srgb,var(--color-accent)_10%,transparent)] text-[var(--color-accent)] font-mono"
          >
            {{ group.items.length }}
          </span>
          <ChevronDownIcon
            v-if="isCollapsible(group.label)"
            :class="[
              'h-3 w-3 transition-transform duration-200 text-[var(--color-accent)]',
              isGroupOpen(group.label) ? 'rotate-180' : ''
            ]"
          />
        </div>
      </div>

      <!-- Group Nav Items (Collapsible transition) -->
      <nav v-show="isGroupOpen(group.label) || isCollapsed" class="space-y-0.5">
        <RouterLink
          v-for="item in group.items"
          :key="item.name"
          :to="item.to"
          :data-active="isActiveRoute(item.to) ? 'true' : undefined"
          :aria-current="isActiveRoute(item.to) ? 'page' : undefined"
          :class="[
            'group relative flex items-center overflow-hidden rounded-lg transition-all duration-200',
            isCollapsed ? 'justify-center p-2' : 'gap-3 px-3 py-2',
            isActiveRoute(item.to)
              ? [
                  'bg-[var(--color-sidebar-active-bg)] border border-[var(--color-sidebar-active-border)]',
                  'text-[var(--color-text-primary)]'
                ]
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] hover:bg-[var(--color-bg-tertiary)] dark:hover:bg-white/[0.04] border border-transparent'
          ]"
          :title="isCollapsed ? item.name : ''"
        >
          <div
            v-if="isActiveRoute(item.to)"
            aria-hidden="true"
            data-active-glow="true"
            class="sidebar-active-gradient pointer-events-none absolute inset-y-0 right-0 z-0 w-1/3"
          ></div>
          <div
            v-if="isActiveRoute(item.to)"
            aria-hidden="true"
            data-active-edge="true"
            class="sidebar-active-edge pointer-events-none absolute inset-y-1 right-0 z-10 w-1 rounded-full"
          ></div>

          <!-- Icon Container -->
          <div
            :class="[
              'relative z-10 flex h-5 w-5 shrink-0 items-center justify-center transition-all duration-200',
              isActiveRoute(item.to)
                ? 'text-[var(--color-text-primary)]'
                : 'text-[var(--color-text-muted)] group-hover:text-[var(--color-text-primary)]'
            ]"
          >
            <component
              :is="item.icon"
              class="h-5 w-5 transition-transform duration-200 group-hover:scale-110"
            />
          </div>

          <!-- Item Label -->
          <span
            :class="[
              'relative z-10 text-[13px] leading-tight tracking-normal whitespace-nowrap transition-all duration-200',
              isCollapsed ? 'lg:opacity-0 lg:w-0 lg:hidden' : 'opacity-100',
              isActiveRoute(item.to) ? 'font-semibold text-[var(--color-text-primary)]' : 'font-medium'
            ]"
          >
            {{ item.name }}
          </span>

          <!-- Item Badge (e.g. 'CMS', 'New') -->
          <span
            v-if="item.badge && !isCollapsed"
            class="relative z-10 ml-auto text-[9px] font-bold px-1.5 py-0.5 rounded-full border border-[color-mix(in_srgb,var(--color-accent)_20%,transparent)] bg-[color-mix(in_srgb,var(--color-accent)_10%,transparent)] text-[var(--color-accent)]"
          >
            {{ item.badge }}
          </span>

          <!-- Active Arrow Indicator -->
          <ChevronRightIcon
            v-if="isActiveRoute(item.to) && !isCollapsed && !item.badge"
            class="relative z-10 ml-auto h-3.5 w-3.5 opacity-60 text-current"
          />
        </RouterLink>
      </nav>
    </div>
  </div>
</template>

<style scoped>
.sidebar-active-gradient {
  background: linear-gradient(
    270deg,
    color-mix(in srgb, var(--color-sidebar-active-glow) 38%, transparent) 0%,
    color-mix(in srgb, var(--color-sidebar-active-glow) 18%, transparent) 48%,
    transparent 100%
  );
}

.sidebar-active-edge {
  background: var(--color-sidebar-active-glow);
  box-shadow: 0 0 14px 3px color-mix(in srgb, var(--color-sidebar-active-glow) 78%, transparent);
}
</style>

<script setup>
import { computed, ref, watch } from 'vue';
import { ChevronDownIcon, ChevronRightIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  groups: { type: Array, required: true },
  isCollapsed: { type: Boolean, default: false },
  isActiveRoute: { type: Function, required: true },
});

const emit = defineEmits(['group-toggled']);

// Groups that can be collapsed to prevent vertical overcrowding
const collapsibleGroups = new Set([
  'Catalogue & Content',
  'Website CMS',
  'Integrations & Comms',
  'Governance & System',
  'The Website',
  'Content Management',
  'System Governance',
  'Management & Security',
  'Discover',
  'Activity & Insights',
  'Activity',
  'Configuration',
]);

const isCollapsible = (label) => collapsibleGroups.has(label);

// State for open groups: default core operational groups to open; collapsible groups open automatically when an active route is inside
const openGroups = ref(new Set([
  'Operations',
  'Financials & Revenue',
  'Catalogue & Content',
  'Overview & Operations',
  'Overview',
  'Menu',
]));

const activeGroupLabel = computed(() => {
  const activeGroup = props.groups.find((group) =>
    group.items?.some((item) => props.isActiveRoute(item.to))
  );
  return activeGroup?.label ?? null;
});

watch(
  activeGroupLabel,
  (label) => {
    if (label && isCollapsible(label)) {
      openGroups.value.add(label);
    }
  },
  { immediate: true }
);

const isGroupOpen = (label) => {
  if (!isCollapsible(label)) return true;
  if (label === activeGroupLabel.value) return true;
  return openGroups.value.has(label);
};

const toggleGroup = (label) => {
  if (!isCollapsible(label) || label === activeGroupLabel.value) return;
  if (openGroups.value.has(label)) {
    openGroups.value.delete(label);
  } else {
    openGroups.value.add(label);
  }
  emit('group-toggled', label);
};
</script>

