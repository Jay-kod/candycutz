import { ref, reactive, computed } from 'vue';
import client from '@/shared/api/client';

export const STORAGE_KEY = 'candycutz_cookie_preferences';
export const USER_STORAGE_PREFIX = 'candycutz_cookie_preferences_user_';
export const CONSENT_COOKIE_NAME = 'candycutz_cookie_consent';
export const GUEST_CONSENT_ID_KEY = 'candycutz_consent_id';
export const CONSENT_EVENT = 'candycutz:consent-updated';
export const OPEN_MODAL_EVENT = 'candycutz:open-cookie-preferences';

const canUseBrowserCookies = () =>
  typeof document !== 'undefined' && typeof document.cookie === 'string';

const readConsentCookie = () => {
  if (!canUseBrowserCookies()) return null;
  const target = `${CONSENT_COOKIE_NAME}=`;
  const parts = document.cookie.split(';');
  for (const part of parts) {
    const trimmed = part.trim();
    if (trimmed.startsWith(target)) {
      return decodeURIComponent(trimmed.slice(target.length));
    }
  }
  return null;
};

const writeConsentCookie = (value = '1') => {
  if (!canUseBrowserCookies()) return;
  try {
    const secure =
      typeof window !== 'undefined' && window.location?.protocol === 'https:'
        ? '; Secure'
        : '';
    document.cookie = `${CONSENT_COOKIE_NAME}=${encodeURIComponent(value)}; Path=/; Max-Age=31536000; SameSite=Lax${secure}`;
  } catch {
    // Ignore cookie write failures in restricted contexts
  }
};

const clearConsentCookie = () => {
  if (!canUseBrowserCookies()) return;
  try {
    document.cookie = `${CONSENT_COOKIE_NAME}=; Path=/; Max-Age=0; SameSite=Lax`;
  } catch {
    // Ignore cookie clear failures
  }
};

const getUserStorageKey = (userId) => `${USER_STORAGE_PREFIX}${userId}`;

const normalizeUserId = (userId) => {
  if (userId === undefined || userId === null) return null;
  const str = String(userId).trim();
  return str === '' ? null : str;
};

const safeReadJson = (key) => {
  try {
    if (typeof window === 'undefined' || !window.localStorage) return null;
    const raw = window.localStorage.getItem(key);
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
};

const safeWriteJson = (key, payload) => {
  try {
    if (typeof window !== 'undefined' && window.localStorage) {
      window.localStorage.setItem(key, JSON.stringify(payload));
    }
  } catch (err) {
    console.error('Failed to save cookie consent to localStorage:', err);
  }
};

const clearAllStoredUserConsents = () => {
  try {
    if (typeof window === 'undefined' || !window.localStorage) return;
    window.localStorage.removeItem(STORAGE_KEY);
    const keysToRemove = [];
    for (let i = 0; i < window.localStorage.length; i++) {
      const k = window.localStorage.key(i);
      if (k && k.startsWith(USER_STORAGE_PREFIX)) {
        keysToRemove.push(k);
      }
    }
    keysToRemove.forEach((k) => window.localStorage.removeItem(k));
  } catch {
    // Ignore storage removal errors
  }
};

const detectBrowserCookieReset = (parsed) => {
  if (!parsed || typeof parsed !== 'object') return false;
  return canUseBrowserCookies() && parsed.cookieSynced === true && readConsentCookie() === null;
};

/**
 * Stable anonymous identifier so guest cookie decisions can be audited
 * server-side and later linked to an account.
 */
const getGuestConsentId = () => {
  if (typeof window === 'undefined' || !window.localStorage) return null;

  try {
    const existing = window.localStorage.getItem(GUEST_CONSENT_ID_KEY);
    if (existing) return existing;

    const generated =
      typeof window.crypto?.randomUUID === 'function'
        ? window.crypto.randomUUID()
        : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
            const random = (Math.random() * 16) | 0;
            const value = char === 'x' ? random : (random & 0x3) | 0x8;
            return value.toString(16);
          });

    window.localStorage.setItem(GUEST_CONSENT_ID_KEY, generated);
    return generated;
  } catch {
    return null;
  }
};

