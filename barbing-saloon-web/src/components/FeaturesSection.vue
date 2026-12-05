<template>
  <section class="features-section relative py-16 md:py-24 overflow-hidden bg-[var(--color-bg-primary)] border-b border-[var(--color-border-subtle)] transition-colors duration-300">
    <!-- Ambient Glow -->
    <div class="absolute inset-0 pointer-events-none bg-[radial-gradient(ellipse_at_center,rgba(201,168,76,0.06),transparent_70%)]"></div>

    <div class="relative z-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <!-- Section Header -->
      <div v-if="displayTitle || displaySubtitle" class="text-center max-w-3xl mx-auto mb-12 md:mb-16" data-reveal="mask">
        <h2 v-if="displayTitle" class="font-display text-3xl sm:text-4xl lg:text-5xl text-[var(--color-accent)] drop-shadow-sm">
          {{ displayTitle }}
        </h2>
        <p v-if="displaySubtitle" class="mt-4 text-sm sm:text-base text-[var(--color-text-secondary)] font-light leading-relaxed text-center mx-auto max-w-2xl">
          {{ displaySubtitle }}
        </p>
      </div>

      <!-- Features Block Grid (efferd/features-1) -->
      <div class="w-full">
        <div class="grid grid-cols-2 gap-3 sm:gap-6 lg:grid-cols-4">
          <div
            v-for="(feature, index) in featureList"
            :key="feature.title || index"
            data-reveal="scale"
            :data-reveal-delay="index * 65"
            v-spotlight
            class="feature-card motion-spotlight motion-feedback oled-surface group relative overflow-hidden flex flex-col items-center justify-center rounded-xl sm:rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-3 xs:p-4 text-center transition-transform duration-300 hover:-translate-y-1 hover:border-[var(--color-accent)]/60 sm:p-7"
          >
            <!-- Top Specular OLED Rim -->
            <div
              class="pointer-events-none absolute top-0 inset-x-6 h-[1px] bg-gradient-to-r from-transparent via-[var(--color-accent)]/65 to-transparent opacity-45 group-hover:opacity-100 transition-opacity duration-500"
              aria-hidden="true"
            ></div>
            <!-- Diagonal Gloss Sweep -->
            <div
              class="pointer-events-none absolute -inset-full bg-gradient-to-r from-transparent via-white/[0.06] to-transparent -rotate-45 -translate-x-full group-hover:translate-x-full transition-transform duration-1000 ease-out"
              aria-hidden="true"
            ></div>
            <!-- Feature Icon -->
            <div class="relative flex items-center justify-center size-10 sm:size-12 rounded-xl bg-[var(--color-accent)]/10 border border-[var(--color-accent)]/20 text-[var(--color-accent)] transition-all duration-300 group-hover:scale-110 group-hover:bg-[var(--color-accent)]/20 group-hover:shadow-[0_0_20px_rgba(201,168,76,0.3)]">
              <component :is="resolveIcon(feature.icon)" class="size-5 sm:size-6 transition-transform group-hover:rotate-6" />
            </div>

            <!-- Title -->
            <h3 class="font-heading mt-3 sm:mt-4 font-semibold text-xs sm:text-base text-[var(--color-text-primary)] group-hover:text-[var(--color-accent)] transition-colors">
              {{ feature.title }}
            </h3>

            <!-- Description -->
            <p class="mt-1 sm:mt-2 text-[10px] xs:text-xs text-[var(--color-text-secondary)] leading-relaxed max-w-[200px] text-center mx-auto">
              {{ feature.description }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { vSpotlight } from '@/core/motion/directives';
import {
  Zap,
  ShieldCheck,
  Activity,
  Globe,
  Scissors,
  Sparkles,
  Clock,
  Award,
  Star,
  Crown,
  Heart,
  Flame,
  Layers,
  Calendar,
  Smartphone,
  CheckCircle,
} from 'lucide-vue-next';

const iconMap = {
  zap: Zap,
  shield: ShieldCheck,
  'shield-check': ShieldCheck,
  activity: Activity,
  globe: Globe,
  scissors: Scissors,
  sparkles: Sparkles,
  clock: Clock,
  award: Award,
  star: Star,
  crown: Crown,
  heart: Heart,
  flame: Flame,
  layers: Layers,
  calendar: Calendar,
  smartphone: Smartphone,
  check: CheckCircle,
};

const defaultFeatures = [
  {
    title: 'Precision Craft',
    icon: 'scissors',
    description: 'Master barbers dedicated to flawless fades, lines, and custom contours.',
  },
  {
    title: 'Luxury Lounge',
    icon: 'crown',
    description: 'Exclusive ambiance with bespoke amenities and complimentary refreshments.',
  },
  {
    title: 'Instant Booking',
    icon: 'zap',
    description: 'Real-time schedule availability and effortless queue coordination.',
  },
  {
    title: 'Sanitized & Safe',
    icon: 'shield-check',
    description: 'Hospital-grade tool sterilization and highest hygienic standards.',
  },
];

const props = defineProps({
  badge: {
    type: String,
    default: '',
  },
  title: {
    type: String,
    default: '',
  },
  subtitle: {
    type: String,
    default: '',
  },
  features: {
    type: [Array, String],
    default: () => [],
  },
});

const displayTitle = computed(() => props.title || 'Engineered for Perfection');
const displaySubtitle = computed(
  () => props.subtitle || 'Every detail of the CandyCutz experience is calibrated to deliver the pinnacle of men’s grooming.'
);

const featureList = computed(() => {
  let list = props.features;
  if (typeof list === 'string') {
    try {
      list = JSON.parse(list);
    } catch {
      list = [];
    }
  }
  if (!Array.isArray(list) || list.length === 0) {
    return defaultFeatures;
  }
  return list;
});

const resolveIcon = (iconName) => {
  if (!iconName) return Sparkles;
  const key = String(iconName).toLowerCase().trim();
  return iconMap[key] || Sparkles;
};
</script>

