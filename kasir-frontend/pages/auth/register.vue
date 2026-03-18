<template>
  <div class="register-container">
    <!-- Background Elements -->
    <div class="background-elements">
      <div class="bg-blur-1"></div>
      <div class="bg-blur-2"></div>
      <div class="bg-grid"></div>
    </div>

    <!-- Register Card -->
    <div class="register-card">
      <!-- Header dengan Logo -->
      <div class="register-header">
        <div class="logo-wrapper">
          <div class="logo-icon">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M3 9L12 2L21 9V20C21 20.5304 20.7893 21.0391 20.4142 21.4142C20.0391 21.7893 19.5304 22 19 22H5C4.46957 22 3.96086 21.7893 3.58579 21.4142C3.21071 21.0391 3 20.5304 3 20V9Z" stroke="currentColor" stroke-width="2"/>
              <path d="M9 22V12H15V22" stroke="currentColor" stroke-width="2"/>
              <path d="M12 2V12" stroke="currentColor" stroke-width="2"/>
            </svg>
          </div>
          <div class="logo-text">
            <h1 class="logo-title">Kasir<span class="logo-highlight">Pro</span></h1>
            <p class="logo-subtitle">Sistem POS Modern</p>
          </div>
        </div>
        
        <div class="welcome-section">
          <h2 class="welcome-title">Bergabung dengan Tim</h2>
          <p class="welcome-subtitle">Daftar sebagai kasir untuk mulai mengelola transaksi</p>
        </div>
      </div>

      <!-- Registration Steps -->
      <div class="steps-container">
        <div class="steps">
          <div :class="['step', currentStep === 1 ? 'active' : '', currentStep > 1 ? 'completed' : '']">
            <div class="step-number">1</div>
            <span class="step-label">Data Profil</span>
          </div>
          <div class="step-connector"></div>
          <div :class="['step', currentStep === 2 ? 'active' : '', currentStep > 2 ? 'completed' : '']">
            <div class="step-number">2</div>
            <span class="step-label">Info Akun</span>
          </div>
          <div class="step-connector"></div>
          <div :class="['step', currentStep === 3 ? 'active' : '']">
            <div class="step-number">3</div>
            <span class="step-label">Konfirmasi</span>
          </div>
        </div>
      </div>

      <!-- Step 1: Profile Data -->
      <form v-if="currentStep === 1" class="register-form" @submit.prevent="nextStep">
        <div class="step-header">
          <h3 class="step-title">Informasi Profil</h3>
          <p class="step-subtitle">Atur detail profil Anda terlebih dahulu</p>
        </div>

        <!-- Photo Upload -->
        <div class="form-group">
          <label class="form-label">
            <span class="label-text">Foto Profil</span>
            <span class="optional-text">(Opsional)</span>
          </label>
          <div class="photo-upload-section">
            <div class="photo-preview" @click="triggerFileInput">
              <div class="avatar-preview">
                <img 
                  v-if="previewImage" 
                  :src="previewImage" 
                  alt="Preview Foto Profil"
                  class="avatar-image"
                />
                <div v-else class="avatar-placeholder">
                  <svg class="camera-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                  </svg>
                  <span class="placeholder-text">Klik untuk unggah foto</span>
                </div>
                <div class="avatar-overlay">
                  <svg class="upload-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                  </svg>
                </div>
              </div>
            </div>
            <input 
              type="file" 
              ref="fileInput"
              @change="handleFileUpload"
              accept="image/*"
              class="file-input"
              style="display: none"
            />
            <div class="upload-info">
              <p class="upload-note">Format: JPG, PNG, JPEG (Maks 2MB)</p>
              <button 
                v-if="previewImage"
                type="button"
                @click="removePhoto"
                class="remove-photo-btn"
              >
                Hapus Foto
              </button>
            </div>
          </div>
        </div>

        <!-- Step Navigation -->
        <div class="step-navigation">
          <button type="button" class="btn-secondary" @click="goToLogin">
            Kembali ke Login
          </button>
          <button type="submit" class="btn-primary">
            Selanjutnya: Info Akun
            <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
          </button>
        </div>
      </form>

      <!-- Step 2: Account Information -->
      <form v-else-if="currentStep === 2" class="register-form" @submit.prevent="nextStep">
        <div class="step-header">
          <h3 class="step-title">Informasi Akun</h3>
          <p class="step-subtitle">Buat kredensial login Anda</p>
        </div>

        <!-- Username Input -->
        <div class="form-group">
          <label class="form-label">
            <span class="label-text">Username</span>
            <span class="required-star">*</span>
          </label>
          <div class="input-container">
            <div class="input-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 15C15.866 15 19 11.866 19 8C19 4.13401 15.866 1 12 1C8.13401 1 5 4.13401 5 8C5 11.866 8.13401 15 12 15Z" stroke="currentColor" stroke-width="2"/>
                <path d="M8 21V19C8 17.9391 8.42143 16.9217 9.17157 16.1716C9.92172 15.4214 10.9391 15 12 15C13.0609 15 14.0783 15.4214 14.8284 16.1716C15.5786 16.9217 16 17.9391 16 19V21" stroke="currentColor" stroke-width="2"/>
              </svg>
            </div>
            <input 
              v-model="form.username"
              type="text" 
              class="form-input"
              placeholder="Masukkan username"
              required
              minlength="3"
              maxlength="255"
              @input="clearError"
            >
          </div>
          <p class="input-note">Minimal 3 karakter</p>
        </div>

        <!-- Email Input -->
        <div class="form-group">
          <label class="form-label">
            <span class="label-text">Alamat Email</span>
            <span class="required-star">*</span>
          </label>
          <div class="input-container">
            <div class="input-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4 7L10.94 11.337C11.588 11.743 12.412 11.743 13.06 11.337L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="2"/>
              </svg>
            </div>
            <input 
              v-model="form.email"
              type="email" 
              class="form-input"
              placeholder="contoh@domain.com"
              required
              @input="clearError"
            >
          </div>
        </div>

        <!-- Phone Number Input -->
        <div class="form-group">
          <label class="form-label">
            <span class="label-text">Nomor WhatsApp</span>
            <span class="required-star">*</span>
          </label>
          <div class="input-container">
            <div class="input-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M22 2L15 9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M22 2L15 9M2 22L9 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M16 8L18 10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M6 14L8 16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M3 21L4.5 16.5C3.5 14.5 3 12.5 3 10.5C3 6.5 6.5 3 12 3C17.5 3 21 6.5 21 10.5C21 14.5 17.5 18 12 18C10 18 8 17.5 6.5 16.5L3 21Z" stroke="currentColor" stroke-width="2"/>
              </svg>
            </div>
            <input 
              v-model="form.phone"
              type="tel" 
              class="form-input"
              placeholder="081234567890"
              required
              @input="clearError"
            >
          </div>
          <p class="input-note">Gunakan nomor aktif (contoh: 081234567890 atau 6281234567890)</p>
        </div>

        <!-- Password Input -->
        <div class="form-group">
          <label class="form-label">
            <span class="label-text">Kata Sandi</span>
            <span class="required-star">*</span>
          </label>
          <div class="input-container">
            <div class="input-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="3" y="11" width="18" height="11" rx="2" stroke="currentColor" stroke-width="2"/>
                <path d="M7 11V7C7 4.23858 9.23858 2 12 2C14.7614 2 17 4.23858 17 7V11" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <circle cx="12" cy="15" r="1" fill="currentColor"/>
              </svg>
            </div>
            <input 
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'" 
              class="form-input password-input"
              placeholder="Masukkan kata sandi"
              required
              minlength="6"
              maxlength="10"
              @input="clearError"
            >
            <button 
              type="button" 
              class="password-toggle"
              @click="showPassword = !showPassword"
            >
              <svg v-if="showPassword" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M2 12C2 12 5 5 12 5C19 5 22 12 22 12C22 12 19 19 12 19C5 19 2 12 2 12Z" stroke="currentColor" stroke-width="2"/>
                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
              </svg>
              <svg v-else viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M2 12C2 12 5 5 12 5C19 5 22 12 22 12C22 12 19 19 12 19C5 19 2 12 2 12Z" stroke="currentColor" stroke-width="2"/>
                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                <path d="M4 4L20 20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              </svg>
            </button>
          </div>
          <p class="input-note">Kata sandi 6-10 karakter</p>
        </div>

        <!-- Confirm Password Input -->
        <div class="form-group">
          <label class="form-label">
            <span class="label-text">Konfirmasi Kata Sandi</span>
            <span class="required-star">*</span>
          </label>
          <div class="input-container">
            <div class="input-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="3" y="11" width="18" height="11" rx="2" stroke="currentColor" stroke-width="2"/>
                <path d="M7 11V7C7 4.23858 9.23858 2 12 2C14.7614 2 17 4.23858 17 7V11" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <circle cx="12" cy="15" r="1" fill="currentColor"/>
              </svg>
            </div>
            <input 
              v-model="form.confirmPassword"
              :type="showConfirmPassword ? 'text' : 'password'" 
              class="form-input"
              placeholder="Konfirmasi kata sandi"
              required
              @input="clearError"
            >
            <button 
              type="button" 
              class="password-toggle"
              @click="showConfirmPassword = !showConfirmPassword"
            >
              <svg v-if="showConfirmPassword" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M2 12C2 12 5 5 12 5C19 5 22 12 22 12C22 12 19 19 12 19C5 19 2 12 2 12Z" stroke="currentColor" stroke-width="2"/>
                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
              </svg>
              <svg v-else viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M2 12C2 12 5 5 12 5C19 5 22 12 22 12C22 12 19 19 12 19C5 19 2 12 2 12Z" stroke="currentColor" stroke-width="2"/>
                <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                <path d="M4 4L20 20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              </svg>
            </button>
          </div>
        </div>

        <!-- Step Navigation -->
        <div class="step-navigation">
          <button type="button" class="btn-secondary" @click="prevStep">
            <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            Kembali
          </button>
          <button type="submit" class="btn-primary">
            Selanjutnya: Konfirmasi
            <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
            </svg>
          </button>
        </div>
      </form>

      <!-- Step 3: Confirmation -->
      <div v-else class="register-form">
        <div class="step-header">
          <h3 class="step-title">Konfirmasi Data</h3>
          <p class="step-subtitle">Periksa kembali detail registrasi Anda</p>
        </div>

        <!-- Data Review -->
        <div class="data-review">
          <div class="review-section">
            <h4 class="review-title">Informasi Profil</h4>
            <div class="review-item">
              <span class="review-label">Foto Profil:</span>
              <div class="review-value">
                <img 
                  v-if="previewImage" 
                  :src="previewImage" 
                  alt="Foto Profil"
                  class="review-avatar"
                />
                <span v-else class="no-photo">Tidak ada foto</span>
              </div>
            </div>
          </div>

          <div class="review-section">
            <h4 class="review-title">Informasi Akun</h4>
            <div class="review-item">
              <span class="review-label">Username:</span>
              <span class="review-value">{{ form.username }}</span>
            </div>
            <div class="review-item">
              <span class="review-label">Email:</span>
              <span class="review-value">{{ form.email }}</span>
            </div>
            <div class="review-item">
              <span class="review-label">Nomor WA:</span>
              <span class="review-value">{{ formatPhoneNumber(form.phone) }}</span>
            </div>
          </div>
        </div>

        <!-- Registration Info -->
        <div class="registration-info">
          <div class="info-icon">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2"/>
              <path d="M12 16V12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <path d="M12 8H12.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
          </div>
          <div class="info-content">
            <p class="info-title">Pemberitahuan Registrasi</p>
            <p class="info-text">
              Akun kasir Anda akan menunggu persetujuan dari Super Admin. 
              Anda dapat login setelah akun disetujui.
            </p>
          </div>
        </div>

        <!-- Step Navigation -->
        <div class="step-navigation">
          <button type="button" class="btn-secondary" @click="prevStep">
            <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
            </svg>
            Kembali
          </button>
          <button 
            type="button" 
            :disabled="loading"
            :class="['btn-primary', loading ? 'loading' : '']"
            @click="handleRegister"
          >
            <span v-if="loading" class="btn-loader"></span>
            <span class="btn-text">
              {{ loading ? 'Mendaftarkan...' : 'Daftarkan Akun Kasir' }}
            </span>
          </button>
        </div>
      </div>

      <!-- Success Message -->
      <div v-if="showSuccess" class="success-alert">
        <div class="success-icon">
          <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2"/>
            <path d="M16 10L11 15L8 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>
        <div class="success-content">
          <p class="success-title">Registrasi Berhasil!</p>
          <p class="success-text">
            Akun kasir telah didaftarkan. Harap tunggu persetujuan dari Super Admin.
            Anda akan menerima notifikasi setelah akun disetujui.
          </p>
        </div>
      </div>

      <!-- Error Message -->
      <div v-if="error" class="error-alert">
        <div class="error-icon">
          <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2"/>
            <path d="M12 8V12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            <path d="M12 16H12.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          </svg>
        </div>
        <div class="error-content">
          <p class="error-message">{{ error }}</p>
        </div>
      </div>

      <!-- Login Link -->
      <div class="login-link">
        <span class="login-text">Sudah punya akun? </span>
        <a href="#" @click.prevent="goToLogin" class="login-action">Masuk di sini</a>
      </div>

      <!-- Footer -->
      <div class="register-footer">
        <p class="footer-text">
          © 2025 KasirPro Sistem POS. Hak Cipta Dilindungi.
          <span class="footer-links">
            <a href="#" class="footer-link">Kebijakan Privasi</a>
            <span class="separator">•</span>
            <a href="#" class="footer-link">Ketentuan Layanan</a>
          </span>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  layout: 'auth'
})

