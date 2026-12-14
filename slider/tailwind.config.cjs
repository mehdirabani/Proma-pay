module.exports = {
  content: [
    './slider/index.html',
    './slider/presentation.html',
    './slider/assets/js/**/*.js',
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Yekan Bakh', 'Tahoma', 'sans-serif'],
      },
      colors: {
        ink: '#17182f',
        violet: '#6d5ce8',
        'violet-deep': '#5040c7',
        lilac: '#eeeafd',
        paper: '#f7f7fb',
        line: '#e8e8f0',
        mint: '#d9f4e8',
      },
      boxShadow: {
        soft: '0 24px 80px rgba(28, 25, 72, .12)',
      },
    },
  },
  plugins: [],
};
