<template>
  <div class="space-y-4 sm:space-y-5 animate-pulse w-full min-w-0">
    <!-- Header skeleton -->
    <div class="h-36 sm:h-40 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>

    <!-- KPI summary strip skeleton -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5">
      <div class="h-20 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      <div class="h-20 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      <div class="h-20 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      <div class="h-20 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
    </div>

    <!-- Main 2-column skeleton -->
    <div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-4 sm:gap-6">
      <div class="space-y-4 sm:space-y-5">
        <div class="h-80 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
        <div class="h-44 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      </div>
      <div class="space-y-4 sm:space-y-5">
        <div class="h-72 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
        <div class="h-56 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      </div>
    </div>
  </div>
</template>
