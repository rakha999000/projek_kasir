<!-- pages/kasir/profile-kasir.vue -->
<template>
  <div class="kasir-page">
    <!-- Header -->
    <header class="content-header">
      <div class="header-left">
        <h1 class="page-title">👤 Profil Kasir</h1>
        <p class="page-subtitle">Kelola informasi profil dan akun Anda</p>
      </div>
      <div class="header-right">
        <!-- Cart Icon -->
        <button @click="navigateTo('/kasir/transaksi')" class="cart-icon-btn">
          <span class="cart-icon">🛒</span>
          <span v-if="cartItems.length > 0" class="cart-badge">{{ cartItems.length }}</span>
        </button>
        
        <!-- User Profile dengan Dropdown -->
        <div class="user-profile-dropdown">
          <button class="user-profile-trigger" @click="toggleUserDropdown">
            <div class="user-avatar">
              <img 
                v-if="userInfo?.gambar" 
                :src="getAdminPhoto(userInfo.gambar)" 
                :alt="userInfo.username"
                class="avatar-image-small"
                @error="handleAvatarError"
              />
              <span v-else class="avatar-initials-small">
                {{ getUserInitials() }}
              </span>
            </div>
            <span class="user-name">{{ userInfo?.username || 'Kasir' }}</span>
            <span class="dropdown-arrow">▼</span>
          </button>
          
          <!-- Dropdown Menu -->
          <div v-if="showUserDropdown" class="user-dropdown-menu">
            <div class="dropdown-header">
              <div class="user-info">
                <div class="user-avatar-large">
                  <img 
                    v-if="userInfo?.gambar" 
                    :src="getAdminPhoto(userInfo.gambar)" 
                    :alt="userInfo.username"
                    class="avatar-image-large"
                    @error="handleAvatarError"
                  />
                  <span v-else class="avatar-initials-large">
                    {{ getUserInitials() }}
                  </span>
                </div>
                <div class="user-details">
                  <strong>{{ userInfo?.username || 'Kasir' }}</strong>
                  <span class="user-level">Kasir</span>
                </div>
              </div>
            </div>
            
            <div class="dropdown-divider"></div>
            
            <button @click="navigateToMenu('kategori')" class="dropdown-item">
              <span class="item-icon">📁</span>
              <span class="item-text">Kategori</span>
            </button>
            
            <button @click="navigateToMenu('produk')" class="dropdown-item">
              <span class="item-icon">📦</span>
              <span class="item-text">Produk</span>
            </button>
            
            <button @click="navigateToMenu('transaksi')" class="dropdown-item">
              <span class="item-icon">💳</span>
              <span class="item-text">Transaksi</span>
            </button>
            
            <button @click="navigateToMenu('laporan')" class="dropdown-item">
              <span class="item-icon">📊</span>
              <span class="item-text">Laporan</span>
            </button>
            
            <div class="dropdown-divider"></div>
            
            <button @click="handleLogout" class="dropdown-item logout">
              <span class="item-icon">🚪</span>
              <span class="item-text">Logout</span>
            </button>
          </div>
        </div>
      </div>
    </header>

    <!-- Content -->
    <div class="page-content">
      <!-- Success Message -->
      <div v-if="showSuccess" class="success-notification">
        <div class="success-content">
          <span class="success-icon">✅</span>
          <span class="success-text">{{ successMessage }}</span>
          <button @click="showSuccess = false" class="close-notification">×</button>
        </div>
      </div>

      <!-- Error Message -->
      <div v-if="showError" class="error-notification">
        <div class="error-content">
          <span class="error-icon">❌</span>
          <span class="error-text">{{ errorMessage }}</span>
          <button @click="showError = false" class="close-notification">×</button>
        </div>
      </div>

      <div class="profile-container">
        <!-- Profile Information Card -->
        <div class="profile-card">
          <div class="card-header">
            <h3 class="card-title">
              <span class="card-icon">👤</span>
              Informasi Profil
            </h3>
            <p class="card-subtitle">Kelola informasi dasar profil Anda</p>
          </div>

          <form @submit.prevent="updateProfile" class="profile-form">
            <div class="form-grid">
              <!-- Profile Picture -->
              <div class="profile-picture-section">
                <div class="picture-upload-area" @click="triggerFileInput">
                  <div class="avatar-preview">
                    <div class="profile-avatar large">
                      <img 
                        v-if="form.gambar" 
                        :src="getAdminPhoto(form.gambar)" 
                        :alt="form.username"
                        class="avatar-image-large"
                        @error="handleAvatarError"
                      />
                      <span v-else class="avatar-initials-large">
                        {{ getInitials(form.username || 'Kasir') }}
                      </span>
                    </div>
                    <div class="avatar-overlay">
                      <span class="camera-icon">📷</span>
                    </div>
                  </div>
                  <p class="avatar-note">Klik untuk mengubah foto profil</p>
                </div>

                <div class="upload-controls">
                  <input 
                    type="file" 
                    ref="fileInput"
                    @change="handleFileUpload"
                    accept="image/*"
                    class="file-input"
                    style="display: none"
                  />
                  <div class="upload-buttons">
                    <button 
                      v-if="form.gambar"
                      @click="removePhoto"
                      type="button"
                      class="remove-photo-btn"
                    >
                      Hapus Foto
                    </button>
                  </div>
                </div>
              </div>

              <!-- Form Fields -->
              <div class="form-fields">
                <!-- Username -->
                <div class="input-group">
                  <label class="input-label">
                    <span class="label-text">Username</span>
                    <span class="required-star">*</span>
                  </label>
                  <div class="input-wrapper" :class="{ 'focused': usernameFocused }">
                    <span class="input-icon">👤</span>
                    <input 
                      v-model="form.username"
                      type="text" 
                      class="form-input"
                      placeholder="Masukkan username"
                      required
                      minlength="3"
                      maxlength="255"
                      @focus="usernameFocused = true"
                      @blur="usernameFocused = false"
                    >
                    <div class="input-highlight"></div>
                  </div>
                  <p class="input-note">Minimal 3 karakter</p>
                </div>

                <!-- Email -->
                <div class="input-group">
                  <label class="input-label">
                    <span class="label-text">Email</span>
                    <span class="required-star">*</span>
                  </label>
                  <div class="input-wrapper" :class="{ 'focused': emailFocused }">
                    <span class="input-icon">📧</span>
                    <input 
                      v-model="form.email"
                      type="email" 
                      class="form-input"
                      placeholder="contoh@email.com"
                      required
                      @focus="emailFocused = true"
                      @blur="emailFocused = false"
                    >
                    <div class="input-highlight"></div>
                  </div>
                </div>

                <!-- Level/Role -->
                <div class="input-group">
                  <label class="input-label">
                    <span class="label-text">Level Akses</span>
                  </label>
                  <div class="input-wrapper">
                    <span class="input-icon">🔑</span>
                    <input 
                      :value="formatLevel(form.level)"
                      type="text" 
                      class="form-input"
                      disabled
                    >
                    <div class="input-highlight"></div>
                  </div>
                  <p class="input-note">Level akses tidak dapat diubah</p>
                </div>

                <!-- Status -->
                <div class="input-group">
                  <label class="input-label">
                    <span class="label-text">Status</span>
                  </label>
                  <div class="status-display">
                    <span class="status-badge" :class="form.status">
                      {{ formatStatus(form.status) }}
                    </span>
                  </div>
                  <p class="input-note">Status akun saat ini</p>
                </div>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="form-actions">
              <button 
                type="button" 
                @click="goBack"
                class="cancel-button"
              >
                <span>Kembali</span>
              </button>
              <button 
                type="submit" 
                :disabled="loading || !isFormChanged"
                class="save-button"
                :class="{ 'loading': loading }"
              >
                <div class="button-content">
                  <div class="button-spinner" v-if="loading">
                    <div class="spinner"></div>
                  </div>
                  <span class="button-text">
                    {{ loading ? 'Menyimpan...' : 'Simpan Perubahan' }}
                  </span>
                </div>
              </button>
            </div>
          </form>
        </div>

        <!-- Password Change Card -->
        <div class="password-card">
          <div class="card-header">
            <h3 class="card-title">
              <span class="card-icon">🔒</span>
              Ubah Password
            </h3>
            <p class="card-subtitle">Perbarui password akun Anda</p>
          </div>

          <form @submit.prevent="changePassword" class="password-form">
            <div class="form-grid">
              <!-- Password Lama -->
              <div class="input-group">
                <label class="input-label">
                  <span class="label-text">Password Lama</span>
                  <span class="required-star">*</span>
                </label>
                <div class="input-wrapper" :class="{ 'focused': oldPasswordFocused }">
                  <span class="input-icon">🔒</span>
                  <input 
                    v-model="passwordForm.oldPassword"
                    :type="showOldPassword ? 'text' : 'password'"
                    class="form-input"
                    placeholder="Masukkan password lama"
                    required
                    minlength="6"
                    maxlength="10"
                    @focus="oldPasswordFocused = true"
                    @blur="oldPasswordFocused = false"
                  >
                  <button 
                    type="button"
                    @click="showOldPassword = !showOldPassword"
                    class="password-toggle"
                  >
                    {{ showOldPassword ? '🙈' : '👁️' }}
                  </button>
                  <div class="input-highlight"></div>
                </div>
              </div>

              <!-- Password Baru -->
              <div class="input-group">
                <label class="input-label">
                  <span class="label-text">Password Baru</span>
                  <span class="required-star">*</span>
                </label>
                <div class="input-wrapper" :class="{ 'focused': newPasswordFocused }">
                  <span class="input-icon">🔑</span>
                  <input 
                    v-model="passwordForm.newPassword"
                    :type="showNewPassword ? 'text' : 'password'"
                    class="form-input"
                    placeholder="Masukkan password baru"
                    required
                    minlength="6"
                    maxlength="10"
                    @focus="newPasswordFocused = true"
                    @blur="newPasswordFocused = false"
                  >
                  <button 
                    type="button"
                    @click="showNewPassword = !showNewPassword"
                    class="password-toggle"
                  >
                    {{ showNewPassword ? '🙈' : '👁️' }}
                  </button>
                  <div class="input-highlight"></div>
                </div>
                <p class="input-note">Password minimal 6 karakter, maksimal 10 karakter</p>
              </div>

              <!-- Konfirmasi Password Baru -->
              <div class="input-group">
                <label class="input-label">
                  <span class="label-text">Konfirmasi Password Baru</span>
                  <span class="required-star">*</span>
                </label>
                <div class="input-wrapper" :class="{ 'focused': confirmPasswordFocused }">
                  <span class="input-icon">🔒</span>
                  <input 
                    v-model="passwordForm.confirmPassword"
                    :type="showConfirmPassword ? 'text' : 'password'"
                    class="form-input"
                    placeholder="Konfirmasi password baru"
                    required
                    minlength="6"
                    maxlength="10"
                    @focus="confirmPasswordFocused = true"
                    @blur="confirmPasswordFocused = false"
                  >
                  <button 
                    type="button"
                    @click="showConfirmPassword = !showConfirmPassword"
                    class="password-toggle"
                  >
                    {{ showConfirmPassword ? '🙈' : '👁️' }}
                  </button>
                  <div class="input-highlight"></div>
                </div>
              </div>
            </div>

            <!-- Password Error Messages -->
            <div v-if="passwordErrors.length > 0" class="error-messages">
              <div v-for="error in passwordErrors" :key="error" class="error-message-small">
                <span class="error-icon-small">⚠️</span>
                <span class="error-text-small">{{ error }}</span>
              </div>
            </div>

            <!-- Action Buttons -->
            <div class="form-actions">
              <button 
                type="button" 
                @click="resetPasswordForm"
                class="cancel-button"
              >
                <span>Batal</span>
              </button>
              <button 
                type="submit" 
                :disabled="changingPassword || !isPasswordFormValid"
                class="save-button"
                :class="{ 'loading': changingPassword }"
              >
                <div class="button-content">
                  <div class="button-spinner" v-if="changingPassword">
                    <div class="spinner"></div>
                  </div>
                  <span class="button-text">
                    {{ changingPassword ? 'Mengubah...' : 'Ubah Password' }}
                  </span>
                </div>
              </button>
            </div>
          </form>
        </div>

        <!-- Account Info Card -->
        <div class="info-card">
          <div class="card-header">
            <h3 class="card-title">
              <span class="card-icon">📊</span>
              Informasi Akun
            </h3>
          </div>

          <div class="info-content">
            <div class="info-item">
              <div class="info-icon">🆔</div>
              <div class="info-details">
                <p class="info-label">ID Pengguna</p>
                <p class="info-value">{{ userInfo?.id || 'N/A' }}</p>
              </div>
            </div>

            <div class="info-item">
              <div class="info-icon">📅</div>
              <div class="info-details">
                <p class="info-label">Akun Dibuat</p>
                <p class="info-value">{{ accountCreated }}</p>
              </div>
            </div>

            <div class="info-item">
              <div class="info-icon">🔄</div>
              <div class="info-details">
                <p class="info-label">Terakhir Diperbarui</p>
                <p class="info-value">{{ lastUpdated }}</p>
              </div>
            </div>

            <div class="info-item">
              <div class="info-icon">🔐</div>
              <div class="info-details">
                <p class="info-label">Login Terakhir</p>
                <p class="info-value">{{ lastLogin }}</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Floating Scroll to Top -->
    <button class="fab" @click="scrollToTop" v-show="showFAB">
      <span class="fab-icon">⬆️</span>
    </button>
  </div>
