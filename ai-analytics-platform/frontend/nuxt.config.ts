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
    n8nWebhookUrl: process.env.N8N_WEBHOOK_BASE_URL || 'http://n8n:5678/webhook/ask',
  },
  nitro: {
    preset: 'node-server',
  },
})
