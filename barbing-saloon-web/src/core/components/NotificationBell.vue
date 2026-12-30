<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { BellIcon, CheckIcon } from '@heroicons/vue/24/outline'
import { useNotifications } from '@/core/composables/useNotifications'

const router = useRouter()
const route = useRoute()

const {
  notifications,
  unreadCount,
  fetchNotifications,
  markAsRead,
  markAllRead,
  startPolling,
  stopPolling,
} = useNotifications()

const isOpen = ref(false)
const triggerRef = ref(null)
const panelRef = ref(null)
const dropdownStyle = ref({})

const updateDropdownPosition = () => {
  if (typeof window === 'undefined') return
  const rect = triggerRef.value?.getBoundingClientRect()
  const vw = window.innerWidth
  const top = rect ? Math.max(Math.round(rect.bottom + 8), 56) : 64

  if (vw < 640) {
    dropdownStyle.value = {
      position: 'fixed',
      top: `${top}px`,
      left: '50%',
      right: 'auto',
      transform: 'translateX(-50%)',
      width: 'min(calc(100vw - 1.5rem), 22rem)',
    }
    return
  }

  const panelWidth = Math.min(352, vw - 24)
  const idealRight = rect ? Math.round(vw - rect.right) : 16
  const clampedRight = Math.min(Math.max(12, idealRight), Math.max(12, vw - panelWidth - 12))
  dropdownStyle.value = {
    position: 'fixed',
    top: `${top}px`,
    left: 'auto',
    right: `${clampedRight}px`,
    transform: 'none',
    width: `${panelWidth}px`,
  }
}

// Close when clicking outside or pressing Escape
const closeOnClickOutside = (e) => {
  if (!isOpen.value) return
  const target = e.target
  if (
    triggerRef.value?.contains(target) ||
    panelRef.value?.contains(target) ||
    target?.closest?.('.notification-bell, .notification-bell-panel')
  ) {
    return
  }
  isOpen.value = false
}

const closeOnEscape = (e) => {
  if (e.key === 'Escape' && isOpen.value) {
    isOpen.value = false
  }
}

let rafId = null

const handleViewportChange = () => {
  if (!isOpen.value || typeof window === 'undefined') return
  if (typeof window.requestAnimationFrame === 'function') {
    if (rafId !== null) window.cancelAnimationFrame(rafId)
    rafId = window.requestAnimationFrame(() => {
      rafId = null
      if (isOpen.value) updateDropdownPosition()
    })
  } else {
    updateDropdownPosition()
  }
}

const attachViewportListeners = () => {
  if (typeof window === 'undefined') return
  window.addEventListener('resize', handleViewportChange, { passive: true })
  window.addEventListener('scroll', handleViewportChange, { passive: true, capture: true })
}

const detachViewportListeners = () => {
  if (typeof window === 'undefined') return
  if (rafId !== null && typeof window.cancelAnimationFrame === 'function') {
    window.cancelAnimationFrame(rafId)
    rafId = null
  }
  window.removeEventListener('resize', handleViewportChange)
  window.removeEventListener('scroll', handleViewportChange, true)
}

watch(isOpen, (open) => {
  if (open) {
    updateDropdownPosition()
    attachViewportListeners()
  } else {
    detachViewportListeners()
  }
})

onMounted(() => {
  fetchNotifications()
  startPolling(30000)
  document.addEventListener('click', closeOnClickOutside)
  document.addEventListener('keydown', closeOnEscape)
})

onUnmounted(() => {
  stopPolling()
  document.removeEventListener('click', closeOnClickOutside)
  document.removeEventListener('keydown', closeOnEscape)
  detachViewportListeners()
})

const toggleOpen = () => {
  isOpen.value = !isOpen.value
}

const resolveNotificationTarget = (notif) => {
  const raw = notif?.action_url
  if (typeof raw === 'string' && raw.startsWith('/')) {
    if (raw.startsWith('/customer/bookings')) return '/customer/dashboard/bookings'
    if (raw.startsWith('/customer/reviews')) return raw.replace('/customer/reviews', '/customer/dashboard/reviews')
    if (raw.startsWith('/admin/appointments/')) return '/admin/appointments'
    if (raw.startsWith('/admin/payments/')) return '/admin/appointments'
    return raw
  }

  const path = route.path
  if (path.startsWith('/admin')) return '/admin/appointments'
  if (path.startsWith('/barber')) return '/barber/appointments'
  return '/customer/dashboard/bookings'
}

