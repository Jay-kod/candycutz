<template>
  <div
    v-if="open || isOpen"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 dark:bg-black/75 p-4 backdrop-blur-[3px]"
    @click.self="$emit('close')"
  >
    <div
      class="mx-auto w-full max-w-[360px] md:max-w-lg rounded-[28px] md:rounded-2xl border border-neutral-200/85 dark:border-white/[0.11] bg-white dark:bg-[#181920] p-6 shadow-[0_24px_56px_-14px_rgba(17,24,39,0.24)] dark:shadow-[0_28px_68px_-14px_rgba(0,0,0,0.88)] max-h-[90dvh] overflow-y-auto custom-scrollbar"
    >
      <h2
        v-if="title || $slots.title"
        class="mb-4 text-center md:text-left font-sans text-[19px] md:text-xl font-bold tracking-tight text-neutral-900 dark:text-white"
      >
        <slot name="title">{{ title }}</slot>
      </h2>
      <slot name="content">
        <slot />
      </slot>
    </div>
  </div>
</template>

<script setup>
defineProps({
  open: Boolean,
  isOpen: Boolean,
  title: String,
});
defineEmits(['close']);
</script>
