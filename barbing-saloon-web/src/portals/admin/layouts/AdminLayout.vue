<template>
  <DashboardLayout
    :portalName="isSuperAdminPortal ? 'Super Admin' : 'Admin'"
    :homeRoute="isSuperAdminPortal ? '/superadmin/dashboard' : '/admin/dashboard'"
    :profileRoute="isSuperAdminPortal ? '/superadmin/settings' : '/admin/settings'"
    :navItems="isSuperAdminPortal ? superAdminNavItems : navItems"
    :theme="isSuperAdminPortal ? 'superadmin' : 'admin'"
  >
    <slot />
  </DashboardLayout>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import DashboardLayout from '../../../core/layouts/DashboardLayout.vue';
import { useAdminIdleGuard } from '../../../core/security/useAdminIdleGuard';
import { superAdminNavItems } from '../../superadmin/navItems';
import {
  HomeIcon,
  CalendarDaysIcon,
  SparklesIcon,
  PhotoIcon,
  ChatBubbleLeftRightIcon,
  DocumentTextIcon,
  ClockIcon,
  ChartBarIcon,
  UserGroupIcon,
  UsersIcon,
  ClipboardDocumentListIcon,
  BellAlertIcon,
  PresentationChartLineIcon,
  ShieldCheckIcon,
  GlobeAltIcon,
  UserPlusIcon,
  KeyIcon,
  CodeBracketIcon,
  FlagIcon,
  HeartIcon,
  Cog6ToothIcon,
  InformationCircleIcon,
  EnvelopeIcon,
  TrashIcon,
  BugAntIcon,
  ArchiveBoxIcon,
  RectangleStackIcon,
  BuildingStorefrontIcon,
  BuildingLibraryIcon,
  TagIcon,
  IdentificationIcon,
  ExclamationTriangleIcon,
  ReceiptRefundIcon,
  CreditCardIcon,
} from '@heroicons/vue/24/outline';

let route = null;
try {
  route = typeof useRoute === 'function' ? useRoute() : null;
} catch {
  route = null;
}

const isSuperAdminPortal = computed(() => Boolean(route?.path?.startsWith('/superadmin')));
useAdminIdleGuard(isSuperAdminPortal.value ? '/superadmin/login' : '/admin/login');

const navItems = [
  // Operations
  { name: 'Dashboard', to: '/admin/dashboard', icon: HomeIcon },
  { name: 'Walk-In', to: '/admin/walk-in', icon: UserPlusIcon },
  { name: 'Appointments', to: '/admin/appointments', icon: CalendarDaysIcon },
  { name: 'No-Shows', to: '/admin/no-shows', icon: ExclamationTriangleIcon },
  { name: 'Customers', to: '/admin/customers', icon: UserGroupIcon },
  { name: 'Barbers', to: '/admin/barbers', icon: UsersIcon },

  // Financials & Revenue
  { name: 'Bank & Payments', to: '/admin/bank-details', icon: BuildingLibraryIcon },
  { name: 'Payments', to: '/admin/payments', icon: CreditCardIcon },
  { name: 'Refunds & Policy', to: '/admin/refunds', icon: ReceiptRefundIcon },
  { name: 'Analytics', to: '/admin/analytics', icon: PresentationChartLineIcon },
  { name: 'Reports', to: '/admin/reports', icon: ChartBarIcon },

  // Catalogue & Content
  { name: 'Services', to: '/admin/services', icon: SparklesIcon },
  { name: 'Service Categories', to: '/admin/service-categories', icon: TagIcon },
  { name: 'Gallery', to: '/admin/gallery', icon: PhotoIcon },
  { name: 'Gallery Categories', to: '/admin/gallery-categories', icon: RectangleStackIcon },
  { name: 'Testimonials', to: '/admin/testimonials', icon: ChatBubbleLeftRightIcon },
  { name: 'Feedback Inbox', to: '/admin/feedback', icon: ChatBubbleLeftRightIcon },
  { name: 'Blog', to: '/admin/blog', icon: DocumentTextIcon },

  // Website CMS
  { name: 'Website Overview', to: '/admin/websites', icon: GlobeAltIcon, badge: 'CMS' },
  { name: 'Brand Identity', to: '/admin/brand-identity', icon: BuildingStorefrontIcon },
  { name: 'Home Page', to: '/admin/websites/home', icon: HomeIcon },
  { name: 'Features Block', to: '/admin/websites/features', icon: SparklesIcon, badge: 'Block' },
  { name: 'Page Heroes', to: '/admin/websites/heroes', icon: RectangleStackIcon },
  { name: 'About Us Page', to: '/admin/websites/about', icon: InformationCircleIcon },
  { name: 'Services Page', to: '/admin/websites/services', icon: SparklesIcon },
  { name: 'Gallery Page', to: '/admin/websites/gallery', icon: PhotoIcon },
  { name: 'Contact Page', to: '/admin/websites/contact', icon: EnvelopeIcon },
  { name: 'Privacy Policy Page', to: '/admin/websites/privacy', icon: ShieldCheckIcon },
  { name: 'Terms of Service Page', to: '/admin/websites/terms', icon: DocumentTextIcon },
  { name: 'Legal Stuff Page', to: '/admin/websites/legal', icon: DocumentTextIcon },
  { name: 'Security Page', to: '/admin/websites/security', icon: ShieldCheckIcon },
  { name: 'Manage Cookies Page', to: '/admin/websites/cookies', icon: Cog6ToothIcon },
  { name: 'Account Deletion Page', to: '/admin/websites/account-deletion', icon: TrashIcon },

  // Integrations & Comms
  { name: 'Notifications', to: '/admin/notifications', icon: BellAlertIcon },
  { name: 'Integrations', to: '/admin/integrations', icon: KeyIcon },
  { name: 'Google Authentication', to: '/admin/google-auth', icon: IdentificationIcon },
  { name: 'Brevo Email Setup', to: '/admin/brevo', icon: EnvelopeIcon, badge: 'API' },
  { name: 'API Directory', to: '/admin/api', icon: CodeBracketIcon },

  // Governance & System
  { name: 'Working Hours', to: '/admin/working-hours', icon: ClockIcon },
  { name: 'Feature Flags', to: '/admin/feature-flags', icon: FlagIcon },
  { name: 'Demo Login', to: '/admin/demo-login', icon: KeyIcon },
  { name: 'Verifications', to: '/admin/verifications', icon: ShieldCheckIcon },
  { name: 'Consent Log', to: '/admin/consents', icon: ShieldCheckIcon },
  { name: 'System Logs', to: '/admin/system-logs', icon: ClipboardDocumentListIcon },
  { name: 'Health Checker', to: '/admin/health', icon: HeartIcon },
  { name: 'System Errors', to: '/admin/system-errors', icon: BugAntIcon },
  { name: 'Backup & Restore', to: '/admin/backups', icon: ArchiveBoxIcon },
];
</script>