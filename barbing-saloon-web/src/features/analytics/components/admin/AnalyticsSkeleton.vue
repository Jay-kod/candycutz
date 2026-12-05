<template>
  <div class="space-y-6 animate-pulse">
    <!-- Header Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="space-y-2">
        <div class="h-4 w-32 rounded bg-theme-surface-subtle"></div>
        <div class="h-8 w-64 rounded bg-theme-surface-subtle"></div>
        <div class="h-3 w-full max-w-xs sm:w-80 rounded bg-theme-surface-subtle"></div>
      </div>
      <div class="flex gap-2">
        <div class="h-10 w-48 rounded-xl bg-theme-surface-subtle"></div>
        <div class="h-10 w-24 rounded-xl bg-theme-surface-subtle"></div>
      </div>
    </div>

    <!-- 4 KPI Cards Skeleton -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
      <div
        v-for="i in 4"
        :key="'kpi-' + i"
        class="h-32 rounded-2xl border border-theme-border bg-theme-surface p-5 flex flex-col justify-between"
      >
        <div class="flex items-center justify-between">
          <div class="h-3 w-24 rounded bg-theme-surface-subtle"></div>
          <div class="h-9 w-9 rounded-xl bg-theme-surface-subtle"></div>
        </div>
        <div class="space-y-2">
          <div class="h-7 w-36 rounded bg-theme-surface-subtle"></div>
          <div class="h-3 w-28 rounded bg-theme-surface-subtle"></div>
        </div>
      </div>
    </div>

    <!-- Charts Row Skeleton -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="lg:col-span-2 h-80 rounded-2xl border border-theme-border bg-theme-surface p-6">
        <div class="h-5 w-40 rounded bg-theme-surface-subtle mb-4"></div>
        <div class="h-56 w-full rounded-xl bg-theme-surface-subtle"></div>
      </div>
      <div class="h-80 rounded-2xl border border-theme-border bg-theme-surface p-6 flex flex-col items-center justify-center">
        <div class="h-40 w-40 rounded-full border-8 border-theme-border"></div>
      </div>
    </div>

    <!-- Tables Row Skeleton -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div
        v-for="i in 2"
        :key="'tab-' + i"
        class="h-72 rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-4"
      >
        <div class="h-5 w-36 rounded bg-theme-surface-subtle"></div>
        <div v-for="j in 3" :key="j" class="h-12 w-full rounded-xl bg-theme-surface-subtle"></div>
      </div>
    </div>
  </div>
</template>

