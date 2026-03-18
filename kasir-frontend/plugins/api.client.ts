// plugins/api.client.ts
interface ApiResponse<T = any> {
  success: boolean
  message: string
  data?: T
  errors?: any
}

// Interface untuk response login yang sesuai dengan backend
interface LoginData {
  user: {
    id: number
    username: string
    email: string
    level: 'super_admin' | 'kasir'
    gambar: string
    status: string
  }
  token: string
}

// LoginResponse extends ApiResponse dengan type yang tepat
interface LoginResponse extends ApiResponse<LoginData> {}

interface Admin {
  id: number
  username: string
  email: string
  level: 'super_admin' | 'kasir'
  status: string
  gambar: string
  login_attemps?: number
}

interface Kategori {
  id: number
  kategori: string
  gambar: string | null
  created_at: string
  updated_at: string
}

interface Produk {
  id_produk: number
  nama_produk: string
  stok: number
  modal: string
  harga_jual: string
  keuntungan: number
  fid_kategori: number
  gambar: string | null
  deskripsi: string | null
  ketersediaan: 'tersedia' | 'tidak_tersedia'
  estimasi: 'langsung_ambil' | '7_hari_kerja'
  created_at: string
  updated_at: string
}

interface Transaksi {
  id_transaksi: number
  tanggal_pembelian: string
  total_harga: string
  fid_admin: number
  fid_produk: number
  detail: string
  total_keuntungan: string
  created_at: string
  updated_at: string
}

