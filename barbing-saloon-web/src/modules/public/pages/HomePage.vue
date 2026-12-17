<template>
  <PublicLayout>
    <BarberCta
      :title="ctaTitle"
      :title-part-one="ctaTitlePartOne"
      :title-part-two="ctaTitlePartTwo"
      :title-color-order="ctaTitleColorOrder"
      :subtitle="ctaSubtitle"
      :caption="ctaCaption"
      :primary-text="ctaPrimaryText"
      :secondary-text="heroBtn2Text"
      :background-image="heroImage"
      :image-opacity="heroImageOpacity"
      :overlay-opacity="heroOverlayOpacity"
      :overlay-color="heroOverlayColor"
      :hero-height="heroHeight"
    />

    <!-- Features Block (@efferd/features-1) -->
    <div id="features">
      <FeaturesSection
        :badge="featuresBadge"
        :title="featuresTitle"
        :subtitle="featuresSubtitle"
        :features="featuresItems"
      />
    </div>

    <!-- Statistics Section -->
    <StatisticsSection
      :years="statsYears"
      :services="statsServices"
      :clients="statsClients"
      :barbers="statsBarbers"
    />

    <!-- About Us Teaser -->
    <section class="about-teaser-section below-fold-section bg-[var(--color-bg-secondary)] text-[var(--color-text-primary)] py-16 md:py-24 border-y border-[var(--color-border-subtle)] transition-colors duration-300 overflow-hidden">
      <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
          <div data-reveal="left">
            <h2 class="font-display text-3xl sm:text-4xl lg:text-5xl text-[var(--color-accent)]">
              {{ aboutSubtitle }}
            </h2>
            <p class="mt-5 text-base sm:text-lg text-[var(--color-text-secondary)] leading-relaxed whitespace-pre-wrap">
              {{ aboutText }}
            </p>
            <div class="mt-8">
              <RouterLink to="/about" class="inline-flex items-center gap-2 rounded-xl border border-[var(--color-border)] px-8 py-4 font-semibold text-[var(--color-text-primary)] bg-[var(--color-bg-primary)] shadow-sm transition-all hover:border-[var(--color-accent)] hover:text-[var(--color-accent)] hover:bg-[var(--color-bg-tertiary)] hover:-translate-y-0.5">
                Learn More About Us
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-5 w-5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                </svg>
              </RouterLink>
            </div>
          </div>
          <div data-reveal="image" class="relative overflow-hidden rounded-3xl aspect-[4/3] border border-[var(--color-border)] shadow-2xl">
            <div v-tilt class="h-full w-full">
              <img
                :src="aboutImage || DEFAULT_ABOUT_TEASER_IMAGE"
                alt="CandyCutz Shop Interior"
                loading="lazy"
                decoding="async"
                class="w-full h-full object-cover"
                @error="aboutImage = DEFAULT_ABOUT_TEASER_IMAGE"
              />
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Customer Testimonials (Horizontal Infinite Marquee) -->
    <div class="below-fold-section">
      <TestimonialsMarquee
        :testimonials="testimonials"
        :loading="testimonialsLoading"
        :speed="testimonialsFlowSpeed"
        :direction="testimonialsFlowDirection"
      />
    </div>

    <!-- Customer Portal Teaser Section (Orbit Constellation Design) -->
    <div id="services" class="below-fold-section">
    <PortalCtaSection
      :eyebrow="portalTitle"
      :title="portalSubtitle"
      :description="portalText"
      primary-text="Log in to Customer Portal"
      primary-link="/customer/login"
      secondary-text="Create Account"
      secondary-link="/customer/register"
    />
    </div>

  </PublicLayout>
</template>

