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

    <!-- Integration Cards Skeleton -->
    <div class="space-y-6">
      <div 
        v-for="i in 3" 
        :key="i"
        class="rounded-[2rem] border border-theme-border bg-theme-surface p-6 sm:p-8 space-y-6"
      >
        <div class="flex items-center justify-between pb-4 border-b border-theme-border">
          <div class="flex items-center gap-3">
            <div class="h-11 w-11 rounded-2xl bg-theme-surface-subtle"></div>
            <div class="space-y-2">
              <div class="h-4 w-36 rounded bg-theme-surface-subtle"></div>
              <div class="h-3 w-56 rounded bg-theme-surface-subtle"></div>
            </div>
          </div>
          <div class="h-6 w-24 rounded-full bg-theme-surface-subtle"></div>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
          <div v-for="j in 4" :key="j" class="h-14 rounded-xl border border-theme-border bg-theme-surface/[0.02]"></div>
        </div>
        <div class="h-10 w-36 rounded-xl bg-theme-surface-subtle"></div>
      </div>
    </div>
  </div>
</template>

