import { computed } from 'vue';
import { useRoute } from 'vue-router';

/**
 * Safely resolve the active administrative portal prefix (`/admin` vs `/superadmin`)
 * so shared layouts, dashboard widgets, and CRUD forms keep navigation inside the
 * portal the user started in.
 */
export function usePortalPrefix() {
  let route = null;
  try {
    route = typeof useRoute === 'function' ? useRoute() : null;
  } catch {
    route = null;
  }

  const isSuperAdminPortal = computed(() => Boolean(route?.path?.startsWith('/superadmin')));
  const portalPrefix = computed(() => (isSuperAdminPortal.value ? '/superadmin' : '/admin'));

  const portalPath = (suffix = '') => {
    const cleanSuffix = String(suffix || '').replace(/^\/+/, '');
    return cleanSuffix ? `${portalPrefix.value}/${cleanSuffix}` : portalPrefix.value;
  };

  return {
    isSuperAdminPortal,
    portalPrefix,
    portalPath,
  };
}
