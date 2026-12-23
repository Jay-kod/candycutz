<template>
  <div class="space-y-3.5 sm:space-y-5 animate-pulse w-full min-w-0">
    <!-- Header banner -->
    <div class="h-20 sm:h-24 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>

    <!-- Grid -->
    <div class="grid gap-3.5 sm:gap-5 lg:grid-cols-[1.3fr_0.7fr] items-start">
      <!-- Two-image profile card skeleton -->
      <div class="rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] overflow-hidden p-3 sm:p-4 space-y-4">
        <div class="h-36 xs:h-40 sm:h-48 w-full rounded-xl bg-[var(--color-bg-tertiary)]"></div>
        <div class="flex items-end justify-between px-2 -mt-14">
          <div class="h-24 w-24 sm:h-28 sm:w-28 rounded-full border-4 border-[var(--color-bg-secondary)] bg-[var(--color-bg-tertiary)]"></div>
          <div class="flex gap-2 pb-1">
            <div class="h-9 w-24 rounded-full bg-[var(--color-bg-tertiary)]"></div>
            <div class="h-9 w-24 rounded-full bg-[var(--color-bg-tertiary)]"></div>
          </div>
        </div>
        <div class="space-y-2 px-2 pb-2">
          <div class="h-5 w-44 rounded-lg bg-[var(--color-bg-tertiary)]"></div>
          <div class="h-3.5 w-64 max-w-full rounded-lg bg-[var(--color-bg-tertiary)]"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 px-2 pb-2">
          <div class="h-12 rounded-xl bg-[var(--color-bg-tertiary)]"></div>
          <div class="h-12 rounded-xl bg-[var(--color-bg-tertiary)]"></div>
          <div class="h-12 rounded-xl bg-[var(--color-bg-tertiary)]"></div>
          <div class="h-12 rounded-xl bg-[var(--color-bg-tertiary)]"></div>
        </div>
      </div>

      <div class="space-y-3.5 sm:space-y-5">
        <div class="h-20 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
        <div class="h-72 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)]"></div>
      </div>
    </div>
  </div>
</template>
