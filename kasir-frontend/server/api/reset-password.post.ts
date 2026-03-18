// server/api/reset-password.post.ts
export default defineEventHandler(async (event) => {
  try {
    const body = await readBody(event)
    
    console.log('📧 Reset password request received:', body)

    // Validasi input
    if (!body.email || !body.newPassword || !body.confirm_password) {
      return {
        success: false,
        message: 'Semua field harus diisi'
      }
    }

    const email = String(body.email).toLowerCase().trim()
    const newPassword = String(body.newPassword)
    const confirmPassword = String(body.confirm_password)

    // Validasi password
    if (newPassword.length < 6) {
      return {
        success: false,
        message: 'Password minimal 6 karakter'
      }
    }

    if (newPassword.length > 10) {
      return {
        success: false,
        message: 'Password maksimal 10 karakter'
      }
    }

    if (newPassword !== confirmPassword) {
      return {
        success: false,
        message: 'Password dan konfirmasi password tidak cocok'
      }
    }

    console.log('🔄 Mengirim request ke Laravel backend...')

    // ✅ KIRIM REQUEST KE LARAVEL BACKEND
    const laravelResponse = await $fetch('http://localhost:8080/api/reset-password', {
      method: 'POST',
      body: {
        email: email,
        newPassword: newPassword,
        confirm_password: confirmPassword
      },
      timeout: 10000 // 10 second timeout
    }).catch((error) => {
      console.error('🚨 Error calling Laravel API:', error)
      throw new Error('Tidak dapat terhubung ke server. Pastikan backend Laravel berjalan.')
    })

    console.log('✅ Response dari Laravel:', laravelResponse)

    return laravelResponse

  } catch (error: any) {
    console.error('🚨 Reset password error:', error)
    
    // Handle error dari Laravel
    if (error.data) {
      return error.data
    }
    
    // Handle connection errors
    if (error.message?.includes('connect') || error.message?.includes('timeout')) {
      return {
        success: false,
        message: 'Tidak dapat terhubung ke server. Pastikan backend Laravel berjalan di port 8080.'
      }
    }
    
    return {
      success: false,
      message: error.message || 'Terjadi kesalahan server. Silakan coba lagi.'
    }
  }
})