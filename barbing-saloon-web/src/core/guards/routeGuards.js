import { useAuthStore } from '../../modules/auth/store/auth.store';
import { syncThemeForRoute } from '../composables/useTheme';
import { getTabToken, isTabLoggedOut } from '../auth/tabSession';

function hasActiveTabToken(auth) {
  if ('token' in auth) {
    return Boolean(auth.token || getTabToken());
  }
  return Boolean(auth.isAuthenticated);
}

function loginPathForRoute(to, routeRoles = []) {
  if (to?.path?.startsWith('/superadmin')) {
    return '/superadmin/login';
  }
  if (routeRoles.includes('admin') || routeRoles.includes('super_admin')) {
    return '/admin/login';
  }
  if (routeRoles.includes('barber')) {
    return '/barber/login';
  }
  return '/customer/login';
}

// Pages a customer with a pending consent decision may still reach: the gate
// itself plus the legal documents they are being asked to accept.
const CONSENT_EXEMPT_ROUTES = new Set([
  'consent',
  'terms',
  'privacy',
  'legal',
  'security',
  'cookie-preferences',
  'login',
  'register',
  'admin-login',
  'superadmin-login',
  'barber-login',
  'forgot-password',
  'reset-password',
  'verify-email',
  'forbidden',
  'server-error',
  'offline',
  'not-found',
]);

function matchesRole(routeRoles, userRole) {
  if (!routeRoles || routeRoles.length === 0) {
    return true;
  }

  if (userRole === 'super_admin' && (routeRoles.includes('admin') || routeRoles.includes('super_admin'))) {
    return true;
  }

  return routeRoles.includes(userRole);
}

function userRole(auth) {
  return auth.user?.role?.value ?? auth.user?.role;
}

function needsConsent(auth) {
  return userRole(auth) === 'customer' && Boolean(auth.user?.consent_required);
}

function isUserEmailVerified(auth) {
  return Boolean(auth.isEmailVerified || auth.user?.is_email_verified || auth.user?.email_verified_at);
}

function consentRedirect(to) {
  return {
    name: 'consent',
    query: to.fullPath && to.fullPath !== '/' ? { redirect: to.fullPath } : {},
  };
}

let activeConsentHandler = null;
let activePageshowHandler = null;

export function registerRouteGuards(router) {
  // Any API call rejected with CONSENT_REQUIRED opens the blocking screen,
  // even if the customer stayed on the same page.
  if (typeof window !== 'undefined') {
    if (activeConsentHandler) {
      window.removeEventListener('candycutz:consent-required', activeConsentHandler);
    }
    activeConsentHandler = () => {
      const current = router.currentRoute.value;
      if (current.name === 'consent') {
        return;
      }
      router.push(consentRedirect(current)).catch(() => {});
    };
    window.addEventListener('candycutz:consent-required', activeConsentHandler);

    if (activePageshowHandler) {
      window.removeEventListener('pageshow', activePageshowHandler);
    }
    // Reject bfcache snapshots restored after logout when navigating Back
    activePageshowHandler = (event) => {
      if (!event.persisted) return;
      const current = router.currentRoute?.value;
      if (!current?.meta?.requiresAuth) return;

      const auth = useAuthStore();
      const authenticated = auth.isAuthenticated && hasActiveTabToken(auth) && !isTabLoggedOut();
      if (!authenticated) {
        auth.clearAuth?.('guest', { markLoggedOut: true });
        const loginPath = loginPathForRoute(current, current.meta?.roles || []);
        if (typeof router.replace === 'function') {
          Promise.resolve(router.replace(loginPath)).catch(() => {
            window.location.replace(loginPath);
          });
        } else {
          window.location.replace(loginPath);
        }
      }
    };
    window.addEventListener('pageshow', activePageshowHandler);
  }

  router.beforeEach(async (to) => {
    syncThemeForRoute(to);
    const auth = useAuthStore();
    const routeRoles = to.meta.roles || [];
    const requiresAuth = Boolean(to.meta.requiresAuth);
    const isPublic = Boolean(to.meta.public);

    // Public routes mount immediately without waiting for auth resolution.
    // The cached user still carries the consent flag, so a signed-in customer
    // with a pending decision is redirected without a blocking request.
    if (isPublic) {
      if (auth.status !== 'booting' && needsConsent(auth) && !CONSENT_EXEMPT_ROUTES.has(to.name)) {
        return consentRedirect(to);
      }
      return true;
    }

    if (requiresAuth) {
      if (isTabLoggedOut() && !hasActiveTabToken(auth)) {
        auth.clearAuth?.('guest', { markLoggedOut: true });
        return {
          path: loginPathForRoute(to, routeRoles),
          replace: true,
        };
      }

      // Resolve the saved session before deciding whether to redirect to login.
      if (auth.status === 'booting') {
        await auth.bootstrap();
      }

      if (!auth.isAuthenticated || !hasActiveTabToken(auth)) {
        if (isTabLoggedOut()) {
          auth.clearAuth?.('guest', { markLoggedOut: true });
          return {
            path: loginPathForRoute(to, routeRoles),
            replace: true,
          };
        }
        auth.setIntendedRoute(to.fullPath);
        return loginPathForRoute(to, routeRoles);
      }
    }

    if (needsConsent(auth) && !to.meta.skipConsent && !CONSENT_EXEMPT_ROUTES.has(to.name)) {
      return consentRedirect(to);
    }

    if (routeRoles.length > 0) {
      const currentRole = userRole(auth);

      if (!matchesRole(routeRoles, currentRole)) {
        return '/403';
      }
    }

    if (to.meta?.requiresVerifiedEmail && userRole(auth) === 'customer') {
      if (!isUserEmailVerified(auth) && typeof auth.fetchUser === 'function' && auth.user) {
        await auth.fetchUser();
      }
      if (!isUserEmailVerified(auth)) {
        auth.setIntendedRoute?.(to.fullPath);
        return {
          path: '/customer/dashboard/verify-email',
          query: {
            redirect: to.fullPath,
            reason: 'verification_required',
          },
        };
      }
    }

    return true;
  });
}