const router = useRouter()

const currentStep = ref(1)
const loading = ref(false)
const error = ref('')
const showSuccess = ref(false)
const previewImage = ref('')
const fileInput = ref<HTMLInputElement>()
const uploadedFile = ref<File | null>(null)
const showPassword = ref(false)
const showConfirmPassword = ref(false)

const form = ref({
  username: '',
  email: '',
  phone: '',
  password: '',
  confirmPassword: ''
})

// Format nomor telepon untuk tampilan
const formatPhoneNumber = (phone: string) => {
  if (!phone) return '-'
  if (phone.length > 8) {
    return phone.slice(0, 4) + '****' + phone.slice(-4)
  }
  return phone
}

const nextStep = () => {
  if (validateCurrentStep()) {
    currentStep.value++
    error.value = ''
  }
}

const prevStep = () => {
  currentStep.value--
  error.value = ''
}

const validateCurrentStep = (): boolean => {
  error.value = ''

  if (currentStep.value === 1) {
    return true
  } else if (currentStep.value === 2) {
    if (!form.value.username.trim()) {
      error.value = 'Username wajib diisi'
      return false
    }
    if (form.value.username.length < 3) {
      error.value = 'Username minimal 3 karakter'
      return false
    }
    
    if (!form.value.email.trim()) {
      error.value = 'Email wajib diisi'
      return false
    }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!emailRegex.test(form.value.email)) {
      error.value = 'Format email tidak valid'
      return false
    }
    
    if (!form.value.phone.trim()) {
      error.value = 'Nomor WhatsApp wajib diisi'
      return false
    }
    const phoneRegex = /^[0-9]{10,15}$/
    const cleanPhone = form.value.phone.replace(/\D/g, '')
    if (!phoneRegex.test(cleanPhone)) {
      error.value = 'Nomor WhatsApp tidak valid (10-15 digit angka)'
      return false
    }
    
    if (!form.value.password) {
      error.value = 'Kata sandi wajib diisi'
      return false
    }
    if (form.value.password.length < 6) {
      error.value = 'Kata sandi minimal 6 karakter'
      return false
    }
    if (form.value.password.length > 10) {
      error.value = 'Kata sandi maksimal 10 karakter'
      return false
    }
    if (!form.value.confirmPassword) {
      error.value = 'Konfirmasi kata sandi wajib diisi'
      return false
    }
    if (form.value.password !== form.value.confirmPassword) {
      error.value = 'Konfirmasi kata sandi tidak cocok'
      return false
    }
  }

  return true
}

