import { onActivated, onDeactivated, onMounted, onUnmounted, ref } from 'vue';

export function useNativeScroll() {
  const progress = ref(0);
  const scrollY = ref(0);
  let active = false;
  let frameId = null;

  const update = () => {
    frameId = null;
    const root = document.documentElement;
    const currentY = Math.max(0, window.scrollY || root.scrollTop || 0);
    const maxScroll = Math.max(0, root.scrollHeight - window.innerHeight);

    scrollY.value = currentY;
    progress.value = maxScroll ? Math.min(1, currentY / maxScroll) : 0;
  };

  const scheduleUpdate = () => {
    if (frameId !== null) return;
    if (typeof window.requestAnimationFrame !== 'function') {
      update();
      return;
    }
    frameId = window.requestAnimationFrame(update);
  };

  const start = () => {
    if (active || typeof window === 'undefined') return;
    active = true;
    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', scheduleUpdate, { passive: true });
    update();
  };

  const stop = () => {
    if (!active || typeof window === 'undefined') return;
    active = false;
    window.removeEventListener('scroll', scheduleUpdate);
    window.removeEventListener('resize', scheduleUpdate);
    if (frameId !== null && typeof window.cancelAnimationFrame === 'function') {
      window.cancelAnimationFrame(frameId);
      frameId = null;
    }
  };

  const pause = () => {
    document.documentElement.classList.add('public-scroll-locked');
  };

  const resume = () => {
    document.documentElement.classList.remove('public-scroll-locked');
  };

  const scrollToTop = (immediate = true) => {
    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({
      top: 0,
      behavior: immediate || reduceMotion ? 'auto' : 'smooth',
    });
  };

  onMounted(start);
  onActivated(start);
  onDeactivated(stop);
  onUnmounted(() => {
    stop();
    resume();
  });

  return { progress, scrollY, start, stop, pause, resume, scrollToTop };
}
