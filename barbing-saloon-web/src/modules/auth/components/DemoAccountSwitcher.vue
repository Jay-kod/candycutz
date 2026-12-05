<template>
  <div v-if="visible" class="mb-2.5 sm:mb-3">
    <button
      type="button"
      data-testid="demo-login-btn"
      @click="handleClick"
      class="w-full h-9 sm:h-10 inline-flex items-center justify-center gap-2 rounded-xl border text-xs font-semibold transition-all duration-200 cursor-pointer touch-manipulation active:scale-[0.99]"
      :class="accentVariant === 'admin'
        ? 'border-admin/35 bg-admin/10 text-admin hover:bg-admin/15 hover:border-admin/50'
        : 'border-gold/35 bg-gold/10 text-gold hover:bg-gold/15 hover:border-gold/50'"
    >
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="w-4 h-4 shrink-0">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
      </svg>
      <span>{{ filledNotice ? 'Demo Credentials Filled' : label }}</span>
    </button>
  </div>
</template>

<script setup>
import { ref } from 'vue';

defineProps({
  visible: { type: Boolean, default: true },
  label: { type: String, default: 'Demo Login' },
  accentVariant: { type: String, default: 'gold' },
});

const emit = defineEmits(['fill']);

const filledNotice = ref(false);
let resetTimer;

function handleClick() {
  emit('fill');
  filledNotice.value = true;
  clearTimeout(resetTimer);
  resetTimer = setTimeout(() => {
    filledNotice.value = false;
  }, 1500);
}
</script>
