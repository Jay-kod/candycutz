<script setup>
import {
  EnvelopeIcon,
  CalendarDaysIcon,
  ShieldCheckIcon,
  PaperAirplaneIcon,
  ArrowPathIcon,
  CheckCircleIcon,
  ExclamationCircleIcon,
  InformationCircleIcon,
} from '@heroicons/vue/24/outline'

const props = defineProps({
  schedule: {
    type: Object,
    required: true,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  saving: {
    type: Boolean,
    default: false,
  },
  emailing: {
    type: Boolean,
    default: false,
  },
  formatTime: {
    type: Function,
    required: true,
  },
})

const emit = defineEmits(['update:schedule', 'save', 'emailNow'])

const weekDays = [
  { value: 0, label: 'Sunday' },
  { value: 1, label: 'Monday' },
  { value: 2, label: 'Tuesday' },
  { value: 3, label: 'Wednesday' },
  { value: 4, label: 'Thursday' },
  { value: 5, label: 'Friday' },
  { value: 6, label: 'Saturday' },
]

const monthDays = Array.from({ length: 28 }, (_, idx) => idx + 1)

function patch(field, value) {
  emit('update:schedule', {
    ...props.schedule,
    [field]: value,
  })
}

function deliveryStatusBadge(status) {
  if (status === 'sent_attached') {
    return {
      label: 'Attached & Delivered',
      cls: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/25',
    }
  }
  if (status === 'sent_link_only') {
    return {
      label: 'Link Fallback (> Email Cap)',
      cls: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/25',
    }
  }
  if (status === 'failed') {
    return {
      label: 'Delivery Failed',
      cls: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/10 dark:text-rose-400 dark:border-rose-500/25',
    }
  }
  return null
}
</script>

<template>
  <section class="rounded-2xl bg-theme-surface border border-theme-border shadow-xl overflow-hidden">
    <!-- Top Header -->
    <div class="px-5 py-4 border-b border-theme-border flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-theme-surface-subtle/50">
      <div class="flex items-start sm:items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/25 flex items-center justify-center shrink-0">
          <EnvelopeIcon class="w-5 h-5 text-emerald-700 dark:text-emerald-400" />
        </div>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <h2 class="text-sm font-bold text-theme-text tracking-tight">Automated Gmail Backup Delivery</h2>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">
              <ShieldCheckIcon class="w-3 h-3" />
              Encrypted .gz.enc
            </span>
          </div>
          <p class="text-xs text-theme-muted mt-0.5" style="text-align: left; hyphens: none;">
            Automatically compress, encrypt, and email timestamped recovery archives to the Super Admin inbox on weekly and monthly schedules.
          </p>
        </div>
      </div>

      <!-- Master Toggle -->
      <label class="inline-flex items-center gap-2.5 cursor-pointer select-none shrink-0">
        <span class="text-xs font-semibold text-theme-text">{{ schedule.enabled ? 'Automation Active' : 'Paused' }}</span>
        <button
          type="button"
          role="switch"
          :aria-checked="Boolean(schedule.enabled)"
          @click="patch('enabled', !schedule.enabled)"
          class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full border transition-colors"
          :class="schedule.enabled ? 'bg-emerald-600 border-emerald-600' : 'bg-neutral-300 dark:bg-zinc-700 border-transparent'"
        >
          <span
            class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
            :class="schedule.enabled ? 'translate-x-6' : 'translate-x-1'"
          />
        </button>
      </label>
    </div>

    <div class="p-5 space-y-5">
      <!-- Recipient + Time + Limits Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="md:col-span-2 min-w-0">
          <label class="block text-[11px] font-semibold uppercase tracking-wider text-theme-muted mb-1.5">
            Super Admin Recipient Email
          </label>
          <input
            :value="schedule.recipient"
            @input="patch('recipient', $event.target.value)"
            type="email"
            :placeholder="schedule.default_super_admin_email || 'superadmin@gmail.com'"
            class="w-full px-3.5 py-2 rounded-xl bg-theme-surface-subtle border border-theme-border text-xs text-theme-text focus:outline-none focus:border-emerald-500/50 transition-colors"
          />
        </div>

        <div class="min-w-0">
          <label class="block text-[11px] font-semibold uppercase tracking-wider text-theme-muted mb-1.5">
            Send Time ({{ schedule.timezone || 'Africa/Lagos' }})
          </label>
          <input
            :value="schedule.time"
            @input="patch('time', $event.target.value)"
            type="time"
            class="w-full px-3.5 py-2 rounded-xl bg-theme-surface-subtle border border-theme-border text-xs text-theme-text font-mono focus:outline-none focus:border-emerald-500/50 transition-colors"
          />
        </div>

        <div class="min-w-0">
          <label class="block text-[11px] font-semibold uppercase tracking-wider text-theme-muted mb-1.5">
            Max Attachment (MB)
          </label>
          <input
            :value="schedule.max_attachment_mb"
            @input="patch('max_attachment_mb', Number($event.target.value) || 12)"
            type="number"
            min="1"
            max="18"
            class="w-full px-3.5 py-2 rounded-xl bg-theme-surface-subtle border border-theme-border text-xs text-theme-text font-mono focus:outline-none focus:border-emerald-500/50 transition-colors"
          />
        </div>
      </div>

      <!-- Weekly & Monthly Cadence Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Weekly Card -->
        <div class="rounded-xl border border-theme-border bg-theme-surface-subtle/60 p-4 space-y-3 min-w-0">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
              <CalendarDaysIcon class="w-4 h-4 text-blue-700 dark:text-blue-400 shrink-0" />
              <span class="text-xs font-bold text-theme-text">Weekly Snapshot Email</span>
            </div>
            <button
              type="button"
              role="switch"
              data-testid="toggle-weekly"
              :aria-checked="Boolean(schedule.weekly_enabled)"
              @click="patch('weekly_enabled', !schedule.weekly_enabled)"
              class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full border transition-colors"
              :class="schedule.weekly_enabled ? 'bg-blue-600 border-blue-600' : 'bg-neutral-300 dark:bg-zinc-700 border-transparent'"
            >
              <span
                class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform"
                :class="schedule.weekly_enabled ? 'translate-x-4' : 'translate-x-0.5'"
              />
            </button>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-center gap-2">
            <label class="text-[11px] text-theme-muted shrink-0">Every:</label>
            <select
              :value="schedule.weekly_day"
              @change="patch('weekly_day', Number($event.target.value))"
              :disabled="!schedule.weekly_enabled"
              class="w-full px-3 py-1.5 rounded-lg bg-theme-surface border border-theme-border text-xs text-theme-text focus:outline-none disabled:opacity-50 cursor-pointer"
            >
              <option v-for="day in weekDays" :key="day.value" :value="day.value">{{ day.label }}</option>
            </select>
          </div>

          <p class="text-[11px] text-theme-muted font-mono" style="text-align: left; hyphens: none;">
            Next weekly email: {{ schedule.next_weekly_run ? formatTime(schedule.next_weekly_run) : 'Paused' }}
          </p>
        </div>

        <!-- Monthly Card -->
        <div class="rounded-xl border border-theme-border bg-theme-surface-subtle/60 p-4 space-y-3 min-w-0">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
              <CalendarDaysIcon class="w-4 h-4 text-amber-700 dark:text-amber-400 shrink-0" />
              <span class="text-xs font-bold text-theme-text">Monthly Snapshot Email</span>
            </div>
            <button
              type="button"
              role="switch"
              data-testid="toggle-monthly"
              :aria-checked="Boolean(schedule.monthly_enabled)"
              @click="patch('monthly_enabled', !schedule.monthly_enabled)"
              class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full border transition-colors"
              :class="schedule.monthly_enabled ? 'bg-amber-600 border-amber-600' : 'bg-neutral-300 dark:bg-zinc-700 border-transparent'"
            >
              <span
                class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow transition-transform"
                :class="schedule.monthly_enabled ? 'translate-x-4' : 'translate-x-0.5'"
              />
            </button>
          </div>

          <div class="flex flex-col sm:flex-row sm:items-center gap-2">
            <label class="text-[11px] text-theme-muted shrink-0">Day of month:</label>
            <select
              :value="schedule.monthly_day"
              @change="patch('monthly_day', Number($event.target.value))"
              :disabled="!schedule.monthly_enabled"
              class="w-full px-3 py-1.5 rounded-lg bg-theme-surface border border-theme-border text-xs text-theme-text focus:outline-none disabled:opacity-50 cursor-pointer"
            >
              <option v-for="day in monthDays" :key="day" :value="day">Day {{ day }}</option>
            </select>
          </div>

          <p class="text-[11px] text-theme-muted font-mono" style="text-align: left; hyphens: none;">
            Next monthly email: {{ schedule.next_monthly_run ? formatTime(schedule.next_monthly_run) : 'Paused' }}
          </p>
        </div>
      </div>

      <!-- Last Delivery Status & Crash Recovery Instructions -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Last Delivery Banner -->
        <div class="rounded-xl border border-theme-border bg-theme-surface-subtle/40 p-3.5 space-y-1.5 min-w-0">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-theme-muted">Last Email Dispatch</span>
            <span
              v-if="deliveryStatusBadge(schedule.last_delivery?.status)"
              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[10px] font-bold"
              :class="deliveryStatusBadge(schedule.last_delivery.status).cls"
            >
              <ExclamationCircleIcon v-if="schedule.last_delivery?.status === 'failed'" class="w-3 h-3" />
              <CheckCircleIcon v-else class="w-3 h-3" />
              {{ deliveryStatusBadge(schedule.last_delivery.status).label }}
            </span>
          </div>

          <template v-if="schedule.last_delivery?.sent_at">
            <p class="text-xs text-theme-text font-semibold truncate">
              {{ schedule.last_delivery.filename || 'Snapshot pending' }}
            </p>
            <p class="text-[11px] text-theme-muted" style="text-align: left; hyphens: none;">
              Sent {{ formatTime(schedule.last_delivery.sent_at) }} to <span class="font-mono text-theme-text">{{ schedule.last_delivery.recipient }}</span>
              <span v-if="schedule.last_delivery.sha256" class="block font-mono text-[10px] mt-0.5 truncate">
                SHA-256: {{ schedule.last_delivery.sha256 }}
              </span>
              <span v-if="schedule.last_delivery.error" class="block text-rose-600 dark:text-rose-400 mt-1">
                {{ schedule.last_delivery.error }}
              </span>
            </p>
          </template>
          <p v-else class="text-xs text-theme-muted" style="text-align: left; hyphens: none;">
            No scheduled backup has been emailed yet. Click "Email Backup Now" to send a test recovery archive immediately.
          </p>
        </div>

        <!-- Crash Recovery Note -->
        <div class="rounded-xl border border-indigo-500/20 bg-indigo-500/5 p-3.5 flex items-start gap-2.5 min-w-0">
          <InformationCircleIcon class="w-4 h-4 text-indigo-700 dark:text-indigo-400 shrink-0 mt-0.5" />
          <div class="text-[11px] text-theme-muted space-y-1 min-w-0">
            <p class="font-bold text-theme-text">Crash Recovery Workflow</p>
            <p style="text-align: left; hyphens: none;">
              Download the <span class="font-mono text-theme-text">.sql.gz.enc</span> file from Gmail, click <strong class="text-theme-text">Upload Archive</strong> above to import &amp; verify it, then click <strong class="text-theme-text">Restore</strong>. Keep your Railway <span class="font-mono text-theme-text">APP_KEY</span> saved securely for decryption on a fresh node.
            </p>
          </div>
        </div>
      </div>

      <!-- Footer Action Buttons -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1 border-t border-theme-border">
        <span class="text-[11px] text-theme-muted font-mono">
          Retains last {{ schedule.retention_count || 14 }} scheduled snapshots per cadence
        </span>
        <div class="flex flex-wrap items-center gap-2.5">
          <button
            type="button"
            @click="$emit('save')"
            :disabled="saving || loading"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-theme-surface-subtle border border-theme-border text-theme-text text-xs font-semibold hover:brightness-95 dark:hover:bg-white/[0.08] transition-all disabled:opacity-50"
          >
            <ArrowPathIcon v-if="saving" class="w-3.5 h-3.5 animate-spin" />
            <span>{{ saving ? 'Saving…' : 'Save Schedule' }}</span>
          </button>

          <button
            type="button"
            data-testid="email-backup-now"
            @click="$emit('emailNow')"
            :disabled="emailing || loading"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-all shadow-sm disabled:opacity-50"
          >
            <ArrowPathIcon v-if="emailing" class="w-3.5 h-3.5 animate-spin" />
            <PaperAirplaneIcon v-else class="w-3.5 h-3.5" />
            <span>{{ emailing ? 'Sending Snapshot…' : 'Email Backup Now' }}</span>
          </button>
        </div>
      </div>
    </div>
  </section>
</template>