const triggerFileInput = () => {
  fileInput.value?.click()
}

const handleFileUpload = (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files && input.files[0]) {
    const file = input.files[0]
    
    if (!file.type.startsWith('image/')) {
      error.value = 'Pilih file gambar yang valid (JPG, PNG, JPEG)'
      setTimeout(() => { error.value = '' }, 5000)
      return
    }
    
    if (file.size > 2 * 1024 * 1024) {
      error.value = 'Maksimal ukuran file 2MB'
      setTimeout(() => { error.value = '' }, 5000)
      return
    }
    
    uploadedFile.value = file
    
    const reader = new FileReader()
    reader.onload = (e) => {
      previewImage.value = e.target?.result as string
    }
    reader.readAsDataURL(file)
  }
}

const removePhoto = () => {
  previewImage.value = ''
  uploadedFile.value = null
  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

const fileToBase64 = (file: File): Promise<string> => {
  return new Promise((resolve, reject) => {
    const reader = new FileReader()
    reader.readAsDataURL(file)
    reader.onload = () => resolve(reader.result as string)
    reader.onerror = error => reject(error)
  })
}

const formatPhoneForAPI = (phone: string): string => {
  let cleanPhone = phone.replace(/\D/g, '')
  
  if (cleanPhone.startsWith('0')) {
    cleanPhone = '62' + cleanPhone.substring(1)
  } else if (cleanPhone.startsWith('8')) {
    cleanPhone = '62' + cleanPhone
  }
  
  return cleanPhone
}

const handleRegister = async () => {
  if (!validateCurrentStep()) {
    return
  }

  try {
    loading.value = true
    console.log('🔄 Memulai proses registrasi...', {
      username: form.value.username,
      email: form.value.email,
      phone: form.value.phone,
      has_photo: !!previewImage.value
    })

    let gambarBase64 = null
    if (uploadedFile.value) {
      try {
        gambarBase64 = await fileToBase64(uploadedFile.value)
        console.log('📸 Gambar dikonversi ke base64')
      } catch (err) {
        console.error('❌ Error konversi file ke base64:', err)
        error.value = 'Gagal memproses gambar. Silakan coba lagi.'
        loading.value = false
        return
      }
    }

    const formattedPhone = formatPhoneForAPI(form.value.phone)

    const registrationData = {
      username: form.value.username.trim(),
      email: form.value.email.trim().toLowerCase(),
      phone: formattedPhone,
      password: form.value.password,
      confirm_password: form.value.confirmPassword,
      gambar: gambarBase64
    }

    console.log('📤 Mengirim data registrasi:', {
      ...registrationData,
      gambar: gambarBase64 ? '[BASE64_IMAGE]' : null
    })

    const response = await $fetch('http://localhost:8080/api/register', {
      method: 'POST',
      body: registrationData,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      }
    })

    console.log('📥 Response registrasi:', response)

    if (response.success) {
      showSuccess.value = true
      error.value = ''
      
      setTimeout(() => {
        goToLogin()
      }, 5000)

    } else {
      throw new Error(response.message || 'Gagal mendaftarkan akun')
    }

  } catch (err: any) {
    console.error('💥 Error registrasi:', err)
    
    if (err.data?.message) {
      error.value = err.data.message
    } else if (err.message) {
      error.value = err.message
    } else if (err.data?.errors) {
      const firstError = Object.values(err.data.errors)[0] as string[]
      error.value = firstError[0] || 'Terjadi kesalahan validasi'
    } else {
      error.value = 'Terjadi kesalahan saat registrasi. Silakan coba lagi.'
    }
  } finally {
    loading.value = false
  }
}

