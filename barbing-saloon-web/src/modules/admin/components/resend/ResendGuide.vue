<template>
  <div class="space-y-8 max-w-5xl">
    <!-- Overview Banner -->
    <div class="rounded-3xl border border-theme-border dark:border-white/[0.08] bg-white dark:bg-[#12161C] p-6 sm:p-8 shadow-2xl">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--color-accent)] px-2.5 py-1 rounded bg-[var(--color-accent)]/10 border border-[var(--color-accent)]/20">
            Official Integration Guide
          </span>
          <h2 class="font-display text-xl sm:text-2xl font-bold text-theme-text dark:text-white mt-2">
            How to Set Up Brevo Transactional Email
          </h2>
          <p class="text-xs sm:text-sm text-theme-muted dark:text-white/60 mt-1 max-w-2xl leading-relaxed">
            Follow this 5-step walkthrough to connect Brevo with CandyCutz via HTTPS API (with optional SMTP relay fallback).
          </p>
        </div>
        <a
          href="https://www.brevo.com/"
          target="_blank"
          rel="noopener noreferrer"
          class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[var(--color-accent)] to-amber-500 px-5 py-3 text-xs font-bold text-obsidian shadow-lg shadow-[var(--color-accent)]/20 hover:brightness-110 active:scale-95 transition-all shrink-0 cursor-pointer"
        >
          <span>Open Brevo Website</span>
          <ArrowTopRightOnSquareIcon class="h-4 w-4" />
        </a>
      </div>
    </div>

    <!-- 5 Walkthrough Steps -->
    <div class="space-y-4">
      <!-- Step 1 -->
      <div class="rounded-3xl border border-theme-border dark:border-white/[0.08] bg-white dark:bg-[#12161C] p-6 sm:p-7 shadow-xl">
        <div class="flex items-start gap-4">
          <div class="h-10 w-10 rounded-2xl bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 flex items-center justify-center font-display font-bold text-base text-[var(--color-accent)] shrink-0">
            1
          </div>
          <div class="space-y-3 flex-1 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="font-display text-base font-bold text-theme-text dark:text-white">
                Create or Log In to Your Brevo Account
              </h3>
              <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-2 py-0.5 rounded">
                300 Emails / Day Free
              </span>
            </div>
            <p class="text-xs text-theme-muted dark:text-white/70 leading-relaxed">
              Visit <a href="https://app.brevo.com" target="_blank" rel="noopener noreferrer" class="text-[var(--color-accent)] hover:underline font-semibold">app.brevo.com</a> and sign in with your Brevo account.
            </p>
          </div>
        </div>
      </div>

      <!-- Step 2 -->
      <div class="rounded-3xl border border-theme-border dark:border-white/[0.08] bg-white dark:bg-[#12161C] p-6 sm:p-7 shadow-xl">
        <div class="flex items-start gap-4">
          <div class="h-10 w-10 rounded-2xl bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 flex items-center justify-center font-display font-bold text-base text-[var(--color-accent)] shrink-0">
            2
          </div>
          <div class="space-y-3 flex-1 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="font-display text-base font-bold text-theme-text dark:text-white">
                Verify Your Sender Email or Domain
              </h3>
              <a
                href="https://app.brevo.com/senders/list"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1 text-xs text-[var(--color-accent)] hover:underline font-semibold"
              >
                <span>Brevo Senders Console</span>
                <ArrowTopRightOnSquareIcon class="h-3.5 w-3.5" />
              </a>
            </div>
            <p class="text-xs text-theme-muted dark:text-white/70 leading-relaxed">
              Open <strong>Senders, Domains &amp; Dedicated IPs → Senders</strong> in Brevo and verify the exact email address you plan to send from (you can verify a single Gmail/business email or authenticate your custom domain).
            </p>
          </div>
        </div>
      </div>

      <!-- Step 3 -->
      <div class="rounded-3xl border border-theme-border dark:border-white/[0.08] bg-white dark:bg-[#12161C] p-6 sm:p-7 shadow-xl">
        <div class="flex items-start gap-4">
          <div class="h-10 w-10 rounded-2xl bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 flex items-center justify-center font-display font-bold text-base text-[var(--color-accent)] shrink-0">
            3
          </div>
          <div class="space-y-3 flex-1 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h3 class="font-display text-base font-bold text-theme-text dark:text-white">
                Generate a Brevo API Key (and Optional SMTP Key)
              </h3>
              <a
                href="https://app.brevo.com/settings/keys/api"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1 text-xs text-[var(--color-accent)] hover:underline font-semibold"
              >
                <span>Brevo API Keys</span>
                <ArrowTopRightOnSquareIcon class="h-3.5 w-3.5" />
              </a>
            </div>
            <ol class="list-decimal list-inside space-y-1.5 text-xs text-theme-muted dark:text-white/70">
              <li>Go to <strong>SMTP &amp; API → API Keys</strong> and click <strong>Generate a new API key</strong> (starts with <code>xkeysib-</code>).</li>
              <li>(Optional fallback) Open the <strong>SMTP</strong> tab in Brevo to copy your SMTP Login and generate an SMTP Key (<code>xsmtpsib-</code>) for <code>smtp-relay.brevo.com:587</code>.</li>
            </ol>
          </div>
        </div>
      </div>

      <!-- Step 4 -->
      <div class="rounded-3xl border border-theme-border dark:border-white/[0.08] bg-white dark:bg-[#12161C] p-6 sm:p-7 shadow-xl">
        <div class="flex items-start gap-4">
          <div class="h-10 w-10 rounded-2xl bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 flex items-center justify-center font-display font-bold text-base text-[var(--color-accent)] shrink-0">
            4
          </div>
          <div class="space-y-3 flex-1 min-w-0">
            <h3 class="font-display text-base font-bold text-theme-text dark:text-white">
              Save Credentials in CandyCutz
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
              <div class="rounded-xl bg-slate-50 dark:bg-white/[0.03] border border-theme-border dark:border-white/[0.06] p-3">
                <span class="font-bold text-theme-text dark:text-white">Brevo API Key:</span>
                <code class="block mt-1 font-mono text-[var(--color-accent)]">xkeysib-••••••••1234</code>
              </div>
              <div class="rounded-xl bg-slate-50 dark:bg-white/[0.03] border border-theme-border dark:border-white/[0.06] p-3">
                <span class="font-bold text-theme-text dark:text-white">From Sender Email:</span>
                <code class="block mt-1 font-mono text-[var(--color-accent)]">concierge@candycutz.com</code>
              </div>
            </div>
            <p class="text-xs text-theme-muted dark:text-white/70 leading-relaxed">
              Click <strong>Save Configuration</strong>. Secrets are masked on read and hydrated dynamically across bookings, password resets, and email verification.
            </p>
          </div>
        </div>
      </div>

      <!-- Step 5 -->
      <div class="rounded-3xl border border-theme-border dark:border-white/[0.08] bg-white dark:bg-[#12161C] p-6 sm:p-7 shadow-xl">
        <div class="flex items-start gap-4">
          <div class="h-10 w-10 rounded-2xl bg-[var(--color-accent)]/15 border border-[var(--color-accent)]/30 flex items-center justify-center font-display font-bold text-base text-[var(--color-accent)] shrink-0">
            5
          </div>
          <div class="space-y-3 flex-1 min-w-0">
            <h3 class="font-display text-base font-bold text-theme-text dark:text-white">
              Test Connection &amp; Dispatch
            </h3>
            <p class="text-xs text-theme-muted dark:text-white/70 leading-relaxed">
              Click <strong>Test Brevo Connection</strong> to verify your API key and active senders, then enter an email address under <strong>Live Email Dispatch Test</strong> and click <strong>Dispatch Test Email</strong>.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ArrowTopRightOnSquareIcon } from '@heroicons/vue/24/outline';
</script>