const openNotification = async (notif) => {
  await markAsRead(notif.id)
  isOpen.value = false
  const target = resolveNotificationTarget(notif)
  if (target) {
    router.push(target)
  }
}

const viewAll = () => {
  isOpen.value = false
  const path = route.path
  if (path.startsWith('/admin')) {
    router.push('/admin/notifications')
  } else if (path.startsWith('/barber')) {
    router.push('/barber/notifications')
  } else {
    router.push('/customer/dashboard/notifications')
  }
}
</script>

<template>
  <div class="relative notification-bell">
    <button
      ref="triggerRef"
      type="button"
      @click="toggleOpen"
      class="relative min-w-[44px] min-h-[44px] flex items-center justify-center p-2 text-[var(--color-text-secondary)] hover:text-[var(--color-accent)] transition-colors focus:outline-none"
      aria-label="View notifications"
      :aria-expanded="isOpen ? 'true' : 'false'"
    >
      <BellIcon class="h-6 w-6" />
      <span v-if="unreadCount > 0" class="absolute top-1.5 right-1.5 h-4 w-4 bg-[var(--color-danger)] rounded-full flex items-center justify-center text-[10px] font-bold text-white border border-[var(--color-bg-secondary)]">
        {{ unreadCount > 9 ? '9+' : unreadCount }}
      </span>
    </button>

    <Teleport to="body">
      <div
        v-if="isOpen"
        ref="panelRef"
        data-test="notification-dropdown"
        :style="dropdownStyle"
        class="notification-bell-panel bg-[var(--color-bg-secondary)] border border-[var(--color-border)] rounded-2xl shadow-[0_10px_40px_var(--color-shadow)] z-[60] overflow-hidden"
      >
        <div class="p-4 border-b border-[var(--color-border-subtle)] flex justify-between items-center bg-[var(--color-bg-tertiary)]">
          <h3 class="font-bold text-[var(--color-text-primary)]">Notifications</h3>
          <button v-if="unreadCount > 0" @click.stop="markAllRead" class="text-xs text-[var(--color-accent)] hover:text-[var(--color-accent-hover)] transition-colors">Mark all read</button>
        </div>

        <div class="max-h-[min(24rem,calc(100dvh-11rem))] overflow-y-auto">
          <div v-if="notifications.length === 0" class="p-8 text-center text-[var(--color-text-muted)] text-sm">
            No notifications yet.
          </div>
          <div v-else>
            <div v-for="notif in notifications" :key="notif.id"
                 class="p-4 border-b border-[var(--color-border-subtle)] hover:bg-[var(--color-bg-tertiary)] transition-colors cursor-pointer group flex items-start gap-3"
                 :class="{ 'bg-[var(--color-bg-tertiary)]/50': !notif.is_read }"
                 @click="openNotification(notif)">

              <div class="mt-1 flex-shrink-0">
                <div class="h-2 w-2 rounded-full" :class="notif.is_read ? 'bg-transparent' : 'bg-[var(--color-accent)]'"></div>
              </div>

              <div class="flex-1 min-w-0">
                <h4 class="text-sm font-semibold" :class="notif.is_read ? 'text-[var(--color-text-secondary)]' : 'text-[var(--color-text-primary)]'">{{ notif.title }}</h4>
                <p class="text-xs text-[var(--color-text-secondary)] mt-1 line-clamp-2">{{ notif.message }}</p>
                <span
                  v-if="notif.data?.verification_code || notif.data?.booking_reference"
                  class="inline-block mt-1.5 rounded bg-amber-500/10 border border-amber-500/25 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-500"
                >
                  {{ notif.data.verification_code || notif.data.booking_reference }}
                </span>
                <span class="text-[10px] text-[var(--color-text-muted)] mt-1.5 block">{{ new Date(notif.created_at).toLocaleString() }}</span>
              </div>

              <button
                v-if="!notif.is_read"
                type="button"
                @click.stop="markAsRead(notif.id)"
                class="opacity-70 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity text-[var(--color-accent)] hover:text-[var(--color-accent-hover)] p-1 rounded"
                title="Mark as read"
              >
                <CheckIcon class="h-4 w-4" />
              </button>
            </div>
          </div>
        </div>

        <div class="p-3 border-t border-[var(--color-border-subtle)] bg-[var(--color-bg-tertiary)]">
          <button @click="viewAll" class="w-full text-center text-sm font-semibold text-[var(--color-accent)] hover:text-[var(--color-accent-hover)] transition-colors py-2">
            View all notifications
          </button>
        </div>
      </div>
    </Teleport>
  </div>
</template>
