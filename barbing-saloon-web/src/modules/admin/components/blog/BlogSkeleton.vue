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

    <!-- Cards Grid Skeleton -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
      <div 
        v-for="i in 6" 
        :key="i"
        class="h-96 rounded-2xl border border-theme-border bg-theme-surface overflow-hidden flex flex-col"
      >
        <div class="h-48 w-full bg-theme-surface-subtle"></div>
        <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
          <div class="flex items-center justify-between">
            <div class="h-3 w-24 rounded bg-theme-surface-subtle"></div>
            <div class="h-3 w-16 rounded bg-theme-surface-subtle"></div>
          </div>
          <div class="space-y-2">
            <div class="h-5 w-3/4 rounded bg-theme-surface-subtle"></div>
            <div class="h-3 w-full rounded bg-theme-surface-subtle"></div>
            <div class="h-3 w-5/6 rounded bg-theme-surface-subtle"></div>
          </div>
          <div class="pt-3 border-t border-theme-border flex items-center justify-between">
            <div class="h-3 w-20 rounded bg-theme-surface-subtle"></div>
            <div class="flex gap-2">
              <div class="h-7 w-7 rounded-lg bg-theme-surface-subtle"></div>
              <div class="h-7 w-7 rounded-lg bg-theme-surface-subtle"></div>
              <div class="h-7 w-7 rounded-lg bg-theme-surface-subtle"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

