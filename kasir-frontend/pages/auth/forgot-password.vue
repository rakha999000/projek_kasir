<template>
  <div class="lupa-password-container">
    <!-- Background Elements - SAMA PERSIS DENGAN LOGIN -->
    <div class="background-elements">
      <div class="bg-blur-1"></div>
      <div class="bg-blur-2"></div>
      <div class="bg-grid"></div>
    </div>

    <!-- Forgot Password Card -->
    <div class="lupa-password-card">
      <!-- Header -->
      <div class="lupa-password-header">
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
            <p class="logo-subtitle">Pemulihan Password</p>
          </div>
        </div>
        
        <div class="welcome-section">
          <h2 class="welcome-title">Lupa Password?</h2>
          <p class="welcome-subtitle">
            {{ step === 1 ? 'Pilih metode untuk menerima kode OTP' : 
               step === 2 ? 'Masukkan kode OTP yang telah dikirim' :
               'Buat password baru Anda' }}
          </p>
        </div>
      </div>

      <!-- Step 1: Request OTP -->
      <div v-if="step === 1" class="step-content">
        <form @submit.prevent="requestOTP" class="lupa-password-form">
          <!-- Method Selector -->
          <div class="method-selector">
            <button 
              type="button"
              class="method-btn"
              :class="{ active: metode === 'email' }"
              @click="metode = 'email'"
            >
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4 7L10.94 11.337C11.588 11.743 12.412 11.743 13.06 11.337L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="2"/>
              </svg>
              <span>Email</span>
            </button>
            <button 
              type="button"
              class="method-btn"
              :class="{ active: metode === 'wa' }"
              @click="metode = 'wa'"
            >
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M3 21L4.5 16.5C3.5 14.5 3 12.5 3 10.5C3 6.5 6.5 3 12 3C17.5 3 21 6.5 21 10.5C21 14.5 17.5 18 12 18C10 18 8 17.5 6.5 16.5L3 21Z" stroke="currentColor" stroke-width="2"/>
                <circle cx="9" cy="10" r="1.5" fill="currentColor"/>
                <circle cx="15" cy="10" r="1.5" fill="currentColor"/>
              </svg>
              <span>WhatsApp</span>
            </button>
          </div>

          <!-- Input Field -->
          <div class="form-group">
            <label class="form-label">
              {{ metode === 'email' ? 'Alamat Email' : 'Nomor WhatsApp' }}
              <span class="required-star">*</span>
            </label>
            <div class="input-container" :class="{ 'focused': inputFocused }">
              <div class="input-icon">
                <svg v-if="metode === 'email'" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M4 7L10.94 11.337C11.588 11.743 12.412 11.743 13.06 11.337L20 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                  <rect x="3" y="5" width="18" height="14" rx="2" stroke="currentColor" stroke-width="2"/>
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M22 2L15 9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M22 2L15 9M2 22L9 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M16 8L18 10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M6 14L8 16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <input 
                v-model="form.kontak"
                :type="metode === 'email' ? 'email' : 'tel'"
                class="form-input"
                :placeholder="metode === 'email' ? 'nama@perusahaan.com' : '081234567890'"
                required
                @focus="inputFocused = true"
                @blur="inputFocused = false"
                @input="clearError"
              >
            </div>
            <p v-if="metode === 'wa'" class="input-note">
              Contoh: 081234567890 atau 6281234567890
            </p>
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
            <span class="error-message">{{ error }}</span>
          </div>

          <!-- Submit Button -->
          <button 
            type="submit" 
            class="submit-btn"
            :disabled="loading || !form.kontak"
          >
            <span v-if="loading" class="btn-loader"></span>
            <span class="btn-text">
              {{ loading ? 'Mengirim...' : 'Kirim Kode OTP' }}
            </span>
          </button>
        </form>
      </div>

      <!-- Step 2: Verify OTP -->
      <div v-else-if="step === 2" class="step-content">
        <form @submit.prevent="verifyOTP" class="lupa-password-form">
          <div class="form-group">
            <label class="form-label">
              Kode OTP
              <span class="required-star">*</span>
            </label>
            <p class="otp-info" v-if="kontakTersamar">
              Kode telah dikirim ke <strong>{{ kontakTersamar }}</strong>
            </p>
            
            <div class="otp-input-container">
              <input 
                v-for="(digit, index) in 6"
                :key="index"
                ref="otpInputs"
                v-model="otp[index]"
                type="text"
                class="otp-input"
                maxlength="1"
                @input="handleOtpInput(index, $event)"
                @keydown="handleOtpKeydown(index, $event)"
                @paste="handleOtpPaste"
              >
            </div>

            <div class="timer-container">
              <p v-if="timer > 0" class="timer-text">
                Kirim ulang dalam {{ Math.floor(timer / 60) }}:{{ (timer % 60).toString().padStart(2, '0') }}
              </p>
              <button 
                v-else
                type="button"
                class="resend-btn"
                @click="resendOTP"
                :disabled="resendLoading"
              >
                {{ resendLoading ? 'Mengirim...' : 'Kirim Ulang Kode' }}
              </button>
            </div>
          </div>

          <div v-if="error" class="error-alert">
            <div class="error-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2"/>
                <path d="M12 8V12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M12 16H12.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              </svg>
            </div>
            <span class="error-message">{{ error }}</span>
          </div>

          <div class="button-group">
            <button 
              type="button"
              class="back-btn"
              @click="step = 1"
            >
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M19 12H5M5 12L12 19M5 12L12 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span>Kembali</span>
            </button>
            <button 
              type="submit" 
              class="submit-btn"
              :disabled="loading || !isOtpComplete"
            >
              <span v-if="loading" class="btn-loader"></span>
              <span class="btn-text">Verifikasi</span>
            </button>
          </div>
        </form>
      </div>

      <!-- Step 3: New Password -->
      <div v-else-if="step === 3" class="step-content">
        <form @submit.prevent="resetPassword" class="lupa-password-form">
          <div class="form-group">
            <label class="form-label">
              Password Baru
              <span class="required-star">*</span>
            </label>
            <div class="input-container" :class="{ 'focused': passwordFocused }">
              <div class="input-icon">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <rect x="3" y="11" width="18" height="11" rx="2" stroke="currentColor" stroke-width="2"/>
                  <path d="M7 11V7C7 4.23858 9.23858 2 12 2C14.7614 2 17 4.23858 17 7V11" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <input 
                v-model="form.passwordBaru"
                :type="showPassword ? 'text' : 'password'"
                class="form-input password-input"
                placeholder="Masukkan password baru"
                required
                minlength="6"
                maxlength="10"
                @focus="passwordFocused = true"
                @blur="passwordFocused = false"
                @input="validatePassword"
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
            
            <!-- Password Strength -->
            <div class="password-strength" :class="passwordStrengthClass" v-if="form.passwordBaru">
              <div class="strength-bar">
                <div class="strength-fill" :style="passwordStrengthStyle"></div>
              </div>
              <span class="strength-text">{{ passwordStrengthText }}</span>
            </div>
            <p class="input-note">Password harus 6-10 karakter</p>
          </div>

          <div class="form-group">
            <label class="form-label">
              Konfirmasi Password
              <span class="required-star">*</span>
            </label>
            <div class="input-container" :class="{ 'focused': confirmFocused }">
              <div class="input-icon">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <rect x="3" y="11" width="18" height="11" rx="2" stroke="currentColor" stroke-width="2"/>
                  <path d="M7 11V7C7 4.23858 9.23858 2 12 2C14.7614 2 17 4.23858 17 7V11" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <input 
                v-model="form.konfirmasiPassword"
                :type="showConfirmPassword ? 'text' : 'password'"
                class="form-input"
                placeholder="Konfirmasi password baru"
                required
                @focus="confirmFocused = true"
                @blur="confirmFocused = false"
                @input="validatePassword"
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

          <!-- Password Match Indicator -->
          <div v-if="form.konfirmasiPassword" class="password-match" :class="{ 'match': passwordsMatch, 'mismatch': !passwordsMatch }">
            <div class="match-content">
              <span class="match-icon">
                <svg v-if="passwordsMatch" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M20 6L9 17L4 12" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <svg v-else viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M18 6L6 18M6 6L18 18" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </span>
              <span class="match-text">
                {{ passwordsMatch ? 'Password cocok' : 'Password tidak cocok' }}
              </span>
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
            <span class="error-message">{{ error }}</span>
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
              <p class="success-title">Password Berhasil Diubah!</p>
              <p class="success-text">
                Password Anda telah berhasil direset. Silakan login dengan password baru Anda.
              </p>
            </div>
          </div>

          <div class="button-group">
            <button 
              type="button"
              class="back-btn"
              @click="step = 2"
            >
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M19 12H5M5 12L12 19M5 12L12 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span>Kembali</span>
            </button>
            <button 
              type="submit" 
              class="submit-btn"
              :disabled="loading || !passwordsMatch || form.passwordBaru.length < 6 || form.passwordBaru.length > 10"
            >
              <span v-if="loading" class="btn-loader"></span>
              <span class="btn-text">Reset Password</span>
            </button>
          </div>
        </form>
      </div>

      <!-- Login Link -->
      <div class="login-link">
        <span class="login-text">Ingat password Anda? </span>
        <a href="#" @click.prevent="goToLogin" class="login-action">Masuk di sini</a>
      </div>

      <!-- Footer -->
      <div class="lupa-password-footer">
        <p class="footer-text">
          © 2025 KasirPro POS System. Hak Cipta Dilindungi.
          <span class="footer-links">
            <a href="#" class="footer-link">Kebijakan Privasi</a>
            <span class="separator">•</span>
            <a href="#" class="footer-link">Syarat & Ketentuan</a>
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
const config = useRuntimeConfig()