export default defineNuxtPlugin(() => {
  const config = useRuntimeConfig()
  const apiBase = config.public.apiBase
  
  // Headers default
  const defaultHeaders = {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
  
  // Fungsi untuk mendapatkan headers dengan auth token dan admin info
  const getAuthHeaders = () => {
    const headers: any = { ...defaultHeaders }

    if (process.client) {
      const token = localStorage.getItem('auth_token')
      if (token) {
        headers['Authorization'] = `Bearer ${token}`
      }

      // Tambahkan header admin info untuk transaksi
      const adminData = JSON.parse(localStorage.getItem('admin_data') || '{}')
      if (adminData.id) {
        headers['X-Admin-ID'] = adminData.id.toString()
        headers['X-Admin-Username'] = adminData.username || 'Kasir'
        headers['X-Admin-Level'] = adminData.level || 'kasir'
      }
    }

    return headers
  }

  // Helper function untuk handle response
  const handleResponse = (response: any, defaultMessage: string) => {
    if (response.success !== undefined) {
      return {
        success: response.success,
        message: response.message || defaultMessage,
        data: response.data,
        errors: response.errors
      }
    }
    
    if (Array.isArray(response)) {
      return {
        success: true,
        message: defaultMessage,
        data: response
      }
    }
    
    if (response.data !== undefined) {
      return {
        success: true,
        message: response.message || defaultMessage,
        data: response.data
      }
    }
    
    return {
      success: true,
      message: defaultMessage,
      data: response
    }
  }

  // Helper function untuk handle error
  const handleError = (error: any, defaultMessage: string) => {
    console.error('API Error:', error)
    
    return {
      success: false,
      message: error.data?.message || error.message || defaultMessage,
      errors: error.data?.errors
    }
  }
  
  const api = {
    // ==================== AUTH ENDPOINTS ====================
    
    /**
     * Login user
     */
    async login(credentials: { username: string; password: string }): Promise<LoginResponse> {
      try {
        console.log('🔐 API Login attempt:', { 
          username: credentials.username 
        })
        
        const response = await $fetch(`${apiBase}/login`, {
          method: 'POST',
          body: credentials,
          headers: defaultHeaders
        }) as any

        console.log('✅ API Login response:', response)

        // Handle response structure dari Laravel
        if (response.success) {
          return {
            success: true,
            message: response.message || 'Login berhasil',
            data: response.data
          } as LoginResponse
        } else {
          return {
            success: false,
            message: response.message || 'Login gagal',
            errors: response.errors
          } as LoginResponse
        }
      } catch (error: any) {
        console.error('❌ API Login error:', error)
        return {
          success: false,
          message: error.data?.message || error.message || 'Terjadi kesalahan saat login',
          errors: error.data?.errors
        } as LoginResponse
      }
    },
    
    /**
     * Logout user
     */
    async logout(): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/logout`, {
          method: 'POST',
          headers: getAuthHeaders()
        }) as any

        return {
          success: true,
          message: response.message || 'Logout berhasil'
        }
      } catch (error: any) {
        console.error('Logout error:', error)
        return {
          success: false,
          message: error.data?.message || error.message || 'Terjadi kesalahan saat logout'
        }
      }
    },
    
    /**
     * Reset password - SESUAI DENGAN BACKEND LARAVEL
     */
    async resetPassword(data: { 
      email: string; 
      newPassword: string;
      confirm_password: string 
    }): Promise<ApiResponse> {
      try {
        console.log('🔄 API Reset password attempt:', { 
          email: data.email,
          password_length: data.newPassword.length,
          data_sent: data
        })
        
        // ✅ Format data SESUAI dengan backend Laravel (camelCase untuk newPassword)
        const requestData = {
          email: data.email,
          newPassword: data.newPassword,
          confirm_password: data.confirm_password
        }
        
        const response = await $fetch(`${apiBase}/reset-password`, {
          method: 'POST',
          body: requestData,
          headers: defaultHeaders
        }) as any

        console.log('✅ API Reset password response:', response)

        if (response.success) {
          return {
            success: true,
            message: response.message || 'Password berhasil direset'
          }
        } else {
          // Jika ada validation errors dari Laravel, tampilkan detailnya
          let errorMessage = response.message || 'Gagal reset password'
          
          if (response.errors) {
            const errorDetails = Object.values(response.errors).flat().join(', ')
            errorMessage += `: ${errorDetails}`
          }
          
          return {
            success: false,
            message: errorMessage,
            errors: response.errors
          }
        }
      } catch (error: any) {
        console.error('❌ API Reset password error:', error)
        
        // Debug detail error
        console.log('🔍 Error details:', {
          status: error.status,
          statusText: error.statusText,
          data: error.data,
          message: error.message
        })
        
        return {
          success: false,
          message: error.data?.message || error.message || 'Terjadi kesalahan saat reset password',
          errors: error.data?.errors
        }
      }
    },

    /**
     * Check registration status
     */
    async checkRegistrationStatus(): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/check-registration-status`, {
          method: 'POST',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Status registrasi berhasil dicek')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengecek status registrasi')
      }
    },

    /**
     * Register new account
     */
    async register(data: {
      username: string;
      email: string;
      password: string;
      level: 'kasir';
    }): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/register`, {
          method: 'POST',
          body: data,
          headers: defaultHeaders
        }) as any

        return handleResponse(response, 'Registrasi berhasil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat registrasi')
      }
    },

    /**
     * Check account status
     */
    async checkAccountStatus(data: { email: string }): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/check-account-status`, {
          method: 'POST',
          body: data,
          headers: defaultHeaders
        }) as any

        return handleResponse(response, 'Status akun berhasil dicek')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengecek status akun')
      }
    },

    /**
     * Unblock account
     */
    async unblockAccount(data: { email: string }): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/unblock-account`, {
          method: 'POST',
          body: data,
          headers: defaultHeaders
        }) as any

        return handleResponse(response, 'Akun berhasil dibuka')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat membuka akun')
      }
    },
    
    // ==================== ADMIN CRUD ENDPOINTS ====================
    
    /**
     * Get all admins
     */
    async getAdmins(): Promise<ApiResponse<Admin[]>> {
      try {
        const response = await $fetch(`${apiBase}/admin`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data admin berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data admin')
      }
    },
    
    /**
     * Get admin by ID
     */
    async getAdminById(id: number): Promise<ApiResponse<Admin>> {
      try {
        const response = await $fetch(`${apiBase}/admin/${id}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data admin berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data admin')
      }
    },
    
    /**
     * Create new admin
     */
    async createAdmin(data: Partial<Admin> & { password: string }): Promise<ApiResponse<Admin>> {
      try {
        const response = await $fetch(`${apiBase}/admin`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Admin berhasil dibuat')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat membuat admin')
      }
    },
    
    /**
     * Update admin
     */
    async updateAdmin(id: number, data: Partial<Admin>): Promise<ApiResponse<Admin>> {
      try {
        const response = await $fetch(`${apiBase}/admin/${id}`, {
          method: 'PUT',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Admin berhasil diupdate')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat update admin')
      }
    },
    
    /**
     * Delete admin
     */
    async deleteAdmin(id: number): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/admin/${id}`, {
          method: 'DELETE',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Admin berhasil dihapus')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat hapus admin')
      }
    },
    
    /**
     * Activate admin
     */
    async activateAdmin(id: number): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/admin/${id}/activate`, {
          method: 'PUT',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Admin berhasil diaktifkan')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat aktivasi admin')
      }
    },
    
    /**
     * Deactivate admin
     */
    async deactivateAdmin(id: number): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/admin/${id}/deactivate`, {
          method: 'PUT',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Admin berhasil dinonaktifkan')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat deaktivasi admin')
      }
    },
    
    /**
     * Block admin
     */
    async blockAdmin(id: number): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/admin/${id}/block`, {
          method: 'PUT',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Admin berhasil diblokir')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat memblokir admin')
      }
    },
    
    /**
     * Reset password admin by ID
     */
    async resetAdminPassword(id: number, data: { 
      new_password: string; 
      confirm_password: string 
    }): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/admin/${id}/reset-password`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Password admin berhasil direset')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat reset password admin')
      }
    },

    /**
     * Get pending registrations
     */
    async getPendingRegistrations(): Promise<ApiResponse<Admin[]>> {
      try {
        const response = await $fetch(`${apiBase}/admin/registrations/pending`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data registrasi pending berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data registrasi pending')
      }
    },

    /**
     * Get registration stats
     */
    async getRegistrationStats(): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/admin/registrations/stats`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Statistik registrasi berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil statistik registrasi')
      }
    },

    /**
     * Approve registration
     */
    async approveRegistration(id: number): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/admin/registrations/${id}/approve`, {
          method: 'POST',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Registrasi berhasil disetujui')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat menyetujui registrasi')
      }
    },

    /**
     * Reject registration
     */
    async rejectRegistration(id: number): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/admin/registrations/${id}/reject`, {
          method: 'POST',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Registrasi berhasil ditolak')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat menolak registrasi')
      }
    },
    
    // ==================== PROFILE ENDPOINTS ====================

    /**
     * Update profile (untuk kasir dan admin) - GUNAKAN ROUTE YANG BISA DIAKSES KASIR
     */
    async updateProfile(data: {
      id: number
      username: string
      email: string
      gambar?: string
      status?: string
    }): Promise<ApiResponse<Admin>> {
      try {
        console.log('🔄 API Update profile attempt:', { 
          id: data.id,
          username: data.username,
          email: data.email
        })
        
        // ✅ COBA ROUTE YANG BERBEDA untuk menghindari permission issues
        let response;
        
        try {
          // Coba route /profile/update terlebih dahulu
          response = await $fetch(`${apiBase}/profile/update`, {
            method: 'POST',
            body: data,
            headers: getAuthHeaders()
          }) as any;
          console.log('✅ Success using /profile/update route');
        } catch (error: any) {
          console.log('⚠️ /profile/update failed, trying /admin/update-profile');
          // Fallback ke route admin
          response = await $fetch(`${apiBase}/admin/update-profile`, {
            method: 'POST',
            body: data,
            headers: getAuthHeaders()
          }) as any;
          console.log('✅ Success using /admin/update-profile route');
        }

        console.log('✅ API Update profile response:', response)

        if (response.success) {
          return {
            success: true,
            message: response.message || 'Profil berhasil diperbarui',
            data: response.data
          }
        } else {
          return {
            success: false,
            message: response.message || 'Gagal memperbarui profil',
            errors: response.errors
          }
        }
      } catch (error: any) {
        console.error('❌ API Update profile error:', error)
        return {
          success: false,
          message: error.data?.message || error.message || 'Terjadi kesalahan saat memperbarui profil',
          errors: error.data?.errors
        }
      }
    },

    /**
     * Change password (untuk kasir dan admin) - GUNAKAN ROUTE YANG BISA DIAKSES KASIR
     */
    async changePassword(data: {
      id: number
      oldPassword: string
      newPassword: string
      confirmPassword: string
    }): Promise<ApiResponse> {
      try {
        console.log('🔄 API Change password attempt:', { 
          id: data.id,
          oldPassword_length: data.oldPassword.length,
          newPassword_length: data.newPassword.length
        })
        
        // ✅ COBA ROUTE YANG BERBEDA untuk menghindari permission issues
        let response;
        
        try {
          // Coba route /profile/change-password terlebih dahulu
          response = await $fetch(`${apiBase}/profile/change-password`, {
            method: 'POST',
            body: {
              id: data.id,
              old_password: data.oldPassword,
              new_password: data.newPassword,
              confirm_password: data.confirmPassword
            },
            headers: getAuthHeaders()
          }) as any;
          console.log('✅ Success using /profile/change-password route');
        } catch (error: any) {
          console.log('⚠️ /profile/change-password failed, trying /admin/change-password');
          // Fallback ke route admin
          response = await $fetch(`${apiBase}/admin/change-password`, {
            method: 'POST',
            body: {
              id: data.id,
              old_password: data.oldPassword,
              new_password: data.newPassword,
              confirm_password: data.confirmPassword
            },
            headers: getAuthHeaders()
          }) as any;
          console.log('✅ Success using /admin/change-password route');
        }

        console.log('✅ API Change password response:', response)

        if (response.success) {
          return {
            success: true,
            message: response.message || 'Password berhasil diubah'
          }
        } else {
          return {
            success: false,
            message: response.message || 'Gagal mengubah password',
            errors: response.errors
          }
        }
      } catch (error: any) {
        console.error('❌ API Change password error:', error)
        return {
          success: false,
          message: error.data?.message || error.message || 'Terjadi kesalahan saat mengubah password',
          errors: error.data?.errors
        }
      }
    },

    /**
     * Upload photo profile - GUNAKAN ROUTE YANG BISA DIAKSES KASIR
     */
    async uploadPhoto(id: number, imageData: string): Promise<ApiResponse<{ gambar: string }>> {
      try {
        console.log('🔄 API Upload photo attempt:', { id })
        
        // ✅ COBA ROUTE YANG BERBEDA untuk menghindari permission issues
        let response;
        
        try {
          // Coba route /profile/upload-photo terlebih dahulu
          response = await $fetch(`${apiBase}/profile/upload-photo`, {
            method: 'POST',
            body: {
              id: id,
              gambar: imageData
            },
            headers: getAuthHeaders()
          }) as any;
          console.log('✅ Success using /profile/upload-photo route');
        } catch (error: any) {
          console.log('⚠️ /profile/upload-photo failed, trying /admin/upload-photo');
          // Fallback ke route admin
          response = await $fetch(`${apiBase}/admin/upload-photo`, {
            method: 'POST',
            body: {
              id: id,
              gambar: imageData
            },
            headers: getAuthHeaders()
          }) as any;
          console.log('✅ Success using /admin/upload-photo route');
        }

        console.log('✅ API Upload photo response:', response)

        if (response.success) {
          return {
            success: true,
            message: response.message || 'Foto berhasil diupload',
            data: response.data
          }
        } else {
          return {
            success: false,
            message: response.message || 'Gagal upload foto',
            errors: response.errors
          }
        }
      } catch (error: any) {
        console.error('❌ API Upload photo error:', error)
        return {
          success: false,
          message: error.data?.message || error.message || 'Terjadi kesalahan saat upload foto',
          errors: error.data?.errors
        }
      }
    },

    /**
     * Get current admin profile - GUNAKAN ROUTE YANG BISA DIAKSES KASIR
     */
    async getCurrentAdmin(): Promise<ApiResponse<Admin>> {
      try {
        // ✅ COBA ROUTE YANG BERBEDA untuk menghindari permission issues
        let response;
        
        try {
          // Coba route /profile/current terlebih dahulu
          response = await $fetch(`${apiBase}/profile/current`, {
            headers: getAuthHeaders()
          }) as any;
          console.log('✅ Success using /profile/current route');
        } catch (error: any) {
          console.log('⚠️ /profile/current failed, trying /admin/current');
          // Fallback ke route admin
          response = await $fetch(`${apiBase}/admin/current`, {
            headers: getAuthHeaders()
          }) as any;
          console.log('✅ Success using /admin/current route');
        }

        return handleResponse(response, 'Data admin berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data admin')
      }
    },

    /**
     * Get profile by ID
     */
    async getProfile(id: number): Promise<ApiResponse<Admin>> {
      try {
        const response = await $fetch(`${apiBase}/get-profile/${id}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data profil berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data profil')
      }
    },

    /**
     * Update profile simple
     */
    async updateProfileSimple(data: {
      id: number
      username: string
      email: string
    }): Promise<ApiResponse<Admin>> {
      try {
        const response = await $fetch(`${apiBase}/update-profile-simple`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Profil berhasil diperbarui')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat memperbarui profil')
      }
    },
    
    // ==================== KATEGORI CRUD ENDPOINTS ====================
    
    /**
     * Get all kategori
     */
    async getKategori(): Promise<ApiResponse<Kategori[]>> {
      try {
        const response = await $fetch(`${apiBase}/kategori`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data kategori berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data kategori')
      }
    },
    
    /**
     * Get kategori by ID
     */
    async getKategoriById(id: number): Promise<ApiResponse<Kategori>> {
      try {
        const response = await $fetch(`${apiBase}/kategori/${id}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data kategori berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data kategori')
      }
    },
    
    /**
     * Create new kategori
     */
    async createKategori(data: { kategori: string; gambar?: string }): Promise<ApiResponse<Kategori>> {
      try {
        const response = await $fetch(`${apiBase}/kategori`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Kategori berhasil dibuat')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat membuat kategori')
      }
    },
    
    /**
     * Update kategori
     */
    async updateKategori(id: number, data: { kategori: string; gambar?: string }): Promise<ApiResponse<Kategori>> {
      try {
        // Gunakan endpoint yang sesuai dengan route Laravel Anda
        const response = await $fetch(`${apiBase}/kategori/${id}/update`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Kategori berhasil diupdate')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat update kategori')
      }
    },
    
    /**
     * Delete kategori
     */
    async deleteKategori(id: number): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/kategori/${id}`, {
          method: 'DELETE',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Kategori berhasil dihapus')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat hapus kategori')
      }
    },
    
    // ==================== PRODUK CRUD ENDPOINTS ====================
    
    /**
     * Get all produk
     */
    async getProduk(): Promise<ApiResponse<Produk[]>> {
      try {
        const response = await $fetch(`${apiBase}/produk`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data produk berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data produk')
      }
    },
    
    /**
     * Get produk by ID
     */
    async getProdukById(id: number): Promise<ApiResponse<Produk>> {
      try {
        const response = await $fetch(`${apiBase}/produk/${id}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data produk berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data produk')
      }
    },
    
    /**
     * Create new produk
     */
    async createProduk(data: Partial<Produk> & { gambar?: string }): Promise<ApiResponse<Produk>> {
      try {
        const response = await $fetch(`${apiBase}/produk`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Produk berhasil dibuat')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat membuat produk')
      }
    },
    
    /**
     * Update produk
     */
    async updateProduk(id: number, data: Partial<Produk> & { gambar?: string }): Promise<ApiResponse<Produk>> {
      try {
        const response = await $fetch(`${apiBase}/produk/${id}/update`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Produk berhasil diupdate')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat update produk')
      }
    },
    
    /**
     * Delete produk
     */
    async deleteProduk(id: number): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/produk/${id}`, {
          method: 'DELETE',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Produk berhasil dihapus')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat hapus produk')
      }
    },
    
    // ==================== TRANSAKSI ENDPOINTS ====================
    
    /**
     * Get all transaksi
     */
    async getTransaksi(): Promise<ApiResponse<Transaksi[]>> {
      try {
        const response = await $fetch(`${apiBase}/transaksi`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data transaksi berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data transaksi')
      }
    },
    
    /**
     * Get transaksi by ID
     */
    async getTransaksiById(id: number): Promise<ApiResponse<Transaksi>> {
      try {
        const response = await $fetch(`${apiBase}/transaksi/${id}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data transaksi berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data transaksi')
      }
    },
    
    /**
     * Create new transaksi - SESUAI DENGAN STRUKTUR DATABASE ANDA
     */
    async createTransaksi(data: {
      tanggal_pembelian: string      // Format: YYYY-MM-DD
      total_harga: string            // varchar(255) - harus string
      fid_admin: number              // int(11) - ID admin/kasir
      detail: string                 // varchar(255) - JSON string
      total_keuntungan: string       // varchar(255) - harus string
      fid_produk: number             // int(11) - ID produk (ambil dari item pertama)
    }): Promise<ApiResponse<Transaksi>> {
      try {
        console.log('📤 Sending transaction data:', data)
        
        const response = await $fetch(`${apiBase}/transaksi`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        console.log('📥 Transaction response:', response)
        
        return handleResponse(response, 'Transaksi berhasil dibuat')
      } catch (error: any) {
        console.error('❌ Transaction error:', error)
        return handleError(error, 'Terjadi kesalahan saat membuat transaksi')
      }
    },
    
    /**
     * Store transaksi (alternatif)
     */
    async storeTransaksi(data: any): Promise<ApiResponse<Transaksi>> {
      try {
        console.log('📤 Storing transaction data:', data)
        
        const response = await $fetch(`${apiBase}/transaksi/store`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        console.log('📥 Store transaction response:', response)
        
        return handleResponse(response, 'Transaksi berhasil disimpan')
      } catch (error: any) {
        console.error('❌ Store transaction error:', error)
        return handleError(error, 'Terjadi kesalahan saat menyimpan transaksi')
      }
    },
    
    /**
     * Get transaksi hari ini
     */
    async getTransaksiHariIni(): Promise<ApiResponse<{
      total_penjualan: number
      total_transaksi: number
      total_keuntungan: number
      produk_terlaris: string
      transaksi_terbaru: Transaksi[]
    }>> {
      try {
        const response = await $fetch(`${apiBase}/transaksi/hari-ini`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data transaksi hari ini berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data transaksi hari ini')
      }
    },

    /**
     * Get dashboard stats
     */
    async getDashboardStats(): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/dashboard/stats`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data dashboard berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data dashboard')
      }
    },

    /**
     * Debug keuntungan
     */
    async debugKeuntungan(): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/debug/keuntungan`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Debug keuntungan berhasil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat debug keuntungan')
      }
    },
    
    // ==================== LAPORAN ENDPOINTS ====================

    /**
     * Get laporan bulanan
     */
    async getLaporanBulanan(data: {
      bulan: number;
      tahun: number;
    }): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/laporan/bulanan`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Laporan bulanan berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil laporan bulanan')
      }
    },

    /**
     * Get laporan bulanan (GET)
     */
    async getLaporanBulananGet(params: {
      bulan: number;
      tahun: number;
    }): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/laporan/bulanan?bulan=${params.bulan}&tahun=${params.tahun}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Laporan bulanan berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil laporan bulanan')
      }
    },

    /**
     * Get laporan harian
     */
    async getLaporanHarian(params: {
      tanggal: string;
    }): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/laporan/harian?tanggal=${params.tanggal}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Laporan harian berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil laporan harian')
      }
    },

    /**
     * Get laporan perbandingan
     */
    async getLaporanPerbandingan(params: {
      bulan1: number;
      tahun1: number;
      bulan2: number;
      tahun2: number;
    }): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/laporan/perbandingan?bulan1=${params.bulan1}&tahun1=${params.tahun1}&bulan2=${params.bulan2}&tahun2=${params.tahun2}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Laporan perbandingan berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil laporan perbandingan')
      }
    },
    
    // ==================== UTILITY METHODS ====================
    
    /**
     * Generic GET request
     */
    async get<T = any>(url: string): Promise<ApiResponse<T>> {
      try {
        const response = await $fetch(`${apiBase}${url}`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil data')
      }
    },
    
    /**
     * Generic POST request
     */
    async post<T = any>(url: string, data: any): Promise<ApiResponse<T>> {
      try {
        const response = await $fetch(`${apiBase}${url}`, {
          method: 'POST',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data berhasil disimpan')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat menyimpan data')
      }
    },
    
    /**
     * Generic PUT request
     */
    async put<T = any>(url: string, data: any): Promise<ApiResponse<T>> {
      try {
        const response = await $fetch(`${apiBase}${url}`, {
          method: 'PUT',
          body: data,
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data berhasil diupdate')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat update data')
      }
    },
    
    /**
     * Generic DELETE request
     */
    async delete(url: string): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}${url}`, {
          method: 'DELETE',
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Data berhasil dihapus')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat hapus data')
      }
    },

    /**
     * Test API connection
     */
    async test(): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/test`, {
          headers: defaultHeaders
        }) as any

        return handleResponse(response, 'Test API berhasil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat test API')
      }
    },

    /**
     * List all routes
     */
    async listRoutes(): Promise<ApiResponse> {
      try {
        const response = await $fetch(`${apiBase}/list-routes`, {
          headers: getAuthHeaders()
        }) as any

        return handleResponse(response, 'Daftar routes berhasil diambil')
      } catch (error: any) {
        return handleError(error, 'Terjadi kesalahan saat mengambil daftar routes')
      }
    }
  }
  
  return {
    provide: {
      api
    }
  }
})