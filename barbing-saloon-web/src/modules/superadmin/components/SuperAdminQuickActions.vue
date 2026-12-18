<template>
  <div class="space-y-4">
    <div class="flex items-center justify-between">
      <h2 class="font-display text-lg font-bold text-[var(--color-text-primary)]">
        Full System Control Hub
      </h2>
      <span class="text-[11px] font-semibold uppercase tracking-wider text-rose-500">
        All Portals
      </span>
    </div>

    <div class="space-y-4 max-h-[680px] overflow-y-auto pr-1">
      <div
        v-for="group in controlGroups"
        :key="group.title"
        class="space-y-2"
      >
        <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[var(--color-text-muted)]">
          {{ group.title }}
        </p>
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-1">
          <RouterLink
            v-for="action in group.items"
            :key="action.to"
            :to="action.to"
            class="group flex items-center gap-3 rounded-xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 transition-colors duration-200 hover:border-rose-500/30 hover:bg-rose-500/[0.04]"
          >
            <div :class="['flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border', action.iconWrap]">
              <component :is="action.icon" class="h-4 w-4" :class="action.iconColor" />
            </div>
            <div class="min-w-0 flex-1">
              <p class="text-xs sm:text-sm font-semibold text-[var(--color-text-primary)] group-hover:text-rose-500 transition-colors truncate">
                {{ action.label }}
              </p>
              <p class="text-[11px] text-[var(--color-text-muted)] truncate">
                {{ action.sub }}
              </p>
            </div>
            <ChevronRightIcon class="h-4 w-4 text-[var(--color-text-muted)] transition-transform group-hover:translate-x-0.5 shrink-0" />
          </RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import {
  UserGroupIcon,
  ClipboardDocumentListIcon,
  FlagIcon,
  HeartIcon,
  ArchiveBoxIcon,
  Cog6ToothIcon,
  ChevronRightIcon,
  KeyIcon,
  ShieldCheckIcon,
  CreditCardIcon,
  UserPlusIcon,
  CalendarDaysIcon,
  ExclamationTriangleIcon,
  UsersIcon,
  ScissorsIcon,
  SparklesIcon,
  GlobeAltIcon,
  BuildingStorefrontIcon,
  RectangleStackIcon,
  ChatBubbleLeftRightIcon,
  DocumentTextIcon,
  BugAntIcon,
  EnvelopeIcon,
  IdentificationIcon,
  CodeBracketIcon,
  CpuChipIcon,
} from '@heroicons/vue/24/outline';

