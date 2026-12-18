import { definePreset } from '@primeuix/themes'
import Aura from '@primeuix/themes/aura'

/**
 * Aura preset tuned to AgriConnect's forest-green + harvest-gold palette.
 */
export const AgriPreset = definePreset(Aura, {
  semantic: {
    primary: {
      50: '#f2f8f3',
      100: '#e0efe3',
      200: '#c2dfc9',
      300: '#97c7a3',
      400: '#66a87a',
      500: '#3f8a5c',
      600: '#2c6e48',
      700: '#23573a',
      800: '#1d4630',
      900: '#183a28',
      950: '#0c2015',
    },
    colorScheme: {
      light: {
        primary: {
          color: '{primary.700}',
          inverseColor: '#ffffff',
          hoverColor: '{primary.800}',
          activeColor: '{primary.900}',
        },
        highlight: {
          background: '{primary.700}',
          focusBackground: '{primary.800}',
          color: '#ffffff',
          focusColor: '#ffffff',
        },
        surface: {
          0: '#ffffff',
          50: '#faf8f3',
          100: '#f4f0e7',
          200: '#e8e1d2',
          300: '#d6cdb9',
          400: '#b3a892',
          500: '#8c8270',
          600: '#6b6253',
          700: '#514a3f',
          800: '#39342c',
          900: '#24201b',
          950: '#16130f',
        },
      },
    },
  },
  components: {
    button: {
      root: {
        borderRadius: '0.7rem',
        paddingX: '1.1rem',
        paddingY: '0.65rem',
        gap: '0.5rem',
      },
      label: {
        fontWeight: '600',
      },
    },
    inputtext: {
      root: {
        borderRadius: '0.7rem',
        paddingX: '0.85rem',
        paddingY: '0.65rem',
      },
    },
    select: {
      root: {
        borderRadius: '0.7rem',
      },
    },
    textarea: {
      root: {
        borderRadius: '0.7rem',
      },
    },
    dialog: {
      root: {
        borderRadius: '1.25rem',
        shadow: '0 24px 60px -20px rgba(20, 35, 26, 0.35)',
      },
      title: {
        fontSize: '1.125rem',
        fontWeight: '700',
      },
    },
  },
})