const goToLogin = () => {
  navigateTo('/auth/login')
}

const clearError = () => {
  if (error.value) {
    error.value = ''
  }
}
</script>

<style scoped>
/* FULLSCREEN BLACK BACKGROUND - SAMA PERSIS DENGAN LOGIN */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

html, body {
  margin: 0;
  padding: 0;
  width: 100%;
  height: 100%;
  overflow-x: hidden;
}

.register-container {
  min-height: 100vh;
  width: 100vw;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  margin: 0;
  background: #0a0c10;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  overflow-y: auto;
  overflow-x: hidden;
}

.background-elements {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  width: 100%;
  height: 100%;
  z-index: 0;
  background: #0a0c10;
}

.bg-blur-1 {
  position: absolute;
  top: -10%;
  right: -5%;
  width: 60vw;
  height: 60vw;
  background: radial-gradient(circle at center, rgba(59, 130, 246, 0.15) 0%, rgba(124, 58, 237, 0.05) 70%);
  border-radius: 50%;
  filter: blur(80px);
}

.bg-blur-2 {
  position: absolute;
  bottom: -10%;
  left: -5%;
  width: 60vw;
  height: 60vw;
  background: radial-gradient(circle at center, rgba(30, 41, 59, 0.3) 0%, rgba(15, 23, 42, 0.1) 70%);
  border-radius: 50%;
  filter: blur(80px);
}