// State
const step = ref(1)
const metode = ref('email')
const loading = ref(false)
const resendLoading = ref(false)
const error = ref('')
const showSuccess = ref(false)
const verifyToken = ref('')

// Focus states
const inputFocused = ref(false)
const passwordFocused = ref(false)
const confirmFocused = ref(false)

// Password visibility
const showPassword = ref(false)
const showConfirmPassword = ref(false)

// Form Data
const form = ref({
  kontak: '',
  passwordBaru: '',
  konfirmasiPassword: ''
})

// OTP
const otp = ref(['', '', '', '', '', ''])
const otpInputs = ref<HTMLInputElement[]>([])
const timer = ref(0)
const timerInterval = ref<NodeJS.Timeout>()

// Computed
const isOtpComplete = computed(() => otp.value.every(digit => digit !== ''))

const kontakTersamar = computed(() => {
  if (!form.value.kontak) return ''
  
  if (metode.value === 'email') {
    const email = form.value.kontak
    const [nama, domain] = email.split('@')
    if (!nama || !domain) return email
    const namaTersamar = nama.charAt(0) + '*'.repeat(nama.length - 2) + nama.charAt(nama.length - 1)
    return `${namaTersamar}@${domain}`
  } else {
    const wa = form.value.kontak
    if (wa.length < 4) return wa
    return wa.slice(0, 2) + '*'.repeat(wa.length - 4) + wa.slice(-2)
  }
})

