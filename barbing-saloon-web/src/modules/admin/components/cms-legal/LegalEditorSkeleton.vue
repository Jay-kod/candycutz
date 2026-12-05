<template>
  <div class="space-y-6 animate-pulse">
    <!-- Header Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="space-y-2">
        <div class="h-4 w-36 rounded bg-theme-surface-subtle"></div>
        <div class="h-8 w-64 rounded bg-theme-surface-subtle"></div>
        <div class="h-3 w-full max-w-xs sm:w-80 rounded bg-theme-surface-subtle"></div>
      </div>
      <div class="flex items-center gap-3">
        <div class="h-10 w-28 rounded-xl bg-theme-surface-subtle"></div>
        <div class="h-10 w-36 rounded-xl bg-theme-surface-subtle"></div>
      </div>
    </div>

    <!-- Title Card Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-4">
      <div class="h-5 w-40 rounded bg-theme-surface-subtle"></div>
      <div class="h-10 rounded-xl bg-theme-surface-subtle"></div>
    </div>

    <!-- Section Cards Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-5">
      <div class="flex items-center justify-between pb-3 border-b border-theme-border">
        <div class="h-5 w-48 rounded bg-theme-surface-subtle"></div>
        <div class="h-8 w-24 rounded-xl bg-theme-surface-subtle"></div>
      </div>
      <div v-for="i in 2" :key="i" class="h-44 rounded-xl bg-theme-surface-subtle"></div>
    </div>
  </div>
</template>