</template>

<script setup>
definePageMeta({
  middleware: 'auth'
})

const { $api } = useNuxtApp()
const router = useRouter()

// ✅ PERBAIKAN: Base URL untuk API
const API_BASE = 'http://localhost:8080'

// State
const loading = ref(false)
const showSuccess = ref(false)
const showError = ref(false)
const successMessage = ref('')
const errorMessage = ref('')

// User data
const userInfo = ref(null)
const cartItems = ref([])
const showFAB = ref(false)
const showUserDropdown = ref(false)

// Form data
const form = ref({
  id: null,
  username: '',
  email: '',
  level: 'kasir',
  status: 'on',
  gambar: ''
})

// Password form data
const passwordForm = ref({
  oldPassword: '',
  newPassword: '',
  confirmPassword: ''
})

// Focus states
const usernameFocused = ref(false)
const emailFocused = ref(false)
const oldPasswordFocused = ref(false)
const newPasswordFocused = ref(false)
const confirmPasswordFocused = ref(false)

// Password visibility
const showOldPassword = ref(false)
const showNewPassword = ref(false)
const showConfirmPassword = ref(false)

// File upload
const fileInput = ref()

// Original data untuk compare changes
const originalData = ref({})

// State untuk menyimpan foto sementara
const tempPhoto = ref(null)

