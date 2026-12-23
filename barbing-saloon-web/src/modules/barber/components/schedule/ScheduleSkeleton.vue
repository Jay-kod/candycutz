<template>
  <div class="space-y-3.5 sm:space-y-5 animate-pulse w-full min-w-0">
    <!-- Header Skeleton -->
    <div class="h-40 sm:h-44 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>

    <!-- Summary Strip Skeleton -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5">
      <div
        v-for="idx in 4"
        :key="`stat-skel-${idx}`"
        class="h-20 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"
      ></div>
    </div>

    <!-- Two-Column Roster & Upcoming Skeleton -->
    <div class="grid gap-3.5 sm:gap-5 lg:grid-cols-[1.15fr_0.85fr] items-start">
      <div class="h-[460px] rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      <div class="h-80 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
    </div>
  </div>
</template>
