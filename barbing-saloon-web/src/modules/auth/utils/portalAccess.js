export const PORTAL_FORBIDDEN_CODE = 'AUTH_PORTAL_FORBIDDEN';
export const PORTAL_FORBIDDEN_MESSAGE = 'You do not have access to log in here.';

/**
 * Extract normalized role string from a user payload.
 *
 * @param {any} user
 * @returns {string}
 */
export function normalizeUserRole(user) {
  return String(user?.role?.value ?? user?.role ?? '').trim().toLowerCase();
}

/**
 * Check whether an API or store error represents a portal-role restriction denial.
 *
 * @param {any} error
 * @returns {boolean}
 */
export function isPortalForbiddenError(error) {
  const code = error?.code || error?.response?.data?.error?.code;
  return code === PORTAL_FORBIDDEN_CODE;
}

/**
 * Resolve the user-facing error message for a portal denial.
 *
 * @param {any} error
 * @returns {string}
 */
export function getPortalForbiddenMessage(error) {
  const candidates = [error?.message, error?.response?.data?.message, error?.response?.data?.error?.message];
  for (const candidate of candidates) {
    if (typeof candidate === 'string' && candidate.trim() !== '') {
      return candidate.trim();
    }
  }
  return PORTAL_FORBIDDEN_MESSAGE;
}

/**
 * Create a standardized Error instance representing a portal mismatch.
 *
 * @param {string} [message]
 * @returns {Error}
 */
export function createPortalForbiddenError(message = PORTAL_FORBIDDEN_MESSAGE) {
  return Object.assign(new Error(message), {
    code: PORTAL_FORBIDDEN_CODE,
    status: 403,
  });
}

/**
 * Show a portal-denial error toast and redirect the user back to the website home page.
 *
 * @param {any} router
 * @param {any} toast
 * @param {any} [error]
 * @returns {Promise<string>}
 */
export async function handlePortalForbiddenRedirect(router, toast, error = null) {
  const message = getPortalForbiddenMessage(error);
  toast?.error?.({
    title: 'Access Denied',
    message,
    category: 'auth',
  });

  if (typeof router?.replace === 'function') {
    await router.replace('/');
  } else if (typeof router?.push === 'function') {
    await router.push('/');
  }

  return message;
}
