import { computed, onMounted, onUnmounted, ref, unref, watch } from 'vue';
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

export function useDemoLoginVisibility(role = 'admin') {
  const demoLoginEnabled = ref(true);
  const rawSettings = ref(null);
  const settingKey = computed(() => `demo_login_${unref(role)}_enabled`);

  const applySettings = (settings) => {
    const legacyDefault = parseDemoLoginSetting(settings.demo_login_enabled);
    demoLoginEnabled.value = parseDemoLoginSetting(settings[settingKey.value], legacyDefault);
  };

  const refreshVisibility = async () => {
    try {
      const res = await client.get('/settings');
      const settings = res?.data?.data || res?.data || {};
      rawSettings.value = settings;
      applySettings(settings);
    } catch {
      // Keep default visibility if public settings cannot be loaded
    }
  };

  watch(settingKey, () => {
    if (rawSettings.value) {
      applySettings(rawSettings.value);
    }
  });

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
