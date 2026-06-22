/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './public_html/**/*.php',
    './public_html/**/*.html',
    './src/js/**/*.js',
  ],
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        brand: {
          50:  '#f0faf5',
          100: '#d9f2e6',
          200: '#b3e5cd',
          300: '#7ccfaa',
          400: '#3fa796',
          500: '#2e8b7d',
          600: '#23756a',
          700: '#1f6e43',
          800: '#1a5c38',
          900: '#143d28',
          950: '#0d2a1f',
        },
        accent: {
          400: '#f09050',
          500: '#e26a1f',
          600: '#c4591a',
        },
      },
      fontFamily: {
        display: ['"Playfair Display"', 'Georgia', 'serif'],
        body:    ['"Inter"', 'system-ui', 'sans-serif'],
      },
      borderRadius: {
        '4xl': '2rem',
      },
      boxShadow: {
        'card':  '0 2px 12px 0 rgba(0,0,0,.08)',
        'card-hover': '0 8px 30px 0 rgba(0,0,0,.14)',
        'glass': '0 8px 32px 0 rgba(31,110,67,.12)',
      },
      typography: (theme) => ({
        DEFAULT: {
          css: {
            color: theme('colors.slate.700'),
            'h1,h2,h3,h4': { fontFamily: '"Playfair Display", Georgia, serif' },
            a: { color: theme('colors.brand.600') },
          },
        },
        invert: {
          css: { color: theme('colors.slate.300') },
        },
      }),
    },
  },
  plugins: [
    require('@tailwindcss/forms'),
    require('@tailwindcss/typography'),
  ],
};