const passwordsMatch = computed(() => form.value.passwordBaru === form.value.konfirmasiPassword)

// Password Strength
const passwordStrength = computed(() => {
  const password = form.value.passwordBaru
  if (!password) return 0
  
  let strength = 0
  if (password.length >= 6) strength += 25
  if (password.length >= 8) strength += 25
  if (/[A-Z]/.test(password)) strength += 25
  if (/[0-9]/.test(password)) strength += 25
  
  return Math.min(strength, 100)
})

const passwordStrengthClass = computed(() => {
  if (passwordStrength.value < 25) return 'weak'
  if (passwordStrength.value < 50) return 'fair'
  if (passwordStrength.value < 75) return 'good'
  return 'strong'
})

const passwordStrengthText = computed(() => {
  if (!form.value.passwordBaru) return ''
  if (passwordStrength.value < 25) return 'Lemah'
  if (passwordStrength.value < 50) return 'Cukup'
  if (passwordStrength.value < 75) return 'Baik'
  return 'Kuat'
})

const passwordStrengthStyle = computed(() => ({
  width: `${passwordStrength.value}%`
}))

// Timer
const startTimer = (duration: number = 180) => {
  timer.value = duration
  if (timerInterval.value) clearInterval(timerInterval.value)
  
  timerInterval.value = setInterval(() => {
    if (timer.value > 0) {
      timer.value--
    } else {
      clearInterval(timerInterval.value)
    }
  }, 1000)
}