.bg-grid {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  width: 100%;
  height: 100%;
  background-image: 
    linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
  background-size: 50px 50px;
  opacity: 0.4;
}

.register-card {
  width: 100%;
  max-width: 500px;
  background: rgba(10, 14, 23, 0.85);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border-radius: 24px;
  padding: 40px;
  box-shadow: 
    0 25px 50px -12px rgba(0, 0, 0, 0.8),
    0 0 0 1px rgba(255, 255, 255, 0.05),
    inset 0 1px 0 rgba(255, 255, 255, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.05);
  position: relative;
  z-index: 1;
  animation: cardEnter 0.6s cubic-bezier(0.4, 0, 0.2, 1);
  margin: 20px;
}

@keyframes cardEnter {
  from {
    opacity: 0;
    transform: translateY(20px) scale(0.95);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

.register-header {
  margin-bottom: 32px;
  text-align: center;
}

.logo-wrapper {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
  margin-bottom: 24px;
}

.logo-icon {
  width: 56px;
  height: 56px;
  background: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%);
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.4);
}

.logo-icon svg {
  width: 28px;
  height: 28px;
}

.logo-text {
  text-align: left;
}

.logo-title {
  font-size: 28px;
  font-weight: 800;
  color: #ffffff;
  margin: 0;
  letter-spacing: -0.5px;
  text-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
}

