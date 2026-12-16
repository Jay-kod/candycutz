/**
 * CandyCutz Alert Presentation Catalog & Domain Classifier.
 * Pure, zero-dependency helper that maps every alert and confirmation scenario
 * across Public, Customer, Barber, Admin, and Super Admin portals to a consistent
 * CandyCutz-matched domain icon, headline, tone, and action affordance.
 */

export const ALERT_CATEGORIES = Object.freeze([
  'booking',
  'payment',
  'publish',
  'email',
  'auth',
  'profile',
  'upload',
  'network',
  'location',
  'backup',
  'destructive',
  'signout',
  'general',
]);

const CATEGORY_PATTERNS = [
  {
    category: 'signout',
    pattern: /\b(sign\s*out|signed\s*out|log\s*out|logged\s*out)\b/i,
  },
  {
    category: 'network',
    pattern:
      /\b(offline|internet|network|timed?\s*out|unreachable|connection|too\s+many\s+requests|rate\s*limit|server\s+error|service\s+unavailable|502|503|504|could\s+not\s+connect|failed\s+to\s+fetch)\b/i,
  },
  {
    category: 'booking',
    pattern:
      /\b(booking|appointment|walk[\s-]?in|slot|barber|schedule|haircut|grooming|chair|check[\s-]?in|reschedule|no[\s-]?show|service\s+booked)\b/i,
  },
  {
    category: 'payment',
    pattern:
      /\b(payment|paystack|stripe|receipt|transfer|refund|payout|invoice|checkout|bank|deposit|naira|wallet|billing|transaction)\b/i,
  },
  {
    category: 'publish',
    pattern:
      /\b(publish|published|hero|went\s+live|now\s+live|cms|blog|post|gallery|banner|brand\s+identity|website|theme|catalogue|catalog|testimonial|cta|feature\s+flag)\b/i,
  },
  {
    category: 'email',
    pattern:
      /\b(e-?mail|brevo|resend|otp|verification\s+code|verify\s+your\s+email|inbox|smtp|sender|welcome\s+mail|test\s+mail)\b/i,
  },
  {
    category: 'auth',
    pattern:
      /\b(log\s*in|sign\s*in|password|session|expired|unauthorized|forbidden|permission|token|google\s+account|unlink|account\s+created|welcome\s+back|authenticated)\b/i,
  },
  {
    category: 'upload',
    pattern:
      /\b(upload|uploaded|import|imported|pdf|file\s+size|bulk\s+service|csv|attachment|document|parse|worker)\b/i,
  },
  {
    category: 'profile',
    pattern:
      /\b(profile|avatar|photo|username|handle|bio|phone|gender|preference|notification\s+settings)\b/i,
  },
  {
    category: 'location',
    pattern:
      /\b(location|coordinate|map|gps|direction|pin\s*[12]|shop\s+pin|route|address)\b/i,
  },
  {
    category: 'backup',
    pattern:
      /\b(backup|restore|database|prune|health\s+check|diagnostic|system\s+log|audit|maintenance)\b/i,
  },
  {
    category: 'destructive',
    pattern:
      /\b(delete|deleted|remove|removed|cancel|cancelled|canceled|revoke|revoked|purge|cleared|permanently)\b/i,
  },
];

/**
 * Infer a CandyCutz domain category from message text when no explicit category is given.
 * @param {string} message
 * @param {string} [type='info']
 * @param {string|null} [explicitCategory=null]
 * @returns {string}
 */
export function inferAlertCategory(message = '', type = 'info', explicitCategory = null) {
  if (explicitCategory && ALERT_CATEGORIES.includes(explicitCategory)) {
    return explicitCategory;
  }

  const text = String(message || '').trim();
  if (text) {
    for (const rule of CATEGORY_PATTERNS) {
      if (rule.pattern.test(text)) {
        return rule.category;
      }
    }
  }

  if (type === 'error') return 'network';
  return 'general';
}

/**
 * Infer a domain category for ConfirmModal prompts based on title, message, and variant.
 * @param {string} title
 * @param {string} message
 * @param {string} [variant='primary']
 * @returns {string}
 */
export function inferConfirmCategory(title = '', message = '', variant = 'primary') {
  const combined = `${title || ''} ${message || ''}`.trim();

  if (/\b(sign\s*out|signed\s*out|log\s*out|logged\s*out)\b/i.test(combined)) {
    return 'signout';
  }
  if (/\b(cancel|cancelled|canceled)\b/i.test(combined) && /\b(booking|appointment|slot|chair)\b/i.test(combined)) {
    return 'booking';
  }
  if (/\b(delete|deleted|remove|removed|purge|prune|permanently|clear\s+all)\b/i.test(combined)) {
    return 'destructive';
  }

  const inferred = inferAlertCategory(combined, variant === 'danger' ? 'error' : 'info', null);
  if (inferred !== 'general' && inferred !== 'network') {
    return inferred;
  }
  if (variant === 'danger') return 'destructive';
  if (variant === 'warning') return 'network';
  if (variant === 'info') return 'general';
  return 'booking';
}