// OTP Handlers
const handleOtpInput = (index: number, event: Event) => {
  const input = event.target as HTMLInputElement
  const value = input.value.replace(/[^0-9]/g, '')
  
  if (value) {
    otp.value[index] = value
    if (index < 5 && otpInputs.value[index + 1]) {
      otpInputs.value[index + 1].focus()
    }
  } else {
    otp.value[index] = ''
  }
  
  clearError()
}

const handleOtpKeydown = (index: number, event: KeyboardEvent) => {
  if (event.key === 'Backspace' && !otp.value[index] && index > 0) {
    otpInputs.value[index - 1].focus()
  }
}

const handleOtpPaste = (event: ClipboardEvent) => {
  event.preventDefault()
  const pastedText = event.clipboardData?.getData('text')
  if (!pastedText) return
  
  const digits = pastedText.replace(/[^0-9]/g, '').split('')
  digits.forEach((digit, index) => {
    if (index < 6) {
      otp.value[index] = digit
    }
  })
  
  if (digits.length === 6) {
    otpInputs.value[5].focus()
  }
}

// API Calls
const API_BASE = 'http://localhost:8080/api'

const requestOTP = async () => {
  if (!form.value.kontak) {
    error.value = metode.value === 'email' ? 'Email harus diisi' : 'Nomor WhatsApp harus diisi'
    return
  }

  if (metode.value === 'email') {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    if (!emailRegex.test(form.value.kontak)) {
      error.value = 'Format email tidak valid'
      return
    }
  }

  try {
    loading.value = true
    error.value = ''
    
    console.log('📤 Mengirim request OTP:', {
      metode: metode.value,
      kontak: form.value.kontak
    })
    
    // Pilih endpoint berdasarkan metode
    const endpoint = metode.value === 'email' 
      ? `${API_BASE}/forgot-password/send-otp`
      : `${API_BASE}/otp/send`
    
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        [metode.value === 'email' ? 'email' : 'phone']: form.value.kontak
      })
    })

    const data = await response.json()
    console.log('📥 Response OTP:', data)

    if (!response.ok) {
      throw new Error(data.message || 'Gagal mengirim OTP')
    }

    if (data.success) {
      step.value = 2
      startTimer()
      error.value = ''
    } else {
      throw new Error(data.message)
    }

  } catch (err: any) {
    console.error('❌ Error:', err)
    error.value = err.message || 'Gagal mengirim kode OTP. Silakan coba lagi.'
  } finally {
    loading.value = false
  }
}

const verifyOTP = async () => {
  const kodeOTP = otp.value.join('')
  if (kodeOTP.length !== 6) {
    error.value = 'Kode OTP harus 6 digit'
    return
  }

  try {
    loading.value = true
    error.value = ''
    
    console.log('🔐 Verifikasi OTP:', kodeOTP)
    
    // Pilih endpoint berdasarkan metode
    const endpoint = metode.value === 'email'
      ? `${API_BASE}/forgot-password/verify-otp`
      : `${API_BASE}/otp/verify`
    
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        [metode.value === 'email' ? 'email' : 'phone']: form.value.kontak,
        otp_code: kodeOTP
      })
    })

    const data = await response.json()
    console.log('📥 Response Verify:', data)

    if (!response.ok) {
      throw new Error(data.message || 'Gagal verifikasi OTP')
    }

    if (data.success) {
      // Simpan token untuk reset password
      if (data.data?.verify_token) {
        verifyToken.value = data.data.verify_token
        console.log('✅ Token tersimpan:', verifyToken.value)
      }
      step.value = 3
      error.value = ''
    } else {
      throw new Error(data.message)
    }

  } catch (err: any) {
    console.error('❌ Error:', err)
    error.value = err.message || 'Kode OTP tidak valid. Silakan coba lagi.'
    
    // Reset OTP jika error
    otp.value = ['', '', '', '', '', '']
    if (otpInputs.value[0]) {
      otpInputs.value[0].focus()
    }
  } finally {
    loading.value = false
  }
}

