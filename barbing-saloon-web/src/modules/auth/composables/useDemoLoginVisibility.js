import { onMounted, onUnmounted, ref } from 'vue';
import client from '@/shared/api/client';

export function parseDemoLoginSetting(value, fallback = true) {
  if (value === undefined || value === null || value === '') {
    return fallback;
  }
  if (typeof value === 'boolean') {
    return value;
  }
  const normalized = String(value).trim().toLowerCase();
  if (['false', '0', 'no', 'off'].includes(normalized)) {
    return false;
  }
  if (['true', '1', 'yes', 'on'].includes(normalized)) {
    return true;
  }
  return fallback;
}

export function useDemoLoginVisibility(role) {
  const demoLoginEnabled = ref(true);
  const settingKey = `demo_login_${role}_enabled`;

  const refreshVisibility = async () => {
    try {
      const res = await client.get('/settings');
      const settings = res?.data?.data || res?.data || {};
      const legacyDefault = parseDemoLoginSetting(settings.demo_login_enabled);
      demoLoginEnabled.value = parseDemoLoginSetting(settings[settingKey], legacyDefault);
    } catch {
      // Keep default visibility if public settings cannot be loaded
    }
  };

  onMounted(() => {
    refreshVisibility();
    window.addEventListener('focus', refreshVisibility);
  });

  onUnmounted(() => {
    window.removeEventListener('focus', refreshVisibility);
  });

  return {
    demoLoginEnabled,
  };
}
