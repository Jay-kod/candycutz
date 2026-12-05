export default {
  content: ['./index.html', './src/**/*.{js,ts,vue}'],
  theme: {
    screens: {
      'xxs': '320px',
      'xs': '375px',
      'sm': '640px',
      'md': '768px',
      'lg': '1024px',
      'xl': '1280px',
      '2xl': '1536px',
      '3xl': '1920px',
      '4xl': '2560px',
    },
    container: {
      center: true,
      padding: {
        DEFAULT: '0.75rem',
        xxs: '0.75rem',
        xs: '1rem',
        sm: '1.5rem',
        lg: '2rem',
        xl: '2.5rem',
      },
    },
    extend: {
      keyframes: {
        'blink-red-border': {
          '0%, 100%': {
            borderColor: 'rgba(239, 68, 68, 0.9)',
            boxShadow: '0 0 18px rgba(239, 68, 68, 0.4), 0 0 6px rgba(239, 68, 68, 0.2), inset 0 0 12px rgba(239, 68, 68, 0.06)',
          },
          '50%': {
            borderColor: 'rgba(239, 68, 68, 0.15)',
            boxShadow: '0 0 4px rgba(239, 68, 68, 0.08), 0 0 2px rgba(239, 68, 68, 0.04), inset 0 0 4px rgba(239, 68, 68, 0)',
          },
        },
      },
      animation: {
        'blink-red-border': 'blink-red-border 1.5s ease-in-out infinite',
      },
      colors: {
        theme: {
          bg: 'var(--color-bg)',
          surface: 'var(--color-surface)',
          'surface-subtle': 'var(--color-surface-subtle)',
          'surface-hover': 'var(--color-surface-hover, var(--color-surface-subtle))',
          card: 'var(--color-surface)',
          text: 'var(--color-text)',
          muted: 'var(--color-text-muted)',
          border: 'var(--color-border)',
        },
        obsidian: '#0D0D0D',
        charcoal: '#1A1A1A',
        steel: '#2A2A2A',
        graphite: '#3D3D3D',
        gold: {
          DEFAULT: '#FF8800',
          light: '#FFB829',
          dark: '#D96400',
        },
        admin: {
          DEFAULT: '#FF6200',
          light: '#FF9447',
          dark: '#CC4900',
        },
        'admin-bg': '#06070A',
        ivory: '#FAFAF8',
        cream: '#F0EDE6',
        success: '#059669',
        warning: '#FF9800',
        danger: '#E11D48',
        neutral: '#6B7280',
      },
      fontFamily: {
        sans: ['Inter', 'sans-serif'],
        display: ['Playfair Display', 'serif'],
      },
    },
  },
  plugins: [],
};