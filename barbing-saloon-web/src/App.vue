<template>
  <div class="min-h-[100dvh] w-full bg-[var(--color-bg-primary)] text-[var(--color-text-primary)] font-sans">
    <NavigationProgressBar />
    <SystemConnectionBanner />
    <router-view v-slot="{ Component, route: currentRoute }">
      <Transition v-if="currentRoute.meta?.public" name="public-page" mode="out-in">
        <KeepAlive :include="['HomePage', 'ServicesPage', 'GalleryPage', 'AboutPage', 'ContactPage']">
          <component :is="Component" :key="currentRoute.path" />
        </KeepAlive>
      </Transition>
      <component v-else :is="Component" :key="currentRoute.path" />
    </router-view>
    <ConfirmModal />
    <ToastNotification />
    <StepUpAuthModal />
    <BackToTop />
    <CookieConsentBanner />
    <CookiePreferencesModal />
  </div>
</template>

<script setup>
import { defineAsyncComponent, onMounted, onUnmounted, watch } from 'vue';
import { getActivePinia } from 'pinia';
import NavigationProgressBar from './core/components/NavigationProgressBar.vue';
const ConfirmModal = defineAsyncComponent(() => import('./core/components/ConfirmModal.vue'));
const SystemConnectionBanner = defineAsyncComponent(() => import('./core/components/SystemConnectionBanner.vue'));
const ToastNotification = defineAsyncComponent(() => import('./core/components/ToastNotification.vue'));
const StepUpAuthModal = defineAsyncComponent(() => import('./core/components/security/StepUpAuthModal.vue'));
const BackToTop = defineAsyncComponent(() => import('./core/components/BackToTop.vue'));
const CookieConsentBanner = defineAsyncComponent(() => import('@/shared/components/CookieConsentBanner.vue'));
const CookiePreferencesModal = defineAsyncComponent(() => import('@/shared/components/CookiePreferencesModal.vue'));
import { useBrandIdentity } from '@/shared/composables/useBrandIdentity';
import { useCookieConsent } from '@/shared/composables/useCookieConsent';
import { useConnectionStatus } from '@/core/composables/useConnectionStatus';
import { usePublicContentStore } from '@/core/stores/publicContent.store';
import { useAuthStore } from '@/modules/auth/store/auth.store';

let revealObserver = null;
let revealRafId = null;
const pendingRevealNodes = new Set();
const { loadBrandIdentity } = useBrandIdentity();
const { checkHealth } = useConnectionStatus();
const { syncCookieConsentUser } = useCookieConsent();

if (getActivePinia()) {
  const authStore = useAuthStore();
  watch(
    () => authStore.user?.id ?? null,
    (userId) => {
      syncCookieConsentUser(userId);
    },
    { immediate: true }
  );
}

function applyRevealDelays(root) {
  if (!root || root.nodeType !== 1) return;
  if (root.hasAttribute?.('data-reveal')) {
    const delay = root.dataset.revealDelay;
    if (delay && !root.style.getPropertyValue('--reveal-delay')) {
      root.style.setProperty('--reveal-delay', `${delay}ms`);
    }
  }
  root.querySelectorAll?.('[data-reveal]').forEach((el) => {
    const delay = el.dataset.revealDelay;
    if (delay && !el.style.getPropertyValue('--reveal-delay')) {
      el.style.setProperty('--reveal-delay', `${delay}ms`);
    }
  });
}

function flushRevealNodes() {
  revealRafId = null;
  pendingRevealNodes.forEach((node) => applyRevealDelays(node));
  pendingRevealNodes.clear();
}

function shouldBackgroundPrefetch() {
  if (typeof navigator === 'undefined') return false;
  const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
  if (conn?.saveData) return false;
  if (conn?.effectiveType && ['slow-2g', '2g'].includes(conn.effectiveType)) return false;
  return true;
}

onMounted(() => {
  const scheduleIdle = (callback, timeout) => {
    if ('requestIdleCallback' in window) {
      window.requestIdleCallback(callback, { timeout });
      return;
    }
    window.setTimeout(callback, timeout);
  };

  scheduleIdle(loadBrandIdentity, 1200);
  scheduleIdle(checkHealth, 3000);

  // Smart background warming: once initial paint finishes and main thread is idle,
  // prefetch core public catalogue data & common route bundles without blocking FCP/LCP.
  if (!import.meta.env.VITEST && shouldBackgroundPrefetch()) {
    scheduleIdle(() => {
      const publicStore = usePublicContentStore();
      if (!publicStore.services.length) {
        publicStore.getServices(false).catch(() => {});
      }
      if (!publicStore.categories.length) {
        publicStore.getCategories(false).catch(() => {});
      }
      // Warm high-traffic route chunks in the background
      Promise.allSettled([
        import('./modules/public/pages/ServicesPage.vue'),
        import('./modules/public/pages/GalleryPage.vue'),
        import('./modules/public/pages/AboutPage.vue'),
        import('./modules/auth/pages/LoginPage.vue'),
      ]).catch(() => {});
    }, 2400);
  }

  applyRevealDelays(document.body);
  revealObserver = new MutationObserver((mutations) => {
    for (const mutation of mutations) {
      for (const node of mutation.addedNodes) {
        if (node.nodeType === 1) {
          pendingRevealNodes.add(node);
        }
      }
    }
    if (pendingRevealNodes.size > 0 && revealRafId === null) {
      revealRafId = window.requestAnimationFrame(flushRevealNodes);
    }
  });
  revealObserver.observe(document.body, { childList: true, subtree: true });
});

onUnmounted(() => {
  revealObserver?.disconnect();
  if (revealRafId !== null) {
    window.cancelAnimationFrame(revealRafId);
    revealRafId = null;
  }
  pendingRevealNodes.clear();
});
</script>