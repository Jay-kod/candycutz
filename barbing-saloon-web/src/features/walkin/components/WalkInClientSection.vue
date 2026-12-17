<template>
  <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 sm:p-7 relative overflow-hidden group hover:border-admin/40 transition-all">
    <span class="absolute top-1.5 left-1.5 w-1.5 h-1.5 border-t border-l border-admin/30 group-hover:border-admin transition-colors"></span>
    <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 border-t border-r border-admin/30 group-hover:border-admin transition-colors"></span>
    <span class="absolute bottom-1.5 left-1.5 w-1.5 h-1.5 border-b border-l border-admin/30 group-hover:border-admin transition-colors"></span>
    <span class="absolute bottom-1.5 right-1.5 w-1.5 h-1.5 border-b border-r border-admin/30 group-hover:border-admin transition-colors"></span>

    <!-- Section Title + Two-Way Toggle -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 pb-4 border-b border-theme-border">
      <div class="flex items-center gap-3.5">
        <div class="h-10 w-10 rounded-xl bg-admin/10 border border-admin/20 flex items-center justify-center text-admin shrink-0">
          <UserIcon class="h-5 w-5" />
        </div>
        <div>
          <h2 class="text-base font-bold text-theme-text tracking-wide">Client Intake Mode &amp; Settlement</h2>
          <p class="text-xs text-theme-text-muted">Default Express mode generates a daily walk-in ticket with zero typing.</p>
        </div>
      </div>

      <div class="inline-flex rounded-xl bg-theme-bg p-1 border border-theme-border self-start sm:self-auto">
        <button
          type="button"
          @click="updateField('walk_in_mode', 'express')"
          class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer"
          :class="modelValue.walk_in_mode !== 'detailed'
            ? 'bg-admin text-white shadow-sm'
            : 'text-theme-text-muted hover:text-theme-text'"
        >
          Express (No Info)
        </button>
        <button
          type="button"
          @click="updateField('walk_in_mode', 'detailed')"
          class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer"
          :class="modelValue.walk_in_mode === 'detailed'
            ? 'bg-admin text-white shadow-sm'
            : 'text-theme-text-muted hover:text-theme-text'"
        >
          Client Details
        </button>
      </div>
    </div>

    <div class="space-y-4">
      <!-- Express Banner OR Detailed Inputs -->
      <div
        v-if="modelValue.walk_in_mode !== 'detailed'"
        class="rounded-xl border border-admin/30 bg-admin/5 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <div class="space-y-1 min-w-0">
          <p class="text-[10px] font-mono uppercase tracking-wider text-admin font-bold">Auto-Generated Walk-In Title</p>
          <p class="font-mono text-sm font-bold text-theme-text truncate">{{ expressPreviewLabel }}</p>
          <p class="text-[11px] text-theme-text-muted">Counter resets to #001 every day. Select style &amp; payment status below.</p>
        </div>
        <span class="px-3 py-1 rounded-lg bg-admin/15 border border-admin/30 text-admin font-mono text-xs font-black shrink-0 self-start sm:self-center">
          {{ dailyCounter?.formatted_counter || '#001' }}
        </span>
      </div>

      <div v-else class="space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-[11px] uppercase tracking-wider text-theme-text-muted font-semibold mb-1.5">
              Full Name <span class="text-theme-text-muted opacity-60 text-[10px] lowercase">(optional)</span>
            </label>
            <div class="relative">
              <input
                :value="modelValue.customer_name"
                @input="updateField('customer_name', $event.target.value)"
                type="text"
                placeholder="e.g. Tunde Balogun (blank = auto label)"
                class="w-full rounded-xl border border-theme-border bg-theme-bg pl-10 pr-4 py-3 text-sm text-theme-text placeholder:text-theme-text-muted outline-none transition-all focus:border-admin/60 focus:bg-theme-surface focus:ring-1 focus:ring-admin/30"
              />
              <UserCircleIcon class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-theme-text-muted pointer-events-none" />
            </div>
          </div>

          <div>
            <label class="block text-[11px] uppercase tracking-wider text-theme-text-muted font-semibold mb-1.5">
              Phone Number <span class="text-theme-text-muted opacity-60 text-[10px] lowercase">(optional)</span>
            </label>
            <div class="relative">
              <input
                :value="modelValue.customer_phone"
                @input="updateField('customer_phone', $event.target.value)"
                type="tel"
                placeholder="e.g. 0803 123 4567"
                class="w-full rounded-xl border border-theme-border bg-theme-bg pl-10 pr-4 py-3 text-sm text-theme-text placeholder:text-theme-text-muted outline-none transition-all focus:border-admin/60 focus:bg-theme-surface focus:ring-1 focus:ring-admin/30 font-mono"
              />
              <PhoneIcon class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-theme-text-muted pointer-events-none" />
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-[11px] uppercase tracking-wider text-theme-text-muted font-semibold mb-1.5">
              Email <span class="text-theme-text-muted opacity-60 text-[10px] lowercase">(optional)</span>
            </label>
            <div class="relative">
              <input
                :value="modelValue.customer_email"
                @input="updateField('customer_email', $event.target.value)"
                type="email"
                placeholder="client@example.com"
                class="w-full rounded-xl border border-theme-border bg-theme-bg pl-10 pr-4 py-3 text-sm text-theme-text placeholder:text-theme-text-muted outline-none transition-all focus:border-admin/60 focus:bg-theme-surface focus:ring-1 focus:ring-admin/30"
              />
              <EnvelopeIcon class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-theme-text-muted pointer-events-none" />
            </div>
          </div>

          <div>
            <div class="flex items-center justify-between mb-1.5">
              <label class="text-[11px] uppercase tracking-wider text-theme-text-muted font-semibold">Time Slot</label>
              <button type="button" @click="setNow" class="text-[10px] font-mono text-admin hover:text-admin-light underline uppercase tracking-wider cursor-pointer">
                Snap to Now
              </button>
            </div>
            <div class="relative">
              <input
                :value="modelValue.appointment_time"
                @input="updateField('appointment_time', $event.target.value)"
                type="time"
                class="w-full rounded-xl border border-theme-border bg-theme-bg pl-10 pr-4 py-3 text-sm text-theme-text outline-none transition-all focus:border-admin/60 focus:bg-theme-surface focus:ring-1 focus:ring-admin/30 font-mono"
              />
              <ClockIcon class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-theme-text-muted pointer-events-none" />
            </div>
          </div>
        </div>
      </div>

      <!-- Payment Method Pills (Always visible) -->
      <div class="pt-2">
        <label class="block text-[11px] uppercase tracking-wider text-theme-text-muted font-semibold mb-2">
          Payment Status &amp; Method <span class="text-admin">*</span>
        </label>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
          <button
            v-for="pm in paymentMethods"
            :key="pm.id"
            type="button"
            @click="updateField('payment_method', pm.id)"
            class="flex items-center justify-center gap-2 p-2.5 rounded-xl border text-xs font-semibold transition-all cursor-pointer"
            :class="modelValue.payment_method === pm.id
              ? 'border-admin bg-admin/15 text-theme-text shadow-sm ring-1 ring-admin/40'
              : 'border-theme-border bg-theme-bg text-theme-text-muted hover:text-theme-text'"
          >
            <component :is="pm.icon" class="h-4 w-4" :class="modelValue.payment_method === pm.id ? 'text-admin' : 'text-theme-text-muted'" />
            <span>{{ pm.label }}</span>
          </button>
        </div>
      </div>

      <!-- Optional Styling Notes -->
      <div class="pt-1">
        <label class="block text-[11px] uppercase tracking-wider text-theme-text-muted font-semibold mb-1.5">
          Styling Notes <span class="text-theme-text-muted opacity-60 text-[10px] lowercase">(optional)</span>
        </label>
        <div class="relative">
          <input
            :value="modelValue.notes"
            @input="updateField('notes', $event.target.value)"
            type="text"
            placeholder="e.g. Low skin fade, razor line"
            class="w-full rounded-xl border border-theme-border bg-theme-bg pl-10 pr-4 py-3 text-xs text-theme-text placeholder:text-theme-text-muted outline-none transition-all focus:border-admin/60 focus:bg-theme-surface"
          />
          <ChatBubbleBottomCenterTextIcon class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-theme-text-muted pointer-events-none" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import {
  UserIcon, UserCircleIcon, PhoneIcon, EnvelopeIcon, ClockIcon,
  BanknotesIcon, CreditCardIcon, DevicePhoneMobileIcon, CheckBadgeIcon,
  ChatBubbleBottomCenterTextIcon
} from '@heroicons/vue/24/outline';

const props = defineProps({
  modelValue: { type: Object, required: true },
  dailyCounter: { type: Object, default: null },
  expressPreviewLabel: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const paymentMethods = [
  { id: 'cash', label: 'Paid · Cash', icon: BanknotesIcon },
  { id: 'pos', label: 'Paid · POS', icon: CreditCardIcon },
  { id: 'transfer', label: 'Paid · Transfer', icon: DevicePhoneMobileIcon },
  { id: 'pending', label: 'Unpaid · Later', icon: CheckBadgeIcon },
];

const updateField = (field, val) => {
  emit('update:modelValue', { ...props.modelValue, [field]: val });
};

const setNow = () => {
  const now = new Date();
  emit('update:modelValue', {
    ...props.modelValue,
    appointment_date: now.toISOString().split('T')[0],
    appointment_time: now.toTimeString().slice(0, 5),
  });
};
</script>
