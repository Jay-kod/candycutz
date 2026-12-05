<template>
  <div class="space-y-6 animate-pulse">
    <!-- Stat Cards Skeleton -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div 
        v-for="i in 4" 
        :key="i" 
        class="h-32 rounded-2xl border border-theme-border bg-theme-surface p-5 space-y-3"
      >
        <div class="flex justify-between items-center">
          <div class="h-3 w-24 bg-theme-surface-subtle rounded-md"></div>
          <div class="h-7 w-7 bg-theme-surface-subtle rounded-lg"></div>
        </div>
        <div class="h-6 w-36 bg-theme-surface-subtle rounded-md"></div>
        <div class="h-3 w-28 bg-theme-surface-subtle rounded-md pt-2 border-t border-theme-border"></div>
      </div>
    </div>

    <!-- Navigation Tabs Skeleton -->
    <div class="flex items-center gap-2 overflow-x-auto pb-2">
      <div v-for="i in 4" :key="i" class="h-9 w-28 bg-theme-surface border border-theme-border rounded-xl shrink-0"></div>
    </div>

    <!-- Clauses Skeleton -->
    <div class="space-y-4">
      <div 
        v-for="i in 3" 
        :key="i" 
        class="rounded-2xl border border-theme-border bg-theme-surface overflow-hidden p-6 space-y-4 shadow-xl"
      >
        <div class="flex justify-between items-center border-b border-theme-border pb-4">
          <div class="h-4 w-40 bg-theme-surface-subtle rounded-md"></div>
          <div class="h-4 w-16 bg-theme-surface-subtle rounded-md"></div>
        </div>
        <div class="h-10 w-full bg-theme-surface-subtle rounded-xl"></div>
        <div class="h-28 w-full bg-theme-surface-subtle rounded-xl"></div>
      </div>
    </div>
  </div>
</template>

