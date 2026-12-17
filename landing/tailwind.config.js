/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./index.html', './assets/js/**/*.js'],
  theme: {
    extend: {
      colors: {
        proma: {
          ink: '#20133f',
          purple: '#6c43d9',
          lilac: '#eee8ff',
          paper: '#f8f7fb',
          mint: '#dff7ed'
        }
      },
      fontFamily: {
        yekan: ['YekanBakh', 'Tahoma', 'sans-serif']
      },
      boxShadow: {
        soft: '0 20px 60px rgba(35, 20, 72, .10)'
      }
    }
  },
  plugins: []
};