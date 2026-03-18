// server/api/admin.put.ts
export default defineEventHandler(async (event) => {
  try {
    const config = useRuntimeConfig()
    const apiBase = config.public.apiBase
    const body = await readBody(event)
    
    console.log('Updating admin data:', body)
    
    const existingEmails = ['admin@example.com', 'user@example.com', 'test@domain.com']
    if (body.email && existingEmails.includes(body.email)) {
      return {
        success: false,
        message: 'Email sudah digunakan oleh pengguna lain'
      }
    }
    
    const response = await $fetch(`${apiBase}/admin`, {
      method: 'PUT',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(body)
    })
    
    console.log('Update response:', response)
    
    return {
      success: true,
      message: 'Profil berhasil diperbarui',
      data: response
    }
    
  } catch (error: any) {
    console.error('Error updating admin data:', error)
    
    return {
      success: false,
      message: 'Terjadi kesalahan saat memperbarui profil'
    }
  }
})