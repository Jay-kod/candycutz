<template>
  <section
    class="barber-cta"
    :class="{
      'barber-cta--preview': compact,
      'barber-cta--has-image': Boolean(resolvedBackgroundImage),
      'barber-cta--short': !compact && resolvedHeroHeight < 80,
      'barber-cta--public': isPublicAnimated,
    }"
    :style="{ '--barber-cta-height': String(resolvedHeroHeight) }"
  >
    <div
      v-if="resolvedBackgroundImage"
      class="barber-cta__photo"
      :style="{
        backgroundImage: `url('${resolvedBackgroundImage}')`,
        ...(resolvedPhotoOpacity !== undefined ? { opacity: resolvedPhotoOpacity } : {}),
        ...(heroPhotoParallaxStyle || {}),
      }"
      aria-hidden="true"
    >
      <img
        :src="resolvedBackgroundImage"
        alt=""
        fetchpriority="high"
        decoding="async"
        class="barber-cta__lcp-img"
        @error="imageLoadFailed = true"
      />
    </div>
    <div class="barber-cta__shade" :style="{ opacity: resolvedOverlayOpacity, background: overlayBackground }" aria-hidden="true"></div>
    <div class="barber-cta__gradient" :style="heroGradientParallaxStyle" aria-hidden="true"></div>
    <div v-if="!compact" class="barber-cta__dot-field" aria-hidden="true"></div>

    <div class="barber-cta__content">
      <h1 class="barber-cta__title whitespace-nowrap">
        <span :class="firstTitlePartClass">{{ titleParts[0] }}</span>
        <span v-if="titleParts[1]" :class="secondTitlePartClass">&nbsp;{{ titleParts[1] }}</span>
      </h1>

      <p class="barber-cta__subtitle text-center">{{ subtitle }}</p>
      <p v-if="caption" class="barber-cta__caption">{{ caption }}</p>
      <div class="barber-cta__actions">
        <RouterLink :to="secondaryLink" class="barber-cta__button barber-cta__button--secondary motion-feedback">
          <PhoneIcon class="h-4 w-4" aria-hidden="true" />
          {{ secondaryText }}
        </RouterLink>
        <RouterLink
          v-magnetic="isPublicAnimated"
          to="/customer/login"
          class="barber-cta__button barber-cta__button--primary motion-feedback"
        >
          {{ primaryText }}
          <ArrowRightIcon class="h-4 w-4" aria-hidden="true" />
        </RouterLink>
      </div>
    </div>

    <!-- Seamless Luxury Wave Divider -->
    <div v-if="!compact" class="barber-cta__bottom-wave" aria-hidden="true">
      <svg class="barber-cta__wave-svg" viewBox="0 0 1440 100" fill="none" preserveAspectRatio="none">
        <!-- Subtle luxury gold razor-line along the wave edge -->
        <path
          d="M0,50 C360,95 720,15 1080,65 C1260,85 1380,55 1440,50"
          fill="none"
          stroke="var(--color-accent)"
          stroke-width="1.5"
          stroke-opacity="0.35"
        />
        <!-- Solid smooth wave body filled seamlessly with the next section's background -->
        <path
          d="M0,50 C360,95 720,15 1080,65 C1260,85 1380,55 1440,50 L1440,100 L0,100 Z"
          fill="var(--color-bg-primary)"
        />
      </svg>
    </div>

    <!-- Scroll Down Indicator (Desktop & Tablet) -->
    <a
      v-if="!compact && resolvedHeroHeight >= 80"
      href="#features"
      class="barber-cta__scroll-indicator"
      aria-label="Scroll to explore features"
      @click.prevent="scrollToFeatures"
    >
      <span class="barber-cta__scroll-mouse" aria-hidden="true">
        <span class="barber-cta__scroll-dot"></span>
      </span>
      <span class="barber-cta__scroll-label">Scroll to explore</span>
    </a>
  </section>
</template>

