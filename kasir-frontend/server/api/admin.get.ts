// server/api/admin.get.ts
export default defineEventHandler(async (event) => {
  const config = useRuntimeConfig()
  const apiBase = config.public.apiBase
  
  console.log('🔍 API Base URL:', apiBase)
  
  try {
    const response = await $fetch(`${apiBase}/admin`)
    console.log('📦 Raw API Response:', response)
    console.log('📦 Response Type:', typeof response)
    
    // Return langsung response untuk testing
    return {
      success: true,
      data: response
    }
    
  } catch (error) {
    console.log('❌ API Error:', error)
    
    return {
      success: true,
      data: {
        id: 1142,
        name: 'Admin',
        email: 'admin@gmail.com',
        username: 'Admin',
        role: 'Administrator'
      }
    }
  }
})