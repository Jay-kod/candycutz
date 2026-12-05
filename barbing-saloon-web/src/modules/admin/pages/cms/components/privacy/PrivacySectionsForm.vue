<template>
  <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-6 lg:p-8 shadow-xl space-y-6">
    <!-- Section Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-theme-border">
      <div class="flex items-center gap-3.5">
        <div class="h-10 w-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-700 dark:text-emerald-400 shadow-[0_0_15px_rgba(16,185,129,0.15)]">
          <ListBulletIcon class="h-5 w-5" />
        </div>
        <div>
          <h2 class="font-display text-xl text-theme-text tracking-tight">Legal Clauses & Articles Editor</h2>
          <p class="text-xs text-theme-muted mt-0.5">Author, reorder, and structure the data protection and privacy policies shown to customers.</p>
        </div>
      </div>
      <div class="flex items-center gap-2 self-start sm:self-auto">
        <button
          v-if="!hasDeactivationClause"
          @click="addComplianceClause"
          type="button"
          class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-amber-700 dark:text-amber-400 bg-amber-500/10 border border-amber-500/20 hover:bg-amber-500/20 transition-all"
          title="Add Apple/Google account deletion compliant clause"
        >
          <ShieldCheckIcon class="h-4 w-4" />
          <span>+ Add App Store Erasure Clause</span>
        </button>

        <button 
          @click="$emit('add-section')" 
          type="button"
          class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-obsidian bg-gradient-to-r from-admin to-admin-light shadow-md hover:shadow-lg active:scale-95 transition-all"
        >
          <PlusIcon class="h-4 w-4" />
          <span>Add Clause</span>
        </button>
      </div>
    </div>

    <!-- Clauses List -->
    <div class="space-y-4">
      <div 
        v-for="(section, index) in sections" 
        :key="index"
        class="rounded-xl border border-theme-border bg-theme-bg overflow-hidden p-5 sm:p-6 space-y-4 shadow-md transition-all hover:border-theme-border"
      >
        <!-- Clause Top Bar -->
        <div class="flex items-center justify-between pb-3 border-b border-theme-border">
          <div class="flex items-center gap-2.5">
            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-theme-surface-subtle text-amber-700 dark:text-amber-400 font-mono text-xs font-bold border border-theme-border">
              {{ index + 1 }}
            </span>
            <span class="text-xs font-bold text-theme-text uppercase tracking-wider">
              Clause {{ index + 1 }}
            </span>
          </div>

          <!-- Reorder & Action Controls -->
          <div class="flex items-center gap-1">
            <button 
              type="button"
              :disabled="index === 0"
              @click="$emit('move-section', index, -1)"
              class="p-1.5 rounded-lg text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle transition-colors disabled:opacity-20 disabled:cursor-not-allowed"
              title="Move clause up"
            >
              <ChevronUpIcon class="h-4 w-4" />
            </button>
            <button 
              type="button"
              :disabled="index === sections.length - 1"
              @click="$emit('move-section', index, 1)"
              class="p-1.5 rounded-lg text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle transition-colors disabled:opacity-20 disabled:cursor-not-allowed"
              title="Move clause down"
            >
              <ChevronDownIcon class="h-4 w-4" />
            </button>
            <div class="h-4 w-px bg-theme-surface-subtle mx-1"></div>
            <button 
              type="button"
              :disabled="sections.length <= 1"
              @click="$emit('remove-section', index)"
              class="flex items-center gap-1 px-2 py-1 rounded-lg text-xs font-medium text-rose-700 dark:text-rose-400 hover:text-rose-700 hover:bg-rose-500/10 transition-colors disabled:opacity-20 disabled:cursor-not-allowed"
              title="Remove clause"
            >
              <TrashIcon class="h-3.5 w-3.5" />
              <span class="hidden sm:inline">Delete</span>
            </button>
          </div>
        </div>

        <!-- Inputs: Heading & Body -->
        <div class="space-y-3">
          <div class="space-y-1.5">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted">
              Clause Heading / Title
            </label>
            <input 
              v-model="section.heading" 
              type="text" 
              placeholder="e.g. 1. Introduction or 4. Data Security" 
              class="w-full rounded-xl border border-theme-border bg-theme-surface px-4 py-2.5 text-sm font-semibold text-theme-text placeholder-white/20 focus:border-admin/60 focus:outline-none transition-all"
            />
          </div>

          <div class="space-y-1.5">
            <div class="flex items-center justify-between">
              <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted">
                Legal Text Content
              </label>
              <span class="text-[10px] font-mono text-theme-muted">
                {{ (section.body || '').length }} chars
              </span>
            </div>
            <textarea 
              v-model="section.body" 
              rows="5" 
              placeholder="Enter clause terms, bullet points, definitions, or statutory disclosures..." 
              class="w-full rounded-xl border border-theme-border bg-theme-surface px-4 py-3 text-xs sm:text-sm text-theme-text/90 placeholder-white/20 focus:border-admin/60 focus:outline-none transition-all resize-y leading-relaxed"
            ></textarea>
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom Add Clause Area -->
    <div class="pt-2">
      <button 
        @click="$emit('add-section')" 
        type="button"
        class="w-full rounded-xl border-2 border-dashed border-theme-border hover:border-admin/40 bg-theme-surface/[0.02] hover:bg-theme-surface-subtle py-4 text-xs font-bold uppercase tracking-wider text-theme-muted hover:text-theme-text transition-all duration-200 flex items-center justify-center gap-2 group"
      >
        <PlusIcon class="h-4 w-4 text-admin-dark dark:text-admin-light group-hover:scale-110 transition-transform" />
        <span>Append New Policy Clause</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { 
  ListBulletIcon, 
  PlusIcon, 
  ChevronUpIcon, 
  ChevronDownIcon, 
  TrashIcon, 
  ShieldCheckIcon 
} from '@heroicons/vue/24/outline';

const props = defineProps({
  sections: {
    type: Array,
    required: true
  },
  hasDeactivationClause: {
    type: Boolean,
    default: false
  }
});

defineEmits(['add-section', 'remove-section', 'move-section']);

const addComplianceClause = () => {
  const nextNum = props.sections.length + 1;
  props.sections.push({
    heading: `${nextNum}. Account Deactivation & Data Erasure (App Store & Play Store Compliance)`,
    body: 'In accordance with Apple Guideline 5.1.1(v) and Google Play user data policies, users have full autonomy to deactivate their accounts and request data deletion:\n\n• In-App Deactivation: You may initiate immediate account deactivation within the CandyCutz mobile app under Profile > Security > Deactivate Account.\n• Web Deletion Request: You can submit an account erasure request at https://candycutz.com/account-deletion or by emailing privacy@candycutz.com.\n• Data Retention Policy: Upon deactivation, your profile is immediately deactivated and active authentication tokens are revoked. Historical financial transaction logs are retained strictly in accordance with statutory accounting and tax regulations before being permanently purged.'
  });
};
</script>