<script setup>
import { computed, inject, ref, watch } from 'vue';
import { buildOverlayGradient, DEFAULT_OVERLAY_COLOR } from '@/core/utils/heroOverlay';
import { clampHeroHeight, DEFAULT_HOME_HERO_HEIGHT } from '@/core/utils/heroHeight';
import { RouterLink } from 'vue-router';
import { ArrowRightIcon, PhoneIcon } from '@heroicons/vue/24/outline';
import { vMagnetic } from '@/core/motion/directives';

const props = defineProps({
  title: { type: String, default: 'Precision Cuts.\nMade for You.' },
  titlePartOne: { type: String, default: '' },
  titlePartTwo: { type: String, default: '' },
  titleColorOrder: { type: String, default: 'first-white' },
  subtitle: { type: String, default: 'Expert barbers. Fresh fades. A better kind of barbershop experience.' },
  caption: { type: String, default: '' },
  primaryText: { type: String, default: 'Book your cut' },
  secondaryText: { type: String, default: 'Contact the shop' },
  secondaryLink: { type: String, default: '/contact' },
  backgroundImage: { type: String, default: '' },
  imageOpacity: { type: [Number, String], default: null },
  overlayOpacity: { type: [Number, String], default: null },
  overlayColor: { type: String, default: DEFAULT_OVERLAY_COLOR },
  heroHeight: { type: [Number, String], default: null },
  compact: { type: Boolean, default: false }
});

const isPublicLayout = inject('isPublicLayout', false);
const publicScroll = inject('publicScroll', null);
const isPublicAnimated = computed(() => Boolean(isPublicLayout) && !props.compact);

const imageLoadFailed = ref(false);
watch(() => props.backgroundImage, () => {
  imageLoadFailed.value = false;
});
const resolvedBackgroundImage = computed(() => (imageLoadFailed.value ? '' : props.backgroundImage));

const parallaxRatio = computed(() => {
  if (!isPublicAnimated.value || !publicScroll?.scrollY) return 0;
  return Math.min(1, Math.max(0, publicScroll.scrollY.value / 700));
});

const heroPhotoParallaxStyle = computed(() => {
  if (!isPublicAnimated.value || parallaxRatio.value <= 0) return null;
  const shift = (parallaxRatio.value * 96).toFixed(2);
  const scale = (1 + parallaxRatio.value * 0.12).toFixed(4);
  return { transform: `translate3d(0, ${shift}px, 0) scale(${scale})` };
});

const heroGradientParallaxStyle = computed(() => {
  if (!isPublicAnimated.value || parallaxRatio.value <= 0) return undefined;
  const shift = (parallaxRatio.value * 42).toFixed(2);
  return { transform: `translate3d(0, ${shift}px, 0)` };
});

const titleParts = computed(() => {
  const first = props.titlePartOne.trim();
  const second = props.titlePartTwo.trim();
  if (first || second) return [first, second].filter(Boolean);

  const normalizedTitle = props.title.replace(/\s*\n\s*/g, ' ').trim();
  const sentenceBreak = normalizedTitle.match(/^(.+?[.!?])\s+(.+)$/);
  if (sentenceBreak) return [sentenceBreak[1], sentenceBreak[2]];

  const words = normalizedTitle.split(/\s+/);
  if (words.length < 2) return [normalizedTitle];
  const midpoint = Math.ceil(words.length / 2);
  return [words.slice(0, midpoint).join(' '), words.slice(midpoint).join(' ')];
});

const firstTitlePartClass = computed(() => (
  props.titleColorOrder === 'first-gold' ? 'barber-cta__title-gold' : 'barber-cta__title-white'
));
const secondTitlePartClass = computed(() => (
  props.titleColorOrder === 'first-gold' ? 'barber-cta__title-white' : 'barber-cta__title-gold'
));

const resolvedPhotoOpacity = computed(() => {
  if (props.imageOpacity === null || props.imageOpacity === undefined || props.imageOpacity === '') {
    return undefined;
  }
  const val = Number(props.imageOpacity);
  if (isNaN(val)) return undefined;
  const clamped = Math.max(0, Math.min(100, val));
  return clamped > 1 ? clamped / 100 : clamped;
});

