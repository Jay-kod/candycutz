import { defineStore } from 'pinia';
import { authApi } from '@/shared/api/old_authApi';
import { resetNotifications } from '@/core/composables/useNotifications';
import { normalizeUserRole, createPortalForbiddenError } from '../utils/portalAccess';
import {
  getTabToken,
  setTabToken,
  getTabCachedUser,
  setTabCachedUser,
  clearTabSession,
} from '@/core/auth/tabSession';

function getStoredToken() {
  return getTabToken();
}

function getStoredCachedUser() {
  return getTabCachedUser();
}

const INTENDED_ROUTE_KEY = 'candycutz_intended_route';

export function sanitizeInternalRedirect(path) {
  if (typeof path !== 'string') return null;
  const trimmed = path.trim();
  if (!trimmed.startsWith('/') || trimmed.startsWith('//')) {
    return null;
  }
  return trimmed;
}

function getStoredIntendedRoute() {
  try {
    if (typeof sessionStorage === 'undefined') return null;
    return sanitizeInternalRedirect(sessionStorage.getItem(INTENDED_ROUTE_KEY));
  } catch {
    return null;
  }
}

function persistIntendedRoute(path) {
  try {
    if (typeof sessionStorage === 'undefined') return;
    const safe = sanitizeInternalRedirect(path);
    if (safe) {
      sessionStorage.setItem(INTENDED_ROUTE_KEY, safe);
    } else {
      sessionStorage.removeItem(INTENDED_ROUTE_KEY);
    }
  } catch {
    // Ignore sessionStorage errors
  }
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: getStoredCachedUser(),
    token: getStoredToken(),
    status: 'booting', // 'booting' | 'guest' | 'authenticated' | 'degraded' | 'expired'
    intendedRoute: getStoredIntendedRoute(),
    _readyPromise: null,
    _readyResolve: null,
    _logoutPromise: null,
  }),

  actions: {
    setUser(user) {
      this.user = user;
      if (user) {
        const minimal = {
          id: user.id,
          name: user.name,
          username: user.username || null,
          has_username: Boolean(user.has_username),
          role: user.role,
          email: user.email,
          email_verified_at: user.email_verified_at || null,
          is_email_verified: !!user.is_email_verified || !!user.email_verified_at,
          avatar: user.avatar_url || user.avatar || null,
          avatar_url: user.avatar_url || user.avatar || null,
          phone: user.phone || null,
          gender: user.gender || null,
          created_at: user.created_at || null,
          no_show_count: Number(user.no_show_count || 0),
          requires_deposit: Boolean(user.requires_deposit),
          consent_required: Boolean(user.consent_required),
          consent: user.consent || null,
        };
        setTabCachedUser(minimal);
      }
    },

    setToken(token) {
      this.token = token;
      this._readyPromise = null;
      this._readyResolve = null;
      try {
        resetNotifications();
      } catch (e) {
        // Safe fallback in SSR or unmounted environments
      }
      setTabToken(token);
    },

    async bootstrap() {
      if (this._readyPromise) {
        return this._readyPromise;
      }

      this._readyPromise = new Promise((resolve) => {
        this._readyResolve = resolve;
      });

      const activeToken = this.token || getTabToken();
      if (!activeToken) {
        this.status = 'guest';
        this.user = null;
        this.token = null;
        if (this._readyResolve) this._readyResolve();
        return this._readyPromise;
      }
      this.token = activeToken;

      try {
        const response = await authApi.me();
        // Drop stale bootstrap responses if the user logged in again or logged out mid-flight
        if ((this.token || getTabToken()) !== activeToken) {
          return this._readyPromise;
        }
        const userData = response.data?.data?.data ?? response.data?.data ?? response.data;
        this.setUser(userData);
        this.status = 'authenticated';
      } catch (err) {
        if ((this.token || getTabToken()) !== activeToken) {
          return this._readyPromise;
        }
        // If server explicitly commanded a logout (e.g. token expired, revoked, or account suspended)
        if (
          err?.action === 'logout' ||
          err?.code?.startsWith('AUTH_TOKEN_') ||
          err?.code === 'AUTH_ACCOUNT_SUSPENDED'
        ) {
          this.clearAuth('expired', { markLoggedOut: true });
        } else {
          // Network, timeout, or 5xx: preserve session in degraded mode!
          this.status = 'degraded';
        }
      } finally {
        if (this._readyResolve) this._readyResolve();
      }

      return this._readyPromise;
    },

    assertPortalMatches(payloadUser, expectedPortal, token) {
      const targetPortal = String(expectedPortal || '').trim().toLowerCase();
      if (!targetPortal || !payloadUser) {
        return;
      }

      if (normalizeUserRole(payloadUser) !== targetPortal) {
        this.clearAuth('guest', { markLoggedOut: false });
        if (token) {
          authApi.logout(token).catch(() => {});
        }
        throw createPortalForbiddenError();
      }
    },

    async login(credentials) {
      const response = await authApi.login(credentials);
      const payload = response.data?.data ?? response.data;
      if (payload?.requires_2fa) {
        return payload;
      }
      if (!payload?.token) {
        throw new Error('Authentication response did not include a session token.');
      }

      const resolvedUser = payload.user?.data ?? payload.user;
      this.assertPortalMatches(resolvedUser, credentials?.portal, payload.token);

      this.setToken(payload.token);
      this.setUser(resolvedUser);
      this.status = 'authenticated';

      return payload;
    },

    async demoLogin(role, portal = null) {
      const response = await authApi.demoLogin(role, portal);
      const payload = response.data?.data ?? response.data;
      if (!payload?.token) {
        throw new Error('Demo authentication response did not include a session token.');
      }

      const resolvedUser = payload.user?.data ?? payload.user;
      this.assertPortalMatches(resolvedUser, portal, payload.token);

      this.setToken(payload.token);
      this.setUser(resolvedUser);
      this.status = 'authenticated';

      return payload;
    },

    async verifyLogin2fa(data) {
      const response = await authApi.verifyLogin2fa(data);
      const payload = response.data?.data ?? response.data;
      if (!payload?.token) {
        throw new Error('Two-factor verification response did not include a session token.');
      }

      const resolvedUser = payload.user?.data ?? payload.user;
      this.assertPortalMatches(resolvedUser, data?.portal, payload.token);

      this.setToken(payload.token);
      this.setUser(resolvedUser);
      this.status = 'authenticated';

      return payload;
    },

    async socialLogin(credentials) {
      const response = await authApi.socialLogin(credentials);
      const payload = response.data?.data ?? response.data;
      if (!payload?.token) {
        throw new Error('Authentication response did not include a session token.');
      }

      const resolvedUser = payload.user?.data ?? payload.user;
      this.assertPortalMatches(resolvedUser, credentials?.portal, payload.token);

      this.setToken(payload.token);
      this.setUser(resolvedUser);
      this.status = 'authenticated';

      return payload;
    },

    async register(data) {
      const response = await authApi.register(data);
      const payload = response.data?.data ?? response.data;

      if (payload?.token && payload?.user) {
        this.setToken(payload.token);
        this.setUser(payload.user?.data ?? payload.user);
        this.status = 'authenticated';
        return payload;
      }

      return this.login({
        email: data.email,
        password: data.password,
      });
    },

    async logout() {
      if (this._logoutPromise) {
        return this._logoutPromise;
      }

      const currentToken = this.token || getTabToken();
      // Terminate local tab state immediately so concurrent requests or quick Back clicks
      // cannot use the old session while the revoke API call is still in-flight.
      this.clearAuth('guest', { markLoggedOut: true });

      this._logoutPromise = (async () => {
        try {
          if (currentToken) {
            await authApi.logout(currentToken);
          }
        } catch {
          // Local tab session is already terminated even if revoke fails
        } finally {
          this._logoutPromise = null;
        }
      })();

      return this._logoutPromise;
    },

    async fetchUser() {
      const activeToken = this.token || getTabToken();
      if (!activeToken) {
        this.clearAuth('guest');
        return null;
      }
      this.token = activeToken;

      try {
        const response = await authApi.me();
        if ((this.token || getTabToken()) !== activeToken) {
          return this.user;
        }
        const userData = response.data?.data?.data ?? response.data?.data ?? response.data;
        this.setUser(userData);
        this.status = 'authenticated';
        return this.user;
      } catch (err) {
        if ((this.token || getTabToken()) !== activeToken) {
          return this.user;
        }
        // Only clear authentication if explicitly commanded to logout
        if (
          err?.action === 'logout' ||
          err?.code?.startsWith('AUTH_TOKEN_') ||
          err?.code === 'AUTH_ACCOUNT_SUSPENDED'
        ) {
          this.clearAuth('expired', { markLoggedOut: true });
          return null;
        }

        // On network/5xx/timeout keep token and cached user in degraded mode
        this.status = 'degraded';
        return this.user;
      }
    },

    clearAuth(newStatus = 'guest', { markLoggedOut = false } = {}) {
      this.user = null;
      this.token = null;
      this.status = newStatus;
      this.intendedRoute = null;
      this._readyPromise = null;
      this._readyResolve = null;
      persistIntendedRoute(null);
      clearTabSession({
        markLoggedOut: markLoggedOut || newStatus === 'guest' || newStatus === 'expired',
      });
      try {
        resetNotifications();
      } catch (e) {
        // Safe fallback in SSR or unmounted environments
      }
    },

    setIntendedRoute(route) {
      const safe = sanitizeInternalRedirect(route);
      this.intendedRoute = safe;
      persistIntendedRoute(safe);
    },

    redirectAfterLogin(preferredRoute = null, explicitRedirect = null) {
      const role = this.user?.role?.value ?? this.user?.role;
      const targetIntended = sanitizeInternalRedirect(explicitRedirect) || this.intendedRoute || getStoredIntendedRoute();

      if (targetIntended) {
        this.intendedRoute = null;
        persistIntendedRoute(null);

        const isSuperAdminRoute = targetIntended.startsWith('/superadmin');
        const isAdminRoute = targetIntended.startsWith('/admin');
        const isBarberRoute = targetIntended.startsWith('/barber');

        if (role === 'super_admin' && (isSuperAdminRoute || isAdminRoute)) {
          return targetIntended;
        }
        if (role === 'admin' && isAdminRoute) {
          return targetIntended;
        }
        if (role === 'barber' && isBarberRoute) {
          return targetIntended;
        }
        if (role === 'customer' && !isAdminRoute && !isBarberRoute && !isSuperAdminRoute) {
          return targetIntended;
        }
      }

      if (preferredRoute) {
        const isSuperAdminRoute = preferredRoute.startsWith('/superadmin');
        const isAdminRoute = preferredRoute.startsWith('/admin');
        const isBarberRoute = preferredRoute.startsWith('/barber');
        const isCustomerRoute = !isAdminRoute && !isBarberRoute && !isSuperAdminRoute;

        if (role === 'super_admin' && (isSuperAdminRoute || isAdminRoute)) {
          return preferredRoute;
        }
        if (role === 'admin' && isAdminRoute) {
          return preferredRoute;
        }
        if (role === 'barber' && isBarberRoute) {
          return preferredRoute;
        }
        if (role === 'customer' && isCustomerRoute) {
          return preferredRoute;
        }
      }

      if (role === 'super_admin') {
        return '/superadmin/dashboard';
      }
      if (role === 'admin') {
        return '/admin/dashboard';
      }
      if (role === 'barber') {
        return '/barber/dashboard';
      }

      return '/customer/dashboard';
    },
  },

  getters: {
    isAuthenticated: (state) =>
      state.status === 'authenticated' ||
      (state.status === 'degraded' && Boolean(state.user && state.token)),
    isBooting: (state) => state.status === 'booting',
    isDegraded: (state) => state.status === 'degraded',
    isGuest: (state) => state.status === 'guest',
    isCustomer: (state) => (state.user?.role?.value ?? state.user?.role) === 'customer',
    isBarber: (state) => (state.user?.role?.value ?? state.user?.role) === 'barber',
    isAdmin: (state) => (state.user?.role?.value ?? state.user?.role) === 'admin',
    isSuperAdmin: (state) => (state.user?.role?.value ?? state.user?.role) === 'super_admin',
    isEmailVerified: (state) => Boolean(state.user?.is_email_verified || state.user?.email_verified_at),
  },
});