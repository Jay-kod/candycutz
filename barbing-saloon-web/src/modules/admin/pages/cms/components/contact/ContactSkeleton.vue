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
          <div class="h-3 w-24 bg-theme-surface-subtle/60 rounded-md"></div>
          <div class="h-7 w-7 bg-theme-surface-subtle/60 rounded-lg"></div>
        </div>
        <div class="h-6 w-36 bg-theme-surface-subtle/80 rounded-md"></div>
        <div class="h-3 w-28 bg-theme-surface-subtle rounded-md pt-2 border-t border-theme-border"></div>
      </div>
    </div>

    <!-- Navigation Tabs Skeleton -->
    <div class="flex items-center gap-2 overflow-x-auto pb-2">
      <div v-for="i in 6" :key="i" class="h-9 w-28 bg-theme-surface border border-theme-border rounded-xl shrink-0"></div>
    </div>

    <!-- Main Content Form Skeleton -->
    <div class="rounded-2xl border border-theme-border bg-theme-surface overflow-hidden shadow-xl p-8 space-y-6">
      <div class="space-y-2 border-b border-theme-border pb-5">
        <div class="h-5 w-48 bg-theme-surface-subtle/80 rounded-md"></div>
        <div class="h-3 w-72 bg-theme-surface-subtle rounded-md"></div>
      </div>
      
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div class="space-y-2">
          <div class="h-3 w-20 bg-theme-surface-subtle/60 rounded"></div>
          <div class="h-11 w-full bg-theme-surface-subtle rounded-xl"></div>
        </div>
        <div class="space-y-2">
          <div class="h-3 w-24 bg-theme-surface-subtle/60 rounded"></div>
          <div class="h-11 w-full bg-theme-surface-subtle rounded-xl"></div>
        </div>
      </div>

      <div class="space-y-2">
        <div class="h-3 w-24 bg-theme-surface-subtle/60 rounded"></div>
        <div class="h-24 w-full bg-theme-surface-subtle rounded-xl"></div>
      </div>
    </div>
  </div>
</template>

