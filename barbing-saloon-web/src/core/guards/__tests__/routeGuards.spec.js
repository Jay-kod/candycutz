import { beforeEach, describe, expect, it, vi } from 'vitest';
import { registerRouteGuards } from '../routeGuards';

const authMocks = vi.hoisted(() => ({
  store: null,
}));

vi.mock('@/modules/auth/store/auth.store', () => ({
  useAuthStore: () => authMocks.store,
}));

vi.mock('../../composables/useTheme', () => ({
  syncThemeForRoute: vi.fn(),
}));

describe('route authentication guard', () => {
  let guard;
  let router;

  beforeEach(() => {
    sessionStorage.clear();
    guard = null;
    router = {
      currentRoute: { value: { path: '/', meta: {} } },
      replace: vi.fn().mockResolvedValue(undefined),
      beforeEach: vi.fn((callback) => {
        guard = callback;
      }),
    };
  });

  it('waits for saved-session bootstrap before deciding whether a protected route needs login', async () => {
    let finishBootstrap;
    const bootstrap = vi.fn(
      () =>
        new Promise((resolve) => {
          finishBootstrap = () => {
            authMocks.store.status = 'authenticated';
            authMocks.store.user = { role: 'admin' };
            resolve();
          };
        })
    );
    authMocks.store = {
      status: 'booting',
      user: null,
      bootstrap,
      get isAuthenticated() {
        return this.status === 'authenticated';
      },
      setIntendedRoute: vi.fn(),
    };
    registerRouteGuards(router);

    const navigation = guard({
      meta: { requiresAuth: true, roles: ['admin'] },
      path: '/admin/dashboard',
      fullPath: '/admin/dashboard',
    });

    expect(bootstrap).toHaveBeenCalledOnce();
    expect(authMocks.store.setIntendedRoute).not.toHaveBeenCalled();

    finishBootstrap();

    await expect(navigation).resolves.toBe(true);
    expect(authMocks.store.setIntendedRoute).not.toHaveBeenCalled();
  });

  it('redirects to login when bootstrap confirms there is no authenticated session', async () => {
    authMocks.store = {
      status: 'booting',
      user: null,
      bootstrap: vi.fn(async () => {
        authMocks.store.status = 'guest';
      }),
      isAuthenticated: false,
      setIntendedRoute: vi.fn(),
    };
    registerRouteGuards(router);

    await expect(
      guard({
        meta: { requiresAuth: true, roles: ['admin'] },
        path: '/admin/dashboard',
        fullPath: '/admin/dashboard',
      })
    ).resolves.toBe('/admin/login');
    expect(authMocks.store.setIntendedRoute).toHaveBeenCalledWith('/admin/dashboard');
  });

  it('redirects unverified customers from verified-email booking routes to verify-email with redirect query', async () => {
    authMocks.store = {
      status: 'authenticated',
      user: { role: 'customer', is_email_verified: false, email_verified_at: null },
      isEmailVerified: false,
      isAuthenticated: true,
      setIntendedRoute: vi.fn(),
    };
    registerRouteGuards(router);

    await expect(
      guard({
        meta: { requiresAuth: true, requiresVerifiedEmail: true, roles: ['customer'] },
        path: '/customer/dashboard/book/12',
        fullPath: '/customer/dashboard/book/12',
      })
    ).resolves.toEqual({
      path: '/customer/dashboard/verify-email',
      query: {
        redirect: '/customer/dashboard/book/12',
        reason: 'verification_required',
      },
    });
    expect(authMocks.store.setIntendedRoute).toHaveBeenCalledWith('/customer/dashboard/book/12');
  });

  it('allows verified customers to access verified-email booking routes', async () => {
    authMocks.store = {
      status: 'authenticated',
      user: { role: 'customer', is_email_verified: true, email_verified_at: '2026-11-21T10:00:00Z' },
      isEmailVerified: true,
      isAuthenticated: true,
      setIntendedRoute: vi.fn(),
    };
    registerRouteGuards(router);

    await expect(
      guard({
        meta: { requiresAuth: true, requiresVerifiedEmail: true, roles: ['customer'] },
        path: '/customer/dashboard/book/12',
        fullPath: '/customer/dashboard/book/12',
      })
    ).resolves.toBe(true);
  });

  it('blocks Back navigation into protected routes after logout without saving intendedRoute', async () => {
    sessionStorage.setItem('candycutz_tab_logged_out', '1');
    authMocks.store = {
      status: 'guest',
      token: null,
      user: null,
      isAuthenticated: false,
      setIntendedRoute: vi.fn(),
      clearAuth: vi.fn(),
    };
    registerRouteGuards(router);

    await expect(
      guard({
        meta: { requiresAuth: true, roles: ['admin'] },
        path: '/admin/dashboard',
        fullPath: '/admin/dashboard',
      })
    ).resolves.toEqual({
      path: '/admin/login',
      replace: true,
    });
    expect(authMocks.store.setIntendedRoute).not.toHaveBeenCalled();
  });

  it('rejects persisted bfcache pageshow on protected routes after logout', async () => {
    sessionStorage.setItem('candycutz_tab_logged_out', '1');
    router.currentRoute.value = {
      path: '/customer/dashboard',
      meta: { requiresAuth: true, roles: ['customer'] },
    };
    authMocks.store = {
      status: 'guest',
      token: null,
      user: null,
      isAuthenticated: false,
      clearAuth: vi.fn(),
    };
    registerRouteGuards(router);

    const pageshowEvent = new Event('pageshow');
    Object.defineProperty(pageshowEvent, 'persisted', { value: true });
    window.dispatchEvent(pageshowEvent);

    expect(authMocks.store.clearAuth).toHaveBeenCalledWith('guest', { markLoggedOut: true });
    expect(router.replace).toHaveBeenCalledWith('/customer/login');
  });
});
