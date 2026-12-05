export const MIN_HERO_HEIGHT = 25;
export const MAX_HERO_HEIGHT = 120;
export const DEFAULT_HOME_HERO_HEIGHT = 110;
export const DEFAULT_PAGE_HERO_HEIGHT = 100;

export const PAGE_HERO_HEIGHT_PRESETS = [35, 50, 65, 80, 100];
export const HOME_HERO_HEIGHT_PRESETS = [65, 80, 95, 110, 120];

export function getDefaultHeroHeight(pageKey) {
  return pageKey === 'home' ? DEFAULT_HOME_HERO_HEIGHT : DEFAULT_PAGE_HERO_HEIGHT;
}

export function clampHeroHeight(
  value,
  fallback = DEFAULT_PAGE_HERO_HEIGHT,
  min = MIN_HERO_HEIGHT,
  max = MAX_HERO_HEIGHT
) {
  const lower = Math.min(min, max);
  const upper = Math.max(min, max);
  if (value === null || value === undefined || value === '') {
    return fallback;
  }
  const num = Number(value);
  if (!Number.isFinite(num)) {
    return fallback;
  }
  return Math.round(Math.max(lower, Math.min(upper, num)));
}

export function resolveHeroHeightFromSettings(settings = {}, pageKey = 'about', explicitValue = undefined) {
  const fallback = getDefaultHeroHeight(pageKey);

  if (explicitValue !== null && explicitValue !== undefined && explicitValue !== '') {
    return clampHeroHeight(explicitValue, fallback);
  }

  const source = settings && typeof settings === 'object' ? settings : {};
  const raw = pageKey === 'home'
    ? (source.hero_height ?? source.page_hero_home_height)
    : source[`page_hero_${pageKey}_height`];

  return clampHeroHeight(raw, fallback);
}