const syncConsentToServer = (payload) => {
  const consentId = getGuestConsentId();

  client
    .post('/consents/cookies', {
      consent_id: consentId,
      necessary: true,
      preferences: payload.preferences,
      analytics: payload.analytics,
      marketing: payload.marketing,
    })
    .catch(() => {
      // The local decision still stands; the server copy is retried on the next save.
    });
};

export const COOKIE_CATEGORIES = [
  {
    key: 'necessary',
    label: 'Strictly Necessary',
    titleKey: 'cookie_necessary_title',
    descriptionKey: 'cookie_necessary_description',
    required: true,
    badgeText: 'Always Active • Core Security & Booking',
  },
  {
    key: 'preferences',
    label: 'User Preferences',
    titleKey: 'cookie_preferences_title',
    descriptionKey: 'cookie_preferences_description',
    required: false,
    badgeText: 'Optional • Remembers Choices & Theme',
  },
  {
    key: 'analytics',
    label: 'Performance & Analytics',
    titleKey: 'cookie_analytics_title',
    descriptionKey: 'cookie_analytics_description',
    required: false,
    badgeText: 'Optional • Anonymous Speed & Telemetry',
  },
  {
    key: 'marketing',
    label: 'Marketing & Outreach',
    titleKey: 'cookie_marketing_title',
    descriptionKey: 'cookie_marketing_description',
    required: false,
    badgeText: 'Optional • Campaign & Loyalty Promotions',
  },
];

export const DEFAULT_COOKIE_CONTENT = {
  banner_text: 'We use cookies.',
  cookie_title: 'Cookie & Privacy Preferences',
  cookie_intro:
    'Choose which optional cookie categories you want to allow. Necessary storage is always active so the site can provide secure bookings and core features.',
  cookie_necessary_title: 'Strictly Necessary',
  cookie_necessary_description:
    'Required for core platform operations such as CSRF verification, authentication sessions, and appointment scheduling. These cannot be switched off.',
  cookie_preferences_title: 'User Preferences',
  cookie_preferences_description:
    'Remembers customized settings such as your favorite barbers, theme mode, and localized calendar formats for convenience.',
  cookie_analytics_title: 'Performance & Analytics',
  cookie_analytics_description:
    'Helps us understand visitor traffic, booking flow latency, and navigation patterns so we can continuously optimize platform speed.',
  cookie_marketing_title: 'Marketing & Promotions',
  cookie_marketing_description:
    'Enables attribution for exclusive grooming discounts, VIP promotions, and seasonal events if enabled.',
};

// Module-level reactive singleton state shared across the application
const hasConsented = ref(false);
const isBannerVisible = ref(false);
const isModalOpen = ref(false);
const consentedAt = ref(null);
const activeUserId = ref(null);
const content = reactive({ ...DEFAULT_COOKIE_CONTENT });

const preferences = reactive({
  necessary: true,
  preferences: false,
  analytics: false,
  marketing: false,
});

let isInitialized = false;
let bannerTimer = null;

const emitConsentChange = (data) => {
  if (typeof window !== 'undefined') {
    try {
      window.dispatchEvent(
        new CustomEvent(CONSENT_EVENT, {
          detail: { ...data },
        })
      );
    } catch (e) {
      console.warn('Failed to dispatch consent event:', e);
    }
  }
};

const applyUnconsentedState = ({ showBannerNow = false, delayMs = 350 } = {}) => {
  preferences.necessary = true;
  preferences.preferences = false;
  preferences.analytics = false;
  preferences.marketing = false;
  consentedAt.value = null;
  hasConsented.value = false;
  if (bannerTimer) {
    clearTimeout(bannerTimer);
    bannerTimer = null;
  }
  if (showBannerNow) {
    isBannerVisible.value = true;
  } else {
    bannerTimer = setTimeout(() => {
      if (!hasConsented.value) {
        isBannerVisible.value = true;
      }
    }, delayMs);
  }
};

