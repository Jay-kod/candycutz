<template>
  <section
    class="min-w-0 w-full rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden"
    data-test="walkin-customer-card"
  >
    <!-- Header & Mode Switch -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--color-border-subtle)] px-4 sm:px-5 py-3.5 sm:py-4">
      <div class="flex items-center gap-3 min-w-0">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--color-accent)]/12 border border-[var(--color-accent)]/25">
          <UserIcon class="h-4.5 w-4.5 text-[var(--color-accent)]" aria-hidden="true" />
        </div>
        <div class="min-w-0">
          <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] truncate">
            Guest Info &amp; Notes
          </h2>
          <p
            class="text-[11px] font-medium text-[var(--color-text-muted)] truncate"
            style="text-align: left; hyphens: none;"
          >
            Optional guest details
          </p>
        </div>
      </div>

      <div class="grid grid-cols-2 sm:inline-flex rounded-xl bg-[var(--color-bg-tertiary)] p-1 border border-[var(--color-border)] self-stretch sm:self-auto">
        <button
          type="button"
          data-test="mode-express"
          :aria-pressed="form.walk_in_mode !== 'detailed'"
          @click="$emit('update:walk_in_mode', 'express')"
          class="min-h-[34px] px-3 py-1 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
          :class="
            form.walk_in_mode !== 'detailed'
              ? 'bg-[var(--color-accent)] text-[var(--color-accent-foreground)] shadow-xs font-bold'
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          Express (Auto)
        </button>
        <button
          type="button"
          data-test="mode-detailed"
          :aria-pressed="form.walk_in_mode === 'detailed'"
          @click="$emit('update:walk_in_mode', 'detailed')"
          class="min-h-[34px] px-3 py-1 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
          :class="
            form.walk_in_mode === 'detailed'
              ? 'bg-[var(--color-accent)] text-[var(--color-accent-foreground)] shadow-xs font-bold'
              : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
          "
        >
          Client Info
        </button>
      </div>
    </div>

    <div class="p-4 sm:p-5 space-y-4">
      <!-- Express Auto-Ticket Preview -->
      <div
        v-if="form.walk_in_mode !== 'detailed'"
        class="rounded-xl border border-amber-300/65 dark:border-amber-500/35 bg-amber-50/75 dark:bg-amber-500/[0.08] p-3.5 flex items-center justify-between gap-3"
      >
        <div class="min-w-0">
          <p
            class="text-[10px] font-bold uppercase tracking-widest text-amber-700 dark:text-amber-400"
            style="text-align: left; hyphens: none;"
          >
            Auto Ticket Label
          </p>
          <p
            class="mt-0.5 font-mono text-xs sm:text-sm font-bold text-[var(--color-text-primary)] truncate"
            style="text-align: left; hyphens: none;"
          >
            {{ expressPreviewLabel }}
          </p>
        </div>
        <span class="px-2.5 py-1 rounded-lg bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 text-[var(--color-accent)] font-mono text-xs font-black shrink-0">
          {{ dailyCounter?.formatted_counter || '#001' }}
        </span>
      </div>

      <!-- Optional Detailed Inputs -->
      <div v-else class="space-y-3">
        <div>
          <label class="block text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-1.5">
            Guest Name <span class="font-normal lowercase">(optional)</span>
          </label>
          <div class="relative">
            <UserIcon class="h-4 w-4 text-[var(--color-text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
            <input
              :value="form.customer_name"
              @input="$emit('update:customer_name', $event.target.value)"
              type="text"
              data-test="customer-name-input"
              placeholder="e.g. Adeola Johnson"
              class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] pl-10 pr-3.5 py-2 text-base sm:text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label class="block text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-1.5">
              Phone <span class="font-normal lowercase">(optional)</span>
            </label>
            <div class="relative">
              <PhoneIcon class="h-4 w-4 text-[var(--color-text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                :value="form.customer_phone"
                @input="$emit('update:customer_phone', $event.target.value)"
                type="tel"
                data-test="customer-phone-input"
                placeholder="0801 234 5678"
                class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] pl-10 pr-3.5 py-2 text-base sm:text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
              />
            </div>
          </div>

          <div>
            <label class="block text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold mb-1.5">
              Email <span class="font-normal lowercase">(optional)</span>
            </label>
            <div class="relative">
              <EnvelopeIcon class="h-4 w-4 text-[var(--color-text-muted)] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                :value="form.customer_email"
                @input="$emit('update:customer_email', $event.target.value)"
                type="email"
                data-test="customer-email-input"
                placeholder="client@domain.com"
                class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] pl-10 pr-3.5 py-2 text-base sm:text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Optional Chair Note -->
      <div class="pt-3 border-t border-[var(--color-border-subtle)]">
        <button
          v-if="!notesOpen && !form.notes"
          type="button"
          data-test="toggle-notes-btn"
          @click="notesOpen = true"
          class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--color-text-secondary)] hover:text-[var(--color-accent)] transition-colors cursor-pointer"
        >
          <ChatBubbleLeftEllipsisIcon class="h-4 w-4" aria-hidden="true" />
          <span>+ Add chair note</span>
        </button>

        <div v-else class="space-y-1.5">
          <div class="flex items-center justify-between">
            <label class="text-[10px] uppercase tracking-wider text-[var(--color-text-muted)] font-bold">
              Chair Note <span class="font-normal lowercase">(optional)</span>
            </label>
            <button
              v-if="!form.notes"
              type="button"
              @click="notesOpen = false"
              class="text-[11px] font-medium text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)] cursor-pointer"
            >
              Hide
            </button>
          </div>
          <input
            :value="form.notes"
            @input="$emit('update:notes', $event.target.value)"
            type="text"
            maxlength="250"
            data-test="walkin-notes-input"
            placeholder="e.g. Low taper, keep beard sharp, sensitive skin..."
            class="w-full min-h-[40px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2 text-base sm:text-sm text-[var(--color-text-primary)] placeholder:text-[var(--color-text-muted)] outline-none focus:border-[var(--color-accent)] transition-colors"
          />
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { ref } from 'vue';
import {
  ChatBubbleLeftEllipsisIcon,
  EnvelopeIcon,
  PhoneIcon,
  UserIcon,
} from '@heroicons/vue/24/outline';

defineProps({
  form: { type: Object, required: true },
  dailyCounter: { type: Object, default: null },
  expressPreviewLabel: { type: String, default: '' },
});

defineEmits([
  'update:walk_in_mode',
  'update:customer_name',
  'update:customer_phone',
  'update:customer_email',
  'update:notes',
]);

const notesOpen = ref(false);
</script>
