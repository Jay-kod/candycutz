<template>
  <div class="space-y-6 animate-pulse">
    <!-- Header Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div class="space-y-2">
        <div class="h-4 w-32 rounded bg-theme-surface-subtle"></div>
        <div class="h-8 w-64 rounded bg-theme-surface-subtle"></div>
        <div class="h-3 w-full max-w-xs sm:w-80 rounded bg-theme-surface-subtle"></div>
      </div>
      <div class="flex items-center gap-3">
        <div class="h-10 w-24 rounded-xl bg-theme-surface-subtle"></div>
        <div class="h-10 w-36 rounded-xl bg-theme-surface-subtle"></div>
      </div>
    </div>

    <!-- Main Grid Skeleton -->
    <div class="grid gap-6 lg:grid-cols-[1fr_0.85fr]">
      <!-- Left Column Form Skeleton -->
      <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-6">
        <div class="h-5 w-48 rounded bg-theme-surface-subtle"></div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="space-y-2">
            <div class="h-3 w-24 rounded bg-theme-surface-subtle"></div>
            <div class="h-10 rounded-xl bg-theme-surface-subtle"></div>
          </div>
          <div class="space-y-2">
            <div class="h-3 w-24 rounded bg-theme-surface-subtle"></div>
            <div class="h-10 rounded-xl bg-theme-surface-subtle"></div>
          </div>
        </div>
        <div class="space-y-3">
          <div class="h-3 w-32 rounded bg-theme-surface-subtle"></div>
          <div class="grid grid-cols-2 gap-3">
            <div class="h-16 rounded-xl bg-theme-surface-subtle"></div>
            <div class="h-16 rounded-xl bg-theme-surface-subtle"></div>
          </div>
        </div>
        <div class="space-y-3">
          <div class="h-3 w-32 rounded bg-theme-surface-subtle"></div>
          <div class="grid grid-cols-2 gap-3">
            <div class="h-16 rounded-xl bg-theme-surface-subtle"></div>
            <div class="h-16 rounded-xl bg-theme-surface-subtle"></div>
          </div>
        </div>
        <div class="space-y-2">
          <div class="h-3 w-36 rounded bg-theme-surface-subtle"></div>
          <div class="h-24 rounded-xl bg-theme-surface-subtle"></div>
        </div>
      </div>

      <!-- Right Column Preview Skeleton -->
      <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-5">
        <div class="flex items-center justify-between">
          <div class="h-5 w-44 rounded bg-theme-surface-subtle"></div>
          <div class="h-7 w-28 rounded-lg bg-theme-surface-subtle"></div>
        </div>
        <div class="h-28 rounded-xl bg-theme-surface-subtle"></div>
        <div class="h-44 rounded-xl bg-theme-surface-subtle"></div>
        <div class="h-16 rounded-xl bg-theme-surface/[0.02]"></div>
      </div>
    </div>
  </div>
</template>

