export default defineNuxtConfig({
  compatibilityDate: '2026-09-01',
  devtools: { enabled: false },
  modules: ['@nuxtjs/tailwindcss'],
  app: {
    head: {
      title: 'AI-Аналитика',
      meta: [{ name: 'viewport', content: 'width=device-width, initial-scale=1' }],
    },
  },
  runtimeConfig: {
    // Только на сервере (Nuxt server route) - в браузер не попадает.
    // Core API (analytic-new/Laravel) маршрутизирует в n8n и пишет историю -
    // фронт больше не ходит в n8n напрямую (см. п.2 ТЗ).
    laravelApiBaseUrl: process.env.LARAVEL_API_BASE_URL || 'http://webserver/api',
  },
  nitro: {
    preset: 'node-server',
  },
})
