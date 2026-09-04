/** @type {import('tailwindcss').Config} */
export default {
  // По умолчанию Tailwind переключает dark: по prefers-color-scheme (media),
  // а не по классу - кнопка-переключатель темы в app.vue ставит класс .dark
  // на <html>, но без этой настройки Tailwind его просто игнорировал.
  darkMode: 'class',
  content: [
    './app.vue',
    './components/**/*.vue',
    './pages/**/*.vue',
    './layouts/**/*.vue',
  ],
}