// Computed
const isFormChanged = computed(() => {
  return JSON.stringify(form.value) !== JSON.stringify(originalData.value)
})

const isPasswordFormValid = computed(() => {
  return (
    passwordForm.value.oldPassword &&
    passwordForm.value.newPassword &&
    passwordForm.value.confirmPassword &&
    passwordForm.value.newPassword === passwordForm.value.confirmPassword &&
    passwordForm.value.newPassword.length >= 6 &&
    passwordForm.value.newPassword.length <= 10
  )
})

const passwordErrors = computed(() => {
  const errors = []
  
  if (passwordForm.value.newPassword && passwordForm.value.newPassword.length < 6) {
    errors.push('Password minimal 6 karakter')
  }
  
  if (passwordForm.value.newPassword && passwordForm.value.newPassword.length > 10) {
    errors.push('Password maksimal 10 karakter')
  }
  
  if (passwordForm.value.newPassword && passwordForm.value.confirmPassword && 
      passwordForm.value.newPassword !== passwordForm.value.confirmPassword) {
    errors.push('Konfirmasi password tidak cocok')
  }
  
  return errors
})

// Helper functions
const getAdminPhoto = (gambar) => {
  if (!gambar) {
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxjaXJjbGUgY3g9IjEwMCIgY3k9IjgwIiByPSI0MCIgZmlsbD0iIzlDQTNBRiIvPgo8cGF0aCBkPSJNNDAgMTYwQzQwIDEzOC41MTEgNTYuNTEyMiAxMjAgODAgMTIwSDEyMEMxNDMuNDg4IDEyMCAxNjAgMTM4LjUxMSAxNjAgMTYwVjE2MEg0MFYxNjBaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='
  }
  return gambar
}

