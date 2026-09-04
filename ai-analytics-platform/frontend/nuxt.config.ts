export default defineNuxtConfig({
  compatibilityDate: '2026-09-01',
  devtools: { enabled: false },
  modules: ['@nuxtjs/tailwindcss'],
  app: {
    // Раньше свой порт (3000); теперь за тем же nginx, что и Laravel (8090),
    // под этим префиксом - см. analytic-new/docker/nginx.conf. baseURL
    // должен совпадать с location в nginx один в один.
    baseURL: '/ai-analytics/',
    head: {
      title: 'AI-Аналитика',
      meta: [{ name: 'viewport', content: 'width=device-width, initial-scale=1' }],
    },
  },
  nitro: {
    preset: 'node-server',
  },
})
