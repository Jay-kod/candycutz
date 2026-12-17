const AUTH_TOKEN_KEY = 'candycutz_auth_token';
const CACHED_USER_KEY = 'candycutz_cached_user';
const TAB_LOGGED_OUT_KEY = 'candycutz_tab_logged_out';
const SESSION_SEAL_PREFIX = 'ccz.v1.';

// Ephemeral per-tab seal key kept out of Web Storage (survives F5 in-tab via window.name; wiped when tab closes)
const memorySeal = resolveTabSealKey();

function resolveTabSealKey() {
  try {
    if (typeof window !== 'undefined' && typeof window.name === 'string') {
      const marker = 'ccz_seal=';
      const existing = window.name
        .split(';')
        .find((part) => part.startsWith(marker));
      if (existing) {
        return existing.slice(marker.length);
      }
      const fresh = cryptoRandomKey();
      window.name = window.name ? `${window.name};${marker}${fresh}` : `${marker}${fresh}`;
      return fresh;
    }
  } catch {
    // Ignore cross-window restrictions
  }
  return 'candycutz-tab-seal-fallback';
}

function cryptoRandomKey() {
  try {
    if (typeof crypto !== 'undefined' && typeof crypto.getRandomValues === 'function') {
      const bytes = new Uint8Array(24);
      crypto.getRandomValues(bytes);
      return Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
    }
  } catch {
    // Ignore RNG fallback
  }
  return String(Date.now()) + Math.random().toString(36).slice(2);
}

function sealPayload(plainText) {
  try {
    const bytes = new TextEncoder().encode(plainText);
    const keyBytes = new TextEncoder().encode(memorySeal);
    const xored = new Uint8Array(bytes.length);
    for (let i = 0; i < bytes.length; i += 1) {
      xored[i] = bytes[i] ^ keyBytes[i % keyBytes.length];
    }
    let binary = '';
    for (let i = 0; i < xored.length; i += 1) {
      binary += String.fromCharCode(xored[i]);
    }
    return SESSION_SEAL_PREFIX + btoa(binary);
  } catch {
    return plainText;
  }
}

function unsealPayload(stored) {
  if (typeof stored !== 'string' || !stored) return null;
  if (!stored.startsWith(SESSION_SEAL_PREFIX)) {
    return stored;
  }
  try {
    const binary = atob(stored.slice(SESSION_SEAL_PREFIX.length));
    const keyBytes = new TextEncoder().encode(memorySeal);
    const out = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i += 1) {
      out[i] = binary.charCodeAt(i) ^ keyBytes[i % keyBytes.length];
    }
    return new TextDecoder().decode(out);
  } catch {
    return null;
  }
}

function getStorage(kind) {
  try {
    if (typeof window !== 'undefined' && window[kind]) {
      return window[kind];
    }
    if (kind === 'sessionStorage' && typeof sessionStorage !== 'undefined') {
      return sessionStorage;
    }
    if (kind === 'localStorage' && typeof localStorage !== 'undefined') {
      return localStorage;
    }
  } catch {
    // Ignore storage access errors in restricted modes
  }
  return null;
}

function purgeLegacyLocalAuth() {
  const local = getStorage('localStorage');
  if (!local) return;
  try {
    local.removeItem(AUTH_TOKEN_KEY);
    local.removeItem(CACHED_USER_KEY);
    local.removeItem('token');
  } catch {
    // Ignore cleanup errors
  }
}

export function getTabToken() {
  const session = getStorage('sessionStorage');
  if (!session) return null;
  try {
    const raw = session.getItem(AUTH_TOKEN_KEY);
    if (!raw) return null;
    if (raw.startsWith(SESSION_SEAL_PREFIX)) {
      const unsealed = unsealPayload(raw);
      return unsealed || null;
    }
    return raw;
  } catch {
    return null;
  }
}

export function setTabToken(token) {
  purgeLegacyLocalAuth();
  const session = getStorage('sessionStorage');
  if (!session) return;
  try {
    if (token) {
      session.setItem(AUTH_TOKEN_KEY, sealPayload(String(token)));
      session.removeItem(TAB_LOGGED_OUT_KEY);
    } else {
      session.removeItem(AUTH_TOKEN_KEY);
    }
  } catch {
    // Ignore quota or restricted storage errors
  }
}

export function getTabCachedUser() {
  const session = getStorage('sessionStorage');
  if (!session) return null;
  try {
    const raw = session.getItem(CACHED_USER_KEY);
    if (!raw) return null;
    const unsealed = unsealPayload(raw);
    if (!unsealed) return null;
    return JSON.parse(unsealed);
  } catch {
    return null;
  }
}

export function setTabCachedUser(user) {
  const session = getStorage('sessionStorage');
  if (!session) return;
  try {
    if (user) {
      // Minimize PII cached in browser sessionStorage while preserving UI identity fields
      const minimized = { ...user };
      delete minimized.phone;
      session.setItem(CACHED_USER_KEY, sealPayload(JSON.stringify(minimized)));
    } else {
      session.removeItem(CACHED_USER_KEY);
    }
  } catch {
    // Ignore quota or restricted storage errors
  }
}

export function clearTabSession({ markLoggedOut = false } = {}) {
  purgeLegacyLocalAuth();
  const session = getStorage('sessionStorage');
  if (!session) return;
  try {
    session.removeItem(AUTH_TOKEN_KEY);
    session.removeItem(CACHED_USER_KEY);
    if (markLoggedOut) {
      session.setItem(TAB_LOGGED_OUT_KEY, '1');
    } else {
      session.removeItem(TAB_LOGGED_OUT_KEY);
    }
  } catch {
    // Ignore cleanup errors
  }
}

export function isTabLoggedOut() {
  const session = getStorage('sessionStorage');
  if (!session) return false;
  try {
    return session.getItem(TAB_LOGGED_OUT_KEY) === '1';
  } catch {
    return false;
  }
}