const handleAvatarError = (event) => {
  const img = event.target
  img.src = getAdminPhoto(null)
}

const formatLevel = (level) => {
  return level === 'super_admin' ? 'Super Admin' : 'Kasir'
}

const formatStatus = (status) => {
  const statusMap = {
    'on': 'Aktif',
    'off': 'Nonaktif',
    'blokir': 'Diblokir'
  }
  return statusMap[status] || 'Aktif'
}

const getInitials = (name) => {
  if (!name || name === 'Loading...') return 'K'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

// Account info (dummy data)
const accountCreated = computed(() => {
  return new Date().toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
})

const lastUpdated = computed(() => {
  return new Date().toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
})

const lastLogin = computed(() => {
  return new Date().toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
})

// ✅ PERBAIKAN: Helper function untuk headers
const getHeaders = () => {
  let currentAdminId = userInfo.value?.id || 1
  let currentAdminLevel = userInfo.value?.level || 'kasir'
  
  console.log('🔍 Current user:', {
    id: userInfo.value?.id,
    level: userInfo.value?.level,
    username: userInfo.value?.username
  })

  return {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Admin-ID': currentAdminId.toString(),
    'X-Admin-Level': currentAdminLevel
  }
}

// Load user data
const loadUserData = () => {
  if (process.client) {
    const savedUser = localStorage.getItem('admin_user')
    if (savedUser) {
      try {
        const userData = JSON.parse(savedUser)
        userInfo.value = userData
        
        // Isi form dengan data user
        form.value = {
          id: userData.id,
          username: userData.username || '',
          email: userData.email || '',
          level: userData.level || 'kasir',
          status: userData.status || 'on',
          gambar: userData.gambar || ''
        }
        
        originalData.value = { ...form.value }
        console.log('📥 Loaded user data:', form.value)
      } catch (e) {
        console.error('Error parsing user data:', e)
      }
    }
  }
}

// ✅ PERBAIKAN: Update profile function dengan API langsung
const updateProfile = async () => {
  if (!isFormChanged.value) {
    console.log('🔍 No changes detected')
    return
  }

  try {
    loading.value = true
    errorMessage.value = ''

    console.log('🔄 Updating profile...')
    console.log('📤 Form data:', {
      ...form.value,
      gambar: form.value.gambar ? '(base64 image present)' : '(no image)'
    })
    console.log('👤 User ID:', userInfo.value?.id)

    // ✅ PERBAIKAN: Gunakan endpoint yang sama dengan admin
    const response = await $fetch(`${API_BASE}/api/admin/update-profile`, {
      method: 'POST',
      body: {
        id: form.value.id,
        username: form.value.username,
        email: form.value.email,
        level: form.value.level,
        status: form.value.status,
        gambar: form.value.gambar || ''
      },
      headers: getHeaders()
    }).catch((err) => {
      console.error('❌ API Error:', err)
      throw new Error(err.data?.message || 'Gagal menghubungi server Laravel')
    })

    console.log('📩 API Response:', response)

    if (response.success) {
      // Update foto dengan response dari server jika ada
      if (response.data?.gambar) {
        form.value.gambar = response.data.gambar
        tempPhoto.value = null
        console.log('✅ Photo updated from server response')
      }
      
      await updateLocalUserData()
      
      originalData.value = { ...form.value }
      
      successMessage.value = 'Profil Berhasil Diperbarui!'
      showSuccess.value = true
      console.log('✅ Profile updated successfully')

      // Refresh user data dari server untuk memastikan data terbaru
      await refreshUserData()

      setTimeout(() => {
        showSuccess.value = false
      }, 3000)

    } else {
      throw new Error(response.message || 'Gagal memperbarui profil')
    }

  } catch (err) {
    console.error('❌ Update profile error:', err)
    
    // Tampilkan pesan error yang lebih spesifik
    if (err.message.includes('Level admin tidak valid')) {
      errorMessage.value = 'Akun kasir tidak memiliki izin untuk mengubah profil. Silakan hubungi administrator.'
    } else if (err.message.includes('403') || err.message.includes('Forbidden')) {
      errorMessage.value = 'Akses ditolak. Anda tidak memiliki izin untuk mengubah profil.'
    } else if (err.message.includes('Username sudah digunakan')) {
      errorMessage.value = 'Username sudah digunakan oleh admin lain. Silakan pilih username lain.'
    } else if (err.message.includes('Email sudah digunakan')) {
      errorMessage.value = 'Email sudah digunakan oleh admin lain. Silakan gunakan email lain.'
    } else {
      errorMessage.value = err.message || 'Terjadi kesalahan saat memperbarui profil'
    }
    
    showError.value = true
    
    setTimeout(() => {
      showError.value = false
    }, 5000)
  } finally {
    loading.value = false
  }
}

// Update local user data
const updateLocalUserData = async () => {
  if (process.client) {
    try {
      const savedUser = localStorage.getItem('admin_user')
      
      if (savedUser) {
        const userData = JSON.parse(savedUser)
        
        const updatedUserData = {
          ...userData,
          username: form.value.username,
          email: form.value.email,
          level: form.value.level,
          status: form.value.status,
          gambar: form.value.gambar
        }
        
        localStorage.setItem('admin_user', JSON.stringify(updatedUserData))
        console.log('💾 Updated localStorage with new data:', {
          ...updatedUserData,
          gambar: updatedUserData.gambar ? '(image present)' : '(no image)'
        })
        
        // Update userInfo untuk komponen lain
        userInfo.value = updatedUserData
      }
      
    } catch (error) {
      console.error('❌ Error updating local user data:', error)
    }
  }
}

// ✅ PERBAIKAN: Photo upload functions
const triggerFileInput = () => {
  fileInput.value?.click()
}

const handleFileUpload = async (event) => {
  const input = event.target
  if (input.files && input.files[0]) {
    const file = input.files[0]
    
    // Validate file type
    if (!file.type.startsWith('image/')) {
      errorMessage.value = 'Harap pilih file gambar yang valid (JPEG, PNG, GIF)'
      showError.value = true
      setTimeout(() => { showError.value = false }, 5000)
      return
    }
    
    // Validate file size (max 2MB)
    if (file.size > 2 * 1024 * 1024) {
      errorMessage.value = 'Ukuran file maksimal 2MB'
      showError.value = true
      setTimeout(() => { showError.value = false }, 5000)
      return
    }
    
    try {
      // Convert to base64
      const reader = new FileReader()
      reader.onload = (e) => {
        const base64Image = e.target?.result
        // Simpan foto sementara di form
        form.value.gambar = base64Image
        tempPhoto.value = base64Image
        console.log('📸 Photo loaded to preview:', base64Image.substring(0, 50) + '...')
      }
      
      reader.onerror = () => {
        throw new Error('Gagal membaca file gambar')
      }
      
      reader.readAsDataURL(file)
      
    } catch (err) {
      console.error('❌ Error loading photo:', err)
      errorMessage.value = 'Gagal memuat foto: ' + (err.message || 'Terjadi kesalahan')
      showError.value = true
      setTimeout(() => { showError.value = false }, 5000)
    }
  }
}

const removePhoto = async () => {
  if (confirm('Apakah Anda yakin ingin menghapus foto profil?')) {
    // Hapus foto dari form
    form.value.gambar = ''
    tempPhoto.value = null
    console.log('🗑️ Photo removed from form')
  }
}

// ✅ PERBAIKAN: Password change functions dengan API langsung
const changingPassword = ref(false)

const resetPasswordForm = () => {
  passwordForm.value = {
    oldPassword: '',
    newPassword: '',
    confirmPassword: ''
  }
  showOldPassword.value = false
  showNewPassword.value = false
  showConfirmPassword.value = false
}

const changePassword = async () => {
  if (!isPasswordFormValid.value) {
    errorMessage.value = 'Harap isi semua field password dengan benar'
    showError.value = true
    setTimeout(() => { showError.value = false }, 5000)
    return
  }

  try {
    changingPassword.value = true
    errorMessage.value = ''

    console.log('🔄 Changing password...')
    console.log('📤 Password form data:', {
      id: userInfo.value?.id,
      oldPassword: passwordForm.value.oldPassword,
      newPassword: passwordForm.value.newPassword,
      confirmPassword: passwordForm.value.confirmPassword
    })

    // ✅ PERBAIKAN: Gunakan endpoint yang sama dengan admin
    const response = await $fetch(`${API_BASE}/api/admin/change-password`, {
      method: 'POST',
      body: {
        id: userInfo.value?.id,
        oldPassword: passwordForm.value.oldPassword,
        newPassword: passwordForm.value.newPassword,
        confirmPassword: passwordForm.value.confirmPassword
      },
      headers: getHeaders()
    }).catch((err) => {
      console.error('❌ API Error:', err)
      throw new Error(err.data?.message || 'Gagal menghubungi server')
    })

    console.log('📩 Change password response:', response)

    if (response.success) {
      successMessage.value = 'Password Berhasil Diubah!'
      showSuccess.value = true
      
      resetPasswordForm()
      
      console.log('✅ Password changed successfully')

      setTimeout(() => {
        showSuccess.value = false
      }, 3000)

    } else {
      throw new Error(response.message || 'Gagal mengubah password')
    }

  } catch (err) {
    console.error('❌ Change password error:', err)
    
    // Tampilkan pesan error yang lebih spesifik
    if (err.message.includes('Password lama tidak sesuai')) {
      errorMessage.value = 'Password lama tidak sesuai. Silakan cek kembali password Anda.'
    } else if (err.message.includes('403') || err.message.includes('Forbidden')) {
      errorMessage.value = 'Akses ditolak. Anda tidak memiliki izin untuk mengubah password.'
    } else if (err.message.includes('Level admin tidak valid')) {
      errorMessage.value = 'Akun kasir tidak memiliki izin untuk mengubah password. Silakan hubungi administrator.'
    } else {
      errorMessage.value = err.message || 'Terjadi kesalahan saat mengubah password'
    }
    
    showError.value = true
    
    setTimeout(() => {
      showError.value = false
    }, 5000)
  } finally {
    changingPassword.value = false
  }
}

// Navigation functions
const navigateTo = (path) => {
  router.push(path)
}

const goBack = () => {
  router.back()
}

const scrollToTop = () => {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

// User Dropdown Functions
const getUserInitials = () => {
  const name = userInfo.value?.username || 'Kasir'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

const toggleUserDropdown = () => {
  showUserDropdown.value = !showUserDropdown.value
}

const navigateToMenu = (menu) => {
  showUserDropdown.value = false
  const routes = {
    kategori: '/kasir/kategori',
    produk: '/kasir/produk',
    transaksi: '/kasir/transaksi',
    laporan: '/kasir/laporan'
  }
  if (routes[menu]) {
    router.push(routes[menu])
  }
}

const handleLogout = async () => {
  if (!confirm('Apakah Anda yakin ingin logout?')) return

  try {
    const { logout } = useAuth()
    await logout()
  } catch (error) {
    console.error('Logout error:', error)
    errorMessage.value = 'Terjadi kesalahan saat logout'
    showError.value = true
    setTimeout(() => { showError.value = false }, 5000)
  }
}

// Close dropdown ketika klik di luar
const closeDropdownOnClickOutside = (event) => {
  if (!event.target.closest('.user-profile-dropdown')) {
    showUserDropdown.value = false
  }
}

// Refresh user data dari server
const refreshUserData = async () => {
  try {
    console.log('🔄 Refreshing user data from server...')
    const response = await $fetch(`${API_BASE}/api/admin/current`, {
      headers: getHeaders()
    })
    
    if (response.success && response.data) {
      userInfo.value = response.data
      
      // Update form dengan data terbaru dari server
      form.value = {
        id: response.data.id,
        username: response.data.username || '',
        email: response.data.email || '',
        level: response.data.level || 'kasir',
        status: response.data.status || 'on',
        gambar: response.data.gambar || ''
      }
      originalData.value = { ...form.value }
      tempPhoto.value = null
      
      // Update localStorage juga
      if (process.client) {
        localStorage.setItem('admin_user', JSON.stringify(response.data))
      }
      
      console.log('✅ User data refreshed:', {
        ...response.data,
        gambar: response.data.gambar ? '(image present)' : '(no image)'
      })
    }
  } catch (error) {
    console.error('❌ Error refreshing user data:', error)
  }
}

onMounted(() => {
  loadUserData()
  
  // Load cart from localStorage
  if (process.client) {
    const savedCart = localStorage.getItem('cart')
    if (savedCart) {
      try {
        cartItems.value = JSON.parse(savedCart)
      } catch (e) {
        console.error('Error parsing cart data:', e)
        cartItems.value = []
      }
    }
    
    // Event listener untuk close dropdown
    document.addEventListener('click', closeDropdownOnClickOutside)
    
    // Refresh user data dari server saat komponen dimount
    refreshUserData()
  }

  // Show FAB when scrolling
  if (process.client) {
    window.addEventListener('scroll', () => {
      showFAB.value = window.scrollY > 300
    })
  }
})

onUnmounted(() => {
  if (process.client) {
    document.removeEventListener('click', closeDropdownOnClickOutside)
    // Hapus event listener scroll
    window.removeEventListener('scroll', () => {})
  }
})
</script>

<style scoped>
/* Base Styles */
.kasir-page {
  min-height: 100vh;
  background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
  font-family: 'Inter', sans-serif;
}

/* Header */
.content-header {
  background: white;
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 1px 10px rgba(0, 0, 0, 0.08);
}

.header-left .page-title {
  font-size: 1.75rem;
  font-weight: 800;
  color: #1e293b;
  margin: 0;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.page-subtitle {
  color: #64748b;
  font-size: 0.875rem;
  margin: 4px 0 0 0;
  font-weight: 500;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 20px;
}

.cart-icon-btn {
  position: relative;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  border: none;
  padding: 12px;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.cart-icon-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
}

.cart-badge {
  position: absolute;
  top: -8px;
  right: -8px;
  background: #ef4444;
  color: white;
  border-radius: 50%;
  width: 20px;
  height: 20px;
  font-size: 0.75rem;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  border: 2px solid white;
}

/* User Profile Dropdown */
.user-profile-dropdown {
  position: relative;
}

.user-profile-trigger {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.user-profile-trigger:hover {
  background: #f1f5f9;
  border-color: #d1d5db;
}

.user-avatar {
  width: 32px;
  height: 32px;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: 700;
  font-size: 0.75rem;
  overflow: hidden;
}

.avatar-image-small {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.avatar-initials-small {
  font-weight: 700;
  font-size: 0.75rem;
}

.user-name {
  font-weight: 600;
  color: #1e293b;
  font-size: 0.875rem;
}

.dropdown-arrow {
  font-size: 0.75rem;
  color: #64748b;
  transition: transform 0.3s ease;
}

.user-profile-trigger:hover .dropdown-arrow {
  transform: rotate(180deg);
}

.user-dropdown-menu {
  position: absolute;
  top: 100%;
  right: 0;
  margin-top: 8px;
  width: 280px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
  border: 1px solid #e5e7eb;
  z-index: 1000;
  overflow: hidden;
}

.dropdown-header {
  padding: 16px;
  background: #f8fafc;
  border-bottom: 1px solid #e5e7eb;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.user-avatar-large {
  width: 48px;
  height: 48px;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: 700;
  font-size: 1rem;
  overflow: hidden;
}

.avatar-image-large {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.avatar-initials-large {
  font-weight: 700;
  font-size: 1rem;
}

.user-details {
  flex: 1;
}

.user-details strong {
  display: block;
  color: #1e293b;
  font-size: 0.875rem;
  margin-bottom: 4px;
}

.user-level {
  color: #64748b;
  font-size: 0.75rem;
  background: #e2e8f0;
  padding: 2px 8px;
  border-radius: 12px;
}

.dropdown-divider {
  height: 1px;
  background: #e5e7eb;
}

.dropdown-item {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 12px 16px;
  background: none;
  border: none;
  cursor: pointer;
  transition: background-color 0.3s ease;
  color: #374151;
  font-size: 0.875rem;
}

.dropdown-item:hover {
  background: #f8fafc;
}

.dropdown-item.logout {
  color: #ef4444;
}

.dropdown-item.logout:hover {
  background: #fef2f2;
}

.item-icon {
  font-size: 1rem;
}

/* Page Content */
.page-content {
  padding: 24px;
  max-width: 1200px;
  margin: 0 auto;
}

/* Profile Container */
.profile-container {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 24px;
  align-items: start;
}

@media (max-width: 1024px) {
  .profile-container {
    grid-template-columns: 1fr;
  }
}

/* Card Styles */
.profile-card,
.password-card,
.info-card {
  background: white;
  border-radius: 20px;
  padding: 32px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  border: 1px solid #f1f5f9;
}

.password-card {
  grid-column: 1 / -1;
}

.info-card {
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
}

.card-header {
  margin-bottom: 32px;
}

.card-title {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #1e293b;
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0 0 8px 0;
}

.info-card .card-title {
  color: white;
}

.card-icon {
  font-size: 1.5rem;
}

.card-subtitle {
  color: #64748b;
  font-size: 1rem;
  margin: 0;
}

.info-card .card-subtitle {
  color: rgba(255, 255, 255, 0.8);
}

/* Profile Form */
.profile-form {
  width: 100%;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 32px;
  margin-bottom: 32px;
}

@media (max-width: 768px) {
  .form-grid {
    grid-template-columns: 1fr;
    gap: 24px;
  }
}

/* Profile Picture Section */
.profile-picture-section {
  text-align: center;
}

.picture-upload-area {
  cursor: pointer;
  margin-bottom: 16px;
}

.avatar-preview {
  position: relative;
  display: inline-block;
  margin-bottom: 16px;
}

.profile-avatar.large {
  width: 120px;
  height: 120px;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: 700;
  font-size: 2rem;
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
  border: 4px solid white;
  overflow: hidden;
}

.avatar-image-large {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.avatar-initials-large {
  font-weight: 700;
  font-size: 2rem;
}

.avatar-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s;
}

.avatar-preview:hover .avatar-overlay {
  opacity: 1;
}

.camera-icon {
  font-size: 1.5rem;
  color: white;
}

.avatar-note {
  color: #64748b;
  font-size: 0.875rem;
  margin: 0;
}

.upload-controls {
  display: flex;
  flex-direction: column;
  gap: 8px;
  align-items: center;
}

.upload-buttons {
  display: flex;
  gap: 8px;
}

.remove-photo-btn {
  padding: 8px 16px;
  background: #fee2e2;
  color: #dc2626;
  border: none;
  border-radius: 8px;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
}

.remove-photo-btn:hover {
  background: #fecaca;
}

/* Form Fields */
.form-fields {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.input-group {
  margin-bottom: 0;
}

.input-label {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-bottom: 12px;
  font-weight: 600;
  color: #374151;
  font-size: 14px;
}

.label-text {
  font-weight: 600;
}

.required-star {
  color: #ef4444;
  font-size: 12px;
}

.input-wrapper {
  position: relative;
  border-radius: 12px;
  transition: all 0.3s ease;
  background: #ffffff;
  border: 2px solid #e5e7eb;
}

.input-wrapper.focused {
  border-color: #667eea;
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(102, 126, 234, 0.15);
}

.input-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  font-size: 1rem;
  transition: color 0.3s ease;
  z-index: 2;
}

.input-wrapper.focused .input-icon {
  color: #667eea;
}

.form-input {
  width: 100%;
  padding: 16px 52px 16px 52px;
  border: none;
  border-radius: 12px;
  font-size: 16px;
  transition: all 0.3s;
  background: transparent;
  box-sizing: border-box;
  font-family: inherit;
  outline: none;
  color: #1f2937;
  position: relative;
  z-index: 2;
}

.form-input::placeholder {
  color: #9ca3af;
}

.form-input:disabled {
  background: #f9fafb;
  color: #6b7280;
  cursor: not-allowed;
}

.input-highlight {
  position: absolute;
  bottom: -2px;
  left: -2px;
  right: -2px;
  height: 2px;
  background: linear-gradient(135deg, #667eea, #764ba2);
  border-radius: 0 0 12px 12px;
  transform: scaleX(0);
  transition: transform 0.3s ease;
}

.input-wrapper.focused .input-highlight {
  transform: scaleX(1);
}

.input-note {
  color: #6b7280;
  font-size: 0.75rem;
  margin: 8px 0 0 0;
}

.status-display {
  margin-top: 8px;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.status-badge.on {
  background: #d1fae5;
  color: #065f46;
}

.status-badge.off {
  background: #f3f4f6;
  color: #374151;
}

.status-badge.blokir {
  background: #fee2e2;
  color: #991b1b;
}

/* Password Toggle */
.password-toggle {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  font-size: 1rem;
  padding: 4px;
  border-radius: 4px;
  transition: background-color 0.2s;
  z-index: 3;
}

.password-toggle:hover {
  background: #f3f4f6;
}

/* Form Actions */
.form-actions {
  display: flex;
  gap: 16px;
  justify-content: flex-end;
  padding-top: 24px;
  border-top: 1px solid #e5e7eb;
}

.cancel-button {
  padding: 14px 28px;
  background: #f3f4f6;
  color: #374151;
  border: none;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
}

.cancel-button:hover {
  background: #e5e7eb;
  transform: translateY(-2px);
}

.save-button {
  padding: 14px 28px;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  color: white;
  border: none;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
  position: relative;
  overflow: hidden;
  box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
}

.save-button:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
}

.save-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.save-button.loading {
  pointer-events: none;
}

.button-content {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.button-spinner {
  display: flex;
  align-items: center;
  justify-content: center;
}

.spinner {
  width: 18px;
  height: 18px;
  border: 2px solid transparent;
  border-top: 2px solid white;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Password Error Messages */
.error-messages {
  margin-bottom: 16px;
}

.error-message-small {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 6px;
  margin-bottom: 8px;
}

.error-icon-small {
  font-size: 0.875rem;
}

.error-text-small {
  color: #dc2626;
  font-size: 0.75rem;
  font-weight: 500;
}

/* Info Card Content */
.info-content {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.info-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  backdrop-filter: blur(10px);
}

.info-icon {
  font-size: 1.5rem;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: rgba(255, 255, 255, 0.2);
  border-radius: 10px;
}

.info-details {
  flex: 1;
}

.info-label {
  font-size: 0.875rem;
  opacity: 0.8;
  margin: 0 0 4px 0;
}

.info-value {
  font-size: 1rem;
  font-weight: 600;
  margin: 0;
}

/* Notifications */
.success-notification {
  position: fixed;
  top: 24px;
  right: 24px;
  background: white;
  border-left: 4px solid #10b981;
  border-radius: 12px;
  padding: 16px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  z-index: 1001;
  animation: slideInRight 0.3s ease-out;
  max-width: 400px;
}

.error-notification {
  position: fixed;
  top: 24px;
  right: 24px;
  background: white;
  border-left: 4px solid #ef4444;
  border-radius: 12px;
  padding: 16px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  z-index: 1001;
  animation: slideInRight 0.3s ease-out;
  max-width: 400px;
}

@keyframes slideInRight {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

.success-content, .error-content {
  display: flex;
  align-items: center;
  gap: 12px;
}

.success-icon, .error-icon {
  font-size: 1.25rem;
}

.close-notification {
  background: none;
  border: none;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  margin-left: auto;
  color: #6b7280;
  font-size: 1.125rem;
}

.close-notification:hover {
  background: #f1f5f9;
}

/* Floating Action Button */
.fab {
  position: fixed;
  bottom: 24px;
  right: 24px;
  width: 56px;
  height: 56px;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  border: none;
  border-radius: 50%;
  cursor: pointer;
  box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
  transition: all 0.3s ease;
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
}

.fab:hover {
  transform: translateY(-4px) scale(1.1);
  box-shadow: 0 10px 30px rgba(59, 130, 246, 0.6);
}

.fab-icon {
  font-size: 1.25rem;
  color: white;
}

/* Responsive Design */
@media (max-width: 768px) {
  .page-content {
    padding: 16px;
  }
  
  .content-header {
    padding: 16px;
    flex-direction: column;
    gap: 16px;
    text-align: center;
  }
  
  .header-right {
    width: 100%;
    justify-content: center;
  }
  
  .profile-card,
  .password-card,
  .info-card {
    padding: 24px;
  }
  
  .form-actions {
    flex-direction: column;
  }
  
  .cancel-button,
  .save-button {
    width: 100%;
  }
  
  .profile-avatar.large {
    width: 80px;
    height: 80px;
    font-size: 1.5rem;
  }
  
  .avatar-initials-large {
    font-size: 1.5rem;
  }
}

@media (max-width: 480px) {
  .card-title {
    font-size: 1.25rem;
  }
  
  .form-input {
    padding: 12px 44px 12px 44px;
    font-size: 14px;
  }
  
  .input-icon {
    left: 12px;
  }
  
  .success-notification,
  .error-notification {
    right: 16px;
    left: 16px;
    max-width: none;
  }
}
</style>