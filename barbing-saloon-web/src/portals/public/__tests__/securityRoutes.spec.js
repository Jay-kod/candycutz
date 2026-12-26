import fs from 'node:fs';
import path from 'node:path';
import { describe, expect, it } from 'vitest';
import publicRoutes from '../routes';

describe('Public Security Route & CSP Hardening', () => {
  it('requires authentication on /payment checkout routes', () => {
    const paymentRoutes = publicRoutes.filter((r) => r.path.startsWith('/payment'));
    expect(paymentRoutes).toHaveLength(2);
    for (const route of paymentRoutes) {
      expect(route.meta?.requiresAuth).toBe(true);
      expect(route.meta?.public).toBeUndefined();
      expect(route.meta?.roles).toEqual(expect.arrayContaining(['customer', 'admin', 'super_admin']));
    }
  });

  it('externalizes theme-init script in index.html and excludes unsafe-inline from nginx script-src', () => {
    const webRoot = path.resolve(process.cwd());
    const indexHtml = fs.readFileSync(path.join(webRoot, 'index.html'), 'utf8');
    const nginxConf = fs.readFileSync(path.join(webRoot, 'nginx.conf'), 'utf8');
    const themeInit = fs.readFileSync(path.join(webRoot, 'public', 'theme-init.js'), 'utf8');

    expect(indexHtml).toContain('<script src="/theme-init.js"></script>');
    expect(indexHtml).not.toMatch(/<script>(?!\s*<\/script>)[\s\S]*localStorage/);
    expect(themeInit).toContain('data-theme');

    const scriptSrcMatches = nginxConf.match(/script-src[^;]+;/g) || [];
    expect(scriptSrcMatches.length).toBeGreaterThanOrEqual(2);
    for (const directive of scriptSrcMatches) {
      expect(directive).not.toContain("'unsafe-inline'");
    }
  });
});
