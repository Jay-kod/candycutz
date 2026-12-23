<template>
  <article
    class="relative rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] shadow-sm overflow-hidden flex flex-col transition-colors hover:border-[var(--color-accent)]/40 min-w-0"
    :data-test="`appointment-card-${item.id}`"
  >
    <!-- Thin Left Status Accent Strip -->
    <div class="absolute inset-y-0 left-0 w-1" :class="statusStyle.strip" aria-hidden="true"></div>

    <div class="p-4 sm:p-5 pl-5 sm:pl-6 flex flex-col flex-1 gap-3.5 min-w-0">
      <!-- Top Row: Client Identity, Service, Status & Price -->
      <div class="flex items-start justify-between gap-3 min-w-0">
        <div class="flex items-center gap-3 min-w-0 flex-1">
          <div
            class="h-11 w-11 sm:h-12 sm:w-12 rounded-xl border flex items-center justify-center font-display text-sm sm:text-base font-bold shrink-0 overflow-hidden"
            :class="statusStyle.avatar"
          >
            <img
              v-if="item.clientAvatar"
              :src="getStorageUrl(item.clientAvatar)"
              :alt="item.clientName"
              class="w-full h-full object-cover"
            />
            <span v-else>{{ initials }}</span>
          </div>

          <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5 min-w-0">
              <h3 class="font-display text-base sm:text-lg font-semibold text-[var(--color-text-primary)] truncate leading-snug">
                {{ item.clientName }}
              </h3>
            </div>
            <p
              class="text-xs font-medium text-[var(--color-text-secondary)] truncate"
              style="text-align: left; hyphens: none;"
            >
              {{ item.serviceName }}
              <span v-if="item.durationMinutes" class="text-[var(--color-text-muted)]">· {{ item.durationMinutes }}m</span>
            </p>
            <span
              v-if="item.bookingReference"
              class="inline-block mt-0.5 font-mono text-[10px] font-semibold uppercase tracking-wider text-[var(--color-text-muted)]"
            >
              {{ item.bookingReference }}
            </span>
          </div>
        </div>

        <div class="flex flex-col items-end gap-1 shrink-0">
          <span
            class="inline-flex items-center rounded-lg border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider whitespace-nowrap"
            :class="statusStyle.badge"
          >
            {{ statusLabel }}
          </span>
          <span class="font-mono text-xs sm:text-sm font-bold text-[var(--color-text-primary)] tabular-nums">
            ₦{{ item.price.toLocaleString() }}
          </span>
        </div>
      </div>

      <!-- Compact Schedule & Contact Strip -->
      <div class="rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-bg-tertiary)]/65 px-3 py-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5 text-xs">
        <div class="flex items-center gap-2 min-w-0 flex-wrap">
          <span class="inline-flex items-center gap-1.5 font-medium text-[var(--color-text-primary)]">
            <CalendarIcon class="h-3.5 w-3.5 text-[var(--color-accent)] shrink-0" />
            <span>{{ dateLabel }}</span>
          </span>
          <span
            v-if="isToday"
            class="rounded-md bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[var(--color-accent)]"
          >
            Today
          </span>
          <span class="text-[var(--color-text-muted)]">·</span>
          <span class="inline-flex items-center gap-1 font-mono font-bold text-[var(--color-text-primary)] tabular-nums">
            <ClockIcon class="h-3.5 w-3.5 text-[var(--color-text-muted)] shrink-0" />
            <span>{{ item.timeLabel || '--:--' }}</span>
          </span>
        </div>

        <a
          v-if="item.clientPhone"
          :href="`tel:${item.clientPhone}`"
          class="inline-flex items-center gap-1 text-[11px] font-medium text-[var(--color-accent)] hover:underline truncate max-w-full"
        >
          <PhoneIcon class="h-3 w-3 shrink-0" />
          <span class="truncate">{{ item.clientPhone }}</span>
        </a>
        <a
          v-else-if="item.clientEmail"
          :href="`mailto:${item.clientEmail}`"
          class="inline-flex items-center gap-1 text-[11px] font-medium text-[var(--color-text-secondary)] hover:text-[var(--color-accent)] truncate max-w-full"
        >
          <EnvelopeIcon class="h-3 w-3 shrink-0" />
          <span class="truncate">{{ item.clientEmail }}</span>
        </a>
        <span v-else class="text-[11px] text-[var(--color-text-muted)]">
          No contact on file
        </span>
      </div>

      <!-- Compact Channel, Payment & Policy Chips -->
      <div class="flex flex-wrap items-center gap-1.5">
        <span
          class="inline-flex items-center gap-1 rounded-lg border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider"
          :class="
            item.isWalkIn
              ? 'border-purple-500/25 bg-purple-500/10 text-purple-600 dark:text-purple-400'
              : 'border-sky-500/25 bg-sky-500/10 text-sky-600 dark:text-sky-400'
          "
        >
          <UserPlusIcon v-if="item.isWalkIn" class="h-3 w-3 shrink-0" />
          <GlobeAltIcon v-else class="h-3 w-3 shrink-0" />
          <span>{{ item.channelLabel }}</span>
        </span>

        <span
          v-if="paymentMethodLabel"
          class="inline-flex items-center gap-1 rounded-lg border border-[var(--color-border)] bg-[var(--color-bg-tertiary)] px-2 py-0.5 text-[10px] font-semibold text-[var(--color-text-secondary)]"
        >
          <BanknotesIcon class="h-3 w-3 shrink-0 text-[var(--color-text-muted)]" />
          <span>{{ paymentMethodLabel }}</span>
        </span>

        <span
          class="inline-flex items-center gap-1.5 rounded-lg border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider"
          :class="paymentMeta.pillClass"
        >
          <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="paymentMeta.dotClass"></span>
          <span>{{ paymentMeta.label }}</span>
        </span>

        <span
          v-if="item.isHomeService"
          class="inline-flex items-center gap-1 rounded-lg border border-indigo-500/25 bg-indigo-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400"
        >
          <MapPinIcon class="h-3 w-3 shrink-0" />
          <span>Home Service</span>
        </span>

        <span
          v-if="item.grace_extended_until"
          class="inline-flex items-center rounded-lg border border-amber-500/30 bg-amber-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400"
        >
          Grace Extended
        </span>

        <span
          v-if="item.deposit_forfeited"
          class="inline-flex items-center rounded-lg border border-rose-500/30 bg-rose-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-rose-600 dark:text-rose-400"
        >
          Deposit Forfeited
        </span>
      </div>

      <!-- Optional Intake Notes -->
      <div
        v-if="item.notes"
        class="rounded-xl border border-[var(--color-border-subtle)] bg-[var(--color-bg-tertiary)]/40 px-3 py-2 text-xs text-[var(--color-text-secondary)]"
      >
        <p class="line-clamp-2 leading-snug" style="text-align: left; hyphens: none;">
          <span class="font-semibold text-[var(--color-text-primary)]">Note:</span> {{ item.notes }}
        </p>
      </div>

      <!-- Action Footer -->
      <div
        v-if="hasActions"
        class="mt-auto pt-3 border-t border-[var(--color-border-subtle)] flex flex-wrap items-center gap-2"
      >
        <template v-if="item.status === 'pending'">
          <button
            v-if="item.receiptImage && item.paymentStatus === 'awaiting_verification'"
            type="button"
            @click="$emit('viewReceipt', appointment)"
            class="flex-1 min-h-[40px] px-3 rounded-xl border border-[var(--color-accent)]/35 bg-[var(--color-accent)]/12 text-xs font-bold text-[var(--color-accent)] hover:bg-[var(--color-accent)] hover:text-[var(--color-accent-foreground)] transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer"
          >
            <DocumentTextIcon class="h-4 w-4 shrink-0" />
            <span>Verify Receipt</span>
          </button>
          <button
            v-else
            type="button"
            @click="$emit('approve', item.id)"
            class="flex-1 min-h-[40px] px-3 rounded-xl border border-emerald-500/30 bg-emerald-500/12 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-500 hover:text-white transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer"
          >
            <CheckIcon class="h-4 w-4 shrink-0" />
            <span>Approve</span>
          </button>
          <button
            type="button"
            @click="$emit('cancel', item.id)"
            class="min-h-[40px] min-w-[40px] px-3 rounded-xl border border-rose-500/25 bg-rose-500/8 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-500 hover:text-white transition-colors inline-flex items-center justify-center gap-1 cursor-pointer"
            title="Cancel Appointment"
            aria-label="Cancel Appointment"
          >
            <XMarkIcon class="h-4 w-4 shrink-0" />
            <span class="hidden xs:inline">Cancel</span>
          </button>
        </template>

        <template v-else-if="['confirmed', 'checked_in', 'in_progress'].includes(item.status)">
          <button
            type="button"
            @click="$emit('promptComplete', item.id)"
            class="flex-1 min-h-[40px] px-3 rounded-xl bg-[var(--color-accent)] text-[var(--color-accent-foreground)] text-xs font-bold hover:brightness-110 transition-all inline-flex items-center justify-center gap-1.5 shadow-xs cursor-pointer"
          >
            <CheckIcon class="h-4 w-4 shrink-0" />
            <span>Complete</span>
          </button>
          <button
            v-if="item.status === 'confirmed'"
            type="button"
            @click="$emit('markNoShow', item.id)"
            class="min-h-[40px] px-3 rounded-xl border border-amber-500/30 bg-amber-500/10 text-xs font-bold text-amber-700 dark:text-amber-400 hover:bg-amber-500 hover:text-white transition-colors inline-flex items-center justify-center cursor-pointer"
          >
            No Show
          </button>
          <button
            v-if="item.status !== 'in_progress'"
            type="button"
            @click="$emit('cancel', item.id)"
            class="min-h-[40px] min-w-[40px] px-2.5 rounded-xl border border-rose-500/25 bg-rose-500/8 text-rose-600 dark:text-rose-400 hover:bg-rose-500 hover:text-white transition-colors inline-flex items-center justify-center cursor-pointer"
            title="Cancel Appointment"
            aria-label="Cancel Appointment"
          >
            <XMarkIcon class="h-4 w-4 shrink-0" />
          </button>
        </template>

        <template v-else-if="item.status === 'no_show' && item.deposit_paid && !item.deposit_forfeited">
          <button
            type="button"
            @click="$emit('forfeitDeposit', item.id)"
            class="flex-1 min-h-[40px] px-3 rounded-xl border border-rose-500/30 bg-rose-500/10 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-500 hover:text-white transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer"
          >
            Forfeit Deposit
          </button>
        </template>
      </div>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue';
