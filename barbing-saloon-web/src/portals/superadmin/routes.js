export default [
  // Executive Overview & Governance
  { path: '/superadmin/dashboard', name: 'superadmin-dashboard', component: () => import('../../modules/superadmin/pages/DashboardPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/operations', name: 'superadmin-operations', component: () => import('../../modules/superadmin/pages/OperationsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/railway', name: 'superadmin-railway', component: () => import('../../modules/superadmin/pages/RailwayAnalyticsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/docs', name: 'superadmin-docs', component: () => import('../../modules/superadmin/pages/DocumentationPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/docs/:slug', name: 'superadmin-doc-view', component: () => import('../../modules/superadmin/pages/DocumentationPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/users', name: 'superadmin-users', component: () => import('../../modules/superadmin/pages/UsersPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/audit-logs', name: 'superadmin-audit-logs', component: () => import('../../modules/superadmin/pages/AuditLogsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },

  // Operations (Full Admin parity + Super Admin control)
  { path: '/superadmin/appointments', name: 'superadmin-appointments', component: () => import('@/features/appointments/pages/AdminAppointmentsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/no-shows', name: 'superadmin-no-shows', component: () => import('@/features/no-shows/pages/AdminNoShowsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/refunds', name: 'superadmin-refunds', component: () => import('@/features/refunds/pages/AdminRefundsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/payments', name: 'superadmin-payments', component: () => import('@/features/finance/pages/PaymentsAndRefundsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/walk-in', name: 'superadmin-walk-in', component: () => import('../../modules/admin/pages/WalkInPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/customers', name: 'superadmin-customers', component: () => import('@/features/customers/pages/CustomersPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'], title: 'Customers' } },
  { path: '/superadmin/consents', name: 'superadmin-consents', component: () => import('@/features/consent/pages/AdminConsentReportPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'], title: 'Consent Log' } },
  { path: '/superadmin/barbers', name: 'superadmin-barbers', component: () => import('../../modules/admin/pages/BarbersPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/barbers/new', name: 'superadmin-barber-new', component: () => import('@/features/barbers/pages/BarberFormPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/barbers/:id/edit', name: 'superadmin-barber-edit', component: () => import('@/features/barbers/pages/BarberFormPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/services', name: 'superadmin-services', component: () => import('../../modules/admin/pages/ServicesPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/service-categories', name: 'superadmin-service-categories', component: () => import('@/features/services/pages/AdminServiceCategoriesPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/services/new', name: 'superadmin-service-new', component: () => import('@/features/services/pages/ServiceFormPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/services/:id/edit', name: 'superadmin-service-edit', component: () => import('@/features/services/pages/ServiceFormPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },

  // Content Management
  { path: '/superadmin/gallery', name: 'superadmin-gallery', component: () => import('../../features/gallery/pages/AdminGalleryPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/gallery-categories', name: 'superadmin-gallery-categories', component: () => import('@/features/gallery/pages/AdminGalleryCategoriesPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/testimonials', name: 'superadmin-testimonials', component: () => import('../../modules/admin/pages/TestimonialsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/feedback', name: 'superadmin-feedback', component: () => import('../../modules/admin/pages/FeedbackInboxPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/blog', name: 'superadmin-blog', component: () => import('../../modules/admin/pages/BlogPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/blog/new', name: 'superadmin-blog-new', component: () => import('../../modules/admin/pages/BlogEditorPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/blog/:id/edit', name: 'superadmin-blog-edit', component: () => import('../../modules/admin/pages/BlogEditorPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },

  // Website CMS (Full parity with Admin Website CMS)
  {
    path: '/superadmin/websites',
    name: 'superadmin-websites',
    component: () => import('../admin/layouts/CmsLayout.vue'),
    meta: { requiresAuth: true, roles: ['super_admin'] },
    children: [
      { path: '', redirect: '/superadmin/websites/home' },
      { path: 'home', name: 'superadmin-cms-home', component: () => import('../../features/cms/pages/HomePage.vue') },
      { path: 'features', name: 'superadmin-cms-features', component: () => import('../../modules/admin/pages/cms/FeaturesPage.vue') },
      { path: 'cta', redirect: '/superadmin/websites/home' },
      { path: 'heroes', name: 'superadmin-cms-page-heroes', component: () => import('../../modules/admin/pages/cms/PageHeroesPage.vue') },
      { path: 'about', name: 'superadmin-cms-about', component: () => import('../../modules/admin/pages/cms/AboutPage.vue') },
      { path: 'services', name: 'superadmin-cms-services', component: () => import('../../modules/admin/pages/cms/ServicesPage.vue') },
      { path: 'gallery', name: 'superadmin-cms-gallery', component: () => import('../../modules/admin/pages/cms/GalleryPage.vue') },
      { path: 'contact', name: 'superadmin-cms-contact', component: () => import('../../modules/admin/pages/cms/ContactPage.vue') },
      { path: 'privacy', name: 'superadmin-cms-privacy', component: () => import('../../modules/admin/pages/cms/PrivacyPage.vue') },
      { path: 'terms', name: 'superadmin-cms-terms', component: () => import('../../modules/admin/pages/cms/TermsPage.vue') },
      {
        path: 'legal',
        name: 'superadmin-cms-legal',
        component: () => import('../../modules/admin/pages/cms/LegalPageEditor.vue'),
        props: {
          settingPrefix: 'legal_stuff',
          pageTitle: 'Legal Stuff',
          description: 'Edit the overview and links shown on the public Legal Stuff page.',
          defaultSections: [
            { heading: 'Legal information', body: 'Review the CandyCutz terms, privacy information, security information, and cookie preferences using the links on this page.' },
          ],
        },
      },
      {
        path: 'security',
        name: 'superadmin-cms-security',
        component: () => import('../../modules/admin/pages/cms/LegalPageEditor.vue'),
        props: {
          settingPrefix: 'security',
          pageTitle: 'Security',
          description: 'Edit the public security information page. Publish only details that have been verified by your team.',
          defaultSections: [
            { heading: 'Security information', body: 'Security information is being prepared. For questions or to report a security concern, please contact CandyCutz.' },
          ],
        },
      },
      { path: 'cookies', name: 'superadmin-cms-cookies', component: () => import('../../modules/admin/pages/cms/CookiePreferencesEditor.vue') },
      { path: 'account-deletion', name: 'superadmin-cms-account-deletion', component: () => import('../../modules/admin/pages/cms/AccountDeletionPage.vue') },
    ],
  },

  // System Governance & Integrations
  { path: '/superadmin/feature-flags', name: 'superadmin-feature-flags', component: () => import('../../modules/admin/pages/FeatureFlagsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/demo-login', name: 'superadmin-demo-login', component: () => import('../../modules/admin/pages/DemoLoginSettingsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/working-hours', name: 'superadmin-working-hours', component: () => import('../../modules/admin/pages/WorkingHoursPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/integrations', name: 'superadmin-integrations', component: () => import('../../modules/admin/pages/IntegrationsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/google-auth', name: 'superadmin-google-auth', component: () => import('../../modules/admin/pages/GoogleAuthPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/brevo', name: 'superadmin-brevo', component: () => import('../../modules/admin/pages/BrevoSetupPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/resend', name: 'superadmin-resend', component: () => import('../../modules/admin/pages/ResendSetupPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/email', redirect: '/superadmin/brevo' },
  { path: '/superadmin/api', name: 'superadmin-api', component: () => import('../../modules/admin/pages/ApiReferencePage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/notifications', name: 'superadmin-notifications', component: () => import('../../modules/admin/pages/NotificationsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/system-logs', name: 'superadmin-system-logs', component: () => import('../../modules/admin/pages/SystemLogsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/verifications', name: 'superadmin-verifications', component: () => import('@/features/verification/pages/AdminVerificationPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/health', name: 'superadmin-health-checker', component: () => import('../../modules/admin/pages/HealthCheckerPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/system-errors', name: 'superadmin-system-errors', component: () => import('../../modules/admin/pages/SystemErrorsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/backups', name: 'superadmin-backups', component: () => import('../../modules/admin/pages/BackupRestorePage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },

  // Analytics & Reports
  { path: '/superadmin/analytics', name: 'superadmin-analytics', component: () => import('@/features/analytics/pages/AdminAnalyticsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/reports', name: 'superadmin-reports', component: () => import('@/features/analytics/pages/AdminReportsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },

  // Settings & Identity
  { path: '/superadmin/settings', name: 'superadmin-settings', component: () => import('../../modules/superadmin/pages/SettingsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/shop-settings', name: 'superadmin-shop-settings', component: () => import('../../modules/admin/pages/SettingsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/profile', redirect: '/superadmin/settings' },
  { path: '/superadmin/bank-details', name: 'superadmin-bank-details', component: () => import('../../modules/admin/pages/BankDetailsPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
  { path: '/superadmin/brand-identity', name: 'superadmin-brand-identity', component: () => import('../../modules/admin/pages/cms/BrandIdentityPage.vue'), meta: { requiresAuth: true, roles: ['super_admin'] } },
];