const applyConsentedState = (parsed) => {
  preferences.necessary = true;
  preferences.preferences = parsed.preferences === true;
  preferences.analytics = parsed.analytics === true;
  preferences.marketing = parsed.marketing === true;
  consentedAt.value = parsed.updatedAt || parsed.consentedAt || null;
  hasConsented.value = true;
  isBannerVisible.value = false;
  if (bannerTimer) {
    clearTimeout(bannerTimer);
    bannerTimer = null;
  }
};

const persistConsent = (prefs) => {
  if (bannerTimer) {
    clearTimeout(bannerTimer);
    bannerTimer = null;
  }

  const timestamp = new Date().toISOString();
  const payload = {
    necessary: true,
    preferences: Boolean(prefs.preferences),
    analytics: Boolean(prefs.analytics),
    marketing: Boolean(prefs.marketing),
    updatedAt: timestamp,
    version: 2,
    cookieSynced: true,
    userId: activeUserId.value,
  };

  safeWriteJson(STORAGE_KEY, payload);
  if (activeUserId.value !== null) {
    safeWriteJson(getUserStorageKey(activeUserId.value), payload);
  }
  writeConsentCookie('1');

  preferences.necessary = true;
  preferences.preferences = payload.preferences;
  preferences.analytics = payload.analytics;
  preferences.marketing = payload.marketing;
  consentedAt.value = timestamp;
  hasConsented.value = true;
  isBannerVisible.value = false;
  isModalOpen.value = false;

  syncConsentToServer(payload);
  emitConsentChange(payload);
  return payload;
};

export const syncCookieConsentUser = (userId) => {
  if (typeof window === 'undefined') return;

  const normalizedId = normalizeUserId(userId);
  activeUserId.value = normalizedId;

  const stored = safeReadJson(STORAGE_KEY);
  if (stored && detectBrowserCookieReset(stored)) {
    clearAllStoredUserConsents();
    applyUnconsentedState({ showBannerNow: true });
    return;
  }

  if (normalizedId === null) {
    return;
  }

  const userStored = safeReadJson(getUserStorageKey(normalizedId));
  if (userStored) {
    if (detectBrowserCookieReset(userStored)) {
      clearAllStoredUserConsents();
      applyUnconsentedState({ showBannerNow: true });
      return;
    }
    if (!userStored.cookieSynced) {
      userStored.cookieSynced = true;
      userStored.userId = normalizedId;
      safeWriteJson(getUserStorageKey(normalizedId), userStored);
    }
    writeConsentCookie('1');
    safeWriteJson(STORAGE_KEY, userStored);
    applyConsentedState(userStored);
    return;
  }

  // If the visitor just consented as a guest immediately before signing up / logging in
  // on this browser, bind that decision to their new account seamlessly.
  if (stored && (stored.userId === undefined || stored.userId === null)) {
    const bound = {
      ...stored,
      userId: normalizedId,
      cookieSynced: true,
      version: 2,
    };
    safeWriteJson(STORAGE_KEY, bound);
    safeWriteJson(getUserStorageKey(normalizedId), bound);
    writeConsentCookie('1');
    applyConsentedState(bound);
    return;
  }

  // New or different user with no stored consent choice on this browser
  applyUnconsentedState({ showBannerNow: true });
};