const DEFAULT_TITLES = {
  loading: {
    publish: 'Publishing changes...',
    booking: 'Securing your slot...',
    payment: 'Processing payment...',
    email: 'Sending email...',
    upload: 'Uploading file...',
    profile: 'Saving profile...',
    backup: 'Running backup...',
    auth: 'Verifying account...',
    location: 'Updating location...',
    destructive: 'Updating record...',
    signout: 'Signing out...',
    network: 'Reconnecting...',
    general: 'Working on it...',
  },
  success: {
    publish: 'Changes are live!',
    booking: 'Booking confirmed!',
    payment: 'Payment complete!',
    email: 'Email sent!',
    profile: 'Profile updated',
    upload: 'Upload complete',
    auth: 'All set!',
    location: 'Location updated',
    backup: 'Backup complete',
    destructive: 'Completed',
    signout: 'Signed out',
    network: 'Back online',
    general: 'Success!',
  },
  error: {
    network: 'There is a problem',
    booking: 'Booking unavailable',
    payment: 'Payment issue',
    upload: 'Upload failed',
    email: 'Email delivery issue',
    auth: 'Authentication needed',
    publish: 'Publish failed',
    profile: 'Could not save',
    location: 'Location error',
    backup: 'Backup failed',
    destructive: 'Action failed',
    signout: 'Sign out failed',
    general: 'There is a problem',
  },
  warning: {
    network: 'Please wait a moment',
    email: 'Verification needed',
    booking: 'Check your booking',
    payment: 'Payment attention',
    auth: 'Attention needed',
    upload: 'Check your file',
    profile: 'Incomplete details',
    location: 'Location access needed',
    publish: 'Review before publishing',
    backup: 'System warning',
    destructive: 'Action restricted',
    signout: 'Session notice',
    general: 'Heads up',
  },
  info: {
    booking: 'Booking update',
    payment: 'Payment update',
    publish: 'Website update',
    email: 'Email update',
    auth: 'Account notice',
    profile: 'Profile notice',
    upload: 'File notice',
    location: 'Map notice',
    backup: 'System notice',
    network: 'Connection notice',
    destructive: 'Update',
    signout: 'Signed out',
    general: 'Heads up',
  },
};

const LOADING_BUTTON_LABELS = {
  publish: 'Publishing...',
  booking: 'Booking...',
  payment: 'Processing...',
  email: 'Sending...',
  upload: 'Uploading...',
  profile: 'Saving...',
  backup: 'Backing up...',
  auth: 'Verifying...',
  location: 'Updating...',
  destructive: 'Working...',
  signout: 'Signing out...',
  network: 'Connecting...',
  general: 'Working...',
};

/**
 * Resolve the default concise headline for a given alert type & category.
 */
export function getDefaultTitle(type = 'info', category = 'general', message = '') {
  if (type === 'success' && category === 'general' && /\bcopi(ed|es)\b/i.test(String(message || ''))) {
    return 'Copied!';
  }
  const bucket = DEFAULT_TITLES[type] || DEFAULT_TITLES.info;
  return bucket[category] || bucket.general;
}

/**
 * Resolve the spinner pill button label for an in-progress loading alert.
 */
export function getDefaultLoadingLabel(category = 'general') {
  return LOADING_BUTTON_LABELS[category] || LOADING_BUTTON_LABELS.general;
}

/**
 * Normalize raw alert options into a full presentation model consumed by ToastNotification.vue.
 * @param {Object} options
 */
export function resolveAlertPresentation(options = {}) {
  const validTypes = ['loading', 'success', 'error', 'warning', 'info'];
  const type = validTypes.includes(options.type) ? options.type : 'info';
  const message = String(options.message || '').trim();
  const category = inferAlertCategory(message, type, options.category || null);

  const title =
    options.title !== undefined && options.title !== null && String(options.title).trim() !== ''
      ? String(options.title).trim()
      : getDefaultTitle(type, category, message);

  const hasRetry = typeof options.onRetry === 'function';
  const hasAction =
    typeof options.onAction === 'function' ||
    Boolean(options.actionHref) ||
    Boolean(options.actionRoute);

  let primaryLabel = null;
  if (type === 'loading') {
    primaryLabel = options.loadingLabel || options.actionLabel || getDefaultLoadingLabel(category);
  } else if (hasAction) {
    primaryLabel = options.actionLabel || (category === 'publish' ? 'View live' : 'Open');
  } else if (hasRetry) {
    primaryLabel = options.retryLabel || options.actionLabel || 'Try again';
  }

  const closeLabel = options.closeLabel || 'Close';

  // Interactive cards hold attention on mobile (dimmed backdrop + no auto-dismiss)
  const isInteractive =
    type === 'loading' ||
    hasRetry ||
    hasAction ||
    options.blocking === true ||
    options.persistent === true;

  // Determine badge tone: error uses bold warning triangle for network/retryable issues
  // (matching the reference right-hand card) or danger crimson for hard destructive/auth failures.
  let tone = type;
  if (type === 'error') {
    const useWarningTriangle =
      hasRetry || category === 'network' || category === 'general' || category === 'upload';
    tone = useWarningTriangle ? 'problem' : 'danger';
  }

  return {
    type,
    category,
    tone,
    title,
    message,
    closeLabel,
    primaryLabel,
    primaryExternal: Boolean(options.actionExternal || options.actionHref),
    isInteractive,
    hasRetry,
    hasAction,
  };
}
