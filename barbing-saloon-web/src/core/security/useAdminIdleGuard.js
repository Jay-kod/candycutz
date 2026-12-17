import { onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/modules/auth/store/auth.store';
import { clearStepUpToken } from './stepUpStore';

const ADMIN_IDLE_MS = 15 * 60 * 1000;

export function useAdminIdleGuard(loginPath = '/admin/login') {
  const router = useRouter();
  const authStore = useAuthStore();
  let timer = null;

  const resetTimer = () => {
    if (typeof window === 'undefined') return;
    clearTimeout(timer);
    timer = window.setTimeout(async () => {
      clearStepUpToken();
      await authStore.logout();
      router.push(loginPath).catch(() => {});
    }, ADMIN_IDLE_MS);
  };

  onMounted(() => {
    if (typeof window === 'undefined') return;
    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((evt) => {
      window.addEventListener(evt, resetTimer, { passive: true });
    });
    resetTimer();
  });

  onUnmounted(() => {
    if (typeof window === 'undefined') return;
    clearTimeout(timer);
    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach((evt) => {
      window.removeEventListener(evt, resetTimer);
    });
  });
}
