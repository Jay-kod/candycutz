import { describe, expect, it } from 'vitest';
import publicRoutes from '@/portals/public/routes';
import adminRoutes from '@/portals/admin/routes';
import superAdminRoutes from '@/portals/superadmin/routes';

describe('retired facilities pages', () => {
  it('removes Our Shop and facilities screens while keeping Gallery routes', () => {
    expect(publicRoutes.some(({ path }) => path === '/our-shop')).toBe(false);
    expect(adminRoutes.some(({ path }) => path === '/admin/facilities')).toBe(false);
    expect(superAdminRoutes.some(({ path }) => path === '/superadmin/facilities')).toBe(false);
    expect(publicRoutes.some(({ path }) => path === '/gallery')).toBe(true);
    expect(adminRoutes.some(({ path }) => path === '/admin/gallery')).toBe(true);
    expect(superAdminRoutes.some(({ path }) => path === '/superadmin/gallery')).toBe(true);
  });
});
