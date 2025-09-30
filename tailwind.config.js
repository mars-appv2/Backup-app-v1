module.exports = {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
    './resources/**/*.vue',
  ],
  theme: {
    extend: {
      colors: {
        'primary': 'var(--primary)',
        'primary-hover': 'var(--primary-hover)',
        'background': 'var(--background)',
        'foreground': 'var(--foreground)',
        'panel': 'var(--panel)',
        'panel-hover': 'var(--panel-hover)',
        'line': 'var(--line)',
        'muted': 'var(--muted)',
        'success': 'var(--success)',
        'warning': 'var(--warning)',
        'danger': 'var(--danger)',
      },
    },
  },
  plugins: [
    require('@tailwindcss/forms'),
  ],
}