import { getStorageUrl } from '@/core/utils/url';
import {
  BanknotesIcon,
  CalendarIcon,
  CheckIcon,
  ClockIcon,
  DocumentTextIcon,
  EnvelopeIcon,
  GlobeAltIcon,
  MapPinIcon,
  PhoneIcon,
  UserPlusIcon,
  XMarkIcon,
} from '@heroicons/vue/24/outline';
import {
  formatAppointmentDate,
  formatPaymentMethod,
  formatStatusLabel,
  getPaymentStatusMeta,
  isAppointmentToday,
  normalizeAppointment,
} from '@/features/appointments/utils/barberAppointmentHelpers';

const props = defineProps({
  appointment: {
    type: Object,
    required: true,
  },
});

defineEmits(['viewReceipt', 'approve', 'cancel', 'promptComplete', 'markNoShow', 'forfeitDeposit']);

const item = computed(() =>
  props.appointment?.clientName ? props.appointment : normalizeAppointment(props.appointment)
);

const initials = computed(() =>
  (item.value.clientName || 'C')
    .split(' ')
    .filter(Boolean)
    .map((n) => n[0])
    .join('')
    .substring(0, 2)
    .toUpperCase()
);

const statusLabel = computed(() => formatStatusLabel(item.value.status));
const dateLabel = computed(() => formatAppointmentDate(item.value.dateIso));
const isToday = computed(() => isAppointmentToday(item.value.dateIso));
const paymentMethodLabel = computed(() => formatPaymentMethod(item.value.paymentMethod));
const paymentMeta = computed(() => getPaymentStatusMeta(item.value.paymentStatus));

