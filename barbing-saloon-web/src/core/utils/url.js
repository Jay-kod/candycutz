/**
 * Authoritative URL & Asset Resolution Utility for CandyCutz Web.
 * Guarantees zero path collisions, prevents double /api/v1 prefixes,
 * and robustly resolves local and production backend URLs.
 */

const rawApiUrl = (import.meta.env.VITE_API_BASE_URL || '').trim().replace(/\/+$/, '');

const PRODUCTION_API_HOSTS = Object.freeze({
  'candycutz-web-production.up.railway.app': 'https://candycutz-api-production.up.railway.app',
});

export function resolveApiRoot(configuredUrl = rawApiUrl, loc = typeof window !== 'undefined' ? window.location : null) {
  const normalized = String(configuredUrl || '').trim().replace(/\/+$/, '');
  if (normalized.startsWith('http://') || normalized.startsWith('https://')) {
    return normalized.replace(/\/(api\/v1|api|v1)$/i, '');
  }

  if (loc) {
    const mappedHost = PRODUCTION_API_HOSTS[String(loc.hostname || '').toLowerCase()];
    if (mappedHost) {
      return mappedHost;
    }
    if (loc.origin) {
      return loc.origin;
    }
  }

  return 'http://localhost:8000';
}

function resolveStaticAssetUrl(path) {
  return path.startsWith('/') ? path : `/${path}`;
}

// Extract host origin root
export const API_ROOT = resolveApiRoot();

// Canonical API endpoints
export const API_BASE_URL = `${API_ROOT}/api`;
export const API_V1_BASE_URL = `${API_ROOT}/api/v1`;
export const STORAGE_BASE_URL = `${API_ROOT}/storage`;

/**
 * Resolves an image or media path to an absolute, accessible URL.
 * 
 * @param {string|null|undefined} path Relative or absolute media path
 * @param {string} [fallback=''] Optional fallback if path is empty
 * @returns {string} Fully qualified media URL
 */
export function getStorageUrl(path, fallback = '') {
  if (typeof path !== 'string') {
    return fallback;
  }

  let normalizedPath = path.trim().replace(/\\/g, '/');
  if (!normalizedPath) {
    return fallback;
  }

  // Normalize erroneous /storage/images/ paths (e.g. from legacy seeds or resource serializers)
  if (normalizedPath.includes('/storage/images/')) {
    normalizedPath = normalizedPath.replace('/storage/images/', '/images/');
  }

  // Check if it is an absolute URL pointing to static frontend /images/
  const staticImgMatch = normalizedPath.match(/^(?:https?:)?\/\/[^/]+(\/images\/[^?#]*)([?#].*)?$/i);
  if (staticImgMatch) {
    return resolveStaticAssetUrl(staticImgMatch[1] + (staticImgMatch[2] || ''));
  }

  // Keep backend media on the current API origin. This handles API responses
  // generated from APP_URL when the frontend is opened on another local host or subfolder.
  if (/^(https?:|\/\/|data:)/i.test(normalizedPath)) {
    if (!/^data:/i.test(normalizedPath)) {
      const backendMedia = normalizedPath.match(
        /^(?:https?:)?\/\/[^/]+.*?(\/(?:storage|api\/v1\/private-media)\/[^?#]*)([?#].*)?$/i
      );
      if (backendMedia) {
        return `${API_ROOT}${backendMedia[1]}${backendMedia[2] || ''}`;
      }

      const rawUploadsMedia = normalizedPath.match(
        /^(?:https?:)?\/\/[^/]+.*?(\/uploads\/[^?#]*)([?#].*)?$/i
      );
      if (rawUploadsMedia) {
        return `${STORAGE_BASE_URL}${rawUploadsMedia[1]}${rawUploadsMedia[2] || ''}`;
      }
    }
    return normalizedPath;
  }

  // Handle private media relative paths
  if (normalizedPath.startsWith('/api/v1/private-media/') || normalizedPath.startsWith('api/v1/private-media/')) {
    const cleanPath = normalizedPath.startsWith('/') ? normalizedPath : `/${normalizedPath}`;
    return `${API_ROOT}${cleanPath}`;
  }

  // If already starts with /images/ or images/ (static frontend asset in public/images)
  if (normalizedPath.startsWith('/images/') || normalizedPath.startsWith('images/')) {
    return resolveStaticAssetUrl(normalizedPath);
  }

  // If already starts with /storage/ or storage/
  if (normalizedPath.startsWith('/storage/')) {
    return `${API_ROOT}${normalizedPath}`;
  }
  if (normalizedPath.startsWith('storage/')) {
    return `${API_ROOT}/${normalizedPath}`;
  }

  const cleanPath = normalizedPath.replace(/^\/+/, '');
  return `${STORAGE_BASE_URL}/${cleanPath}`;
}

/**
 * Resolves a thumbnail variant URL for grid cards and previews.
 * Attempts to load thumb_{basename}.webp if path is a storage upload, falling back to full image.
 */
export function getThumbnailUrl(path, fallback = '') {
  if (!path) return fallback;
  const fullUrl = getStorageUrl(path, fallback);

  // Do not rewrite signed private media URLs into thumbnails by changing the filename in the path,
  // because altering the signed path will invalidate the cryptographic HMAC signature.
  if (typeof fullUrl === 'string' && fullUrl.includes('/api/v1/private-media/')) {
    return fullUrl;
  }

  if (typeof path === 'string' && path.includes('.webp') && !path.includes('thumb_')) {
    const [baseUrl, query] = fullUrl.split('?');
    const parts = baseUrl.split('/');
    const filename = parts.pop();
    parts.push(`thumb_${filename}`);
    const thumbBase = parts.join('/');
    return query ? `${thumbBase}?${query}` : thumbBase;
  }
  return fullUrl;
}
