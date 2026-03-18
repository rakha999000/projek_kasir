// composables/useAuth.ts
interface Admin {
  id: number
  email: string
  username: string
  level: 'super_admin' | 'kasir'
  status?: 'on' | 'off' | 'blokir'
  gambar?: string
  login_attemps?: number
}

interface AuthResponse {
  success: boolean
  message?: string
  data?: Admin
  token?: string
}

export const useAuth = () => {
  const user = useState<Admin | null>('user', () => null)
  const isAuthenticated = useState<boolean>('isAuthenticated', () => false)
  const loading = useState<boolean>('authLoading', () => false)
  const token = useState<string | null>('token', () => null)

  // ✅ UBAH PARAMETER DARI USERNAME KE EMAIL
  const login = async (credentials: { email: string; password: string; level?: string }): Promise<AuthResponse> => {
    try {
      loading.value = true
      console.log('🔄 Starting login process...', credentials)
      
      const config = useRuntimeConfig()
      const apiBase = config.public.apiBase
      
      // ✅ UBAH BODY UNTUK MENGIRIM EMAIL
      const response = await $fetch(`${apiBase}/login`, {
        method: 'POST',
        body: {
          email: credentials.email, // ✅ UBAH INI
          password: credentials.password,
          level: credentials.level
        },
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        }
      })

      console.log('✅ Login API response:', response)

      if (response && typeof response === 'object') {
        const responseData = response as any
        
        if (responseData.success) {
          // PERBAIKAN: Handle struktur response yang berbeda
          let adminData, authToken
          
          // Cek berbagai kemungkinan struktur response
          if (responseData.data && responseData.data.user) {
            adminData = responseData.data.user
            authToken = responseData.data.token
          } else if (responseData.admin) {
            adminData = responseData.admin
            authToken = responseData.token
          } else if (responseData.data) {
            adminData = responseData.data
            authToken = responseData.token || responseData.data.token
          } else {
            adminData = responseData
            authToken = responseData.token
          }
          
          if (adminData && adminData.id && authToken) {
            // PERBAIKAN: Validasi level yang dipilih dengan level di database
            const selectedLevel = credentials.level
            const actualLevel = adminData.level
            
            console.log('🔍 Level validation:', {
              selected: selectedLevel,
              actual: actualLevel
            })
            
            // Validasi: level yang dipilih harus sama dengan level di database
            if (selectedLevel && selectedLevel !== actualLevel) {
              console.log('❌ Level mismatch')
              return { 
                success: false, 
                message: `Level tidak sesuai. Akun ini adalah ${formatLevelDisplay(actualLevel)}` 
              }
            }
            
            // Update state dengan type yang benar
            const userData: Admin = {
              id: adminData.id,
              email: adminData.email,
              username: adminData.username,
              level: adminData.level,
              status: adminData.status,
              gambar: adminData.gambar,
              login_attemps: adminData.login_attemps
            }
            
            // Update semua state secara synchronous
            user.value = userData
            isAuthenticated.value = true
            token.value = authToken
            
            // Save to localStorage
            if (process.client) {
              localStorage.setItem('admin_user', JSON.stringify(userData))
              localStorage.setItem('auth_token', authToken)
              localStorage.setItem('isAuthenticated', 'true')
              localStorage.setItem('user_level', adminData.level)
              console.log('💾 Data saved to localStorage')
            }
            
            console.log('✅ Login successful, state updated:', userData)
            return { 
              success: true, 
              data: userData,
              token: authToken
            }
          } else {
            console.error('❌ Missing admin data or token in response')
            return { 
              success: false, 
              message: 'Data user atau token tidak ditemukan dalam response' 
            }
          }
        }
        
        return { 
          success: false, 
          message: responseData.message || 'Login gagal' 
        }
      }
      
      return { success: false, message: 'Format response tidak valid' }
      
    } catch (error: any) {
      console.error('❌ Login error:', error)
      
      // ✅ PERBAIKAN: Handle error response dengan lebih baik
      let errorMessage = 'Terjadi kesalahan saat login'
      
      if (error.data) {
        if (error.data.message) {
          errorMessage = error.data.message
        } else if (error.data.errors) {
          // Handle validation errors
          const firstError = Object.values(error.data.errors)[0] as string[]
          errorMessage = firstError[0] || 'Terjadi kesalahan validasi'
        }
      } else if (error.message) {
        errorMessage = error.message
      }
      
      return { 
        success: false, 
        message: errorMessage
      }
    } finally {
      loading.value = false
    }
  }

  const logout = async (): Promise<void> => {
    try {
      const config = useRuntimeConfig()
      const apiBase = config.public.apiBase
      const currentToken = token.value || (process.client ? localStorage.getItem('auth_token') : null)
      
      if (currentToken) {
        await $fetch(`${apiBase}/logout`, { 
          method: 'POST',
          headers: {
            'Authorization': `Bearer ${currentToken}`,
            'Content-Type': 'application/json'
          }
        })
      }
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      // Clear semua state
      user.value = null
      isAuthenticated.value = false
      token.value = null
      
      if (process.client) {
        localStorage.removeItem('admin_user')
        localStorage.removeItem('auth_token')
        localStorage.removeItem('isAuthenticated')
        localStorage.removeItem('user_level')
        localStorage.removeItem('just_logged_in')
        localStorage.removeItem('login_time')
      }
      
      await navigateTo('/auth/login')
    }
  }

  const checkAuth = (): void => {
    if (process.client) {
      const savedUser = localStorage.getItem('admin_user')
      const savedToken = localStorage.getItem('auth_token')
      const savedAuth = localStorage.getItem('isAuthenticated')
      
      if (savedUser && savedToken && savedAuth === 'true') {
        try {
          const userData = JSON.parse(savedUser)
          
          // ✅ VALIDASI DATA USER SEBELUM MENYIMPAN
          if (userData && userData.id && userData.email && userData.level) {
            user.value = userData
            token.value = savedToken
            isAuthenticated.value = true
            console.log('🔐 Auth restored from localStorage:', userData.email)
          } else {
            console.error('❌ Invalid user data in localStorage')
            clearAuthData()
          }
        } catch (error) {
          console.error('Error parsing saved user data:', error)
          clearAuthData()
        }
      }
    }
  }

  const clearAuthData = (): void => {
    user.value = null
    isAuthenticated.value = false
    token.value = null
    
    if (process.client) {
      localStorage.removeItem('admin_user')
      localStorage.removeItem('auth_token')
      localStorage.removeItem('isAuthenticated')
      localStorage.removeItem('user_level')
      localStorage.removeItem('just_logged_in')
      localStorage.removeItem('login_time')
    }
  }

  const initAuth = (): void => {
    checkAuth()
  }

  // Helper function untuk format level display
  const formatLevelDisplay = (level: string): string => {
    return level === 'super_admin' ? 'Super Admin' : 'Kasir'
  }

  // ✅ TAMBAHKAN METHOD UNTUK CHECK PERMISSIONS
  const hasPermission = (permission: string): boolean => {
    if (!user.value) return false
    
    const permissions = {
      super_admin: [
        'manage_admins',
        'manage_kasir', 
        'manage_products',
        'manage_categories',
        'view_reports',
        'manage_transactions',
        'approve_registrations'
      ],
      kasir: [
        'manage_transactions'
      ]
    }
    
    return permissions[user.value.level]?.includes(permission) || false
  }

  // ✅ TAMBAHKAN METHOD UNTUK GET USER INFO
  const getUserInfo = () => {
    return user.value
  }

  // ✅ TAMBAHKAN METHOD UNTUK CHECK IF USER IS SUPER ADMIN
  const isSuperAdmin = (): boolean => {
    return user.value?.level === 'super_admin'
  }

  // ✅ TAMBAHKAN METHOD UNTUK CHECK IF USER IS KASIR
  const isKasir = (): boolean => {
    return user.value?.level === 'kasir'
  }

  // ✅ TAMBAHKAN METHOD UNTUK REFRESH USER DATA
  const refreshUserData = async (): Promise<boolean> => {
    try {
      const config = useRuntimeConfig()
      const apiBase = config.public.apiBase
      const currentToken = token.value || (process.client ? localStorage.getItem('auth_token') : null)
      
      if (!currentToken || !user.value) {
        return false
      }
      
      const response = await $fetch(`${apiBase}/admin/current`, {
        method: 'GET',
        headers: {
          'Authorization': `Bearer ${currentToken}`,
          'Content-Type': 'application/json'
        }
      })
      
      if (response && (response as any).success && (response as any).data) {
        const userData = (response as any).data as Admin
        user.value = userData
        
        // Update localStorage
        if (process.client) {
          localStorage.setItem('admin_user', JSON.stringify(userData))
        }
        
        console.log('✅ User data refreshed:', userData.email)
        return true
      }
      
      return false
    } catch (error) {
      console.error('Error refreshing user data:', error)
      return false
    }
  }

  return {
    user: readonly(user),
    isAuthenticated: readonly(isAuthenticated),
    loading: readonly(loading),
    token: readonly(token),
    login,
    logout,
    checkAuth,
    initAuth,
    formatLevelDisplay,
    hasPermission,
    getUserInfo,
    isSuperAdmin,
    isKasir,
    refreshUserData,
    clearAuthData
  }
}