const resolvedOverlayOpacity = computed(() => {
  if (props.overlayOpacity === null || props.overlayOpacity === undefined || props.overlayOpacity === '') {
    return 0.45;
  }
  const val = Number(props.overlayOpacity);
  if (!Number.isFinite(val)) return 0.45;
  const clamped = Math.max(0, Math.min(100, val));
  return clamped > 1 ? clamped / 100 : clamped;
});

const overlayBackground = computed(() => buildOverlayGradient(props.overlayColor));

const resolvedHeroHeight = computed(() => clampHeroHeight(props.heroHeight, DEFAULT_HOME_HERO_HEIGHT));

const scrollToFeatures = () => {
  const el = document.getElementById('features');
  if (el) {
    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    el.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth' });
  }
};
</script>

<style scoped>
.barber-cta {
  position: relative;
  isolation: isolate;
  display: flex;
  flex-shrink: 0;
  box-sizing: border-box;
  min-height: calc(var(--barber-cta-height, 110) * 1vh);
  min-height: calc(var(--barber-cta-height, 110) * 1svh);
  min-height: calc(var(--barber-cta-height, 110) * 1dvh);
  align-items: center;
  justify-content: center;
  overflow: hidden;
  padding: clamp(5rem, 10vh, 7.5rem) 1.5rem clamp(5rem, 9vh, 7rem);
  background:
    radial-gradient(ellipse at 50% 48%, rgba(255, 153, 0, 0.08), transparent 58%),
    var(--color-bg-primary);
  color: var(--color-text-primary);
  transition: min-height 250ms ease, background-color 300ms ease, color 300ms ease;
}

.barber-cta--has-image {
  background:
    radial-gradient(ellipse at 50% 50%, rgba(14, 11, 8, 0.40) 0%, rgba(14, 11, 8, 0.85) 100%),
    #0E0B08;
}

.barber-cta--has-image .barber-cta__title {
  text-shadow: 0 2px 18px rgba(0, 0, 0, 0.75);
}

.barber-cta--has-image .barber-cta__title-white {
  color: #FFFFFF !important;
}

.barber-cta--has-image .barber-cta__title-gold {
  color: var(--color-accent) !important;
  text-shadow: 0 2px 18px rgba(255, 153, 0, 0.45);
}

.barber-cta--has-image .barber-cta__subtitle {
  color: rgba(255, 255, 255, 0.94) !important;
  text-shadow: 0 1px 10px rgba(0, 0, 0, 0.75);
}

.barber-cta--has-image .barber-cta__caption {
  color: rgba(255, 255, 255, 0.80) !important;
  text-shadow: 0 1px 8px rgba(0, 0, 0, 0.65);
}

