const AUTH_TOKEN_KEY = 'candycutz_auth_token';
const CACHED_USER_KEY = 'candycutz_cached_user';
const TAB_LOGGED_OUT_KEY = 'candycutz_tab_logged_out';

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
    return session.getItem(AUTH_TOKEN_KEY) || null;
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
      session.setItem(AUTH_TOKEN_KEY, token);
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
    return raw ? JSON.parse(raw) : null;
  } catch {
    return null;
  }
}

export function setTabCachedUser(user) {
  const session = getStorage('sessionStorage');
  if (!session) return;
  try {
    if (user) {
      session.setItem(CACHED_USER_KEY, JSON.stringify(user));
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
