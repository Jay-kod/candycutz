import { describe, expect, it } from 'vitest';
import {
  clampHeroHeight,
  DEFAULT_HOME_HERO_HEIGHT,
  DEFAULT_PAGE_HERO_HEIGHT,
  getDefaultHeroHeight,
  HOME_HERO_HEIGHT_PRESETS,
  MAX_HERO_HEIGHT,
  MIN_HERO_HEIGHT,
  PAGE_HERO_HEIGHT_PRESETS,
  resolveHeroHeightFromSettings,
} from '../heroHeight';

describe('heroHeight utilities', () => {
  it('exposes expected bounds and presets', () => {
    expect(MIN_HERO_HEIGHT).toBe(25);
    expect(MAX_HERO_HEIGHT).toBe(120);
    expect(DEFAULT_HOME_HERO_HEIGHT).toBe(110);
    expect(DEFAULT_PAGE_HERO_HEIGHT).toBe(100);
    expect(PAGE_HERO_HEIGHT_PRESETS).toEqual([35, 50, 65, 80, 100]);
    expect(HOME_HERO_HEIGHT_PRESETS).toEqual([65, 80, 95, 110, 120]);
  });

  it('returns 110 for home and 100 for inner pages', () => {
    expect(getDefaultHeroHeight('home')).toBe(110);
    expect(getDefaultHeroHeight('privacy')).toBe(100);
    expect(getDefaultHeroHeight('contact')).toBe(100);
  });

  it('clamps and rounds numeric values within MIN..MAX or falls back when invalid', () => {
    expect(clampHeroHeight(null)).toBe(100);
    expect(clampHeroHeight(undefined, 110)).toBe(110);
    expect(clampHeroHeight('', 80)).toBe(80);
    expect(clampHeroHeight('not-a-number', 90)).toBe(90);
    expect(clampHeroHeight(10)).toBe(25);
    expect(clampHeroHeight(200)).toBe(120);
    expect(clampHeroHeight(72.6)).toBe(73);
    expect(clampHeroHeight(10, 50, 40, 80)).toBe(40);
    expect(clampHeroHeight(95, 50, 40, 80)).toBe(80);
  });

  it('resolves height prioritizing explicit prop, then home/page keys, then page default', () => {
    expect(resolveHeroHeightFromSettings({ page_hero_privacy_height: 80 }, 'privacy', 50)).toBe(50);
    expect(resolveHeroHeightFromSettings({ page_hero_privacy_height: '64' }, 'privacy')).toBe(64);
    expect(resolveHeroHeightFromSettings({}, 'privacy')).toBe(100);
    expect(resolveHeroHeightFromSettings({ hero_height: 95, page_hero_home_height: 80 }, 'home')).toBe(95);
    expect(resolveHeroHeightFromSettings({ page_hero_home_height: 80 }, 'home')).toBe(80);
    expect(resolveHeroHeightFromSettings(null, 'home')).toBe(110);
  });
});