const resendOTP = async () => {
  try {
    resendLoading.value = true
    error.value = ''
    
    console.log('📤 Mengirim ulang OTP')
    
    const endpoint = metode.value === 'email'
      ? `${API_BASE}/forgot-password/resend-otp`
      : `${API_BASE}/otp/resend`
    
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        [metode.value === 'email' ? 'email' : 'phone']: form.value.kontak
      })
    })

    const data = await response.json()
    console.log('📥 Response Resend:', data)

    if (!response.ok) {
      throw new Error(data.message || 'Gagal mengirim ulang OTP')
    }

    if (data.success) {
      otp.value = ['', '', '', '', '', '']
      startTimer()
      error.value = ''
    } else {
      throw new Error(data.message)
    }

  } catch (err: any) {
    console.error('❌ Error:', err)
    error.value = err.message || 'Gagal mengirim ulang kode. Silakan coba lagi.'
  } finally {
    resendLoading.value = false
  }
}

const resetPassword = async () => {
  if (!validateForm()) return

  const kodeOTP = otp.value.join('')

  try {
    loading.value = true
    error.value = ''
    
    console.log('🔄 Reset password...')
    console.log('📱 Metode:', metode.value)
    console.log('🔑 Token:', verifyToken.value)
    
    // ✅ PERBAIKAN: Endpoint yang benar untuk WhatsApp
    const endpoint = metode.value === 'email'
      ? `${API_BASE}/forgot-password/reset-password`
      : `${API_BASE}/otp/reset-password` // INI YANG BENAR!
    
    // Body request
    const body: any = {
      otp_code: kodeOTP,
      new_password: form.value.passwordBaru,
      confirm_password: form.value.konfirmasiPassword
    }
    
    // Tambah field sesuai metode
    if (metode.value === 'email') {
      body.email = form.value.kontak
      body.verify_token = verifyToken.value
    } else {
      body.phone = form.value.kontak
      body.verify_token = verifyToken.value
    }
    
    console.log('📤 Endpoint:', endpoint)
    console.log('📦 Body:', body)
    
    const response = await fetch(endpoint, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify(body)
    })

    const data = await response.json()
    console.log('📥 Response Reset:', data)

    if (!response.ok) {
      throw new Error(data.message || 'Gagal reset password')
    }

    if (data.success) {
      showSuccess.value = true
      error.value = ''
      
      // Redirect ke login setelah 3 detik
      setTimeout(() => {
        goToLogin()
      }, 3000)
    } else {
      throw new Error(data.message)
    }

  } catch (err: any) {
    console.error('❌ Error:', err)
    error.value = err.message || 'Gagal mereset password. Silakan coba lagi.'
  } finally {
    loading.value = false
  }
}

const validateForm = (): boolean => {
  if (!form.value.passwordBaru) {
    error.value = 'Password baru harus diisi'
    return false
  }
  
  if (form.value.passwordBaru.length < 6) {
    error.value = 'Password minimal 6 karakter'
    return false
  }
  
  if (form.value.passwordBaru.length > 10) {
    error.value = 'Password maksimal 10 karakter'
    return false
  }
  
  if (!form.value.konfirmasiPassword) {
    error.value = 'Konfirmasi password harus diisi'
    return false
  }
  
  if (!passwordsMatch.value) {
    error.value = 'Password dan konfirmasi tidak cocok'
    return false
  }
  
  return true
}

const validatePassword = () => {
  if (error.value && error.value.includes('password')) {
    error.value = ''
  }
}

const clearError = () => {
  if (error.value) {
    error.value = ''
  }
}

const goToLogin = () => {
  navigateTo('/auth/login')
}

// Cleanup
onUnmounted(() => {
  if (timerInterval.value) {
    clearInterval(timerInterval.value)
  }
})
</script>

<style scoped>
/* DARK MODERN LAYOUT - SAMA PERSIS DENGAN HALAMAN LOGIN */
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

.lupa-password-container {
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
  overflow: hidden;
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

.lupa-password-card {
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

.lupa-password-header {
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

.step-content {
  animation: fadeIn 0.4s ease-out;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.method-selector {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin-bottom: 24px;
}

.method-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 14px;
  background: rgba(20, 28, 40, 0.6);
  border: 2px solid rgba(51, 65, 85, 0.5);
  border-radius: 12px;
  color: #94a3b8;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  font-family: inherit;
}

.method-btn svg {
  width: 20px;
  height: 20px;
}

.method-btn:hover {
  border-color: #3b82f6;
  color: #e2e8f0;
  background: rgba(30, 41, 59, 0.8);
}

.method-btn.active {
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.25) 0%, rgba(99, 102, 241, 0.15) 100%);
  border-color: #3b82f6;
  color: #3b82f6;
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.25);
}

