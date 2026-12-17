<template>
  <div class="bg-white dark:bg-[#12161C] rounded-3xl border border-slate-200 dark:border-white/[0.08] p-4 xs:p-6 sm:p-8 relative overflow-hidden group hover:border-gold/30 transition-all duration-300 shadow-xl">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 relative z-10">
      <div class="flex items-center gap-3.5">
        <div class="h-11 w-11 rounded-2xl bg-slate-100 dark:bg-white/[0.04] border border-slate-200 dark:border-white/[0.08] flex items-center justify-center text-slate-600 dark:text-slate-300 group-hover:text-gold group-hover:bg-gold/10 group-hover:border-gold/20 transition-all duration-300 shrink-0">
          <UserIcon class="h-5 w-5" />
        </div>
        <div>
          <h2 class="text-lg font-display text-slate-900 dark:text-white font-bold">Client Mode</h2>
          <p class="text-xs text-slate-500 dark:text-slate-400">Skip details for speed or record optional contact info.</p>
        </div>
      </div>

      <!-- Two-way Mode Switch -->
      <div class="inline-flex rounded-2xl bg-slate-100 dark:bg-[#0B0F13] p-1 border border-slate-200 dark:border-white/[0.08] self-start sm:self-auto">
        <button
          type="button"
          @click="$emit('update:walk_in_mode', 'express')"
          class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
          :class="form.walk_in_mode !== 'detailed'
            ? 'bg-gold text-slate-950 shadow-sm'
            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
        >
          Express (No Info)
        </button>
        <button
          type="button"
          @click="$emit('update:walk_in_mode', 'detailed')"
          class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer"
          :class="form.walk_in_mode === 'detailed'
            ? 'bg-gold text-slate-950 shadow-sm'
            : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
        >
          Add Client Details
        </button>
      </div>
    </div>

    <!-- Express Mode Preview Banner -->
    <div
      v-if="form.walk_in_mode !== 'detailed'"
      class="rounded-2xl border border-gold/30 bg-gold/5 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 relative z-10"
    >
      <div class="space-y-1 min-w-0">
        <span class="text-[10px] font-bold uppercase tracking-widest text-gold">Auto-Generated Daily Walk-In Label</span>
        <p class="font-mono text-sm font-bold text-slate-900 dark:text-white truncate">
          {{ expressPreviewLabel }}
        </p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">
          No customer details needed. Pick the style and payment status below to check in immediately.
        </p>
      </div>
      <span class="px-3 py-1 rounded-xl bg-gold/15 border border-gold/30 text-gold font-mono text-xs font-black shrink-0 self-start sm:self-center">
        {{ dailyCounter?.formatted_counter || '#001' }}
      </span>
    </div>

    <!-- Optional Client Details Inputs -->
    <div v-else class="space-y-4 relative z-10">
      <div class="relative">
        <label class="block text-[10px] uppercase tracking-widest text-slate-500 dark:text-slate-400 font-bold mb-2 ml-1">
          Full Name <span class="text-slate-400 font-normal lowercase">(optional)</span>
        </label>
        <div class="relative">
          <input
            :value="form.customer_name"
            @input="$emit('update:customer_name', $event.target.value)"
            type="text"
            placeholder="e.g. Adeola Johnson (leave blank for auto-label)"
            class="w-full bg-slate-50 dark:bg-[#0B0F13] border border-slate-200 dark:border-white/[0.08] rounded-2xl py-3.5 pl-11 pr-4 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none focus:border-gold/50 focus:ring-1 focus:ring-gold/30 transition-all"
          />
          <UserIcon class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="block text-[10px] uppercase tracking-widest text-slate-500 dark:text-slate-400 font-bold mb-2 ml-1">
            Phone Number <span class="text-slate-400 font-normal lowercase">(optional)</span>
          </label>
          <div class="relative">
            <input
              :value="form.customer_phone"
              @input="$emit('update:customer_phone', $event.target.value)"
              type="tel"
              placeholder="0801 234 5678"
              class="w-full bg-slate-50 dark:bg-[#0B0F13] border border-slate-200 dark:border-white/[0.08] rounded-2xl py-3.5 pl-11 pr-4 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none focus:border-gold/50 focus:ring-1 focus:ring-gold/30 transition-all"
            />
            <PhoneIcon class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
          </div>
        </div>

        <div>
          <label class="block text-[10px] uppercase tracking-widest text-slate-500 dark:text-slate-400 font-bold mb-2 ml-1">
            Email <span class="text-slate-400 dark:text-slate-500 font-normal lowercase">(optional)</span>
          </label>
          <div class="relative">
            <input
              :value="form.customer_email"
              @input="$emit('update:customer_email', $event.target.value)"
              type="email"
              placeholder="client@domain.com"
              class="w-full bg-slate-50 dark:bg-[#0B0F13] border border-slate-200 dark:border-white/[0.08] rounded-2xl py-3.5 pl-11 pr-4 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none focus:border-gold/50 focus:ring-1 focus:ring-gold/30 transition-all"
            />
            <EnvelopeIcon class="absolute left-4 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400 dark:text-slate-500" />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { UserIcon, PhoneIcon, EnvelopeIcon } from '@heroicons/vue/24/outline';

defineProps({
  form: { type: Object, required: true },
  dailyCounter: { type: Object, default: null },
  expressPreviewLabel: { type: String, default: '' },
});

defineEmits(['update:walk_in_mode', 'update:customer_name', 'update:customer_phone', 'update:customer_email']);
</script>
