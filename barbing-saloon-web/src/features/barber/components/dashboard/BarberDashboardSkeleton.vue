<template>
  <div class="space-y-3.5 sm:space-y-5 animate-pulse w-full min-w-0">
    <!-- Banner skeleton -->
    <div class="h-32 sm:h-28 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>

    <!-- 4 KPI cards skeleton -->
    <div class="grid gap-2.5 sm:gap-4 grid-cols-2 lg:grid-cols-4">
      <div v-for="i in 4" :key="i" class="h-28 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
    </div>

    <!-- 2-column layout skeleton -->
    <div class="grid gap-3.5 sm:gap-5 lg:grid-cols-3">
      <div class="lg:col-span-2 space-y-3.5 sm:space-y-5">
        <div class="h-44 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      </div>
      <div class="space-y-3.5 sm:space-y-5">
        <div class="h-28 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
        <div class="h-60 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      </div>
    </div>
  </div>
</template>