.logo-highlight {
  color: #3b82f6;
}

.logo-subtitle {
  color: #cbd5e1;
  font-size: 14px;
  font-weight: 500;
  margin: 4px 0 0 0;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
}

.welcome-section {
  margin-bottom: 8px;
}

.welcome-title {
  font-size: 24px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 8px 0;
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.welcome-subtitle {
  color: #cbd5e1;
  font-size: 14px;
  margin: 0;
}

/* Steps Container */
.steps-container {
  margin-bottom: 32px;
}

.steps {
  display: flex;
  justify-content: space-between;
  align-items: center;
  position: relative;
}

.steps::before {
  content: '';
  position: absolute;
  top: 20px;
  left: 30px;
  right: 30px;
  height: 2px;
  background: rgba(51, 65, 85, 0.5);
  z-index: 1;
}

.step {
  display: flex;
  flex-direction: column;
  align-items: center;
  position: relative;
  z-index: 2;
  background: rgba(10, 14, 23, 0.85);
  padding: 0 8px;
}

.step-number {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 600;
  font-size: 14px;
  margin-bottom: 8px;
  background: rgba(30, 41, 59, 0.8);
  color: #94a3b8;
  border: 2px solid rgba(51, 65, 85, 0.5);
  transition: all 0.3s;
}

.step.active .step-number {
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
  color: white;
  border-color: #3b82f6;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.step.completed .step-number {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  color: white;
  border-color: #10b981;
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.step-label {
  font-size: 12px;
  font-weight: 500;
  color: #94a3b8;
  text-align: center;
}

.step.active .step-label {
  color: #3b82f6;
  font-weight: 600;
}

.step.completed .step-label {
  color: #10b981;
  font-weight: 600;
}

/* Step Header */
.step-header {
  text-align: center;
  margin-bottom: 24px;
}

.step-title {
  font-size: 20px;
  font-weight: 700;
  color: #ffffff;
  margin: 0 0 8px 0;
}

.step-subtitle {
  color: #cbd5e1;
  font-size: 13px;
  margin: 0;
  line-height: 1.4;
}

.register-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

/* Form Elements */
.form-group {
  margin-bottom: 0;
}

.form-label {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-bottom: 12px;
  font-weight: 600;
  color: #f1f5f9;
  font-size: 14px;
}

.label-text {
  font-weight: 600;
}

.required-star {
  color: #ef4444;
  font-size: 12px;
  margin-left: 2px;
}

.optional-text {
  color: #94a3b8;
  font-size: 12px;
  font-style: italic;
  margin-left: 4px;
}

.input-container {
  position: relative;
  display: flex;
  align-items: center;
}

.input-icon {
  position: absolute;
  left: 16px;
  color: #94a3b8;
  width: 20px;
  height: 20px;
  pointer-events: none;
  z-index: 1;
}

.input-icon svg {
  width: 100%;
  height: 100%;
}

.form-input {
  width: 100%;
  padding: 16px 16px 16px 48px;
  background: rgba(20, 28, 40, 0.6);
  border: 2px solid rgba(51, 65, 85, 0.5);
  border-radius: 12px;
  font-size: 15px;
  color: #ffffff;
  transition: all 0.3s;
  font-family: inherit;
}

.form-input:focus {
  outline: none;
  border-color: #3b82f6;
  background: rgba(30, 41, 59, 0.8);
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
}

.form-input::placeholder {
  color: #94a3b8;
  font-size: 14px;
}

.password-input {
  padding-right: 48px;
}

.password-toggle {
  position: absolute;
  right: 16px;
  background: none;
  border: none;
  color: #94a3b8;
  cursor: pointer;
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s;
}

.password-toggle:hover {
  color: #cbd5e1;
}

.password-toggle svg {
  width: 100%;
  height: 100%;
}

.input-note {
  color: #94a3b8;
  font-size: 12px;
  margin: 8px 0 0 0;
}

/* Photo Upload */
.photo-upload-section {
  text-align: center;
}

.photo-preview {
  cursor: pointer;
  margin-bottom: 12px;
}

.avatar-preview {
  position: relative;
  display: inline-block;
  width: 120px;
  height: 120px;
  border-radius: 50%;
  border: 3px dashed rgba(51, 65, 85, 0.5);
  overflow: hidden;
  transition: all 0.3s;
}

.avatar-preview:hover {
  border-color: #3b82f6;
  border-style: solid;
}

.avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.avatar-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background: rgba(20, 28, 40, 0.6);
  color: #94a3b8;
}

.camera-icon {
  width: 32px;
  height: 32px;
  margin-bottom: 8px;
  color: #94a3b8;
}

.placeholder-text {
  font-size: 12px;
  text-align: center;
  line-height: 1.2;
  color: #94a3b8;
  max-width: 80%;
}

.avatar-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s;
}