.barber-cta__photo,
.barber-cta__shade,
.barber-cta__gradient,
.barber-cta__dot-field {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.barber-cta__gradient {
  z-index: -1;
  background-image:
    radial-gradient(rgba(255, 255, 255, 0.16) 1px, transparent 1px),
    url('/images/hero-pattern.png');
  background-size: 16px 16px, 16px 16px;
  background-repeat: repeat;
  background-position: center;
  opacity: 0.28;
}

:root[data-theme="light"] .barber-cta .barber-cta__gradient,
.light .barber-cta .barber-cta__gradient {
  background-image:
    radial-gradient(rgba(0, 0, 0, 0.14) 1px, transparent 1px),
    url('/images/hero-pattern.png');
  filter: invert(1);
  opacity: 0.22;
}

.barber-cta__dot-field {
  position: absolute;
  inset: 0;
  pointer-events: none;
}

.barber-cta__lcp-img { width: 100%; height: 100%; object-fit: cover; object-position: center; }
.barber-cta__photo {
  z-index: -3;
  background-position: center;
  background-size: cover;
  opacity: 0.32;
  mask-image: linear-gradient(to bottom, black 65%, transparent 95%);
  -webkit-mask-image: linear-gradient(to bottom, black 65%, transparent 95%);
}

.barber-cta__shade {
  z-index: -2;
  background:
    radial-gradient(ellipse at 50% 40%, rgba(250, 190, 60, 0.20) 0%, rgba(212, 143, 24, 0.26) 38%, rgba(138, 86, 11, 0.45) 72%, rgba(20, 14, 6, 0.85) 100%),
    linear-gradient(180deg, rgba(230, 168, 23, 0.10) 0%, rgba(14, 10, 4, 0.75) 75%, #0E0B08 100%);
  transition: opacity 300ms ease;
}

.barber-cta__dot-field {
  display: none;
}

.barber-cta__content {
  position: relative;
  z-index: 16;
  width: min(100%, 960px);
  padding: 0 1.5rem;
  margin: 0 auto;
  text-align: center;
}

.barber-cta--short {
  padding-top: clamp(4.5rem, 8vh, 6rem);
  padding-bottom: clamp(3.5rem, 6vh, 5rem);
}

/* ============================================================
   Seamless Luxury Wave Divider
   ============================================================ */
.barber-cta__bottom-wave {
  position: absolute;
  bottom: -1px;
  left: 0;
  right: 0;
  width: 100%;
  height: clamp(48px, 8vw, 95px);
  pointer-events: none;
  z-index: 2;
  overflow: hidden;
  line-height: 0;
}

.barber-cta--short .barber-cta__bottom-wave {
  height: clamp(28px, 4.5vw, 52px);
}

.barber-cta__wave-svg {
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: block;
  filter: drop-shadow(0 -8px 24px rgba(0, 0, 0, 0.18));
}

/* ============================================================
   Scroll Down Indicator (Desktop & Tablet)
   ============================================================ */
.barber-cta__scroll-indicator {
  position: absolute;
  bottom: clamp(48px, 8vh, 85px);
  left: 50%;
  transform: translateX(-50%);
  z-index: 15;
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  gap: 0.4rem;
  color: rgba(255, 255, 255, 0.75);
  text-decoration: none;
  font-size: 0.7rem;
  font-weight: 550;
  letter-spacing: 0.09em;
  text-transform: uppercase;
  transition: color 180ms ease, transform 180ms ease;
  pointer-events: auto;
  cursor: pointer;
}

.barber-cta__scroll-indicator:hover {
  color: var(--color-accent);
  transform: translateX(-50%) translateY(-2px);
}

.barber-cta__scroll-mouse {
  width: 20px;
  height: 30px;
  border: 1.5px solid currentColor;
  border-radius: 999px;
  display: flex;
  justify-content: center;
  padding-top: 4px;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.4);
}

.barber-cta__scroll-dot {
  width: 3px;
  height: 6px;
  background: currentColor;
  border-radius: 2px;
  animation: barber-scroll-bob 1.8s ease-in-out infinite;
}

@keyframes barber-scroll-bob {
  0%, 100% {
    transform: translateY(0);
    opacity: 0.9;
  }
  50% {
    transform: translateY(6px);
    opacity: 0.3;
  }
}

@media (max-height: 680px), (max-width: 640px) {
  .barber-cta__scroll-indicator {
    display: none;
  }
}

.barber-cta__announcement {
  display: inline-flex;
  min-height: 34px;
  align-items: center;
  gap: 0.65rem;
  border: 1px solid var(--color-border);
  border-radius: 999px;
  padding: 0.25rem 0.7rem 0.25rem 0.35rem;
  background: var(--color-bg-secondary);
  color: var(--color-text-primary);
  font-size: 0.75rem;
  text-decoration: none;
  transition: border-color 160ms ease, background-color 160ms ease;
}

.barber-cta__announcement:hover {
  border-color: var(--color-accent);
  background: var(--color-bg-tertiary);
}

.barber-cta__announcement-badge {
  border: 1px solid var(--color-accent);
  border-radius: 999px;
  padding: 0.14rem 0.4rem;
  color: var(--color-accent);
  font-size: 0.63rem;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.barber-cta__title {
  margin: 0;
  max-width: 100%;
  font-size: clamp(2rem, 5.2vw, 4.65rem);
  font-weight: 700;
  letter-spacing: -0.045em;
  line-height: 1.08;
  overflow-wrap: break-word;
  text-wrap: balance;
}

.barber-cta__title span {
  display: inline;
}

.barber-cta__title-white {
  color: var(--color-text-primary);
}

.barber-cta__title-gold {
  color: var(--color-accent);
}

.barber-cta__subtitle {
  max-width: 44rem;
  margin: 1.25rem auto 0;
  color: var(--color-text-secondary);
  font-size: clamp(1.1rem, 1.6vw, 1.35rem);
  letter-spacing: 0.025em;
  line-height: 1.6;
  text-align: center;
  text-wrap: balance;
}

.barber-cta__caption {
  max-width: 38rem;
  margin: 0.65rem auto 0;
  color: var(--color-text-muted);
  font-size: clamp(0.875rem, 1.2vw, 1.05rem);
  line-height: 1.6;
  text-align: center;
  text-wrap: balance;
}

.barber-cta__actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 1.15rem;
  margin-top: 2.25rem;
}

.barber-cta__button {
  display: inline-flex;
  min-height: 52px;
  align-items: center;
  justify-content: center;
  gap: 0.65rem;
  border-radius: 12px;
  padding: 0.85rem 1.85rem;
  font-size: 1rem;
  font-weight: 650;
  text-decoration: none;
  transition: transform 180ms ease;
}

.barber-cta__button:hover {
  transform: translateY(-2px);
}

.barber-cta__button--primary {
  position: relative;
  overflow: hidden;
  border: 1px solid var(--oled-gold-rim, var(--color-accent));
  background: var(--oled-btn-primary-bg, var(--color-accent));
  color: var(--color-accent-foreground);
  box-shadow: var(--oled-btn-primary-shadow, 0 6px 20px rgba(255, 153, 0, 0.3));
}

.barber-cta__button--primary::after {
  content: '';
  position: absolute;
  inset: -40% auto -40% -65%;
  width: 48%;
  transform: skewX(-24deg) translateX(0);
  background: linear-gradient(90deg, transparent 0%, rgba(255, 255, 255, 0.4) 50%, transparent 100%);
  pointer-events: none;
  transition: transform 620ms cubic-bezier(0.16, 1, 0.3, 1);
}

.barber-cta__button--primary:hover::after {
  transform: skewX(-24deg) translateX(420%);
}

.barber-cta__button--primary:hover {
  border-color: var(--color-accent-hover);
  filter: brightness(1.06);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.5), 0 10px 30px rgba(255, 153, 0, 0.45);
}