const controlGroups = [
  {
    title: 'Governance & Security',
    items: [
      { label: 'System Operations Center', sub: 'Component health, impact map & 1-click fixes', to: '/superadmin/operations', icon: CpuChipIcon, iconColor: 'text-indigo-500', iconWrap: 'bg-indigo-500/10 border-indigo-500/20' },
      { label: 'User Directory', sub: 'Create, edit roles & manage accounts', to: '/superadmin/users', icon: UserGroupIcon, iconColor: 'text-rose-500', iconWrap: 'bg-rose-500/10 border-rose-500/20' },
      { label: 'Audit Trail', sub: 'Immutable hash-chained events', to: '/superadmin/audit-logs', icon: ClipboardDocumentListIcon, iconColor: 'text-amber-500', iconWrap: 'bg-amber-500/10 border-amber-500/20' },
      { label: 'Security & Global Settings', sub: 'Core platform config & policies', to: '/superadmin/settings', icon: Cog6ToothIcon, iconColor: 'text-sky-500', iconWrap: 'bg-sky-500/10 border-sky-500/20' },
      { label: 'Demo Login Controls', sub: 'Toggle portal demo sign-in buttons', to: '/superadmin/demo-login', icon: KeyIcon, iconColor: 'text-violet-500', iconWrap: 'bg-violet-500/10 border-violet-500/20' },
      { label: 'Consent Log', sub: 'Legal acceptance records & exports', to: '/superadmin/consents', icon: ShieldCheckIcon, iconColor: 'text-emerald-500', iconWrap: 'bg-emerald-500/10 border-emerald-500/20' },
    ],
  },
  {
    title: 'Operations & Finance',
    items: [
      { label: 'Live Payments & Refunds', sub: 'Paystack ledger, sync & issue refunds', to: '/superadmin/payments', icon: CreditCardIcon, iconColor: 'text-emerald-500', iconWrap: 'bg-emerald-500/10 border-emerald-500/20' },
      { label: 'Walk-In Queue', sub: 'Express daily-counter walk-ins', to: '/superadmin/walk-in', icon: UserPlusIcon, iconColor: 'text-orange-500', iconWrap: 'bg-orange-500/10 border-orange-500/20' },
      { label: 'Appointments', sub: 'All chairs, approvals & overrides', to: '/superadmin/appointments', icon: CalendarDaysIcon, iconColor: 'text-blue-500', iconWrap: 'bg-blue-500/10 border-blue-500/20' },
      { label: 'No-Shows & Appeals', sub: 'Forfeitures, appeals & policy', to: '/superadmin/no-shows', icon: ExclamationTriangleIcon, iconColor: 'text-amber-500', iconWrap: 'bg-amber-500/10 border-amber-500/20' },
      { label: 'Customers', sub: 'Profiles, status & booking history', to: '/superadmin/customers', icon: UsersIcon, iconColor: 'text-cyan-500', iconWrap: 'bg-cyan-500/10 border-cyan-500/20' },
      { label: 'Barbers', sub: 'Team roster, status & schedules', to: '/superadmin/barbers', icon: ScissorsIcon, iconColor: 'text-indigo-500', iconWrap: 'bg-indigo-500/10 border-indigo-500/20' },
      { label: 'Services & Bulk Import', sub: 'Catalogue, pricing & PDF/CSV import', to: '/superadmin/services', icon: SparklesIcon, iconColor: 'text-amber-500', iconWrap: 'bg-amber-500/10 border-amber-500/20' },
    ],
  },
  {
    title: 'Website CMS & Brand',
    items: [
      { label: 'Website Overview (CMS)', sub: 'Edit every public page live', to: '/superadmin/websites', icon: GlobeAltIcon, iconColor: 'text-sky-500', iconWrap: 'bg-sky-500/10 border-sky-500/20' },
      { label: 'Brand Identity', sub: 'Wordmark, logo & salon name', to: '/superadmin/brand-identity', icon: BuildingStorefrontIcon, iconColor: 'text-rose-500', iconWrap: 'bg-rose-500/10 border-rose-500/20' },
      { label: 'Page Heroes', sub: 'Hero banners & viewport heights', to: '/superadmin/websites/heroes', icon: RectangleStackIcon, iconColor: 'text-purple-500', iconWrap: 'bg-purple-500/10 border-purple-500/20' },
      { label: 'Testimonials', sub: 'Approve, feature & bulk moderate', to: '/superadmin/testimonials', icon: ChatBubbleLeftRightIcon, iconColor: 'text-emerald-500', iconWrap: 'bg-emerald-500/10 border-emerald-500/20' },
      { label: 'Blog & Articles', sub: 'Create & publish editorial content', to: '/superadmin/blog', icon: DocumentTextIcon, iconColor: 'text-indigo-500', iconWrap: 'bg-indigo-500/10 border-indigo-500/20' },
      { label: 'Feedback Inbox', sub: 'Review customer submissions', to: '/superadmin/feedback', icon: ChatBubbleLeftRightIcon, iconColor: 'text-amber-500', iconWrap: 'bg-amber-500/10 border-amber-500/20' },
    ],
  },
  {
    title: 'Infrastructure & Integrations',
    items: [
      { label: 'Health & Circuit Breakers', sub: 'Live diagnostics & self-tests', to: '/superadmin/health', icon: HeartIcon, iconColor: 'text-emerald-500', iconWrap: 'bg-emerald-500/10 border-emerald-500/20' },
      { label: 'System Errors & Queue', sub: 'Incident vault & failed jobs', to: '/superadmin/system-errors', icon: BugAntIcon, iconColor: 'text-rose-500', iconWrap: 'bg-rose-500/10 border-rose-500/20' },
      { label: 'Backup & Restore', sub: 'Database snapshots & recovery', to: '/superadmin/backups', icon: ArchiveBoxIcon, iconColor: 'text-indigo-500', iconWrap: 'bg-indigo-500/10 border-indigo-500/20' },
      { label: 'Feature Flags', sub: 'Runtime feature switches', to: '/superadmin/feature-flags', icon: FlagIcon, iconColor: 'text-purple-500', iconWrap: 'bg-purple-500/10 border-purple-500/20' },
      { label: 'Brevo Email Setup', sub: 'Transactional email API & SMTP', to: '/superadmin/brevo', icon: EnvelopeIcon, iconColor: 'text-blue-500', iconWrap: 'bg-blue-500/10 border-blue-500/20' },
      { label: 'Google Authentication', sub: 'OAuth Client ID & People API', to: '/superadmin/google-auth', icon: IdentificationIcon, iconColor: 'text-cyan-500', iconWrap: 'bg-cyan-500/10 border-cyan-500/20' },
      { label: 'API Directory', sub: 'Registered /api/v1/* endpoints', to: '/superadmin/api', icon: CodeBracketIcon, iconColor: 'text-amber-500', iconWrap: 'bg-amber-500/10 border-amber-500/20' },
    ],
  },
];
</script>
