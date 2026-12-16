<template>
  <div class="lg:sticky lg:top-8 space-y-6">
    <div class="rounded-[1.5rem] sm:rounded-[2rem] border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-5 sm:p-8 shadow-xl relative overflow-hidden">
      <div class="absolute -right-20 -top-20 h-48 w-48 rounded-full bg-[var(--color-accent)]/5 blur-[60px] pointer-events-none"></div>
      
      <div class="relative z-10">
        <div class="mb-6 flex items-start justify-between">
          <span class="inline-flex max-w-full items-center gap-1.5 rounded-lg bg-[var(--color-accent)]/10 px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-[var(--color-accent)] border border-[var(--color-accent)]/20 break-words">
            {{ service.category?.name || service.category_name || 'Service' }}
          </span>
        </div>

        <h1 class="font-display text-2xl sm:text-3xl font-bold text-[var(--color-text-primary)] leading-tight mb-5 sm:mb-6">
          {{ service.name }}
        </h1>

        <div class="space-y-4 mb-8">
          <div class="flex items-center justify-between rounded-2xl bg-[var(--color-bg-tertiary)] p-4 border border-[var(--color-border)]">
            <div class="flex items-center gap-3">
              <div class="p-2 rounded-xl bg-[var(--color-accent)]/10 text-[var(--color-accent)]">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
              </div>
              <div>
                <p class="text-xs uppercase tracking-wider text-[var(--color-text-muted)] font-semibold mb-0.5">Duration</p>
                <p class="font-bold text-[var(--color-text-primary)]">{{ service.duration_minutes }} Minutes</p>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-between rounded-2xl bg-[var(--color-bg-tertiary)] p-4 border border-[var(--color-border)]">
            <div class="flex items-center gap-3">
              <div class="p-2 rounded-xl bg-[var(--color-success)]/10 text-[var(--color-success)]">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-5 h-5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
              </div>
              <div>
                <p class="text-xs uppercase tracking-wider text-[var(--color-text-muted)] font-semibold mb-0.5">Price</p>
                <p class="font-display text-2xl font-bold text-[var(--color-success)]">{{ formatNairaAmount(service.price) }}</p>
              </div>
            </div>
          </div>
        </div>

        <button
          v-if="useBookButton"
          type="button"
          data-test="service-book-btn"
          @click="$emit('book', service)"
          class="flex w-full items-center justify-center gap-2 rounded-2xl bg-[var(--color-accent)] py-4 text-sm font-bold text-[var(--color-accent-foreground)] transition-all hover:bg-[var(--color-accent-hover)] hover:scale-[1.02] shadow-md group cursor-pointer"
        >
          {{ bookLabel }}
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-4 w-4 group-hover:translate-x-1 transition-transform"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
        </button>
        <RouterLink 
          v-else
          :to="bookTo || `/customer/dashboard/book/${service.id}`"
          data-test="service-book-btn"
          class="flex w-full items-center justify-center gap-2 rounded-2xl bg-[var(--color-accent)] py-4 text-sm font-bold text-[var(--color-accent-foreground)] transition-all hover:bg-[var(--color-accent-hover)] hover:scale-[1.02] shadow-md group"
        >
          {{ bookLabel }}
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-4 w-4 group-hover:translate-x-1 transition-transform"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
        </RouterLink>
      </div>
    </div>
    
    <!-- Guarantee Badge -->
    <div class="flex items-center gap-3 px-2 justify-center text-[var(--color-text-secondary)] text-sm">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 text-[var(--color-accent)]"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" /></svg>
      Satisfaction Guaranteed
    </div>

    <!-- Barber Profile Card -->
    <div v-if="primaryBarber" class="rounded-[2rem] border border-[var(--color-border)] bg-[var(--color-bg-secondary)] p-6 shadow-sm">
      <h3 class="text-xs uppercase tracking-widest text-[var(--color-text-muted)] font-bold mb-4">Service Provider</h3>
      <div class="flex items-center gap-4">
        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-full border-2 border-[var(--color-accent)]/40">
          <img
            v-if="(primaryBarber.avatar || primaryBarber.avatar_url) && !avatarFailed"
            :src="getFullImageUrl(primaryBarber.avatar || primaryBarber.avatar_url)"
            :alt="primaryBarber.name"
            class="h-full w-full object-cover"
            @error="avatarFailed = true"
          />
          <div v-else class="h-full w-full bg-[var(--color-accent)]/10 flex items-center justify-center text-[var(--color-accent)] font-bold text-xl">
            {{ primaryBarber.name?.charAt(0) || 'B' }}
          </div>
        </div>
        <div>
          <h4 class="font-display text-lg font-bold text-[var(--color-text-primary)]">{{ primaryBarber.name }}</h4>
          <RouterLink :to="`${barberBasePath}/${primaryBarber.id}`" data-test="provider-profile-link" class="text-sm text-[var(--color-accent)] hover:underline mt-0.5 inline-block">
            View Provider
          </RouterLink>
        </div>
      </div>
      <p v-if="otherBarbers.length" class="mt-4 border-t border-[var(--color-border)] pt-3 text-xs text-[var(--color-text-muted)]">
        Also available: <span class="font-semibold text-[var(--color-accent)]/90">{{ otherBarbers.map(b => b.name).join(', ') }}</span>
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { formatNairaAmount } from '@/core/utils'

const props = defineProps({
  service: { type: Object, required: true },
  primaryBarber: { type: Object, default: null },
  otherBarbers: { type: Array, default: () => [] },
  getFullImageUrl: { type: Function, required: true },
  barberBasePath: { type: String, default: '/customer/dashboard/barber' },
  bookTo: { type: [String, Object], default: null },
  useBookButton: { type: Boolean, default: false },
  bookLabel: { type: String, default: 'Book Appointment Now' }
})

defineEmits(['book'])

const avatarFailed = ref(false)
watch(
  () => props.primaryBarber?.avatar || props.primaryBarber?.avatar_url,
  () => {
    avatarFailed.value = false
  }
)
</script>