.avatar-preview:hover .avatar-overlay {
  opacity: 1;
}

.upload-icon {
  width: 24px;
  height: 24px;
  color: white;
}

.upload-info {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
}

.upload-note {
  color: #94a3b8;
  font-size: 12px;
  margin: 0;
  text-align: center;
}

.remove-photo-btn {
  padding: 6px 12px;
  background: rgba(239, 68, 68, 0.2);
  color: #fca5a5;
  border: 1px solid rgba(239, 68, 68, 0.3);
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
}

.remove-photo-btn:hover {
  background: rgba(239, 68, 68, 0.3);
}

/* Data Review */
.data-review {
  background: rgba(20, 28, 40, 0.6);
  border-radius: 16px;
  padding: 20px;
  margin-bottom: 16px;
  border: 1px solid rgba(51, 65, 85, 0.3);
}

.review-section {
  margin-bottom: 20px;
}

.review-section:last-child {
  margin-bottom: 0;
}

.review-title {
  font-size: 16px;
  font-weight: 600;
  color: #f1f5f9;
  margin: 0 0 12px 0;
  padding-bottom: 8px;
  border-bottom: 1px solid rgba(51, 65, 85, 0.5);
}

.review-item {
  display: flex;
  align-items: flex-start;
  margin-bottom: 12px;
}

.review-item:last-child {
  margin-bottom: 0;
}

.review-label {
  font-weight: 500;
  color: #94a3b8;
  width: 100px;
  flex-shrink: 0;
  font-size: 14px;
}

.review-value {
  flex: 1;
  color: #f1f5f9;
  font-size: 14px;
  line-height: 1.4;
}

.review-avatar {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid rgba(51, 65, 85, 0.5);
}

.no-photo {
  color: #94a3b8;
  font-style: italic;
}

/* Registration Info */
.registration-info {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(37, 99, 235, 0.05) 100%);
  border: 1px solid rgba(59, 130, 246, 0.2);
  border-radius: 12px;
  margin-top: 8px;
}

.info-icon {
  width: 24px;
  height: 24px;
  color: #60a5fa;
  flex-shrink: 0;
  margin-top: 2px;
}

.info-icon svg {
  width: 100%;
  height: 100%;
}

.info-content {
  flex: 1;
}

.info-title {
  font-weight: 600;
  color: #93c5fd;
  margin: 0 0 4px 0;
  font-size: 14px;
}

.info-text {
  color: #cbd5e1;
  margin: 0;
  font-size: 13px;
  line-height: 1.4;
}

/* Step Navigation */
.step-navigation {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-top: 16px;
  gap: 12px;
}

.btn-primary, .btn-secondary {
  padding: 14px 24px;
  border: none;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  align-items: center;
  gap: 8px;
  font-family: inherit;
}

