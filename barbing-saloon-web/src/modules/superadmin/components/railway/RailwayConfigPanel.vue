<template>
  <section
    data-test="railway-config-panel"
    class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-4 sm:p-5 shadow-sm space-y-4"
  >
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[var(--color-border-subtle)] pb-3">
      <div>
        <h2 class="font-display text-base font-bold text-[var(--color-text-primary)]">
          Railway API Credentials
        </h2>
        <p class="text-xs text-[var(--color-text-muted)]" style="text-align: left; hyphens: none;">
          Stored encrypted in CandyCutz settings. Never exposed to non-Super-Admin users or frontend storage.
        </p>
      </div>
      <span
        v-if="config?.token_configured"
        class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-[11px] font-mono font-bold text-emerald-700 dark:text-emerald-400 shrink-0"
      >
        Token saved ({{ config.token_hint }})
      </span>
    </div>

    <form class="space-y-3.5" @submit.prevent="handleSubmit">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] mb-1.5">
            Project ID *
          </label>
          <input
            v-model="localForm.project_id"
            type="text"
            required
            data-test="railway-project-input"
            placeholder="8a9e0ab0-ab7d-46ee-9e3f-0e341ba4bc80"
            class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2 text-base sm:text-sm font-mono text-[var(--color-text-primary)] outline-none focus:border-rose-500"
          />
        </div>

        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] mb-1.5">
            Environment ID <span class="font-normal lowercase">(optional)</span>
          </label>
          <input
            v-model="localForm.environment_id"
            type="text"
            data-test="railway-env-input"
            placeholder="Leave blank for production"
            class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2 text-base sm:text-sm font-mono text-[var(--color-text-primary)] outline-none focus:border-rose-500"
          />
        </div>

        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] mb-1.5">
            Railway API Token {{ config?.token_configured ? '(leave blank to keep current)' : '*' }}
          </label>
          <input
            v-model="localForm.api_token"
            type="password"
            autocomplete="new-password"
            data-test="railway-token-input"
            :placeholder="config?.token_configured ? `Current: ${config.token_hint}` : 'Paste Railway Account/Workspace token'"
            class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2 text-base sm:text-sm font-mono text-[var(--color-text-primary)] outline-none focus:border-rose-500"
          />
        </div>

        <div>
          <label class="block text-[10px] font-bold uppercase tracking-wider text-[var(--color-text-muted)] mb-1.5">
            Monthly Alert Budget (USD)
          </label>
          <input
            v-model="localForm.monthly_budget_usd"
            type="number"
            min="1"
            step="0.5"
            data-test="railway-budget-input"
            class="w-full min-h-[42px] rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-input)] px-3.5 py-2 text-base sm:text-sm font-mono text-[var(--color-text-primary)] outline-none focus:border-rose-500"
          />
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-end gap-2.5 pt-1">
        <button
          type="button"
          data-test="railway-test-btn"
          :disabled="testing || saving"
          @click="$emit('test-connection')"
          class="min-h-[40px] px-4 py-2 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-xs font-bold text-[var(--color-text-primary)] hover:border-sky-500/50 cursor-pointer disabled:opacity-50"
        >
          {{ testing ? 'Testing...' : 'Test Connection' }}
        </button>

        <button
          type="submit"
          data-test="railway-save-btn"
          :disabled="saving || !localForm.project_id.trim()"
          class="min-h-[40px] px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold cursor-pointer disabled:opacity-50"
        >
          {{ saving ? 'Saving...' : 'Save Credentials' }}
        </button>
      </div>
    </form>
  </section>
</template>

<script setup>
import { reactive, watch } from 'vue';

const props = defineProps({
  config: { type: Object, default: () => ({}) },
  saving: { type: Boolean, default: false },
  testing: { type: Boolean, default: false },
});

const emit = defineEmits(['save', 'test-connection']);

const localForm = reactive({
  project_id: props.config?.project_id || '8a9e0ab0-ab7d-46ee-9e3f-0e341ba4bc80',
  environment_id: props.config?.environment_id || '',
  api_token: '',
  monthly_budget_usd: props.config?.monthly_budget_usd || 5,
});

watch(
  () => props.config,
  (next) => {
    if (!next) return;
    if (next.project_id) localForm.project_id = next.project_id;
    localForm.environment_id = next.environment_id || '';
    localForm.monthly_budget_usd = next.monthly_budget_usd || 5;
  },
  { deep: true }
);

function handleSubmit() {
  emit('save', {
    project_id: localForm.project_id.trim(),
    environment_id: localForm.environment_id.trim() || null,
    api_token: localForm.api_token.trim() || null,
    monthly_budget_usd: Number(localForm.monthly_budget_usd || 5),
  });
  localForm.api_token = '';
}
</script>
