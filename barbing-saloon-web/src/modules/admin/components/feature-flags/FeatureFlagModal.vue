<template>
  <Teleport to="body">
    <div 
      v-if="modelValue" 
      class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md animate-fade-in"
      @click.self="$emit('update:modelValue', false)"
    >
      <div 
        class="w-full max-w-lg rounded-[2rem] bg-theme-surface border border-theme-border p-6 sm:p-8 space-y-6 shadow-2xl relative overflow-hidden"
      >
        <!-- Background Ambient Glow -->
        <div class="absolute -right-20 -top-20 h-56 w-56 rounded-full bg-admin/10 blur-[80px] pointer-events-none"></div>

        <!-- Header -->
        <div class="flex items-center justify-between pb-4 border-b border-theme-border relative z-10">
          <div>
            <h3 class="font-display text-xl font-bold text-theme-text tracking-tight">
              {{ editingFlag ? 'Edit Feature Flag' : 'Configure New Feature Flag' }}
            </h3>
            <p class="text-xs text-theme-muted mt-0.5">
              {{ editingFlag ? 'Adjust the web rollout percentage and active state.' : 'Define a unique key and web rollout scope.' }}
            </p>
          </div>
          <button 
            @click="$emit('update:modelValue', false)" 
            class="p-2 rounded-xl text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle transition-colors"
          >
            <XMarkIcon class="h-5 w-5" />
          </button>
        </div>

        <!-- Form Body -->
        <form @submit.prevent="$emit('save')" class="space-y-5 relative z-10">
          <!-- Flag Key (Identifier) -->
          <div class="space-y-1.5">
            <label class="text-[11px] font-bold uppercase tracking-wider text-theme-muted">
              Flag Key (Unique Identifier) <span class="text-admin-dark dark:text-admin-light">*</span>
            </label>
            <input 
              v-model="form.key" 
              type="text" 
              required
              :disabled="!!editingFlag"
              placeholder="e.g. instant_booking_checkout"
              class="w-full px-4 py-2.5 rounded-xl bg-theme-surface-subtle border border-theme-border text-theme-text text-xs font-mono placeholder:text-theme-muted/60 focus:outline-none focus:border-admin/50 focus:bg-theme-surface-subtle transition-all disabled:opacity-50"
            />
            <p class="text-[10px] text-theme-muted/60">Snake_case recommended. Used by the web portal to evaluate feature status.</p>
          </div>

          <!-- Display Name -->
          <div class="space-y-1.5">
            <label class="text-[11px] font-bold uppercase tracking-wider text-theme-muted">
              Display Name <span class="text-admin-dark dark:text-admin-light">*</span>
            </label>
            <input 
              v-model="form.name" 
              type="text" 
              required
              placeholder="e.g. Instant Booking Checkout"
              class="w-full px-4 py-2.5 rounded-xl bg-theme-surface-subtle border border-theme-border text-theme-text text-xs placeholder:text-theme-muted/60 focus:outline-none focus:border-admin/50 focus:bg-theme-surface-subtle transition-all"
            />
          </div>

          <!-- Description -->
          <div class="space-y-1.5">
            <label class="text-[11px] font-bold uppercase tracking-wider text-theme-muted">
              Operational Description
            </label>
            <textarea 
              v-model="form.description" 
              rows="2" 
              placeholder="Explain which user flows or components this flag controls..."
              class="w-full px-4 py-2.5 rounded-xl bg-theme-surface-subtle border border-theme-border text-theme-text text-xs placeholder:text-theme-muted/60 focus:outline-none focus:border-admin/50 focus:bg-theme-surface-subtle resize-none transition-all"
            ></textarea>
          </div>

          <!-- Rollout Percentage Slider -->
          <div class="space-y-2 pt-1">
            <div class="flex items-center justify-between">
              <label class="text-[11px] font-bold uppercase tracking-wider text-theme-muted">
                Rollout Percentage
              </label>
              <span class="font-mono text-xs font-bold text-admin-dark dark:text-admin-light">{{ form.rollout_percentage }}% traffic</span>
            </div>
            <input 
              type="range" 
              v-model.number="form.rollout_percentage" 
              min="0" 
              max="100" 
              step="5"
              class="w-full h-2 rounded-full appearance-none bg-theme-surface-subtle accent-admin cursor-pointer"
            />
            <div class="flex items-center justify-between text-[10px] text-theme-muted/60 font-mono">
              <button type="button" @click="form.rollout_percentage = 0" class="hover:text-theme-text">0%</button>
              <button type="button" @click="form.rollout_percentage = 25" class="hover:text-theme-text">25%</button>
              <button type="button" @click="form.rollout_percentage = 50" class="hover:text-theme-text">50%</button>
              <button type="button" @click="form.rollout_percentage = 75" class="hover:text-theme-text">75%</button>
              <button type="button" @click="form.rollout_percentage = 100" class="hover:text-theme-text">100%</button>
            </div>
          </div>

          <!-- Active State Checkbox -->
          <div class="flex items-center gap-3 p-3.5 rounded-xl border border-theme-border bg-theme-surface/[0.02]">
            <input 
              type="checkbox" 
              id="active_state" 
              v-model="form.is_active" 
              class="h-4 w-4 rounded accent-emerald-500 cursor-pointer" 
            />
            <label for="active_state" class="text-xs text-theme-text/80 cursor-pointer font-medium select-none">
              Flag is active immediately upon saving
            </label>
          </div>

          <!-- Actions -->
          <div class="flex items-center gap-3 pt-3 border-t border-theme-border">
            <button 
              type="button" 
              @click="$emit('update:modelValue', false)"
              class="px-4 py-2.5 rounded-xl bg-theme-surface-subtle hover:bg-theme-surface-subtle text-theme-muted hover:text-theme-text text-xs font-semibold transition-all"
            >
              Cancel
            </button>
            <button 
              type="submit" 
              :disabled="saving || !form.key || !form.name"
              class="flex-1 flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-admin to-admin-light text-obsidian text-xs font-bold shadow-[0_4px_20px_rgba(255,103,0,0.25)] hover:shadow-[0_6px_28px_rgba(255,103,0,0.4)] disabled:opacity-40 transition-all"
            >
              <ArrowPathIcon v-if="saving" class="h-4 w-4 animate-spin" />
              <span>{{ saving ? 'Saving Flag...' : (editingFlag ? 'Update Flag' : 'Create Flag') }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { XMarkIcon, ArrowPathIcon } from '@heroicons/vue/24/outline';

defineProps({
  modelValue: {
    type: Boolean,
    default: false
  },
  editingFlag: {
    type: Object,
    default: null
  },
  form: {
    type: Object,
    required: true
  },
  saving: {
    type: Boolean,
    default: false
  }
});

defineEmits(['update:modelValue', 'save']);
</script>
