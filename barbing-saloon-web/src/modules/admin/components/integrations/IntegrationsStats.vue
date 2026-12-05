<template>
  <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Integration Status Metrics">
    <!-- Card 1: Total Gateways -->
    <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-5 shadow-lg group hover:border-admin/40 transition-all duration-300">
      <div class="absolute -right-12 -top-12 h-32 w-32 rounded-full bg-admin/5 blur-2xl group-hover:bg-admin/10 transition-all"></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Gateways Configured</span>
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-admin/15 text-admin-dark dark:text-admin-light border border-admin/30">
          <CheckBadgeIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span class="font-display text-3xl font-bold text-theme-text tracking-tight">{{ stats.configuredCount }}/{{ stats.totalServices }}</span>
        <span class="text-xs text-theme-muted">configured</span>
      </div>
      <div class="mt-3 flex items-center justify-between text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span>Configuration completeness</span>
        <span class="font-medium text-admin-dark dark:text-admin-light font-mono">{{ stats.percentageConfigured }}% configured</span>
      </div>
    </div>

    <!-- Card 2: Brevo SMTP -->
    <div 
      class="relative overflow-hidden rounded-2xl border p-5 shadow-lg group transition-all duration-300"
      :class="stats.mailConfigured 
        ? 'border-emerald-500/30 bg-theme-surface hover:border-emerald-400'
        : 'border-amber-500/30 bg-theme-surface hover:border-amber-400'"
    >
      <div 
        class="absolute -right-12 -top-12 h-32 w-32 rounded-full blur-2xl transition-all"
        :class="stats.mailConfigured ? 'bg-emerald-500/15 group-hover:bg-emerald-500/25' : 'bg-amber-500/15'"
      ></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Email Gateway</span>
        <span 
          class="flex h-7 w-7 items-center justify-center rounded-lg border"
          :class="stats.mailConfigured 
            ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-400 border-emerald-500/40'
            : 'bg-amber-500/20 text-amber-700 dark:text-amber-400 border-amber-500/40'"
        >
          <EnvelopeIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span 
          class="font-display text-3xl font-bold tracking-tight"
          :class="stats.mailConfigured ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400'"
        >
          {{ stats.mailConfigured ? 'Configured' : 'Not detected' }}
        </span>
        <span class="text-xs text-theme-muted">Resend API</span>
      </div>
      <div class="mt-3 flex items-center gap-2 text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span 
          class="h-1.5 w-1.5 rounded-full" 
          :class="stats.mailConfigured ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400'"
        ></span>
        <span>{{ stats.mailConfigured ? 'Provider test required' : 'No saved key and sender detected' }}</span>
      </div>
    </div>

    <!-- Card 3: Google OAuth -->
    <div 
      class="relative overflow-hidden rounded-2xl border p-5 shadow-lg group transition-all duration-300"
      :class="stats.googleConfigured 
        ? 'border-cyan-500/30 bg-theme-surface hover:border-cyan-400'
        : 'border-theme-border bg-theme-surface hover:border-theme-border'"
    >
      <div 
        class="absolute -right-12 -top-12 h-32 w-32 rounded-full blur-2xl transition-all"
        :class="stats.googleConfigured ? 'bg-cyan-500/15 group-hover:bg-cyan-500/25' : 'bg-theme-surface-subtle'"
      ></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Google Sign-In</span>
        <span 
          class="flex h-7 w-7 items-center justify-center rounded-lg border"
          :class="stats.googleConfigured 
            ? 'bg-cyan-500/20 text-cyan-700 dark:text-cyan-400 border-cyan-500/40'
            : 'bg-theme-surface-subtle text-theme-muted border-theme-border'"
        >
          <GlobeAltIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span 
          class="font-display text-3xl font-bold tracking-tight"
          :class="stats.googleConfigured ? 'text-cyan-700 dark:text-cyan-400' : 'text-theme-muted'"
        >
          {{ stats.googleConfigured ? 'Configured' : 'Inactive' }}
        </span>
        <span class="text-xs text-theme-muted">OAuth 2.0</span>
      </div>
      <div class="mt-3 flex items-center justify-between text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span>Web client</span>
        <span class="font-mono text-theme-text/80 font-medium">{{ stats.googleConfigured ? 'Active' : 'Unset' }}</span>
      </div>
    </div>

    <!-- Card 4: Apple Sign-In -->
    <div 
      class="relative overflow-hidden rounded-2xl border p-5 shadow-lg group transition-all duration-300"
      :class="stats.appleConfigured 
        ? 'border-violet-500/30 bg-theme-surface hover:border-violet-400'
        : 'border-theme-border bg-theme-surface hover:border-theme-border'"
    >
      <div 
        class="absolute -right-12 -top-12 h-32 w-32 rounded-full blur-2xl transition-all"
        :class="stats.appleConfigured ? 'bg-violet-500/15 group-hover:bg-violet-500/25' : 'bg-theme-surface-subtle'"
      ></div>
      <div class="flex items-center justify-between relative z-10">
        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-theme-muted">Apple Sign-In</span>
        <span 
          class="flex h-7 w-7 items-center justify-center rounded-lg border"
          :class="stats.appleConfigured 
            ? 'bg-violet-500/20 text-violet-700 dark:text-violet-400 border-violet-500/40'
            : 'bg-theme-surface-subtle text-theme-muted border-theme-border'"
        >
          <GlobeAltIcon class="h-4 w-4" />
        </span>
      </div>
      <div class="mt-3 flex items-baseline gap-2 relative z-10">
        <span 
          class="font-display text-3xl font-bold tracking-tight"
          :class="stats.appleConfigured ? 'text-violet-700 dark:text-violet-400' : 'text-theme-muted'"
        >
          {{ stats.appleConfigured ? 'Configured' : 'Inactive' }}
        </span>
        <span class="text-xs text-theme-muted">Services ID</span>
      </div>
      <div class="mt-3 flex items-center justify-between text-[11px] text-theme-muted relative z-10 pt-2 border-t border-theme-border">
        <span>Browser sign-in</span>
        <span class="text-theme-muted">Web client</span>
      </div>
    </div>
  </section>
</template>

<script setup>
import { 
  CheckBadgeIcon, 
  EnvelopeIcon, 
  GlobeAltIcon
} from '@heroicons/vue/24/outline';

defineProps({
  stats: {
    type: Object,
    required: true,
    default: () => ({
      configuredCount: 0,
      totalServices: 3,
      percentageConfigured: 0,
      mailConfigured: false,
      googleConfigured: false,
      appleConfigured: false,
    })
  }
});
</script>
