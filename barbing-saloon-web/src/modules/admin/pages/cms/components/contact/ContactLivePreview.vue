<template>
  <div class="relative overflow-hidden rounded-2xl border border-theme-border bg-theme-bg shadow-2xl">
    <!-- Preview Toolbar -->
    <div class="flex items-center justify-between px-6 py-4 border-b border-theme-border bg-theme-surface/90 backdrop-blur-md">
      <div class="flex items-center gap-3">
        <span class="flex h-3 w-3 rounded-full bg-emerald-600 dark:bg-emerald-400 animate-pulse"></span>
        <span class="text-xs font-mono font-bold uppercase tracking-wider text-theme-text/80">Interactive Contact Page Mockup Preview</span>
        <span class="hidden sm:inline-flex text-[10px] text-theme-muted font-mono">(Live Simulation)</span>
      </div>
      <button 
        @click="$emit('exit')" 
        class="text-xs font-bold px-3 py-1.5 rounded-lg bg-theme-surface-subtle border border-theme-border text-theme-muted hover:text-theme-text hover:bg-theme-surface-subtle transition-all"
      >
        Exit Preview Mode
      </button>
    </div>

    <div class="p-4 sm:p-8 space-y-10">
      <!-- 1. Simulated Page Hero -->
      <div
        class="relative overflow-hidden rounded-3xl border border-theme-border p-8 sm:p-12 text-center bg-gradient-to-b from-theme-surface to-theme-bg shadow-inner flex flex-col items-center justify-center"
        :style="{ minHeight: `${resolvedHeroHeight}vh` }"
      >
        <div 
          v-if="previewImage"
          class="absolute inset-0 bg-cover bg-center"
          :style="{ 
            backgroundImage: `url(${previewImage})`,
            opacity: (100 - heroOpacity) / 100
          }"
        ></div>
        <div class="relative z-10 space-y-3">
          <p class="text-xs uppercase tracking-[0.3em] text-amber-700 dark:text-amber-400 font-bold">Contact Studio</p>
          <h1 class="font-display text-3xl sm:text-5xl text-theme-text font-bold tracking-tight">
            {{ content.contact_title || 'Talk to CandyCutz' }}
          </h1>
          <p class="text-xs sm:text-sm text-theme-muted max-w-xl mx-auto leading-relaxed">
            {{ content.contact_subtitle || 'Use the form to ask a question, request availability, or start a booking conversation.' }}
          </p>
        </div>
      </div>

      <!-- 2. Two-Column Layout (Business Info & Socials vs. Contact Message Form) -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 max-w-6xl mx-auto">
        <!-- Left: Business Info Cards & Social Connect -->
        <div class="space-y-6">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Location -->
            <div class="rounded-2xl border border-theme-border bg-theme-surface p-5 space-y-2">
              <span class="text-[10px] uppercase font-bold tracking-widest text-amber-700 dark:text-amber-400">Location</span>
              <p class="text-xs text-theme-text/80 whitespace-pre-wrap leading-relaxed">
                {{ content.contact_address || '123 Grooming Street\nLagos, Nigeria' }}
              </p>
            </div>

            <!-- Hours -->
            <div class="rounded-2xl border border-theme-border bg-theme-surface p-5 space-y-2">
              <span class="text-[10px] uppercase font-bold tracking-widest text-amber-700 dark:text-amber-400">Hours</span>
              <p class="text-xs text-theme-text/80 whitespace-pre-wrap leading-relaxed">
                {{ content.contact_hours || 'Mon - Sat: 9:00 AM - 8:00 PM\nSun: Closed' }}
              </p>
            </div>

            <!-- Phone -->
            <div class="rounded-2xl border border-theme-border bg-theme-surface p-5 space-y-2">
              <span class="text-[10px] uppercase font-bold tracking-widest text-amber-700 dark:text-amber-400">Phone</span>
              <p class="text-xs text-theme-text/80 font-mono">
                {{ content.contact_phone || '+234 800 000 0000' }}
              </p>
            </div>

            <!-- Email -->
            <div class="rounded-2xl border border-theme-border bg-theme-surface p-5 space-y-2">
              <span class="text-[10px] uppercase font-bold tracking-widest text-amber-700 dark:text-amber-400">Email</span>
              <p class="text-xs text-theme-text/80 break-all">
                {{ content.contact_email || 'info@candycutz.com' }}
              </p>
            </div>
          </div>

          <!-- Social Constellation Preview -->
          <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 space-y-4">
            <div class="flex items-center justify-between">
              <span class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Connect With Us</span>
              <span class="text-[10px] font-mono text-theme-muted">{{ activeContactPreviewCount }} Channels Active</span>
            </div>
            <div v-if="activeContactPreviewCount > 0" class="flex flex-wrap gap-2.5">
              <div
                v-for="platform in activeContactPreviewList"
                :key="platform.id"
                class="flex items-center gap-2 px-3 py-2 rounded-xl bg-theme-bg border border-theme-border text-xs font-medium text-theme-text/80"
              >
                <SocialIcon :name="platform.id" class="h-3.5 w-3.5 text-amber-700 dark:text-amber-400" />
                <span>{{ platform.name }}</span>
              </div>
            </div>
            <div v-else class="text-xs text-theme-muted italic">
              (No social profiles toggled for public contact page)
            </div>
          </div>
        </div>

        <!-- Right: Simulated Contact Form with Configured Placeholders -->
        <div class="rounded-2xl border border-theme-border bg-theme-surface p-6 sm:p-8 space-y-5 shadow-xl">
          <div class="space-y-1">
            <h3 class="font-display text-lg text-theme-text font-bold">Send a Message</h3>
            <p class="text-xs text-theme-muted">Our team will respond to your inquiry promptly.</p>
          </div>

          <div class="space-y-4">
            <div>
              <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted mb-1.5">Your Full Name</label>
              <input 
                type="text" 
                disabled 
                :placeholder="content.contact_form_name_placeholder || 'John Doe'" 
                class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 cursor-not-allowed opacity-80"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted mb-1.5">Email Address</label>
                <input 
                  type="email" 
                  disabled 
                  :placeholder="content.contact_form_email_placeholder || 'john@example.com'" 
                  class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 cursor-not-allowed opacity-80"
                />
              </div>
              <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted mb-1.5">Phone Number</label>
                <input 
                  type="text" 
                  disabled 
                  :placeholder="content.contact_form_phone_placeholder || '+234...'" 
                  class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 cursor-not-allowed opacity-80"
                />
              </div>
            </div>

            <div>
              <label class="block text-[11px] font-bold uppercase tracking-wider text-theme-muted mb-1.5">Your Message</label>
              <textarea 
                rows="4" 
                disabled 
                :placeholder="content.contact_form_message_placeholder || 'How can we help?'" 
                class="w-full rounded-xl border border-theme-border bg-theme-bg px-4 py-2.5 text-xs text-theme-text placeholder:text-theme-muted/60 cursor-not-allowed opacity-80 resize-none"
              ></textarea>
            </div>

            <button 
              type="button" 
              disabled 
              class="w-full rounded-xl bg-gradient-to-r from-admin to-admin-light py-3 text-xs font-bold text-obsidian shadow-md opacity-80 cursor-not-allowed"
            >
              Send Message
            </button>
          </div>
        </div>
      </div>

      <!-- 3. Google Maps Simulation -->
      <div v-if="extractedMapSrc" class="max-w-6xl mx-auto space-y-3 pt-6 border-t border-theme-border">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">Salon Location Map</span>
          <a
            v-if="content.contact_map_link"
            :href="content.contact_map_link"
            target="_blank"
            rel="noopener noreferrer"
            class="text-xs text-sky-700 dark:text-sky-400 hover:underline flex items-center gap-1"
          >
            <span>Open in Google Maps →</span>
          </a>
        </div>
        <div class="h-80 rounded-2xl overflow-hidden border border-theme-border shadow-2xl">
          <iframe 
            :src="extractedMapSrc" 
            width="100%" 
            height="100%" 
            style="border:0;" 
            allowfullscreen="" 
            loading="lazy"
          ></iframe>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import SocialIcon from '@/components/SocialIcon.vue';
import { clampHeroHeight } from '@/core/utils/heroHeight';

const props = defineProps({
  content: {
    type: Object,
    required: true
  },
  previewImage: {
    type: String,
    default: ''
  },
  heroOpacity: {
    type: Number,
    default: 76
  },
  heroHeight: {
    type: Number,
    default: 100
  },
  extractedMapSrc: {
    type: String,
    default: ''
  },
  activeContactPreviewList: {
    type: Array,
    default: () => []
  },
  activeContactPreviewCount: {
    type: Number,
    default: 0
  }
});

const resolvedHeroHeight = computed(() => clampHeroHeight(props.heroHeight));

defineEmits(['exit']);
</script>

