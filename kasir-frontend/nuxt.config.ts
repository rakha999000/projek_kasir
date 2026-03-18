// nuxt.config.ts
export default defineNuxtConfig({
  runtimeConfig: {
    public: {
      apiBase: process.env.API_BASE_URL || 'http://localhost:8080/api'
    }
  },
  
  modules: [
    '@nuxt/ui',
    'nuxt-lucide-icons'
  ],
  
  compatibilityDate: '2025-11-16',
  
  devServer: {
    port: 3000
  },
  
  // TAMBAHKAN INI SAJA (route rules untuk profile)
  routeRules: {
    '/profile': { ssr: false }
  }
})