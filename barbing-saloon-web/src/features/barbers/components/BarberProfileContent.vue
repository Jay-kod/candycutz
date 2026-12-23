<template>
  <div class="animate-fade-in space-y-3.5 sm:space-y-5 lg:space-y-6 w-full min-w-0">
    <!-- Top Breadcrumb & Back Link -->
    <nav class="flex items-center justify-between gap-3 min-w-0">
      <RouterLink
        :to="backTo"
        class="inline-flex min-h-[36px] items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[var(--color-text-secondary)] hover:text-[var(--color-accent)] transition-colors"
        data-test="barber-profile-back"
      >
        <ChevronLeftIcon class="h-4 w-4 shrink-0" aria-hidden="true" />
        <span class="truncate">{{ backLabel }}</span>
      </RouterLink>

      <span class="text-[11px] font-mono text-[var(--color-text-muted)] shrink-0">Stylist Profile</span>
    </nav>

    <!-- Zero-CLS Two-Image Skeleton Loader -->
    <div v-if="isLoading" class="space-y-3.5 sm:space-y-5 lg:space-y-6 w-full min-w-0">
      <div class="rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] overflow-hidden p-3 sm:p-4 space-y-4 animate-pulse">
        <div class="h-40 xs:h-44 sm:h-56 lg:h-64 w-full rounded-xl bg-[var(--color-bg-tertiary)]"></div>
        <div class="flex items-end justify-between px-2 -mt-14">
          <div class="h-24 w-24 sm:h-32 sm:w-32 rounded-full border-4 border-[var(--color-bg-secondary)] bg-[var(--color-bg-tertiary)]"></div>
          <div class="flex gap-2 pb-1">
            <div class="h-9 w-24 rounded-full bg-[var(--color-bg-tertiary)]"></div>
            <div class="h-9 w-9 rounded-full bg-[var(--color-bg-tertiary)]"></div>
          </div>
        </div>
        <div class="space-y-2 px-2 pb-2">
          <div class="h-6 w-48 rounded-lg bg-[var(--color-bg-tertiary)]"></div>
          <div class="h-4 w-64 max-w-full rounded-lg bg-[var(--color-bg-tertiary)]"></div>
        </div>
      </div>
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5 sm:gap-5 lg:gap-6">
        <div class="lg:col-span-8 space-y-3.5 sm:space-y-5">
          <div class="h-36 w-full rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
          <div class="h-36 w-full rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
        </div>
        <div class="lg:col-span-4 h-64 rounded-2xl bg-[var(--color-bg-secondary)] border border-[var(--color-border)] animate-pulse"></div>
      </div>
    </div>

    <!-- Error State -->
    <div
      v-else-if="error"
      class="mx-auto max-w-xl text-center py-14 sm:py-20 rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-6 sm:p-8 space-y-4 shadow-sm"
    >
      <div class="h-14 w-14 mx-auto rounded-2xl bg-red-500/10 border border-red-500/20 flex items-center justify-center text-red-500">
        <ExclamationTriangleIcon class="w-7 h-7" aria-hidden="true" />
      </div>
      <h1 class="font-display text-xl sm:text-2xl text-[var(--color-text-primary)] font-bold">Stylist Not Found</h1>
      <p
        class="text-xs sm:text-sm text-[var(--color-text-secondary)] text-center"
        style="text-align: center; hyphens: none;"
      >
        The requested barber profile does not exist or is currently unavailable.
      </p>
      <RouterLink
        :to="backTo"
        class="inline-flex min-h-[42px] items-center gap-2 rounded-xl bg-[var(--color-accent)] px-6 py-2.5 text-xs font-bold text-[var(--color-accent-foreground)] shadow-sm hover:brightness-110 transition-all"
      >
        {{ backLabel }}
      </RouterLink>
    </div>

    <!-- Barber Profile Content -->
    <div v-else-if="barber" class="space-y-3.5 sm:space-y-5 lg:space-y-6 w-full min-w-0">
      <!-- Two-Image Facebook-Style Profile Hero -->
      <BarberProfileHero
        :barber="barber"
        :first-name="firstName"
        :is-barber-available="isBarberAvailable"
        :cover-failed="coverFailed"
        :avatar-failed="avatarFailed"
        :book-to="bookTo"
        :use-book-button="useBookButton"
        :resolved-book-label="resolvedBookLabel"
        :has-gallery="Boolean(barber.gallery && barber.gallery.length)"
        @view-avatar="openSingleImageViewer('avatar')"
        @view-cover="openSingleImageViewer('cover')"
        @cover-error="coverFailed = true"
        @avatar-error="avatarFailed = true"
        @book="$emit('book', $event)"
        @scroll-gallery="scrollToGallery"
      />

      <!-- Detailed Content Grid -->
      <section class="grid gap-3.5 sm:gap-5 lg:gap-6 lg:grid-cols-12 lg:items-start">
        <BarberProfileDetails :barber="barber" />

        <BarberProfileReservationCard
          :barber="barber"
          :first-name="firstName"
          :book-to="bookTo"
          :use-book-button="useBookButton"
          :resolved-book-label="resolvedBookLabel"
          :reservation-hint="reservationHint"
          :verification-notice="verificationNotice"
          @book="$emit('book', $event)"
        />
      </section>

      <!-- Barber Gallery Masonry -->
      <section v-if="barber.gallery && barber.gallery.length" ref="gallerySectionRef" class="space-y-4 sm:space-y-5">
        <div class="flex items-center justify-between pb-2.5 border-b border-[var(--color-border)]">
          <div>
            <p class="text-[10px] sm:text-xs uppercase tracking-[0.2em] text-[var(--color-accent)] font-bold">
              Lookbook Portfolio
            </p>
            <h2 class="font-display text-lg sm:text-2xl text-[var(--color-text-primary)] font-bold">
              Recent Cuts &amp; Grooming by {{ barber.name }}
            </h2>
          </div>
        </div>

        <div class="columns-1 sm:columns-2 lg:columns-3 gap-4 sm:gap-5 space-y-4 sm:space-y-5">
          <article
            v-for="(item, index) in barber.gallery"
            :key="item.id"
            @click="openLightbox(index)"
            class="group overflow-hidden rounded-2xl border border-[var(--color-border)] bg-[var(--color-bg-secondary)] relative block mb-4 sm:mb-5 break-inside-avoid cursor-pointer shadow-sm hover:border-[var(--color-accent)]/40 transition-all duration-300"
          >
            <div class="relative w-full overflow-hidden bg-[var(--color-bg-tertiary)]" :style="{ aspectRatio: index % 2 === 0 ? '4/5' : '1/1' }">
              <img
                v-if="item.image_path || item.image_url"
                :src="getFullImageUrl(item.image_path || item.image_url)"
                :alt="item.title"
                class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-black via-black/20 to-transparent opacity-80 group-hover:opacity-95 transition-opacity"></div>
            </div>
            <div class="absolute inset-0 z-10 flex flex-col justify-end p-4 sm:p-5 text-white">
              <p class="text-[10px] uppercase tracking-wider text-[var(--color-accent)] font-bold">{{ item.category || 'Cut' }}</p>
              <h3 class="mt-1 font-display text-base sm:text-lg font-bold">{{ item.title }}</h3>
            </div>
          </article>
        </div>
      </section>
    </div>

    <!-- Lightbox Modal -->
    <BarberProfileLightbox
      :open="isLightboxOpen"
      :mode="lightboxMode"
      :single-image="singleImage"
      :gallery="barber?.gallery || []"
      :current-idx="currentIdx"
      @close="closeLightbox"
      @prev="prevImage"
      @next="nextImage"
    />
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import { client } from '@/shared/api/client';
import { getStorageUrl } from '@/core/utils/url';
import BarberProfileHero from './BarberProfileHero.vue';
import BarberProfileDetails from './BarberProfileDetails.vue';
import BarberProfileReservationCard from './BarberProfileReservationCard.vue';
import BarberProfileLightbox from './BarberProfileLightbox.vue';
import { ChevronLeftIcon, ExclamationTriangleIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
  barberId: { type: [String, Number], required: true },
  backTo: { type: [String, Object], default: '/about' },
  backLabel: { type: String, default: 'Back to Barbers' },
  bookTo: { type: [String, Object], default: null },
  useBookButton: { type: Boolean, default: false },
  bookLabel: { type: String, default: '' },
  reservationHint: {
    type: String,
    default: 'Select your service and reserve an appointment directly with this master stylist.',
  },
  verificationNotice: { type: String, default: '' },
});