.lupa-password-form {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.form-group {
  margin-bottom: 0;
}

.form-label {
  display: block;
  margin-bottom: 12px;
  font-weight: 600;
  color: #f1f5f9;
  font-size: 14px;
}

.required-star {
  color: #ef4444;
  margin-left: 2px;
}

.input-container {
  position: relative;
  display: flex;
  align-items: center;
  border: 2px solid rgba(51, 65, 85, 0.5);
  border-radius: 12px;
  transition: all 0.3s ease;
  background: rgba(20, 28, 40, 0.6);
}

.input-container.focused {
  border-color: #3b82f6;
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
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
  background: transparent;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  color: #ffffff;
  transition: all 0.3s;
  font-family: inherit;
}

.form-input:focus {
  outline: none;
}

.form-input::placeholder {
  color: #94a3b8;
  font-size: 14px;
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

.password-input {
  padding-right: 48px;
}

.input-note {
  color: #94a3b8;
  font-size: 0.75rem;
  margin: 8px 0 0 0;
}

.otp-info {
  color: #cbd5e1;
  font-size: 13px;
  margin: 4px 0 16px 0;
  padding: 8px 12px;
  background: rgba(20, 28, 40, 0.6);
  border-radius: 8px;
  border: 1px solid rgba(51, 65, 85, 0.3);
}

.otp-input-container {
  display: flex;
  gap: 10px;
  justify-content: center;
  margin-bottom: 20px;
}

.otp-input {
  width: 54px;
  height: 64px;
  background: rgba(20, 28, 40, 0.6);
  border: 2px solid rgba(51, 65, 85, 0.5);
  border-radius: 14px;
  font-size: 28px;
  font-weight: 700;
  text-align: center;
  color: #ffffff;
  transition: all 0.3s ease;
  font-family: 'Inter', monospace;
}

.otp-input:focus {
  outline: none;
  border-color: #3b82f6;
  background: rgba(30, 41, 59, 0.8);
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
}

.otp-input::-webkit-outer-spin-button,
.otp-input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.otp-input[type=number] {
  -moz-appearance: textfield;
}

.timer-container {
  text-align: center;
  margin: 16px 0 0;
}

.timer-text {
  color: #94a3b8;
  font-size: 14px;
  font-weight: 500;
}

.resend-btn {
  background: none;
  border: none;
  color: #60a5fa;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  padding: 8px 20px;
  border-radius: 8px;
  transition: all 0.3s ease;
  font-family: inherit;
}

.resend-btn:hover:not(:disabled) {
  background: rgba(59, 130, 246, 0.1);
  color: #93c5fd;
}

.resend-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.button-group {
  display: flex;
  gap: 12px;
  margin-top: 16px;
}

.back-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 14px;
  background: rgba(20, 28, 40, 0.6);
  border: 2px solid rgba(51, 65, 85, 0.5);
  border-radius: 12px;
  color: #94a3b8;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  font-family: inherit;
}

.back-btn svg {
  width: 20px;
  height: 20px;
}

.back-btn:hover {
  border-color: #3b82f6;
  color: #e2e8f0;
  background: rgba(30, 41, 59, 0.8);
}

.submit-btn {
  flex: 2;
  padding: 14px;
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
  color: white;
  border: none;
  border-radius: 12px;
  font-size: 15px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-family: inherit;
  position: relative;
  overflow: hidden;
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.submit-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 12px 30px rgba(59, 130, 246, 0.4);
}

.submit-btn:active:not(:disabled) {
  transform: translateY(0);
}

.submit-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  background: #334155;
  box-shadow: none;
}