.btn-primary {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  color: white;
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.btn-primary:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.btn-primary.loading {
  pointer-events: none;
}

.btn-secondary {
  background: rgba(20, 28, 40, 0.6);
  color: #cbd5e1;
  border: 1px solid rgba(51, 65, 85, 0.5);
}

.btn-secondary:hover {
  background: rgba(30, 41, 59, 0.8);
  border-color: rgba(100, 116, 139, 0.8);
}

.btn-icon {
  width: 16px;
  height: 16px;
}

.btn-loader {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top: 2px solid white;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.btn-text {
  font-weight: 600;
}

/* Success Alert */
.success-alert {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(5, 150, 105, 0.05) 100%);
  border: 1px solid rgba(16, 185, 129, 0.2);
  border-radius: 12px;
  margin-top: 16px;
  animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.success-icon {
  width: 24px;
  height: 24px;
  color: #10b981;
  flex-shrink: 0;
  margin-top: 2px;
}

.success-icon svg {
  width: 100%;
  height: 100%;
}

.success-content {
  flex: 1;
}

.success-title {
  font-weight: 600;
  color: #10b981;
  margin: 0 0 4px 0;
  font-size: 14px;
}

.success-text {
  color: #a7f3d0;
  margin: 0;
  font-size: 13px;
  line-height: 1.4;
}

/* Error Alert */
.error-alert {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  background: linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(220, 38, 38, 0.05) 100%);
  border: 1px solid rgba(239, 68, 68, 0.2);
  border-radius: 12px;
  margin-top: 16px;
  animation: shake 0.5s ease-in-out;
}

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-4px); }
  75% { transform: translateX(4px); }
}

.error-icon {
  width: 20px;
  height: 20px;
  color: #f87171;
  flex-shrink: 0;
  margin-top: 2px;
}

.error-icon svg {
  width: 100%;
  height: 100%;
}

.error-content {
  flex: 1;
}

.error-message {
  font-size: 14px;
  font-weight: 500;
  color: #fecaca;
  margin: 0;
  line-height: 1.4;
}

/* Login Link */
.login-link {
  text-align: center;
  margin-top: 24px;
  padding: 16px;
  background: rgba(20, 28, 40, 0.6);
  border-radius: 12px;
  border: 1px solid rgba(51, 65, 85, 0.3);
}

.login-text {
  color: #e2e8f0;
  font-size: 14px;
}

.login-action {
  color: #60a5fa;
  font-weight: 600;
  text-decoration: none;
  margin-left: 4px;
  font-size: 14px;
  transition: color 0.2s;
}

.login-action:hover {
  color: #93c5fd;
  text-decoration: underline;
}

/* Footer */
.register-footer {
  margin-top: 32px;
  padding-top: 24px;
  border-top: 1px solid rgba(51, 65, 85, 0.5);
}

.footer-text {
  text-align: center;
  color: #94a3b8;
  font-size: 12px;
  margin: 0 0 16px 0;
  line-height: 1.5;
}

.footer-links {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-left: 8px;
}

.footer-link {
  color: #60a5fa;
  text-decoration: none;
  font-size: 12px;
  font-weight: 500;
  transition: color 0.2s;
}

.footer-link:hover {
  color: #93c5fd;
  text-decoration: underline;
}

.separator {
  color: #64748b;
}

/* Responsive Design */
@media (max-width: 640px) {
  .register-card {
    max-width: 460px;
    padding: 32px 24px;
    margin: 16px;
  }
  
  .logo-wrapper {
    flex-direction: column;
    text-align: center;
  }
  
  .logo-text {
    text-align: center;
  }
  
  .step-navigation {
    flex-direction: column;
  }
  
  .btn-primary, .btn-secondary {
    width: 100%;
    justify-content: center;
  }
  
  .review-item {
    flex-direction: column;
    gap: 4px;
  }
  
  .review-label {
    width: 100%;
  }
  
  .steps::before {
    left: 20px;
    right: 20px;
  }
}

@media (max-width: 480px) {
  .register-container {
    padding: 0;
  }
  
  .register-card {
    max-width: 100%;
    padding: 28px 20px;
    margin: 12px;
    border-radius: 20px;
  }
  
  .logo-title {
    font-size: 24px;
  }
  
  .welcome-title {
    font-size: 20px;
  }
  
  .step-title {
    font-size: 18px;
  }
  
  .step-number {
    width: 32px;
    height: 32px;
    font-size: 12px;
  }
  
  .step-label {
    font-size: 10px;
  }
  
  .form-input {
    padding: 14px 14px 14px 44px;
    font-size: 14px;
  }
  
  .avatar-preview {
    width: 100px;
    height: 100px;
  }
  
  .registration-info,
  .success-alert,
  .error-alert {
    padding: 12px;
  }
}
</style>