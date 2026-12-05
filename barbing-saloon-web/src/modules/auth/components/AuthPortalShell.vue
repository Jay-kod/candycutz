<template>
  <div class="h-[97vh] h-[97dvh] max-h-[97vh] max-h-[97dvh] lg:h-[100dvh] lg:max-h-none flex flex-col lg:flex-row bg-theme-bg relative text-theme-text overflow-hidden">
    <!-- Left Section: Desktop Cinematic Branding (Hidden on mobile/tablet) -->
    <div class="hidden lg:flex lg:w-1/2 relative flex-col items-center justify-between p-12 xl:p-16 overflow-hidden text-center h-full">
      <div class="absolute inset-0 bg-theme-bg z-0"></div>
      <div
        class="absolute top-0 left-0 w-full h-full z-0"
        :class="accentVariant === 'admin'
          ? 'bg-[radial-gradient(ellipse_at_top_left,_var(--tw-gradient-stops))] from-admin/12 via-transparent to-transparent'
          : 'bg-[radial-gradient(ellipse_at_top_left,_var(--tw-gradient-stops))] from-gold/10 via-transparent to-transparent'"
      ></div>
      <div
        class="absolute bottom-0 right-0 w-full h-full z-0"
        :class="accentVariant === 'admin'
          ? 'bg-[radial-gradient(ellipse_at_bottom_right,_var(--tw-gradient-stops))] from-admin/5 via-transparent to-transparent'
          : 'bg-[radial-gradient(ellipse_at_bottom_right,_var(--tw-gradient-stops))] from-gold/5 via-transparent to-transparent'"
      ></div>

      <!-- Decorative Lines -->
      <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[1px] h-full bg-gradient-to-b from-transparent via-theme-border/20 to-transparent z-0"></div>
      <div class="absolute top-16 left-0 h-[1px] w-full bg-gradient-to-r from-transparent via-theme-border/20 to-transparent z-0"></div>

      <div class="relative z-10">
        <a href="/" class="text-2xl font-display font-bold text-theme-text tracking-widest uppercase flex flex-col items-center gap-2">
          <img :src="'/images/logo-icon.png'" :alt="`${brandName} logo`" class="h-36 w-36 object-contain rounded-full" />
          <BrandWordmark
            :first="brandNameFirst"
            :second="brandNameSecond"
            :gold-first="brandGoldPart === 'first'"
            :space-between="brandNameSeparator === 'space'"
          />
        </a>
      </div>

      <div class="relative z-10 max-w-lg">
        <div class="w-12 h-1 mb-8 mx-auto" :class="accentVariant === 'admin' ? 'bg-admin' : 'bg-gold'"></div>
        <h2 class="font-display text-5xl text-theme-text leading-tight mb-6">
          {{ heroHeadingTop }}<br />{{ heroHeadingBottom }}
        </h2>
        <p class="text-lg text-theme-muted font-light leading-relaxed">
          {{ heroDescription }}
        </p>
      </div>

      <div class="relative z-10">
        <p class="text-xs uppercase tracking-[0.3em] text-theme-muted font-semibold">
          &copy; {{ new Date().getFullYear() }}
          <BrandWordmark
            :first="brandNameFirst"
            :second="brandNameSecond"
            :gold-first="brandGoldPart === 'first'"
            :space-between="brandNameSeparator === 'space'"
          />. All rights reserved.
        </p>
      </div>
    </div>

    <!-- Right / Mobile Full Panel -->
    <div class="relative z-10 w-full lg:w-1/2 flex-1 h-full min-h-0 flex flex-col items-center px-3.5 pt-2.5 pb-3 xs:px-5 sm:px-8 sm:py-6 lg:p-12 xl:p-16 lg:bg-theme-surface/30 lg:border-l lg:border-theme-border overflow-y-auto">
      <!-- Subtle Mobile Ambient Glow -->
      <div
        class="lg:hidden pointer-events-none absolute inset-x-0 top-0 h-44 z-0"
        :class="accentVariant === 'admin'
          ? 'bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-admin/12 via-admin/3 to-transparent'
          : 'bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-gold/12 via-gold/3 to-transparent'"
      ></div>

      <!-- Mobile Top Bar: Back Home (top-left) & Portal Badge (top-right) -->
      <div class="relative z-10 lg:hidden w-full flex items-center justify-between gap-2 shrink-0 mb-2">
        <RouterLink
          to="/"
          class="inline-flex items-center gap-1 rounded-full border border-theme-border bg-theme-surface/90 px-2.5 py-1 text-[11px] font-medium text-theme-muted hover:text-theme-text transition-colors shrink-0"
        >
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-3 h-3">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
          </svg>
          <span>Home</span>
        </RouterLink>

        <span
          class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider shrink-0"
          :class="accentVariant === 'admin'
            ? 'border-admin/25 bg-admin/10 text-admin'
            : 'border-gold/25 bg-gold/10 text-gold'"
        >
          <span class="h-1.5 w-1.5 rounded-full" :class="accentVariant === 'admin' ? 'bg-admin' : 'bg-gold'"></span>
          {{ portalBadge }}
        </span>
      </div>

      <!-- Centered Stage: Shop Name Above Card (Mobile) + Login Card -->
      <div class="relative z-10 w-full flex-1 flex flex-col items-center justify-center min-h-0">
        <!-- Shop Name & Logo Positioned Above the Login Card -->
        <div class="lg:hidden mb-3 sm:mb-4 flex justify-center w-full shrink-0">
          <a href="/" class="text-base xs:text-lg font-display font-bold text-theme-text tracking-widest uppercase flex items-center gap-2 w-fit">
            <img :src="'/images/logo-icon.png'" :alt="`${brandName} logo`" class="h-8 w-8 xs:h-9 xs:w-9 object-contain rounded-full border border-theme-border/60 shrink-0" />
            <BrandWordmark
              :first="brandNameFirst"
              :second="brandNameSecond"
              :gold-first="brandGoldPart === 'first'"
              :space-between="brandNameSeparator === 'space'"
            />
          </a>
        </div>

        <!-- Elevated Structured Card on Mobile / Clean Column on Desktop -->
        <div class="w-full max-w-md lg:max-w-sm rounded-2xl border border-theme-border bg-theme-surface p-3.5 xs:p-4 sm:p-6 shadow-[0_10px_32px_-12px_rgba(0,0,0,0.12)] dark:shadow-[0_14px_40px_-12px_rgba(0,0,0,0.65)] lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0 lg:shadow-none">
          <!-- Centered Portal Heading & Subtitle -->
          <div class="text-center mb-2.5 sm:mb-4">
            <h1
              class="font-display font-bold text-xl xs:text-2xl sm:text-3xl lg:text-4xl tracking-tight leading-tight"
              :class="accentVariant === 'admin' ? 'text-admin' : 'text-gold'"
            >
              {{ title }}
            </h1>
            <p class="mt-0.5 sm:mt-1.5 text-[11px] sm:text-sm text-theme-muted leading-snug sm:leading-relaxed">
              {{ subtitle }}
            </p>
          </div>

          <slot />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useBrandIdentity } from '@/shared/composables/useBrandIdentity';
import BrandWordmark from '@/shared/ui/BrandWordmark.vue';

defineProps({
  title: { type: String, required: true },
  subtitle: { type: String, required: true },
  portalBadge: { type: String, default: 'Portal' },
  accentVariant: { type: String, default: 'gold' },
  heroHeadingTop: { type: String, default: 'Your style,' },
  heroHeadingBottom: { type: String, default: 'our expertise.' },
  heroDescription: { type: String, default: '' },
});

const { brandName, brandNameFirst, brandNameSecond, brandNameSeparator, brandGoldPart } = useBrandIdentity();
</script>
