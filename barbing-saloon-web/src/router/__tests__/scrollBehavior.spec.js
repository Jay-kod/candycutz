import { afterEach, describe, expect, it, vi } from 'vitest';
import router, { scrollBehavior } from '../index';

const originalMatchMedia = window.matchMedia;

vi.mock('vue-router', () => ({
  createRouter: vi.fn((options) => ({ options })),
  createWebHistory: vi.fn(() => ({})),
}));

afterEach(() => {
  window.matchMedia = originalMatchMedia;
});

describe('router scroll behavior', () => {
  it('uses smooth anchor scrolling unless reduced motion is requested', () => {
    window.matchMedia = vi.fn(() => ({ matches: false }));
    expect(scrollBehavior({ hash: '#services' }, {}, null)).toEqual({
      el: '#services',
      behavior: 'smooth',
    });

    window.matchMedia = vi.fn(() => ({ matches: true }));
    expect(scrollBehavior({ hash: '#services' }, {}, null)).toEqual({
      el: '#services',
      behavior: 'auto',
    });
    expect(router.options.scrollBehavior).toBe(scrollBehavior);
  });

  it('restores saved positions and uses the top for routes without hashes', () => {
    const savedPosition = { left: 20, top: 40 };
    expect(scrollBehavior({}, {}, savedPosition)).toBe(savedPosition);
    expect(scrollBehavior({}, {}, null)).toEqual({ top: 0 });
  });
});