defineEmits(['book']);

const barber = ref(null);
const isLoading = ref(true);
const error = ref(false);
const coverFailed = ref(false);
const avatarFailed = ref(false);
const gallerySectionRef = ref(null);

const isLightboxOpen = ref(false);
const lightboxMode = ref('gallery');
const singleImage = ref({ url: '', title: '', subtitle: '' });
const currentIdx = ref(0);

const firstName = computed(() => (barber.value?.name || 'Barber').split(' ')[0]);
const isBarberAvailable = computed(() => Boolean(barber.value?.is_available ?? barber.value?.status === 'active'));
const resolvedBookLabel = computed(() => props.bookLabel || 'Select Services & Book');

function getFullImageUrl(path) {
  return getStorageUrl(path);
}

async function fetchBarber() {
  isLoading.value = true;
  error.value = false;
  coverFailed.value = false;
  avatarFailed.value = false;
  barber.value = null;

  try {
    const id = props.barberId;
    if (!/^\d+$/.test(String(id))) {
      error.value = true;
      return;
    }
    const response = await client.get(`/barbers/${id}`);
    barber.value = response.data?.data || response.data;
  } catch (err) {
    console.error('Failed to load barber profile:', err);
    error.value = true;
  } finally {
    isLoading.value = false;
  }
}

onMounted(fetchBarber);
watch(() => props.barberId, fetchBarber);
onUnmounted(() => {
  document.body.style.overflow = '';
});

function scrollToGallery() {
  gallerySectionRef.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function openSingleImageViewer(type) {
  if (type === 'avatar') {
    const avatarPath = barber.value?.avatar || barber.value?.avatar_url;
    if (!avatarPath) return;
    singleImage.value = {
      url: getFullImageUrl(avatarPath),
      title: `${barber.value?.name || 'Barber'} — Profile Picture`,
      subtitle: 'Official Barber Headshot',
    };
  } else if (type === 'cover') {
    const coverPath = barber.value?.cover_image || barber.value?.cover_image_url;
    if (!coverPath) return;
    singleImage.value = {
      url: getFullImageUrl(coverPath),
      title: `${barber.value?.name || 'Barber'} — Cover Picture`,
      subtitle: 'Barber Suite & Showcase Cover Banner',
    };
  }
  lightboxMode.value = 'single';
  isLightboxOpen.value = true;
  document.body.style.overflow = 'hidden';
}

function openLightbox(index) {
  lightboxMode.value = 'gallery';
  currentIdx.value = index;
  isLightboxOpen.value = true;
  document.body.style.overflow = 'hidden';
}

function closeLightbox() {
  isLightboxOpen.value = false;
  document.body.style.overflow = '';
}

function nextImage() {
  if (barber.value?.gallery && currentIdx.value < barber.value.gallery.length - 1) {
    currentIdx.value++;
  }
}

function prevImage() {
  if (currentIdx.value > 0) {
    currentIdx.value--;
  }
}
</script>
