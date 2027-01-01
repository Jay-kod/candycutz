<script setup>
import { computed, ref, watch } from 'vue'
import {
  XMarkIcon,
  ArrowPathIcon,
  LightBulbIcon,
  CodeBracketIcon,
  GlobeAltIcon,
  FingerPrintIcon,
  ClipboardDocumentIcon,
} from '@heroicons/vue/24/outline'
import { useToast } from '@/core/composables/useToast'

const props = defineProps({
  drawerOpen: {
    type: Boolean,
    default: false,
  },
  drawerLoading: {
    type: Boolean,
    default: false,
  },
  selectedGroup: {
    type: Object,
    default: null,
  },
  selectedEvents: {
    type: Array,
    default: () => [],
  },
  statusUpdating: {
    type: Boolean,
    default: false,
  },
  remediatingId: {
    type: [Number, String, null],
    default: null,
  },
  remediationOutput: {
    type: Object,
    default: null,
  },
  severityColor: {
    type: Function,
    required: true,
  },
  statusColor: {
    type: Function,
    required: true,
  },
  formatTime: {
    type: Function,
    required: true,
  },
})

const emit = defineEmits(['closeDrawer', 'updateStatus', 'remediate', 'traceRequest'])
const toast = useToast()

const noteInput = ref('')

const resolvedHint = computed(() => {
  if (props.selectedGroup?.triage?.operator_hint) {
    return props.selectedGroup.triage.operator_hint
  }
  if (props.selectedGroup?.operator_hint) {
    return props.selectedGroup.operator_hint
  }
  const cat = String(props.selectedGroup?.category || '').toLowerCase()
  const exc = String(props.selectedGroup?.exception_class || '').toLowerCase()
  if (cat.includes('payment') || exc.includes('paystack')) {
    return 'Check Paystack API credentials, webhook signature secret, and circuit breaker status in Payments Ledger.'
  }
  if (cat.includes('mail') || cat.includes('notif') || exc.includes('brevo')) {
    return 'Check Brevo API key / verified sender in Brevo Email Setup and verify mail queue workers are healthy.'
  }
  if (cat.includes('auth') || cat.includes('security')) {
    return 'Verify Google OAuth origins/redirects, Sanctum stateful domains, or step-up 2FA state.'
  }
  return 'Trace the latest Request ID below, verify related env variables, resolve the incident, and clear failed jobs if applicable.'
})

const activeRemediationResult = computed(() => {
  if (!props.remediationOutput || !props.selectedGroup) return null
  return props.remediationOutput.groupId === props.selectedGroup.id ? props.remediationOutput : null
})

function formatActor(ev) {
  if (ev.user?.name || ev.user?.email) {
    const roleTag = ev.role || ev.user?.role || ''
    return `${ev.user.name || 'User'} (${ev.user.email || `#${ev.user.id}`})${roleTag ? ` · ${roleTag}` : ''}`
  }
  const rl = ev.context?.rate_limit
  if (rl?.actor_label) {
    return rl.actor_label
  }
  return ev.user_id ? `User #${ev.user_id}${ev.role ? ` · ${ev.role}` : ''}` : 'Anonymous / Guest'
}

function eventTraceText(ev) {
  return ev.trace || ev.stack_trace || ''
}

function eventUrl(ev) {
  return ev.url_redacted || ev.route_uri || ev.url || ''
}

async function copyDiagnosticBundle() {
  if (!props.selectedGroup) return
  const payload = {
    error_code: props.selectedGroup.error_code,
    severity: props.selectedGroup.severity,
    status: props.selectedGroup.status,
    category: props.selectedGroup.category,
    exception_class: props.selectedGroup.exception_class,
    sample_message: props.selectedGroup.sample_message,
    occurrences: props.selectedGroup.occurrences,
    latest_event: props.selectedEvents?.[0]
      ? {
          request_id: props.selectedEvents[0].request_id,
          http_status: props.selectedEvents[0].http_status,
          url: props.selectedEvents[0].url,
          message: props.selectedEvents[0].message,
          stack_trace: props.selectedEvents[0].stack_trace,
        }
      : null,
  }
  try {
    await navigator.clipboard.writeText(JSON.stringify(payload, null, 2))
    toast.success('Copied incident diagnostic bundle')
  } catch {
    toast.error('Clipboard copy unavailable')
  }
}