export const initCookieConsent = () => {
  if (typeof window === 'undefined') return;

  try {
    const raw = window.localStorage ? window.localStorage.getItem(STORAGE_KEY) : null;
    if (raw) {
      const parsed = JSON.parse(raw);
      if (detectBrowserCookieReset(parsed)) {
        clearAllStoredUserConsents();
        applyUnconsentedState({ showBannerNow: false });
      } else if (activeUserId.value !== null) {
        syncCookieConsentUser(activeUserId.value);
      } else {
        if (!parsed.cookieSynced) {
          const upgraded = {
            ...parsed,
            cookieSynced: true,
            version: 2,
            userId: parsed.userId ?? null,
          };
          safeWriteJson(STORAGE_KEY, upgraded);
          writeConsentCookie('1');
        }
        applyConsentedState(parsed);
      }
    } else if (activeUserId.value !== null) {
      syncCookieConsentUser(activeUserId.value);
    } else {
      applyUnconsentedState({ showBannerNow: false });
    }
  } catch (err) {
    console.warn('Failed to parse stored cookie consent:', err);
    applyUnconsentedState({ showBannerNow: true });
  }

  if (!isInitialized) {
    isInitialized = true;
    window.addEventListener('storage', (event) => {
      if (event.key === STORAGE_KEY) {
        if (event.newValue) {
          try {
            const parsed = JSON.parse(event.newValue);
            applyConsentedState(parsed);
          } catch {
            // ignore malformed external storage
          }
        } else {
          applyUnconsentedState({ showBannerNow: true });
        }
      }
    });

    window.addEventListener(OPEN_MODAL_EVENT, () => {
      isModalOpen.value = true;
    });
  }
};

export const useCookieConsent = () => {
  const consentStatus = computed(() => {
    if (!hasConsented.value) return 'unspecified';
    if (preferences.preferences && preferences.analytics && preferences.marketing) {
      return 'all';
    }
    if (!preferences.preferences && !preferences.analytics && !preferences.marketing) {
      return 'necessary_only';
    }
    return 'custom';
  });

  const acceptAll = () => {
    return persistConsent({
      necessary: true,
      preferences: true,
      analytics: true,
      marketing: true,
    });
  };

  const rejectNonEssential = () => {
    return persistConsent({
      necessary: true,
      preferences: false,
      analytics: false,
      marketing: false,
    });
  };

  const savePreferences = (customPrefs = {}) => {
    return persistConsent({
      necessary: true,
      preferences: customPrefs.preferences ?? preferences.preferences,
      analytics: customPrefs.analytics ?? preferences.analytics,
      marketing: customPrefs.marketing ?? preferences.marketing,
    });
  };

  const openModal = () => {
    isModalOpen.value = true;
  };

  const closeModal = () => {
    isModalOpen.value = false;
  };

  const openBanner = () => {
    if (bannerTimer) clearTimeout(bannerTimer);
    isBannerVisible.value = true;
  };

  const hideBanner = () => {
    if (bannerTimer) clearTimeout(bannerTimer);
    isBannerVisible.value = false;
  };

  const resetConsent = () => {
    if (bannerTimer) {
      clearTimeout(bannerTimer);
      bannerTimer = null;
    }
    clearConsentCookie();
    try {
      if (typeof window !== 'undefined' && window.localStorage) {
        window.localStorage.removeItem(STORAGE_KEY);
        if (activeUserId.value !== null) {
          window.localStorage.removeItem(getUserStorageKey(activeUserId.value));
        }
      }
    } catch (e) {
      console.warn('Failed to clear cookie consent:', e);
    }
    preferences.necessary = true;
    preferences.preferences = false;
    preferences.analytics = false;
    preferences.marketing = false;
    consentedAt.value = null;
    hasConsented.value = false;
    isBannerVisible.value = true;
    emitConsentChange({
      necessary: true,
      preferences: false,
      analytics: false,
      marketing: false,
      reset: true,
    });
  };

  const applyCmsSettings = (settings = {}) => {
    if (!settings || typeof settings !== 'object') return;
    for (const key of Object.keys(content)) {
      if (typeof settings[key] === 'string' && settings[key].trim()) {
        content[key] = settings[key].trim();
      }
    }
  };

  return {
    categories: COOKIE_CATEGORIES,
    STORAGE_KEY,
    USER_STORAGE_PREFIX,
    CONSENT_COOKIE_NAME,
    CONSENT_EVENT,
    OPEN_MODAL_EVENT,
    hasConsented,
    isBannerVisible,
    isModalOpen,
    consentedAt,
    content,
    preferences,
    consentStatus,
    initCookieConsent,
    syncCookieConsentUser,
    acceptAll,
    rejectNonEssential,
    savePreferences,
    openModal,
    closeModal,
    openBanner,
    hideBanner,
    resetConsent,
    applyCmsSettings,
  };
};
