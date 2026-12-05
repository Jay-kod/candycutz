import { createRouter, createWebHistory } from 'vue-router';
import authRoutes from '../portals/auth/routes';
import publicRoutes from '../portals/public/routes';
import customerRoutes from '../portals/customer/routes';
import barberRoutes from '../portals/barber/routes';
import adminRoutes from '../portals/admin/routes';
import superadminRoutes from '../portals/superadmin/routes';

const routes = [
  ...publicRoutes,
  ...customerRoutes,
  ...barberRoutes,
  ...adminRoutes,
  ...superadminRoutes,
  ...authRoutes,
  // Catch-all 404 — strictly last across all portals
  { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../modules/public/pages/NotFoundPage.vue'), meta: { public: true } },
];

export const scrollBehavior = (to, from, savedPosition) => {
  if (savedPosition) return savedPosition;
  if (to.hash) {
    const reduceMotion = typeof window !== 'undefined' &&
      window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    return { el: to.hash, behavior: reduceMotion ? 'auto' : 'smooth' };
  }
  return { top: 0 };
};

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior,
});

export default router;