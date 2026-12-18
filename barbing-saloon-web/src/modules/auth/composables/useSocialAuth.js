import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { publicApi } from '@/shared/api/old_publicApi';
import { useToast } from '@/core/composables/useToast';
import { useAuth } from './useAuth';
import { isPortalForbiddenError, handlePortalForbiddenRedirect } from '../utils/portalAccess';

const GOOGLE_SCRIPT = 'https://accounts.google.com/gsi/client';
const APPLE_SCRIPT = 'https://appleid.cdn-apple.com/appleauth/static/jsapi/appleid/1/en_US/appleid.auth.js';
const GOOGLE_BASE_SCOPES = 'openid email profile';
const GOOGLE_EXTENDED_SCOPES = 'openid email profile https://www.googleapis.com/auth/user.phonenumbers.read https://www.googleapis.com/auth/user.addresses.read';

/** @type {any} */
const win = typeof window !== 'undefined' ? window : {};

export function useSocialAuth(options = {}) {
  const router = useRouter();
  const toast = useToast();
  const { socialLogin, redirectAfterLogin } = useAuth();
  const portal = computed(() => {
    const raw = typeof options?.portal === 'string'
      ? options.portal
      : typeof options?.portal?.value === 'string'
        ? options.portal.value
        : '';
    return raw.trim();
  });

  const googleClientId = ref('');
  const googleEnabled = ref(true);
  const googleExtendedProfile = ref(true);
  const appleClientId = ref('');
  const googleScriptLoaded = ref(false);
  const appleScriptLoaded = ref(false);
  const socialBusy = ref(false);
  const socialError = ref('');

  const googleConfigured = computed(() => googleEnabled.value && googleClientId.value !== '');
  const appleConfigured = computed(() => appleClientId.value !== '');

  function extractErrorMessage(error, fallback) {
    const data = error?.response?.data;
    if (typeof data?.message === 'string' && data.message.trim()) return data.message;
    if (typeof data?.error === 'string' && data.error.trim()) return data.error;
    if (typeof data?.error?.message === 'string' && data.error.message.trim()) return data.error.message;
    return fallback;
  }

  function hasGoogleSdk() {
    return Boolean(win.google?.accounts?.oauth2?.initTokenClient || win.google?.accounts?.id);
  }

  function loadScript(src, onLoad) {
    const existing = document.querySelector(`script[data-candycutz-src="${src}"]`);
    if (existing) {
      if (existing.dataset.candycutzLoaded !== 'true' && existing.dataset.candycutzFailed === 'true') {
        existing.remove();
      } else {
        existing.addEventListener('load', onLoad, { once: true });
        existing.addEventListener('error', () => {
          existing.dataset.candycutzFailed = 'true';
        }, { once: true });
        if (hasGoogleSdk() && src === GOOGLE_SCRIPT) {
          existing.dataset.candycutzLoaded = 'true';
          onLoad();
        }
        return;
      }
    }
    const script = document.createElement('script');
    script.src = src;
    script.async = true;
    script.dataset.candycutzSrc = src;
    script.onload = () => {
      script.dataset.candycutzLoaded = 'true';
      onLoad();
    };
    script.onerror = () => {
      script.dataset.candycutzFailed = 'true';
    };
    document.head.appendChild(script);
  }

  function loadConfig() {
    const loadOnce = () => publicApi.settings().then((res) => {
      const s = res.data?.data || res.data || {};
      const rawEnabled = s.google_auth_enabled ?? s.social?.google_auth_enabled;
      googleEnabled.value = rawEnabled === undefined || rawEnabled === null
        ? true
        : String(rawEnabled).toLowerCase() !== 'false' && rawEnabled !== false && rawEnabled !== '0';
      const rawExtended = s.google_request_extended_profile ?? s.social?.google_request_extended_profile;
      googleExtendedProfile.value = rawExtended === undefined || rawExtended === null
        ? true
        : String(rawExtended).toLowerCase() !== 'false' && rawExtended !== false && rawExtended !== '0';
      googleClientId.value = googleEnabled.value
        ? String(s.google_client_id || s.social?.google_client_id || '').trim()
        : '';
      appleClientId.value = String(s.apple_client_id || s.social?.apple_client_id || '').trim();
      if (googleClientId.value) {
        loadScript(GOOGLE_SCRIPT, () => {
          googleScriptLoaded.value = true;
        });
      }
      if (appleClientId.value) {
        loadScript(APPLE_SCRIPT, () => {
          appleScriptLoaded.value = true;
        });
      }
    });

    return loadOnce().catch(async () => {
      await new Promise((resolve) => setTimeout(resolve, 500));
      try {
        await loadOnce();
      } catch {
        // Settings remain unconfigured until the next page load or retry.
      }
    });
  }

  function ensureGoogleReady() {
    return new Promise((resolve) => {
      if (hasGoogleSdk()) {
        resolve(true);
        return;
      }
      if (!googleClientId.value) {
        resolve(false);
        return;
      }
      let settled = false;
      const finish = (ready) => {
        if (settled) return;
        settled = true;
        resolve(ready);
      };
      loadScript(GOOGLE_SCRIPT, () => finish(hasGoogleSdk()));
      const deadline = setInterval(() => {
        if (hasGoogleSdk()) {
          clearInterval(deadline);
          finish(true);
        }
      }, 100);
      setTimeout(() => {
        clearInterval(deadline);
        finish(hasGoogleSdk());
      }, 10000);
    });
  }

  function sanitizeUserData(raw) {
    if (!raw || typeof raw !== 'object') return {};
    const clean = {};
    if (typeof raw.name === 'string' && raw.name.trim()) clean.name = raw.name.trim();
    if (typeof raw.phone === 'string' && raw.phone.trim()) clean.phone = raw.phone.trim();
    if (typeof raw.bio === 'string' && raw.bio.trim()) clean.bio = raw.bio.trim();
    return clean;
  }

  async function googleSignIn(extraUserData = {}) {
    const userData = sanitizeUserData(extraUserData);
    socialError.value = '';
    if (!googleClientId.value) {
      await loadConfig();
    }
    if (!googleEnabled.value) {
      socialError.value = 'Google sign-in is currently disabled. Please sign in with your email and password.';
      return;
    }
    if (!googleClientId.value) {
      handleUnconfigured('Google');
      return;
    }
    socialBusy.value = true;
    const ready = await ensureGoogleReady();
    if (!ready) {
      socialError.value = 'Could not load Google Sign-In. Please check your internet connection or disable ad-blockers and try again.';
      socialBusy.value = false;
      return;
    }
    try {
      // Primary flow: OAuth 2.0 Account Chooser popup (reliable across desktop, mobile, Safari, Firefox, and Incognito)
      if (win.google?.accounts?.oauth2?.initTokenClient) {
        const requestedScope = googleExtendedProfile.value ? GOOGLE_EXTENDED_SCOPES : GOOGLE_BASE_SCOPES;
        const tokenClient = win.google.accounts.oauth2.initTokenClient({
          client_id: googleClientId.value,
          scope: requestedScope,
          include_granted_scopes: true,
          callback: (response) => {
            if (response?.error) {
              if (response.error !== 'access_denied') {
                socialError.value = 'Google sign-in could not be completed. Please try again.';
              }
              socialBusy.value = false;
              return;
            }
            if (!response?.access_token) {
              socialError.value = 'Google did not return an access token. Please try again.';
              socialBusy.value = false;
              return;
            }
            handleCredential({ access_token: response.access_token }, 'google', userData);
          },
          error_callback: (err) => {
            if (err?.type === 'popup_failed_to_open') {
              socialError.value = 'Your browser blocked the Google sign-in popup. Please allow popups for this site and try again.';
            } else if (err?.type && err.type !== 'popup_closed') {
              socialError.value = 'Could not complete Google sign-in. Please try again.';
            }
            socialBusy.value = false;
          },
        });
        tokenClient.requestAccessToken({ prompt: 'select_account' });
        return;
      }

      // Fallback flow: Google Identity Services ID token prompt
      win.google.accounts.id.initialize({
        client_id: googleClientId.value,
        callback: (response) => handleCredential({ id_token: response.credential }, 'google', userData),
        ux_mode: 'popup',
        auto_select: false,
      });
      win.google.accounts.id.prompt((notification) => {
        if (notification?.getNotDisplayedReason?.()) {
          socialError.value = 'Google sign-in was blocked by this browser. Please allow popups or sign in with email.';
        }
        socialBusy.value = false;
      });
    } catch {
      socialError.value = 'Could not start Google sign-in. Please try again.';
      socialBusy.value = false;
    }
  }

  async function renderGoogleButton(container, options = {}) {
    if (!container) return false;
    if (!googleClientId.value) {
      await loadConfig();
    }
    if (!googleEnabled.value || !googleClientId.value) {
      return false;
    }
    const ready = await ensureGoogleReady();
    if (!ready || !win.google?.accounts?.id) {
      return false;
    }

    try {
      container.replaceChildren();
      win.google.accounts.id.initialize({
        client_id: googleClientId.value,
        callback: (response) => handleCredential({ id_token: response.credential }, 'google'),
        ux_mode: 'popup',
        auto_select: false,
      });
      const measuredWidth = container.offsetWidth || container.parentElement?.clientWidth || 320;
      win.google.accounts.id.renderButton(container, {
        type: 'standard',
        theme: 'outline',
        size: 'large',
        shape: 'pill',
        text: options.text || 'continue_with',
        width: Math.min(Math.max(measuredWidth, 220), 400),
      });
      return true;
    } catch {
      return false;
    }
  }

  function handleUnconfigured(provider) {
    socialError.value = `${provider} sign-in isn't configured yet. Add your ${provider} Web Client ID in Admin → Google Authentication.`;
  }

  async function handleCredential(tokenPayload, provider, userData = {}) {
    socialBusy.value = true;
    socialError.value = '';
    try {
      const payload = typeof tokenPayload === 'string'
        ? { provider, id_token: tokenPayload, user_data: userData, ...(portal.value ? { portal: portal.value } : {}) }
        : { provider, ...tokenPayload, user_data: userData, ...(portal.value ? { portal: portal.value } : {}) };
      const authResult = await socialLogin(payload);
      const fallbackDashboard = portal.value === 'barber' ? '/barber/dashboard' : '/customer/dashboard';
      const destination = redirectAfterLogin(fallbackDashboard);
      if (authResult?.is_new_user && authResult?.needs_phone && destination === '/customer/dashboard') {
        await router.push({ path: '/customer/dashboard/profile', query: { complete: 'phone' } });
      } else {
        await router.push(destination);
      }
    } catch (error) {
      if (isPortalForbiddenError(error)) {
        socialError.value = await handlePortalForbiddenRedirect(router, toast, error);
        return;
      }
      socialError.value = extractErrorMessage(
        error,
        'Could not sign you in with this provider. Please try again.'
      );
    } finally {
      socialBusy.value = false;
    }
  }

  function ensureAppleReady() {
    return new Promise((resolve) => {
      if (appleScriptLoaded.value && win.AppleID) {
        initApple();
        resolve(true);
        return;
      }
      if (!appleClientId.value) {
        resolve(false);
        return;
      }
      loadScript(APPLE_SCRIPT, () => {
        appleScriptLoaded.value = true;
        initApple();
        resolve(Boolean(win.AppleID));
      });
    });
  }

  function initApple() {
    if (!win.AppleID?.auth || !appleClientId.value) {
      return;
    }
    win.AppleID.auth.init({
      clientId: appleClientId.value,
      scope: 'name email',
      redirectURI: window.location.origin,
      usePopup: true,
      state: `cc_${Date.now()}`,
    });
  }

  async function appleSignIn() {
    if (!appleClientId.value) {
      handleUnconfigured('Apple');
      return;
    }
    socialBusy.value = true;
    socialError.value = '';
    const ready = await ensureAppleReady();
    if (!ready) {
      handleUnconfigured('Apple');
      socialBusy.value = false;
      return;
    }
    try {
      const response = await win.AppleID.auth.signIn();
      const idToken = response?.authorization?.id_token;
      if (!idToken) {
        throw new Error('no_token');
      }
      const user = response?.user;
      const name = user?.name
        ? [user.name.firstName, user.name.lastName].filter(Boolean).join(' ')
        : '';
      await socialLogin({
        provider: 'apple',
        id_token: idToken,
        user_data: { name },
        ...(portal.value ? { portal: portal.value } : {}),
      });
      await router.push(redirectAfterLogin());
    } catch (error) {
      if (isPortalForbiddenError(error)) {
        socialError.value = await handlePortalForbiddenRedirect(router, toast, error);
        return;
      }
      if (error?.error !== 'user_cancelled') {
        socialError.value = 'Could not sign you in with Apple. Please try again.';
      }
    } finally {
      socialBusy.value = false;
    }
  }

  onMounted(loadConfig);

  return {
    googleEnabled,
    googleConfigured,
    appleConfigured,
    socialBusy,
    socialError,
    googleSignIn,
    renderGoogleButton,
    handleUnconfigured,
    appleSignIn,
    loadConfig,
  };
}