watch(() => props.selectedGroup, (group) => {
  noteInput.value = group?.resolution_note || ''
}, { immediate: true })

const handleStatusChange = (newStatus) => {
  emit('updateStatus', newStatus, noteInput.value || null)
}
</script>

<template>
  <Teleport to="body">
    <div v-if="drawerOpen" class="fixed inset-0 z-50 flex justify-end">
      <!-- Backdrop -->
      <div
        class="fixed inset-0 bg-black/70 backdrop-blur-sm transition-opacity"
        @click="$emit('closeDrawer')"
      ></div>

      <!-- Drawer Content -->
      <div class="relative w-full max-w-xl bg-theme-surface border-l border-theme-border overflow-y-auto shadow-2xl flex flex-col z-10">
        <!-- Drawer Header -->
        <div class="sticky top-0 z-20 bg-theme-surface backdrop-blur-md px-6 py-4 border-b border-theme-border flex items-center justify-between gap-2">
          <div>
            <h3 class="text-base font-bold text-theme-text tracking-tight">Incident Deep-Dive</h3>
            <p class="text-xs text-theme-muted">Classified error occurrence trace & status triage</p>
          </div>
          <div class="flex items-center gap-2">
            <button
              v-if="selectedGroup"
              type="button"
              class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-theme-border bg-theme-surface-subtle text-[11px] font-semibold text-theme-text hover:border-rose-500/40 cursor-pointer"
              @click="copyDiagnosticBundle"
            >
              <ClipboardDocumentIcon class="w-3.5 h-3.5" />
              <span>Copy Bundle</span>
            </button>
            <button
              type="button"
              @click="$emit('closeDrawer')"
              class="p-2 rounded-xl text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle transition-colors cursor-pointer"
            >
              <XMarkIcon class="w-5 h-5" />
            </button>
          </div>
        </div>

        <!-- Drawer Loading -->
        <div v-if="drawerLoading" class="p-16 flex flex-col items-center justify-center gap-3">
          <ArrowPathIcon class="w-8 h-8 text-rose-700 dark:text-rose-400 animate-spin" />
          <p class="text-xs text-theme-muted">Loading incident events & telemetry…</p>
        </div>

        <!-- Drawer Body -->
        <div v-else-if="selectedGroup" class="p-6 space-y-6 flex-1">
          <!-- Identity Card -->
          <div class="rounded-2xl p-4 bg-theme-surface border border-theme-border space-y-3">
            <div class="flex items-center justify-between">
              <span class="text-xs font-mono font-bold text-rose-700 dark:text-rose-400 bg-rose-500/10 px-2 py-0.5 rounded border border-rose-500/20">
                {{ selectedGroup.error_code }}
              </span>
              <div class="flex items-center gap-2">
                <span :class="['text-[10px] px-2 py-0.5 rounded-full border font-bold uppercase tracking-wider', severityColor(selectedGroup.severity)]">
                  {{ selectedGroup.severity }}
                </span>
                <span :class="['text-[10px] px-2 py-0.5 rounded-full border font-bold uppercase tracking-wider', statusColor(selectedGroup.status)]">
                  {{ selectedGroup.status }}
                </span>
              </div>
            </div>
            <p class="text-xs text-theme-text font-mono break-words leading-relaxed">
              {{ selectedGroup.sample_message }}
            </p>
          </div>

          <!-- Metadata 4-Grid -->
          <div class="grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-theme-surface border border-theme-border p-3">
              <span class="text-[10px] text-theme-muted uppercase font-semibold block mb-1">Occurrences</span>
              <span class="text-lg font-bold font-mono text-theme-text">{{ selectedGroup.occurrences }}</span>
            </div>
            <div class="rounded-xl bg-theme-surface border border-theme-border p-3">
              <span class="text-[10px] text-theme-muted uppercase font-semibold block mb-1">Category</span>
              <span class="text-xs font-mono text-theme-text capitalize">{{ selectedGroup.category || 'General' }}</span>
            </div>
            <div class="rounded-xl bg-theme-surface border border-theme-border p-3">
              <span class="text-[10px] text-theme-muted uppercase font-semibold block mb-1">First Detected</span>
              <span class="text-xs font-mono text-theme-text">{{ formatTime(selectedGroup.first_seen_at) }}</span>
            </div>
            <div class="rounded-xl bg-theme-surface border border-theme-border p-3">
              <span class="text-[10px] text-theme-muted uppercase font-semibold block mb-1">Latest Detection</span>
              <span class="text-xs font-mono text-theme-text">{{ formatTime(selectedGroup.last_seen_at) }}</span>
            </div>
          </div>

          <!-- Exception Class -->
          <div v-if="selectedGroup.exception_class" class="rounded-xl bg-theme-surface border border-theme-border p-3">
            <span class="text-[10px] text-theme-muted uppercase font-semibold block mb-1">Exception Class</span>
            <span class="text-xs font-mono text-violet-700 dark:text-violet-300 break-all">{{ selectedGroup.exception_class }}</span>
          </div>

          <!-- Operator Guidance & Live Remediation -->
          <div class="rounded-2xl bg-amber-500/10 border border-amber-500/25 p-4 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
              <div class="flex items-center gap-2 text-amber-800 dark:text-amber-400 text-xs font-bold">
                <LightBulbIcon class="w-4 h-4 shrink-0" />
                <span>Operator Diagnostic Hint</span>
              </div>
              <span
                v-if="selectedGroup.triage?.actionability_label"
                class="px-2 py-0.5 rounded-md border border-amber-500/35 bg-amber-500/15 text-[10px] font-bold uppercase text-amber-900 dark:text-amber-200"
              >
                {{ selectedGroup.triage.actionability_label }}
              </span>
            </div>
            <p class="text-xs text-amber-900 dark:text-amber-200 leading-relaxed">{{ resolvedHint }}</p>
            <p
              v-if="selectedGroup.triage?.honest_note"
              class="text-[11px] text-amber-900/85 dark:text-amber-200/80 border-t border-amber-500/20 pt-2"
            >
              {{ selectedGroup.triage.honest_note }}
            </p>

            <div
              v-if="selectedGroup.triage?.can_remediate"
              data-test="drawer-remediation-card"
              class="pt-1 flex flex-wrap items-center gap-2"
            >
              <button
                type="button"
                data-test="drawer-remediate-btn"
                :disabled="remediatingId === selectedGroup.id"
                class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold transition-colors disabled:opacity-50 cursor-pointer"
                @click="$emit('remediate', selectedGroup)"
              >
                {{ remediatingId === selectedGroup.id ? 'Executing & Verifying…' : `Run: ${selectedGroup.triage.remediation_label || 'Fix & Verify'}` }}
              </button>
            </div>

            <div
              v-if="activeRemediationResult"
              data-test="drawer-remediation-result"
              class="rounded-xl border p-3 text-xs space-y-1"
              :class="activeRemediationResult.ok
                ? 'border-emerald-500/35 bg-emerald-500/10 text-emerald-800 dark:text-emerald-200'
                : 'border-rose-500/35 bg-rose-500/10 text-rose-800 dark:text-rose-200'"
            >
              <p class="font-bold">
                {{ activeRemediationResult.ok ? 'Verified & Resolved' : 'Action Blocked / Check Failed' }}
              </p>
              <p>{{ activeRemediationResult.message }}</p>
            </div>
          </div>

          <!-- Status & Resolution Note Controls -->
          <div class="rounded-2xl bg-theme-surface border border-theme-border p-4 space-y-4">
            <div>
              <span class="text-xs font-bold text-theme-text block mb-2">Update Incident Status</span>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <button
                  v-for="s in ['open', 'acknowledged', 'resolved', 'ignored']"
                  :key="s"
                  type="button"
                  @click="handleStatusChange(s)"
                  :disabled="statusUpdating || selectedGroup.status === s"
                  :class="[
                    'px-3 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-all border text-center disabled:opacity-40',
                    selectedGroup.status === s
                      ? 'bg-theme-surface-subtle border-theme-border text-theme-text shadow-sm'
                      : 'bg-theme-surface-subtle border-theme-border text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle'
                  ]"
                >
                  {{ s }}
                </button>
              </div>
            </div>

            <div>
              <label class="text-[11px] font-semibold text-theme-muted block mb-1.5">Resolution Note</label>
              <textarea
                v-model="noteInput"
                rows="2"
                placeholder="Optional resolution remarks or post-mortem notes…"
                class="w-full p-3 rounded-xl bg-[var(--color-bg-primary)] border border-theme-border text-xs text-theme-text placeholder:text-[var(--color-text-muted)] focus:outline-none focus:ring-2 focus:ring-rose-500/30"
              ></textarea>
            </div>
          </div>

          <!-- Captured Event Occurrences Timeline -->
          <div class="space-y-3">
            <div class="flex items-center justify-between">
              <h4 class="text-xs font-bold text-theme-text uppercase tracking-wider">
                Event Timeline Occurrences ({{ selectedEvents.length }})
              </h4>
              <span class="text-[10px] text-theme-muted font-mono">Last 20 Events</span>
            </div>

            <div v-if="!selectedEvents.length" class="p-6 text-center text-xs text-theme-muted bg-theme-surface rounded-xl border border-theme-border">
              Zero specific event traces recorded in active table.
            </div>

            <div v-else class="space-y-2.5">
              <div
                v-for="ev in selectedEvents"
                :key="ev.id"
                class="rounded-xl bg-theme-surface border border-theme-border p-3.5 space-y-2.5"
              >
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                  <div class="flex flex-wrap items-center gap-2">
                    <span :class="['text-[10px] px-2 py-0.5 rounded-full border font-bold uppercase tracking-wider', severityColor(ev.severity || selectedGroup.severity)]">
                      {{ ev.severity || selectedGroup.severity }}
                    </span>
                    <span v-if="ev.http_status" class="text-[11px] font-mono text-theme-muted">
                      HTTP {{ ev.http_status }}
                    </span>
                    <span v-if="ev.method" class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-theme-surface-subtle border border-theme-border text-theme-text">
                      {{ ev.method }}
                    </span>
                    <span v-if="ev.duration_ms !== null && ev.duration_ms !== undefined" class="text-[10px] font-mono text-theme-muted">
                      {{ ev.duration_ms }}ms
                    </span>
                  </div>
                  <span class="text-[10px] text-theme-muted font-mono">{{ formatTime(ev.occurred_at) }}</span>
                </div>

                <!-- WHO triggered it -->
                <div class="text-[11px] font-mono text-theme-muted">
                  <span class="font-semibold text-theme-text">Actor:</span> {{ formatActor(ev) }}
                </div>

                <p class="text-xs text-theme-text font-mono break-all">{{ ev.message }}</p>

                <!-- WHERE & code file:line -->
                <div v-if="eventUrl(ev) || ev.file" class="space-y-1">
                  <div v-if="eventUrl(ev)" class="text-[10px] text-theme-muted font-mono flex items-center gap-1">
                    <GlobeAltIcon class="w-3 h-3 text-theme-muted shrink-0" />
                    <span class="truncate">{{ eventUrl(ev) }}</span>
                  </div>
                  <div v-if="ev.file" class="text-[10px] text-rose-700 dark:text-rose-300 font-mono break-all">
                    {{ ev.file }}<span v-if="ev.line">:{{ ev.line }}</span>
                  </div>
                </div>

                <!-- Rate-Limit WHO / WHAT / WHY Box -->
                <div
                  v-if="ev.context?.rate_limit"
                  data-test="rate-limit-forensics-box"
                  class="rounded-xl border border-amber-500/30 bg-amber-500/8 p-3 space-y-1.5 text-[11px]"
                >
                  <div class="flex flex-wrap items-center gap-2 font-mono text-[10px]">
                    <span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-800 dark:text-amber-300 font-bold">
                      Cause: {{ ev.context.rate_limit.probable_cause }}
                    </span>
                    <span v-if="ev.context.rate_limit.burst_count_5m" class="text-theme-muted">
                      {{ ev.context.rate_limit.burst_count_5m }} hits / 5m
                    </span>
                    <span v-if="ev.context.rate_limit.retry_after_seconds" class="text-theme-muted">
                      Retry-After: {{ ev.context.rate_limit.retry_after_seconds }}s
                    </span>
                    <span v-if="ev.context.rate_limit.masked_ip" class="text-theme-muted">
                      IP: {{ ev.context.rate_limit.masked_ip }}
                    </span>
                  </div>
                  <p class="text-theme-text leading-relaxed">{{ ev.context.rate_limit.why_it_happened }}</p>
                  <p v-if="ev.context.rate_limit.recommended_action" class="text-theme-muted">
                    {{ ev.context.rate_limit.recommended_action }}
                  </p>
                </div>

                <!-- Validation / Request Input Details -->
                <details v-if="ev.context?.validation_errors || (ev.context?.request_input && Object.keys(ev.context.request_input).length)" class="pt-0.5">
                  <summary class="text-[10px] text-theme-muted cursor-pointer hover:text-theme-text select-none">
                    View Request / Validation Payload
                  </summary>
                  <pre class="mt-1.5 p-2.5 rounded-xl bg-[var(--color-bg-primary)] text-[10px] text-theme-text font-mono overflow-x-auto max-h-[160px] overflow-y-auto whitespace-pre-wrap border border-theme-border">{{ JSON.stringify(ev.context.validation_errors || ev.context.request_input, null, 2) }}</pre>
                </details>

                <div v-if="ev.request_id" class="flex flex-wrap items-center justify-between gap-2 text-[10px] text-violet-700 dark:text-violet-300 font-mono">
                  <span class="flex items-center gap-1 min-w-0">
                    <FingerPrintIcon class="w-3 h-3 text-violet-700 dark:text-violet-400 shrink-0" />
                    <span class="truncate">Request ID: {{ ev.request_id }}</span>
                  </span>
                  <button
                    type="button"
                    class="rounded-md border border-violet-500/35 bg-violet-500/10 px-2 py-0.5 text-[10px] font-semibold text-violet-700 dark:text-violet-300 hover:bg-violet-600 hover:text-white cursor-pointer"
                    @click="$emit('traceRequest', ev.request_id)"
                  >
                    Trace Request
                  </button>
                </div>

                <!-- Expandable Stack Trace (binds to API `trace` or fallback `stack_trace`) -->
                <details v-if="eventTraceText(ev)" class="pt-1">
                  <summary class="text-[10px] text-theme-muted cursor-pointer hover:text-theme-text transition-colors flex items-center gap-1 select-none">
                    <CodeBracketIcon class="w-3 h-3" />
                    <span>Expand Stack Trace</span>
                  </summary>
                  <pre class="mt-2 p-3 rounded-xl bg-[var(--color-bg-primary)] text-[10px] text-theme-text font-mono overflow-x-auto max-h-[220px] overflow-y-auto whitespace-pre-wrap border border-theme-border leading-relaxed">{{ eventTraceText(ev) }}</pre>
                </details>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

