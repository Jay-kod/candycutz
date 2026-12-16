<template>
  <BaseModal :open="isOpen" :isOpen="isOpen" @close="closeModal">
    <template #title>Manual Verification Override</template>
    <template #content>
      <div class="flex flex-col items-center text-center mb-5">
        <AlertIconBadge type="success" tone="success" category="booking" size="lg" class="mb-3.5" />
        <p class="text-[13.5px] text-neutral-500 dark:text-neutral-400 max-w-sm mx-auto leading-relaxed">
          You are about to manually verify this appointment. This overrides barber validation and immediately marks it <strong class="text-emerald-600 dark:text-emerald-400">Completed</strong>.
        </p>
      </div>

      <div class="rounded-2xl border border-neutral-200/80 dark:border-white/[0.08] bg-neutral-50 dark:bg-white/[0.04] p-4 mb-6">
        <div class="grid grid-cols-2 gap-3.5 text-xs">
          <div>
            <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-white/40 font-semibold mb-0.5">Customer</p>
            <p class="text-neutral-900 dark:text-white font-semibold truncate">{{ item?.customer_name || 'Walk-in Client' }}</p>
          </div>
          <div>
            <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-white/40 font-semibold mb-0.5">Barber</p>
            <p class="text-neutral-900 dark:text-white font-semibold truncate">{{ item?.barber_name || 'Unassigned' }}</p>
          </div>
          <div>
            <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-white/40 font-semibold mb-0.5">Service</p>
            <p class="text-neutral-900 dark:text-white font-semibold truncate">{{ item?.service_name || 'Custom Cut' }}</p>
          </div>
          <div>
            <p class="text-[10px] uppercase tracking-wider text-neutral-400 dark:text-white/40 font-semibold mb-0.5">Security Code</p>
            <p class="font-mono text-base font-bold text-emerald-600 dark:text-emerald-400 tracking-wider">{{ item?.verification_code }}</p>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3 md:flex md:items-center md:justify-end">
        <button
          type="button"
          @click="closeModal"
          class="w-full md:w-auto rounded-full md:rounded-xl bg-neutral-100 hover:bg-neutral-200/80 dark:bg-white/[0.08] dark:hover:bg-white/[0.14] px-4 py-3 md:py-2 text-xs font-semibold text-neutral-800 dark:text-neutral-200 transition-colors cursor-pointer"
        >
          Cancel
        </button>
        <button
          type="button"
          @click="confirm"
          :disabled="isVerifying"
          class="inline-flex w-full md:w-auto items-center justify-center gap-1.5 rounded-full md:rounded-xl bg-[#18181B] hover:bg-[#27272A] dark:bg-white dark:hover:bg-neutral-100 px-4 py-3 md:py-2 text-xs font-bold text-white dark:text-[#111827] shadow-sm transition-all disabled:opacity-50 cursor-pointer"
        >
          <div v-if="isVerifying" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current/30 border-t-current"></div>
          <ShieldCheckIcon v-else class="h-4 w-4" />
          <span>{{ isVerifying ? 'Verifying...' : 'Verify Now' }}</span>
        </button>
      </div>
    </template>
  </BaseModal>
</template>

<script setup>
import { ShieldCheckIcon } from '@heroicons/vue/24/outline';
import BaseModal from '@/core/components/BaseModal.vue';
import AlertIconBadge from '@/core/components/AlertIconBadge.vue';

const props = defineProps({
  isOpen: {
    type: Boolean,
    default: false
  },
  item: {
    type: Object,
    default: null
  },
  isVerifying: {
    type: Boolean,
    default: false
  }
});

const emit = defineEmits(['close', 'confirm']);

function closeModal() {
  emit('close');
}

function confirm() {
  if (props.item) {
    emit('confirm', props.item.id);
  }
}
</script>
