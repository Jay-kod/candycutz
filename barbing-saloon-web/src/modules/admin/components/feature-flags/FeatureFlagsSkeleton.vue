<template>
  <div class="space-y-6 animate-pulse" aria-hidden="true">
    <!-- Stats Skeleton -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div 
        v-for="i in 4" 
        :key="i"
        class="h-32 rounded-2xl border border-theme-border bg-theme-surface p-5 flex flex-col justify-between"
      >
        <div class="flex items-center justify-between">
          <div class="h-3 w-20 rounded bg-theme-surface-subtle"></div>
          <div class="h-7 w-7 rounded-lg bg-theme-surface-subtle"></div>
        </div>
        <div class="h-8 w-16 rounded bg-theme-surface-subtle"></div>
        <div class="h-3 w-28 rounded bg-theme-surface-subtle"></div>
      </div>
    </div>

    <!-- Filter Bar Skeleton -->
    <div class="h-16 rounded-2xl border border-theme-border bg-theme-surface flex items-center justify-between px-4">
      <div class="flex gap-2">
        <div class="h-8 w-24 rounded-lg bg-theme-surface-subtle"></div>
        <div class="h-8 w-24 rounded-lg bg-theme-surface-subtle"></div>
        <div class="h-8 w-24 rounded-lg bg-theme-surface-subtle"></div>
      </div>
      <div class="h-8 w-36 rounded-lg bg-theme-surface-subtle"></div>
    </div>

    <!-- Flags List Skeleton -->
    <div class="space-y-3">
      <div 
        v-for="i in 5" 
        :key="i"
        class="h-28 rounded-2xl border border-theme-border bg-theme-surface p-5 flex flex-col justify-between"
      >
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-3">
            <div class="h-4 w-36 rounded bg-theme-surface-subtle"></div>
            <div class="h-4 w-28 rounded bg-theme-surface-subtle"></div>
            <div class="h-4 w-16 rounded-full bg-theme-surface-subtle"></div>
          </div>
          <div class="flex items-center gap-2">
            <div class="h-6 w-11 rounded-full bg-theme-surface-subtle"></div>
            <div class="h-8 w-8 rounded-xl bg-theme-surface-subtle"></div>
          </div>
        </div>
        <div class="h-3 w-3/4 rounded bg-theme-surface-subtle"></div>
        <div class="flex items-center gap-4">
          <div class="h-5 w-20 rounded bg-theme-surface-subtle"></div>
          <div class="h-2 w-32 rounded bg-theme-surface-subtle"></div>
        </div>
      </div>
    </div>
  </div>
</template>

