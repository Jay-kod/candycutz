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

    <!-- Live Preview Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-4">
      <div class="flex items-center justify-between pb-3 border-b border-theme-border">
        <div class="h-5 w-44 rounded bg-theme-surface-subtle"></div>
        <div class="h-5 w-24 rounded bg-theme-surface-subtle"></div>
      </div>
      <div class="h-40 rounded-xl bg-theme-surface-subtle"></div>
    </div>

    <!-- Heading Form Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-4">
      <div class="h-5 w-48 rounded bg-theme-surface-subtle"></div>
      <div class="grid grid-cols-2 gap-4">
        <div class="h-10 rounded-xl bg-theme-surface-subtle"></div>
        <div class="h-10 rounded-xl bg-theme-surface-subtle"></div>
      </div>
      <div class="h-20 rounded-xl bg-theme-surface-subtle"></div>
    </div>

    <!-- Items Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-4">
      <div class="h-5 w-44 rounded bg-theme-surface-subtle"></div>
      <div v-for="i in 2" :key="i" class="h-36 rounded-xl bg-theme-surface-subtle"></div>
    </div>
  </div>
</template>