const hasActions = computed(() => {
  const s = item.value.status;
  if (s === 'pending') return true;
  if (['confirmed', 'checked_in', 'in_progress'].includes(s)) return true;
  if (s === 'no_show' && item.value.deposit_paid && !item.value.deposit_forfeited) return true;
  return false;
});

const statusPalette = {
  pending: {
    strip: 'bg-amber-500',
    avatar: 'border-amber-500/25 bg-amber-500/12 text-amber-700 dark:text-amber-400',
    badge: 'border-amber-500/30 bg-amber-500/12 text-amber-700 dark:text-amber-400',
  },
  confirmed: {
    strip: 'bg-sky-500',
    avatar: 'border-sky-500/25 bg-sky-500/12 text-sky-700 dark:text-sky-400',
    badge: 'border-sky-500/30 bg-sky-500/12 text-sky-700 dark:text-sky-400',
  },
  checked_in: {
    strip: 'bg-cyan-500',
    avatar: 'border-cyan-500/25 bg-cyan-500/12 text-cyan-700 dark:text-cyan-400',
    badge: 'border-cyan-500/30 bg-cyan-500/12 text-cyan-700 dark:text-cyan-400',
  },
  in_progress: {
    strip: 'bg-purple-500',
    avatar: 'border-purple-500/25 bg-purple-500/12 text-purple-700 dark:text-purple-400',
    badge: 'border-purple-500/30 bg-purple-500/12 text-purple-700 dark:text-purple-400',
  },
  completed: {
    strip: 'bg-emerald-500',
    avatar: 'border-emerald-500/25 bg-emerald-500/12 text-emerald-700 dark:text-emerald-400',
    badge: 'border-emerald-500/30 bg-emerald-500/12 text-emerald-700 dark:text-emerald-400',
  },
  cancelled: {
    strip: 'bg-rose-500',
    avatar: 'border-rose-500/25 bg-rose-500/12 text-rose-600 dark:text-rose-400',
    badge: 'border-rose-500/30 bg-rose-500/12 text-rose-600 dark:text-rose-400',
  },
  no_show: {
    strip: 'bg-slate-400 dark:bg-slate-600',
    avatar: 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-muted)]',
    badge: 'border-[var(--color-border)] bg-[var(--color-bg-tertiary)] text-[var(--color-text-secondary)]',
  },
};

const statusStyle = computed(() => statusPalette[item.value.status] || statusPalette.pending);
</script>