.barber-cta__button--secondary {
  border: 1px solid var(--color-border);
  background: var(--oled-glass-bg, var(--color-bg-secondary));
  backdrop-filter: blur(18px) saturate(170%);
  -webkit-backdrop-filter: blur(18px) saturate(170%);
  color: var(--color-accent);
  box-shadow: var(--oled-specular-rim), 0 6px 20px var(--color-shadow);
}

.barber-cta__button--secondary:hover {
  border-color: var(--oled-gold-rim, var(--color-accent));
  background: var(--color-bg-tertiary);
  color: var(--color-accent-hover);
  box-shadow: var(--oled-specular-rim), 0 10px 26px var(--color-shadow);
}

.barber-cta--preview {
  height: auto !important;
  min-height: 430px !important;
  max-height: none !important;
  border-radius: 12px;
  padding: 2.5rem 1.25rem;
}

/* ============================================================
   Tablet Responsive Optimization (641px - 1023px)
   ============================================================ */
@media (max-width: 1023px) and (min-width: 641px) {
  .barber-cta {
    padding: clamp(5rem, 9vh, 7rem) 1.25rem clamp(4.5rem, 8vh, 6.5rem);
  }

  .barber-cta__content {
    width: min(100%, 780px);
    padding: 0 1.25rem;
  }

  .barber-cta__title {
    font-size: clamp(1.85rem, 5.5vw, 3.5rem);
    line-height: 1.1;
  }

  .barber-cta__subtitle {
    max-width: 34rem;
    font-size: clamp(0.975rem, 2vw, 1.15rem);
    margin-top: 1rem;
  }

  .barber-cta__caption {
    max-width: 30rem;
    font-size: 0.875rem;
    margin-top: 0.5rem;
  }

  .barber-cta__actions {
    gap: 0.85rem;
    margin-top: 1.75rem;
  }

  .barber-cta__button {
    min-height: 48px;
    padding: 0.75rem 1.45rem;
    font-size: 0.925rem;
    border-radius: 11px;
  }
}

