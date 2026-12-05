import { onMounted, onUnmounted, onActivated, onDeactivated, nextTick } from 'vue';

/**
 * Deterministic scroll-reveal & scroll-parallax composable for public pages.
 * - Uses a per-instance WeakSet (never shared DOM attributes) so nested
 *   composables (e.g. PublicLayout + KeepAlive pages) never interfere.
 * - Uses a JS-added pending attribute so content remains visible if JS fails.
 * - Reveals each element once, with a viewport fallback when observers are unavailable.
 * - Updates `--p` (-1..1) on `[data-scroll-parallax]` nodes in a passive rAF loop.
 */
export function useScrollReveal(rootRef = null) {
  let intersectionObserver = null;
  let mutationObserver = null;
  let parallaxRaf = null;
  let parallaxListenersBound = false;
  let observedNodes = new WeakSet();
  let destroyed = false;

  const prefersReducedMotion = () => (
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches
  );

  const getRootElement = () => {
    if (rootRef && 'value' in rootRef && rootRef.value) {
      return rootRef.value;
    }
    return typeof document !== 'undefined' ? document : null;
  };

  const revealElement = (el, staggerMs = 0) => {
    if (!el || el.classList.contains('revealed')) return;

    const explicitDelay = el.dataset.revealDelay;
    const delay = explicitDelay !== undefined && explicitDelay !== ''
      ? Number(explicitDelay) || 0
      : staggerMs;

    if (delay > 0 && !prefersReducedMotion()) {
      el.style.setProperty('--reveal-delay', `${delay}ms`);
    } else {
      el.style.removeProperty('--reveal-delay');
    }

    el.removeAttribute('data-motion-pending');
    el.classList.add('revealed');
  };

  const revealVisibleElements = () => {
    if (destroyed || typeof window === 'undefined') return;
    const root = getRootElement();
    if (!root || typeof root.querySelectorAll !== 'function') return;

    const vh = window.innerHeight || 800;
    const unrevealed = Array.from(root.querySelectorAll('[data-reveal]:not(.revealed)'));
    let inViewIdx = 0;

    unrevealed.forEach((el) => {
      const rect = el.getBoundingClientRect();
      if (rect.height > 0 && rect.top < vh * 0.96 && rect.bottom > 0) {
        revealElement(el, Math.min(inViewIdx * 90, 450));
        inViewIdx += 1;
      }
    });
  };

  const updateScrollEffects = () => {
    parallaxRaf = null;
    if (destroyed || typeof window === 'undefined') return;

    revealVisibleElements();

    if (prefersReducedMotion()) return;

    const root = getRootElement();
    if (!root || typeof root.querySelectorAll !== 'function') return;

    const items = root.querySelectorAll('[data-scroll-parallax]');
    if (!items.length) return;

    const vh = window.innerHeight || 800;
    const halfVh = vh / 2;

    items.forEach((el) => {
      const rect = el.getBoundingClientRect();
      if (rect.bottom < -120 || rect.top > vh + 120) return;
      const center = rect.top + rect.height / 2;
      const normalized = Math.max(-1, Math.min(1, (halfVh - center) / (halfVh + rect.height / 2)));
      el.style.setProperty('--p', normalized.toFixed(4));
    });
  };

  const scheduleScrollEffects = () => {
    if (destroyed || parallaxRaf !== null) return;
    if (typeof requestAnimationFrame !== 'function') {
      revealVisibleElements();
      return;
    }
    parallaxRaf = requestAnimationFrame(updateScrollEffects);
  };

  const bindScrollListeners = () => {
    if (parallaxListenersBound || typeof window === 'undefined') return;
    window.addEventListener('scroll', scheduleScrollEffects, { passive: true });
    window.addEventListener('resize', scheduleScrollEffects, { passive: true });
    parallaxListenersBound = true;
    scheduleScrollEffects();
  };

  const unbindScrollListeners = () => {
    if (parallaxRaf !== null && typeof cancelAnimationFrame === 'function') {
      cancelAnimationFrame(parallaxRaf);
      parallaxRaf = null;
    }
    if (parallaxListenersBound && typeof window !== 'undefined') {
      window.removeEventListener('scroll', scheduleScrollEffects);
      window.removeEventListener('resize', scheduleScrollEffects);
      parallaxListenersBound = false;
    }
  };

  const scanAndObserve = () => {
    if (destroyed || typeof window === 'undefined') return;
    const root = getRootElement();
    if (!root || typeof root.querySelectorAll !== 'function') return;

    const targets = Array.from(root.querySelectorAll('[data-reveal]'));
    if (targets.length === 0) {
      scheduleScrollEffects();
      return;
    }

    if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
      targets.forEach((el) => revealElement(el, 0));
      return;
    }

    if (!intersectionObserver) {
      intersectionObserver = new IntersectionObserver(
        (entries) => {
          const intersecting = entries
            .filter((entry) => entry.isIntersecting)
            .sort((a, b) => {
              const rectA = a.boundingClientRect;
              const rectB = b.boundingClientRect;
              if (Math.abs(rectA.top - rectB.top) > 12) {
                return rectA.top - rectB.top;
              }
              return rectA.left - rectB.left;
            });

          intersecting.forEach((entry, index) => {
            const batchStagger = Math.min(index * 90, 450);
            revealElement(entry.target, batchStagger);
            intersectionObserver?.unobserve(entry.target);
          });
        },
        { threshold: 0.02, rootMargin: '0px 0px -16px 0px' }
      );
    }

    targets.forEach((el) => {
      if (!el.classList.contains('revealed')) {
        el.setAttribute('data-motion-pending', '');
      }
    });

    revealVisibleElements();

    targets.forEach((el) => {
      if (!observedNodes.has(el)) {
        observedNodes.add(el);
        intersectionObserver.observe(el);
      }
    });

    bindScrollListeners();
    scheduleScrollEffects();
  };

  const setupMutationObserver = () => {
    if (destroyed || mutationObserver || typeof MutationObserver === 'undefined' || typeof document === 'undefined') {
      return;
    }

    const rootNode = rootRef?.value || document.body;
    if (!rootNode) return;

    mutationObserver = new MutationObserver((mutations) => {
      const hasNewNodes = mutations.some((m) => m.addedNodes && m.addedNodes.length > 0);
      if (hasNewNodes) {
        scanAndObserve();
      }
    });

    mutationObserver.observe(rootNode, { childList: true, subtree: true });
  };

  const disconnect = () => {
    observedNodes = new WeakSet();
    intersectionObserver?.disconnect();
    intersectionObserver = null;
    mutationObserver?.disconnect();
    mutationObserver = null;
    unbindScrollListeners();
  };

  const init = () => {
    destroyed = false;
    nextTick(() => {
      scanAndObserve();
      setupMutationObserver();
    });
  };

  onMounted(() => {
    init();
  });

  onActivated(() => {
    init();
  });

  onDeactivated(() => {
    disconnect();
  });

  onUnmounted(() => {
    destroyed = true;
    disconnect();
  });

  return { init, scan: scanAndObserve, disconnect };
}
