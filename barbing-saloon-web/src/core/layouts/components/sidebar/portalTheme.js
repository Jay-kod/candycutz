/**
 * CandyCutz Unified Portal Theme & Tone Configuration
 * Maps portal roles to consistent SaaS design tokens while preserving authentic luxury branding.
 */

export function getPortalThemeConfig(portalName = 'Portal', isDark = true) {
  const p = (portalName || '').toLowerCase().trim();

  // Super Admin: Vivid Crimson Ruby Governance Accent
  if (p === 'super admin' || p === 'superadmin') {
    return {
      title: 'Command Center',
      roleBadge: 'text-rose-400 bg-rose-500/15 border-rose-500/40',
      dotClass: 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.7)]',
      rimGradient: 'from-rose-500/55 via-rose-500/25 to-transparent',
      activeGradient: isDark
        ? 'bg-gradient-to-r from-rose-500/20 via-rose-500/10 to-transparent text-white'
        : 'bg-rose-50 text-rose-950',
      activeBorder: 'border-rose-500/45',
      activeIndicator: 'bg-rose-500',
      iconActive: 'bg-rose-500/25 text-rose-400 border-rose-500/45',
      iconHover: 'group-hover:text-rose-400',
      accentColor: '#FF2E54',
      badgeClass: 'bg-rose-500/20 text-rose-400 border-rose-500/40',
    };
  }

  // Admin: Vivid Tangerine Orange Operations Accent
  if (p === 'admin') {
    return {
      title: 'Operations',
      roleBadge: 'text-orange-400 bg-orange-500/15 border-orange-500/40',
      dotClass: 'bg-orange-500 shadow-[0_0_8px_rgba(255,102,0,0.75)]',
      rimGradient: 'from-orange-500/55 via-orange-500/25 to-transparent',
      activeGradient: isDark
        ? 'bg-gradient-to-r from-orange-500/20 via-orange-500/10 to-transparent text-white'
        : 'bg-orange-50 text-orange-950',
      activeBorder: 'border-orange-500/45',
      activeIndicator: 'bg-orange-500',
      iconActive: 'bg-orange-500/25 text-orange-400 border-orange-500/45',
      iconHover: 'group-hover:text-orange-400',
      accentColor: '#FF6A00',
      badgeClass: 'bg-orange-500/20 text-orange-400 border-orange-500/40',
    };
  }

  // Barber: Vivid Emerald Chair Accent
  if (p === 'barber') {
    return {
      title: 'Barber Studio',
      roleBadge: 'text-emerald-400 bg-emerald-500/15 border-emerald-500/40',
      dotClass: 'bg-emerald-400 shadow-[0_0_8px_rgba(16,185,129,0.7)]',
      rimGradient: 'from-emerald-400/55 via-emerald-500/25 to-transparent',
      activeGradient: isDark
        ? 'bg-gradient-to-r from-emerald-500/20 via-emerald-500/10 to-transparent text-white'
        : 'bg-emerald-50 text-emerald-950',
      activeBorder: 'border-emerald-500/45',
      activeIndicator: 'bg-emerald-400',
      iconActive: 'bg-emerald-500/25 text-emerald-400 border-emerald-500/45',
      iconHover: 'group-hover:text-emerald-400',
      accentColor: '#00DC8A',
      badgeClass: 'bg-emerald-500/20 text-emerald-400 border-emerald-500/40',
    };
  }

  // Customer / Default: Radiant Metallic Gold
  return {
    title: 'Client Lounge',
    roleBadge: 'text-amber-300 bg-amber-500/15 border-amber-400/40',
    dotClass: 'bg-amber-400 shadow-[0_0_8px_rgba(255,176,0,0.75)]',
    rimGradient: 'from-amber-400/55 via-amber-500/25 to-transparent',
    activeGradient: isDark
      ? 'bg-gradient-to-r from-amber-500/20 via-amber-500/10 to-transparent text-white'
      : 'bg-amber-50 text-amber-950',
    activeBorder: 'border-amber-400/45',
    activeIndicator: 'bg-amber-400',
    iconActive: 'bg-amber-500/25 text-amber-300 border-amber-400/45',
    iconHover: 'group-hover:text-amber-300',
    accentColor: '#FFAE00',
    badgeClass: 'bg-amber-500/20 text-amber-300 border-amber-400/40',
  };
}

