<template>
  <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-surface p-6 lg:p-8 shadow-xl space-y-8">
    <!-- Section Header -->
    <div class="flex items-center justify-between pb-6 border-b border-theme-border">
      <div class="flex items-center gap-3.5">
        <div class="h-10 w-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-700 dark:text-emerald-400 shadow-[0_0_15px_rgba(16,185,129,0.15)]">
          <BuildingOffice2Icon class="h-5 w-5" />
        </div>
        <div>
          <h2 class="font-display text-xl text-theme-text tracking-tight">Business Channels & Inquiries Routing</h2>
          <p class="text-xs text-theme-muted mt-0.5">Public communication channels, hidden message destination inbox, physical location, and hours.</p>
        </div>
      </div>
      <span class="hidden sm:inline-flex items-center px-2.5 py-1 rounded-md text-[10px] font-mono uppercase tracking-wider bg-theme-bg border border-theme-border text-theme-muted">
        Section 02
      </span>
    </div>

    <!-- 1. Public Contact Numbers & Emails -->
    <div class="space-y-4">
      <h3 class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400 flex items-center gap-2">
        <PhoneIcon class="h-4 w-4" />
        Public Communication Channels
      </h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="space-y-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-theme-muted">
            Public Phone Number
          </label>
          <div class="relative">
            <input 
              v-model="content.contact_phone" 
              type="text" 
              placeholder="+234 800 000 0000" 
              class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 text-sm text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:ring-2 focus:ring-admin/15 transition-all outline-none"
            />
            <PhoneIcon class="h-4 w-4 text-theme-muted/80 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          </div>
          <p class="text-[11px] text-theme-muted">Shown on the public contact card with direct 'tel:' click-to-call.</p>
        </div>

        <div class="space-y-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-theme-muted">
            Public Customer Support Email
          </label>
          <div class="relative">
            <input 
              v-model="content.contact_email" 
              type="email" 
              placeholder="info@candycutz.com" 
              class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 text-sm text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:ring-2 focus:ring-admin/15 transition-all outline-none"
            />
            <EnvelopeIcon class="h-4 w-4 text-theme-muted/80 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
          </div>
          <p class="text-[11px] text-theme-muted">Shown on the public contact card with direct 'mailto:' click-to-write.</p>
        </div>
      </div>
    </div>

    <!-- 2. Hidden Destination Email for Customer Submissions -->
    <div class="rounded-xl border border-admin/20 bg-admin/[0.04] p-5 space-y-3">
      <div class="flex items-center justify-between">
        <label class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-admin-dark dark:text-admin-light">
          <InboxArrowDownIcon class="h-4 w-4" />
          Contact Form Destination Inbox (Confidential)
        </label>
        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-admin/10 text-admin-dark dark:text-admin-light border border-admin/20">
          Internal Routing
        </span>
      </div>
      <input 
        v-model="content.contact_receiver_email" 
        type="email" 
        placeholder="e.g. notifications@candycutz.com" 
        class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 text-sm text-theme-text placeholder:text-theme-muted/60 focus:border-admin focus:bg-theme-surface-subtle focus:ring-2 focus:ring-admin/20 transition-all outline-none font-mono"
      />
      <p class="text-[11px] text-theme-muted leading-relaxed">
        Incoming messages sent by visitors through the public Contact page form will be routed to this private address. This email is never revealed publicly in client markup.
      </p>
    </div>

    <!-- 3. Address & Operating Hours -->
    <div class="space-y-4 pt-2 border-t border-theme-border">
      <h3 class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400 flex items-center gap-2">
        <MapPinIcon class="h-4 w-4" />
        Studio Location & Operating Hours
      </h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="space-y-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-theme-muted">
            Physical Business Address
          </label>
          <textarea 
            v-model="content.contact_address" 
            rows="3" 
            placeholder="123 Grooming Street&#10;Lagos, Nigeria" 
            class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 text-sm text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:ring-2 focus:ring-admin/15 transition-all outline-none resize-none leading-relaxed font-sans"
          ></textarea>
          <p class="text-[11px] text-theme-muted">Enter line breaks to format street, district, and city.</p>
        </div>

        <div class="space-y-2">
          <label class="block text-xs font-bold uppercase tracking-wider text-theme-muted">
            Salon Operating Hours
          </label>
          <textarea 
            v-model="content.contact_hours" 
            rows="3" 
            placeholder="Mon - Sat: 9:00 AM - 8:00 PM&#10;Sun: Closed" 
            class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-3 text-sm text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:ring-2 focus:ring-admin/15 transition-all outline-none resize-none leading-relaxed font-sans"
          ></textarea>
          <p class="text-[11px] text-theme-muted">Displayed on the operational hours card on the contact page.</p>
        </div>
      </div>
    </div>

    <!-- 4. Contact Form Field Placeholders -->
    <div class="space-y-4 pt-2 border-t border-theme-border">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400 flex items-center gap-2">
            <ChatBubbleBottomCenterTextIcon class="h-4 w-4" />
            Public Form Field Placeholders
          </h3>
          <p class="text-[11px] text-theme-muted mt-0.5">Customize placeholder cues shown to visitors typing into the public contact form.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="space-y-1.5">
          <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted">
            Name Placeholder
          </label>
          <input 
            v-model="content.contact_form_name_placeholder" 
            type="text" 
            placeholder="e.g. John Doe" 
            class="w-full rounded-xl border border-theme-border bg-theme-bg px-3.5 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:outline-none transition-all"
          />
        </div>

        <div class="space-y-1.5">
          <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted">
            Email Placeholder
          </label>
          <input 
            v-model="content.contact_form_email_placeholder" 
            type="text" 
            placeholder="e.g. john@example.com" 
            class="w-full rounded-xl border border-theme-border bg-theme-bg px-3.5 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:outline-none transition-all"
          />
        </div>

        <div class="space-y-1.5">
          <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted">
            Phone Placeholder
          </label>
          <input 
            v-model="content.contact_form_phone_placeholder" 
            type="text" 
            placeholder="e.g. +234..." 
            class="w-full rounded-xl border border-theme-border bg-theme-bg px-3.5 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:outline-none transition-all"
          />
        </div>

        <div class="space-y-1.5">
          <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted">
            Message Placeholder
          </label>
          <input 
            v-model="content.contact_form_message_placeholder" 
            type="text" 
            placeholder="e.g. How can we help?" 
            class="w-full rounded-xl border border-theme-border bg-theme-bg px-3.5 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 focus:border-admin/60 focus:bg-theme-surface-subtle focus:outline-none transition-all"
          />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { 
  BuildingOffice2Icon, 
  PhoneIcon, 
  EnvelopeIcon, 
  InboxArrowDownIcon, 
  MapPinIcon, 
  ChatBubbleBottomCenterTextIcon 
} from '@heroicons/vue/24/outline';

defineProps({
  content: {
    type: Object,
    required: true
  }
});
</script>

