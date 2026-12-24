/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    './views/**/*.php',
    './app/**/*.php',          // stat_card() construit des classes dans functions.php
    './public/assets/js/**/*.js'
  ],
  theme: {
    extend: {
      fontFamily: { sans: ['Montserrat', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
      colors: {
        navy: { 50:'#eef2f9',100:'#d9e2f1',200:'#b3c5e3',300:'#86a1cf',400:'#5a7bb8',500:'#3a5c9c',600:'#2b4880',700:'#1f3666',800:'#16294f',900:'#0f1d3a',950:'#0a1428' },
        gold: { 50:'#fdf9ec',100:'#faf0c9',200:'#f5e08f',300:'#eecb54',400:'#e5b52b',500:'#c9971c',600:'#a77616',700:'#845815' }
      }
    }
  }
};