<script setup>
import { onMounted, onActivated, onDeactivated, onUnmounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import PublicLayout from '../../../core/layouts/PublicLayout.vue';
import { useScrollReveal } from '../../../core/composables/useScrollReveal';
import { vTilt } from '@/core/motion/directives';
import { usePublicContentStore } from '@/core/stores/publicContent.store';
import { getStorageUrl } from '@/core/utils/url';
import { DEFAULT_HOME_HERO_HEIGHT, resolveHeroHeightFromSettings } from '@/core/utils/heroHeight';
import { splitHeroHeadline } from '@/core/utils/heroHeadline';
import BarberCta from '@/shared/ui/BarberCta.vue';
import FeaturesSection from '@/components/FeaturesSection.vue';
import PortalCtaSection from '@/components/PortalCtaSection.vue';
import StatisticsSection from '@/components/StatisticsSection.vue';
import TestimonialsMarquee from '@/components/TestimonialsMarquee.vue';

const publicStore = usePublicContentStore();
const { init: initScrollReveal } = useScrollReveal();

const featuresBadge = ref('');
const featuresTitle = ref('');
const featuresSubtitle = ref('');
const featuresItems = ref([]);

const heroTitle = ref('Premium grooming with a sharper standard.');
const heroSubtitle = ref('Experience the CandyCutz difference. Log in to explore our full menu of premium services, meet our expert barbers, and book your next appointment seamlessly.');
const heroBtn1Text = ref('Book a Service');
const heroBtn2Text = ref('About Us');
const heroImage = ref(null);
const heroImageOpacity = ref(null);
const heroOverlayOpacity = ref(45);
const heroOverlayColor = ref('#D4AF37');
const heroHeight = ref(DEFAULT_HOME_HERO_HEIGHT);
const ctaTitle = ref('Fresh Cut. Zero Stress.');
const ctaTitlePartOne = ref('Fresh Cut.');
const ctaTitlePartTwo = ref('Zero Stress.');
const ctaTitleColorOrder = ref('first-white');
const ctaSubtitle = ref('Pick your barber, choose your style, lock your time.');
const ctaCaption = ref('Expert barbers. Fresh fades. A better kind of barbershop experience.');
const ctaPrimaryText = ref('Book your cut');

const statsYears = ref('10+');
const statsBarbers = ref('5+');
const statsServices = ref('20+');
const statsClients = ref('5k+');

const aboutTitle = ref('Our Philosophy');
const aboutSubtitle = ref('A Sharper Standard');
const aboutText = ref("Welcome to CandyCutz, where precision meets style. We've been providing premium grooming services to those who appreciate a quality cut. Our shop combines traditional barbering techniques with modern trends in a relaxing, luxurious environment.");
const DEFAULT_ABOUT_TEASER_IMAGE = 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80';
const aboutImage = ref(null);
const testimonials = ref([]);
const testimonialsLoading = ref(true);
const testimonialsFlowSpeed = ref(45);
const testimonialsFlowDirection = ref('left');

const portalTitle = ref('The CandyCutz Portal');
const portalSubtitle = ref('Unlock the Full Experience');
const portalText = ref('Create an account to browse our extensive list of services, check barber availability in real-time, view our exclusive gallery, and manage your appointments seamlessly from your own personalized dashboard.');

const applySettings = (settings) => {
  if (!settings) return;

  if (settings.hero_title) heroTitle.value = settings.hero_title;
  if (settings.hero_subtitle) heroSubtitle.value = settings.hero_subtitle;
  if (settings.hero_btn1_text) heroBtn1Text.value = settings.hero_btn1_text;
  if (settings.hero_btn2_text) heroBtn2Text.value = settings.hero_btn2_text;
  if (settings.hero_image) heroImage.value = getStorageUrl(settings.hero_image);
  if (settings.hero_image_opacity !== undefined && settings.hero_image_opacity !== null) {
    heroImageOpacity.value = settings.hero_image_opacity;
  } else if (settings.hero_opacity !== undefined && settings.hero_opacity !== null) {
    heroImageOpacity.value = settings.hero_opacity;
  }
  if (settings.hero_overlay_opacity !== undefined && settings.hero_overlay_opacity !== null) {
    heroOverlayOpacity.value = Number(settings.hero_overlay_opacity);
  } else if (settings.page_hero_home_overlay_opacity !== undefined && settings.page_hero_home_overlay_opacity !== null) {
    heroOverlayOpacity.value = Number(settings.page_hero_home_overlay_opacity);
  } else {
    heroOverlayOpacity.value = 45;
  }
  if (settings.hero_overlay_color) {
    heroOverlayColor.value = settings.hero_overlay_color;
  } else if (settings.page_hero_home_overlay_color) {
    heroOverlayColor.value = settings.page_hero_home_overlay_color;
  }
  heroHeight.value = resolveHeroHeightFromSettings(settings, 'home');
  ctaTitle.value = settings.cta_title || settings.hero_title || ctaTitle.value;
  const titleParts = splitHeroHeadline(ctaTitle.value);
  ctaTitlePartOne.value = settings.cta_title_part_one ?? titleParts[0];
  ctaTitlePartTwo.value = settings.cta_title_part_two ?? titleParts[1];
  ctaTitleColorOrder.value = settings.cta_title_color_order === 'first-gold' ? 'first-gold' : 'first-white';
  ctaSubtitle.value = settings.cta_subtitle || settings.hero_subtitle || ctaSubtitle.value;
  ctaCaption.value = settings.cta_caption ?? ctaCaption.value;
  ctaPrimaryText.value = settings.cta_primary_text || settings.hero_btn1_text || ctaPrimaryText.value;

  statsYears.value = settings.stats_years || settings.stats_years_experience || statsYears.value;
  statsBarbers.value = settings.stats_barbers || settings.stats_experienced_barbers || statsBarbers.value;
  statsServices.value = settings.stats_services || statsServices.value;
  statsClients.value = settings.stats_clients || settings.stats_happy_clients || statsClients.value;

  aboutTitle.value = settings.about_teaser_title || settings.about_shop_title || aboutTitle.value;
  aboutSubtitle.value = settings.about_teaser_subtitle || settings.about_shop_subtitle || aboutSubtitle.value;
  aboutText.value = settings.about_teaser_text || settings.about_shop_text_1 || aboutText.value;
  if (settings.about_teaser_image || settings.about_shop_image) {
    aboutImage.value = getStorageUrl(settings.about_teaser_image || settings.about_shop_image);
  }

  portalTitle.value = settings.portal_teaser_title || 'The CandyCutz Portal';
  portalSubtitle.value = settings.portal_teaser_subtitle || 'Unlock the Full Experience';
  portalText.value = settings.portal_teaser_text || 'Create an account to browse our extensive list of services, check barber availability in real-time, view our exclusive gallery, and manage your appointments seamlessly from your own personalized dashboard.';

  if (settings.features_badge) featuresBadge.value = settings.features_badge;
  if (settings.features_title) featuresTitle.value = settings.features_title;
  if (settings.features_subtitle) featuresSubtitle.value = settings.features_subtitle;
  if (settings.features_items) {
    try {
      featuresItems.value = typeof settings.features_items === 'string'
        ? JSON.parse(settings.features_items)
        : settings.features_items;
    } catch {
      featuresItems.value = [];
    }
  }

  if (settings.testimonials_flow_speed) {
    const parsedSpeed = Number(settings.testimonials_flow_speed);
    if (Number.isFinite(parsedSpeed) && parsedSpeed >= 10 && parsedSpeed <= 120) {
      testimonialsFlowSpeed.value = parsedSpeed;
    }
  }
  if (settings.testimonials_flow_direction) {
    const dir = String(settings.testimonials_flow_direction).toLowerCase();
    if (dir === 'left' || dir === 'right') {
      testimonialsFlowDirection.value = dir;
    }
  }
};

const fetchSettings = async (force = true) => {
  try {
    const settings = await publicStore.getSettings(force);
    applySettings(settings);
  } catch (error) {
    console.error('Failed to load public settings:', error);
  }
};

const fetchTestimonials = async (force = false) => {
  try {
    const items = await publicStore.getTestimonials(force);
    if (Array.isArray(items)) {
      testimonials.value = items;
    }
  } catch (error) {
    console.error('Failed to load homepage testimonials:', error);
  } finally {
    testimonialsLoading.value = false;
  }
};

watch(
  () => publicStore.settings,
  (nextSettings) => {
    if (nextSettings) {
      applySettings(nextSettings);
    }
  }
);

let lastVisibilityRefreshAt = 0;

const scheduleBackground = (task, timeout = 500) => {
  if (typeof window !== 'undefined' && 'requestIdleCallback' in window) {
    window.requestIdleCallback(task, { timeout });
    return;
  }
  setTimeout(task, 60);
};

const refreshHomeWhenVisible = () => {
  if (document.visibilityState === 'visible') {
    const now = Date.now();
    if (now - lastVisibilityRefreshAt < 30000) {
      return;
    }
    lastVisibilityRefreshAt = now;
    fetchSettings(true);
    scheduleBackground(() => fetchTestimonials(true), 600);
  }
};

const bindVisibilityListener = () => {
  document.addEventListener('visibilitychange', refreshHomeWhenVisible);
};

const unbindVisibilityListener = () => {
  document.removeEventListener('visibilitychange', refreshHomeWhenVisible);
};

onMounted(() => {
  if (publicStore.settings) {
    applySettings(publicStore.settings);
  }
  if (publicStore.testimonials.length > 0) {
    testimonials.value = publicStore.testimonials;
    testimonialsLoading.value = false;
  }
  fetchSettings(true);
  // Defer below-the-fold testimonials fetch so settings and hero image get priority bandwidth,
  // but force fresh network revalidation so deleted/hidden reviews disappear immediately.
  scheduleBackground(() => fetchTestimonials(true), 400);
  bindVisibilityListener();
  initScrollReveal();
});

onActivated(() => {
  if (!publicStore.isSettingsFresh) {
    fetchSettings(true);
  }
  if (!publicStore.isTestimonialsFresh) {
    scheduleBackground(() => fetchTestimonials(true), 400);
  }
  bindVisibilityListener();
  initScrollReveal();
});

onDeactivated(() => {
  unbindVisibilityListener();
});

onUnmounted(() => {
  unbindVisibilityListener();
});
</script>

<style scoped>
.below-fold-section {
  content-visibility: auto;
  contain-intrinsic-size: auto 480px;
}
</style>