/* ============================================================
   Mobile Responsive Optimization (<= 640px)
   ============================================================ */
@media (max-width: 640px) {
  .barber-cta {
    padding-top: max(5.75rem, calc(4.75rem + env(safe-area-inset-top, 0px)));
    padding-bottom: max(4.5rem, calc(3.5rem + env(safe-area-inset-bottom, 0px)));
    padding-inline: 1rem;
  }

  .barber-cta__bottom-wave {
    height: clamp(38px, 8vw, 60px);
  }

  .barber-cta__announcement {
    max-width: 100%;
    gap: 0.45rem;
    font-size: 0.68rem;
  }

  .barber-cta__title {
    font-size: clamp(1.45rem, 8vw, 3.25rem);
    line-height: 1.12;
    white-space: normal;
  }

  .barber-cta__subtitle {
    max-width: 25rem;
    margin-top: 0.85rem;
    font-size: 0.95rem;
  }

  .barber-cta__caption {
    max-width: 22rem;
    margin-top: 0.45rem;
    font-size: 0.8rem;
  }

  .barber-cta__actions {
    gap: 0.55rem;
    margin-top: 1.5rem;
  }

  .barber-cta__button {
    min-height: 44px;
    padding-inline: 0.8rem;
    font-size: 0.8rem;
    border-radius: 10px;
  }

  @media (max-width: 480px) {
    .barber-cta__actions {
      display: flex;
      flex-wrap: nowrap;
      width: 100%;
      max-width: 380px;
      margin-inline: auto;
    }
    .barber-cta__button {
      flex: 1 1 0;
      min-width: 0;
      width: auto;
      padding-inline: 0.65rem;
      font-size: clamp(0.75rem, 3.2vw, 0.85rem);
      white-space: nowrap;
    }
  }

  @media (max-width: 340px) {
    .barber-cta__actions {
      flex-direction: column;
      max-width: 260px;
    }
    .barber-cta__button {
      width: 100%;
    }
  }

  .barber-cta--preview {
    height: auto !important;
    min-height: 390px !important;
    max-height: none !important;
    padding: 2rem 1rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .barber-cta__button,
  .barber-cta__scroll-dot,
  .barber-cta__photo,
  .barber-cta__gradient,
  .barber-cta--public .barber-cta__title,
  .barber-cta--public .barber-cta__subtitle,
  .barber-cta--public .barber-cta__caption,
  .barber-cta--public .barber-cta__actions {
    transition: none;
    animation: none;
  }
  .barber-cta__photo,
  .barber-cta__gradient {
    transform: none !important;
  }
}

@keyframes barber-hero-enter {
  from {
    opacity: 0;
    transform: translate3d(0, 18px, 0);
  }
  to {
    opacity: 1;
    transform: translate3d(0, 0, 0);
  }
}

.barber-cta--public .barber-cta__title {
  animation: barber-hero-enter 0.65s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.barber-cta--public .barber-cta__subtitle {
  animation: barber-hero-enter 0.65s cubic-bezier(0.16, 1, 0.3, 1) 90ms both;
}
.barber-cta--public .barber-cta__caption {
  animation: barber-hero-enter 0.65s cubic-bezier(0.16, 1, 0.3, 1) 150ms both;
}
.barber-cta--public .barber-cta__actions {
  animation: barber-hero-enter 0.65s cubic-bezier(0.16, 1, 0.3, 1) 210ms both;
}
</style>