.btn-loader {
  width: 20px;
  height: 20px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top: 2px solid white;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Password Strength */
.password-strength {
  margin-top: 12px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.strength-bar {
  flex: 1;
  height: 4px;
  background: rgba(71, 85, 105, 0.5);
  border-radius: 2px;
  overflow: hidden;
}

.strength-fill {
  height: 100%;
  border-radius: 2px;
  transition: all 0.3s ease;
}

.password-strength.weak .strength-fill {
  background: #ef4444;
}

.password-strength.fair .strength-fill {
  background: #f59e0b;
}

.password-strength.good .strength-fill {
  background: #10b981;
}

.password-strength.strong .strength-fill {
  background: #059669;
}

.strength-text {
  font-size: 12px;
  font-weight: 500;
  min-width: 40px;
}

.password-strength.weak .strength-text {
  color: #ef4444;
}

.password-strength.fair .strength-text {
  color: #f59e0b;
}

.password-strength.good .strength-text {
  color: #10b981;
}

.password-strength.strong .strength-text {
  color: #059669;
}

/* Password Match */
.password-match {
  padding: 12px 16px;
  border-radius: 12px;
  transition: all 0.3s ease;
  animation: slideDown 0.3s ease-out;
  border: 1px solid rgba(255, 255, 255, 0.05);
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

.password-match.match {
  background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(5, 150, 105, 0.05) 100%);
  border-color: rgba(16, 185, 129, 0.3);
}

.password-match.mismatch {
  background: linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(248, 113, 113, 0.05) 100%);
  border-color: rgba(239, 68, 68, 0.3);
}

.match-content {
  display: flex;
  align-items: center;
  gap: 8px;
}

.match-icon {
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.password-match.match .match-icon {
  color: #34d399;
}

.password-match.mismatch .match-icon {
  color: #f87171;
}

.match-icon svg {
  width: 100%;
  height: 100%;
}

.match-text {
  font-size: 14px;
  font-weight: 500;
}

.password-match.match .match-text {
  color: #a7f3d0;
}

.password-match.mismatch .match-text {
  color: #fecaca;
}

/* Alerts */
.error-alert {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 14px 16px;
  background: linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(248, 113, 113, 0.05) 100%);
  border: 1px solid rgba(239, 68, 68, 0.3);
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
}

.error-icon svg {
  width: 100%;
  height: 100%;
}

.error-message {
  font-size: 14px;
  font-weight: 500;
  color: #fecaca;
}

.success-alert {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  background: linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(5, 150, 105, 0.05) 100%);
  border: 1px solid rgba(16, 185, 129, 0.3);
  border-radius: 12px;
  margin-top: 16px;
  animation: slideDown 0.3s ease-out;
}

.success-icon {
  width: 24px;
  height: 24px;
  color: #34d399;
  flex-shrink: 0;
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
  color: #6ee7b7;
  margin: 0 0 4px 0;
  font-size: 14px;
}

.success-text {
  color: #a7f3d0;
  margin: 0;
  font-size: 13px;
  line-height: 1.4;
}

.login-link {
  text-align: center;
  margin-top: 24px;
  padding: 16px;
  background: rgba(20, 28, 40, 0.6);
  border-radius: 12px;
  border: 1px solid rgba(51, 65, 85, 0.3);
}

.login-text {
  color: #cbd5e1;
  font-size: 14px;
}

.login-action {
  color: #60a5fa;
  font-weight: 600;
  text-decoration: none;
  margin-left: 4px;
  transition: color 0.2s;
}

.login-action:hover {
  color: #93c5fd;
  text-decoration: underline;
}

.lupa-password-footer {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid rgba(51, 65, 85, 0.5);
}

.footer-text {
  text-align: center;
  color: #94a3b8;
  font-size: 12px;
  margin: 0;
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

/* Responsive */
@media (max-width: 640px) {
  .lupa-password-card {
    max-width: 460px;
    padding: 32px 24px;
    margin: 16px;
  }
  
  .method-selector {
    grid-template-columns: 1fr;
  }
  
  .logo-wrapper {
    flex-direction: column;
    text-align: center;
  }
  
  .logo-text {
    text-align: center;
  }
  
  .otp-input-container {
    gap: 6px;
  }
  
  .otp-input {
    width: 44px;
    height: 54px;
    font-size: 24px;
  }
  
  .button-group {
    flex-direction: column;
  }
  
  .back-btn {
    order: 2;
  }
  
  .submit-btn {
    order: 1;
  }
}

@media (max-width: 480px) {
  .lupa-password-container {
    padding: 0;
  }
  
  .lupa-password-card {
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
  
  .otp-input {
    width: 38px;
    height: 48px;
    font-size: 20px;
  }
  
  .otp-input-container {
    gap: 4px;
  }
  
  .footer-links {
    display: block;
    margin-top: 8px;
    margin-left: 0;
  }
  
  .separator {
    display: none;
  }
  
  .footer-link {
    display: inline-block;
    margin: 4px 8px;
  }
}
</style>