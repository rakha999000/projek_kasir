<template>
  <div class="login-container">
    <!-- Background Elements -->
    <div class="background-elements">
      <div class="bg-blur-1"></div>
      <div class="bg-blur-2"></div>
      <div class="bg-grid"></div>
    </div>

    <!-- Login Card - Diperlebar Sedang -->
    <div class="login-card">
      <!-- Header dengan Logo -->
      <div class="login-header">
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
          <h2 class="welcome-title">Selamat Datang</h2>
          <p class="welcome-subtitle">Masuk untuk melanjutkan ke dashboard</p>
        </div>
      </div>

      <!-- Form Login -->
      <form class="login-form" @submit.prevent="handleLogin">
        <!-- Level Selection -->
        <div class="form-section">
          <label class="section-label">Pilih Level Akses</label>
          <div class="level-cards">
            <div 
              :class="['level-card', form.level === 'super_admin' ? 'level-card-active' : '']"
              @click="form.level = 'super_admin'"
            >
              <div class="level-card-icon admin">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M12 15C15.3137 15 18 12.3137 18 9C18 5.68629 15.3137 3 12 3C8.68629 3 6 5.68629 6 9C6 12.3137 8.68629 15 12 15Z" stroke="currentColor" stroke-width="2"/>
                  <path d="M2.905 20.249C3.827 17.1501 5.111 15.0001 12 15.0001C18.889 15.0001 20.173 17.1501 21.095 20.249" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <circle cx="12" cy="9" r="1" fill="currentColor"/>
                </svg>
              </div>
              <div class="level-card-content">
                <h4 class="level-card-title">Super Admin</h4>
                <p class="level-card-desc">Kontrol penuh sistem</p>
              </div>
              <div class="level-check">
                <div :class="['check-circle', form.level === 'super_admin' ? 'check-circle-active' : '']"></div>
              </div>
            </div>
            
            <div 
              :class="['level-card', form.level === 'kasir' ? 'level-card-active' : '']"
              @click="form.level = 'kasir'"
            >
              <div class="level-card-icon kasir">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <rect x="2" y="4" width="20" height="16" rx="3" stroke="currentColor" stroke-width="2"/>
                  <path d="M16 16H8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M16 12H12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <path d="M6 8H8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
              </div>
              <div class="level-card-content">
                <h4 class="level-card-title">Kasir</h4>
                <p class="level-card-desc">Transaksi harian</p>
              </div>
              <div class="level-check">
                <div :class="['check-circle', form.level === 'kasir' ? 'check-circle-active' : '']"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Email Input -->
        <div class="form-group">
          <label class="form-label">
            <span class="label-text">Alamat Email</span>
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
              placeholder="admin@kasirpro.id"
              required
              @input="clearError"
            >
          </div>
        </div>

        <!-- Password Input -->
        <div class="form-group">
          <div class="label-row">
            <label class="form-label">
              <span class="label-text">Kata Sandi</span>
            </label>
            <a href="#" class="forgot-password" @click.prevent="goToForgotPassword">
              Lupa Kata Sandi?
            </a>
          </div>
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
              maxlength="12"
              @input="clearError"
              @keypress.enter="handleLogin"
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
          <div class="password-helper">
            <span class="char-count">{{ form.password.length }}/12 karakter</span>
          </div>
        </div>

        <!-- Status Messages -->
        <div v-if="showAttemptsWarning" class="status-alert warning">
          <div class="alert-icon">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12 9V13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <path d="M12 17H12.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2"/>
            </svg>
          </div>
          <div class="alert-content">
            <h4 class="alert-title">Login Gagal</h4>
            <p class="alert-message">{{ attemptsMessage }}</p>
          </div>
        </div>

        <div v-if="accountBlocked" class="status-alert error">
          <div class="alert-icon">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2"/>
              <path d="M15 9L9 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <path d="M9 9L15 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
          </div>
          <div class="alert-content">
            <h4 class="alert-title">Akun Diblokir</h4>
            <p class="alert-message">Akun Anda telah diblokir sementara. Silakan hubungi administrator.</p>
          </div>
        </div>

        <div v-if="accountInactive" class="status-alert info">
          <div class="alert-icon">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2"/>
              <path d="M12 16V12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <path d="M12 8H12.01" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
          </div>
          <div class="alert-content">
            <h4 class="alert-title">Akun Tidak Aktif</h4>
            <p class="alert-message">Akun ini sedang tidak aktif. Silakan hubungi administrator.</p>
          </div>
        </div>

        <!-- Register Link -->
        <div v-if="form.level === 'kasir'" class="register-link">
          <span class="register-text">Kasir baru? </span>
          <a href="#" @click.prevent="goToRegister" class="register-action">Buat akun</a>
        </div>

        <!-- Login Button -->
        <button 
          type="submit" 
          :disabled="loading || accountBlocked || accountInactive"
          :class="['login-btn', loading ? 'loading' : '', (accountBlocked || accountInactive) ? 'disabled' : '']"
        >
          <span v-if="loading" class="btn-loader"></span>
          <span class="btn-text">
            {{ 
              loading ? 'Memverifikasi...' : 
              accountBlocked ? 'Akun Diblokir' : 
              accountInactive ? 'Akun Tidak Aktif' : 
              'Masuk ke Dashboard' 
            }}
          </span>
          <span v-if="!loading && !accountBlocked && !accountInactive" class="btn-icon">
            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M5 12H19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
              <path d="M12 5L19 12L12 19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
          </span>
        </button>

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

        <!-- Footer -->
        <div class="login-footer">
          <p class="footer-text">
            © 2025 KasirPro Sistem POS. Hak Cipta Dilindungi.
            <span class="footer-links">
              <a href="#" class="footer-link">Kebijakan Privasi</a>
              <span class="separator">•</span>
              <a href="#" class="footer-link">Ketentuan Layanan</a>
            </span>
          </p>
          <div class="system-info">
            <span class="version">v2.5.1</span>
            <span class="status-indicator">
              <span class="status-dot"></span>
              Sistem Online
            </span>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
// Script tetap sama persis
definePageMeta({
  layout: 'auth',
  middleware: 'auth'
})

const { login, isAuthenticated } = useAuth()
const router = useRouter()
const config = useRuntimeConfig()

const isDev = config.public.dev || false

const form = ref({
  email: '',
  password: '',
  level: 'super_admin' as 'super_admin' | 'kasir'
})

const loading = ref(false)
const error = ref('')
const showAttemptsWarning = ref(false)
const loginAttempts = ref(0)
const accountBlocked = ref(false)
const accountInactive = ref(false)
const showPassword = ref(false)

const attemptsMessage = computed(() => {
  if (loginAttempts.value === 1) {
    return 'Anda gagal login 1 kali. 2 percobaan tersisa sebelum akun diblokir!'
  } else if (loginAttempts.value === 2) {
    return 'Anda gagal login 2 kali. 1 percobaan tersisa sebelum akun diblokir!'
  }
  return `Anda gagal login ${loginAttempts.value} kali.`
})

const checkAccountStatus = async (email: string) => {
  try {
    const response = await $fetch('http://localhost:8080/api/check-account-status', {
      method: 'POST',
      body: { email },
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      }
    })
    
    if (response.success) {
      return response.data
    }
    return null
  } catch (err: any) {
    console.error('Error checking account status:', err)
    return null
  }
}

const handleLogin = async () => {
  error.value = ''
  showAttemptsWarning.value = false
  accountBlocked.value = false
  accountInactive.value = false
  loginAttempts.value = 0
  
  if (!form.value.email.trim() || !form.value.password.trim()) {
    error.value = 'Email dan kata sandi wajib diisi'
    return
  }

  if (!form.value.level) {
    error.value = 'Silakan pilih level login'
    return
  }

  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  if (!emailRegex.test(form.value.email)) {
    error.value = 'Format email tidak valid'
    return
  }

  if (form.value.password.length > 12) {
    error.value = 'Kata sandi maksimal 12 karakter'
    return
  }

  try {
    loading.value = true
    console.log('🔄 Memulai proses login...', {
      email: form.value.email.trim(),
      level: form.value.level,
      password_length: form.value.password.length
    })

    const accountStatus = await checkAccountStatus(form.value.email.trim())
    
    if (accountStatus) {
      if (accountStatus.is_blocked) {
        accountBlocked.value = true
        error.value = 'Akun Anda telah diblokir karena 3 kali gagal login. Silakan hubungi administrator.'
        return
      }

      if (accountStatus.is_inactive) {
        accountInactive.value = true
        error.value = 'Akun Anda sedang tidak aktif. Silakan hubungi administrator.'
        return
      }

      if (form.value.level === 'kasir') {
        const currentAttempts = accountStatus.login_attemps || 0
        if (currentAttempts >= 3) {
          accountBlocked.value = true
          error.value = 'Akun Anda telah diblokir karena 3 kali gagal login. Silakan hubungi administrator.'
          return
        }
      }
    }
    
    const response = await login({
      email: form.value.email.trim(),
      password: form.value.password,
      level: form.value.level
    })
    
    console.log('📋 Response login:', response)
    
    if (response.success && response.data) {
      console.log('✅ Login berhasil! Mengarahkan berdasarkan level...')
      
      await new Promise(resolve => setTimeout(resolve, 100))
      
      if (process.client) {
        sessionStorage.setItem('just_logged_in', 'true')
        sessionStorage.setItem('login_time', new Date().toISOString())
      }
      
      const userLevel = response.data.level
      console.log('🎯 Level user terdeteksi:', userLevel)
      
      if (userLevel === 'super_admin') {
        console.log('🚀 Mengarahkan ke Dashboard Super Admin')
        await navigateTo('/dashboard/admin', { 
          replace: true,
          external: false
        })
      } else if (userLevel === 'kasir') {
        console.log('🚀 Mengarahkan ke Dashboard Kasir')
        await navigateTo('/kasir/kategori', { 
          replace: true,
          external: false
        })
      } else {
        console.warn('⚠️ Level user tidak dikenal, mengarahkan ke dashboard default')
        await navigateTo('/dashboard', { replace: true })
      }
      
    } else {
      console.log('❌ Login gagal:', response.message)
      
      if (form.value.level === 'kasir') {
        const attemptsMatch = response.message?.match(/Percobaan (\d+)\/3/)
        if (attemptsMatch) {
          loginAttempts.value = parseInt(attemptsMatch[1])
          showAttemptsWarning.value = true
        }
        
        if (response.message?.includes('diblokir')) {
          accountBlocked.value = true
        }
      }
      
      error.value = response.message || 'Login gagal. Silakan periksa email dan kata sandi Anda.'
    }
    
  } catch (err: any) {
    console.error('💥 Error login:', err)
    error.value = err.message || 'Terjadi kesalahan saat login. Silakan periksa email dan kata sandi Anda.'
    
    form.value.password = ''
  } finally {
    loading.value = false
  }
}

const goToForgotPassword = () => {
  navigateTo('/auth/forgot-password')
}

const goToRegister = () => {
  navigateTo('/auth/register')
}

const clearError = () => {
  if (error.value) {
    error.value = ''
    showAttemptsWarning.value = false
    loginAttempts.value = 0
    accountBlocked.value = false
    accountInactive.value = false
  }
}

watch(() => form.value.email, (newEmail, oldEmail) => {
  if (newEmail !== oldEmail) {
    accountBlocked.value = false
    accountInactive.value = false
    loginAttempts.value = 0
    showAttemptsWarning.value = false
    error.value = ''
  }
})

onMounted(() => {
  console.log('🔍 Halaman login dimuat')
  console.log('🔐 Status auth:', isAuthenticated.value)
  
  if (isDev && process.client) {
    localStorage.removeItem('just_logged_in')
  }
})

onMounted(() => {
  if (isDev) {
    const handleKeyPress = (event: KeyboardEvent) => {
      if (event.ctrlKey && event.key === '1') {
        form.value.email = 'admin@example.com'
        form.value.password = 'password'
        form.value.level = 'super_admin'
        console.log('🧪 Auto-filled kredensial super admin')
      }
      if (event.ctrlKey && event.key === '2') {
        form.value.email = 'kasir@example.com'
        form.value.password = 'password'
        form.value.level = 'kasir'
        console.log('🧪 Auto-filled kredensial kasir')
      }
    }
    
    document.addEventListener('keydown', handleKeyPress)
    
    return () => {
      document.removeEventListener('keydown', handleKeyPress)
    }
  }
})
</script>

<style scoped>
/* Dark Modern Layout - FULLSCREEN BLACK BACKGROUND - CARD DIPERLEBAR SECUKUPNYA */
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

.login-container {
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

/* CARD DIPERLEBAR SECUKUPNYA - 500px (optimal) */
.login-card {
  width: 100%;
  max-width: 500px; /* Diperlebar sedikit dari 440px ke 500px */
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

.login-header {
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

.form-section {
  margin-bottom: 24px;
}

.section-label {
  display: block;
  margin-bottom: 12px;
  font-size: 14px;
  font-weight: 600;
  color: #e2e8f0;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.level-cards {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}

.level-card {
  background: rgba(20, 28, 40, 0.6);
  border: 2px solid rgba(51, 65, 85, 0.5);
  border-radius: 16px;
  padding: 16px;
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
}

.level-card:hover {
  border-color: rgba(100, 116, 139, 0.8);
  background: rgba(30, 41, 59, 0.8);
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
}

.level-card-active {
  border-color: #3b82f6;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.25) 0%, rgba(99, 102, 241, 0.15) 100%);
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.25);
  transform: translateY(-2px);
}

.level-card-icon {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.level-card-icon.admin {
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
  color: white;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.level-card-icon.kasir {
  background: linear-gradient(135deg, #10b981 0%, #059669 100%);
  color: white;
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.level-card-icon svg {
  width: 20px;
  height: 20px;
}

.level-card-content {
  flex: 1;
}

.level-card-title {
  font-size: 14px;
  font-weight: 600;
  color: #ffffff;
  margin: 0 0 4px 0;
}

.level-card-desc {
  font-size: 12px;
  color: #cbd5e1;
  margin: 0;
}

.level-check {
  width: 20px;
  height: 20px;
}

.check-circle {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(100, 116, 139, 0.5);
  border-radius: 50%;
  transition: all 0.3s;
}

.check-circle-active {
  border-color: #3b82f6;
  background: #3b82f6;
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
}

.form-group {
  margin-bottom: 24px;
}

.label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.form-label {
  font-size: 14px;
  font-weight: 600;
  color: #f1f5f9;
}

.label-text {
  display: block;
}

.forgot-password {
  font-size: 13px;
  color: #60a5fa;
  text-decoration: none;
  font-weight: 500;
  transition: color 0.2s;
}

.forgot-password:hover {
  color: #93c5fd;
  text-decoration: underline;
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

.password-helper {
  margin-top: 8px;
  display: flex;
  justify-content: flex-end;
}

.char-count {
  font-size: 12px;
  color: #94a3b8;
}

.status-alert {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  border-radius: 12px;
  margin: 16px 0;
  animation: slideIn 0.3s ease-out;
  border: 1px solid rgba(255, 255, 255, 0.05);
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.status-alert.warning {
  background: linear-gradient(135deg, rgba(245, 158, 11, 0.15) 0%, rgba(251, 191, 36, 0.05) 100%);
  border-color: rgba(245, 158, 11, 0.3);
}

.status-alert.error {
  background: linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(248, 113, 113, 0.05) 100%);
  border-color: rgba(239, 68, 68, 0.3);
}

.status-alert.info {
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(96, 165, 250, 0.05) 100%);
  border-color: rgba(59, 130, 246, 0.3);
}

.alert-icon {
  width: 24px;
  height: 24px;
  flex-shrink: 0;
}

.status-alert.warning .alert-icon {
  color: #fbbf24;
}

.status-alert.error .alert-icon {
  color: #f87171;
}

.status-alert.info .alert-icon {
  color: #60a5fa;
}

.alert-icon svg {
  width: 100%;
  height: 100%;
}

.alert-content {
  flex: 1;
}

.alert-title {
  font-size: 14px;
  font-weight: 600;
  margin: 0 0 4px 0;
}

.status-alert.warning .alert-title {
  color: #fcd34d;
}

.status-alert.error .alert-title {
  color: #fca5a5;
}

.status-alert.info .alert-title {
  color: #93c5fd;
}

.alert-message {
  font-size: 13px;
  margin: 0;
  line-height: 1.4;
}

.status-alert.warning .alert-message {
  color: #fde68a;
}

.status-alert.error .alert-message {
  color: #fecaca;
}

.status-alert.info .alert-message {
  color: #bfdbfe;
}

.register-link {
  text-align: center;
  margin: 20px 0;
  padding: 16px;
  background: rgba(20, 28, 40, 0.6);
  border-radius: 12px;
  border: 1px solid rgba(51, 65, 85, 0.3);
}

.register-text {
  color: #e2e8f0;
  font-size: 14px;
}

.register-action {
  color: #60a5fa;
  font-weight: 600;
  text-decoration: none;
  margin-left: 4px;
  font-size: 14px;
  transition: color 0.2s;
}

.register-action:hover {
  color: #93c5fd;
  text-decoration: underline;
}

.login-btn {
  width: 100%;
  padding: 16px 24px;
  background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
  color: white;
  border: none;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  font-family: inherit;
  position: relative;
  overflow: hidden;
  margin: 24px 0;
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.login-btn:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 
    0 12px 30px rgba(59, 130, 246, 0.4),
    0 0 0 1px rgba(255, 255, 255, 0.1) inset;
}

.login-btn:active:not(:disabled) {
  transform: translateY(0);
}

.login-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  background: #334155;
}

.login-btn.disabled {
  background: #475569;
  box-shadow: none;
}

.login-btn.disabled:hover {
  transform: none;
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

.btn-text {
  font-weight: 600;
  letter-spacing: 0.3px;
  font-size: 16px;
}

.btn-icon {
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-icon svg {
  width: 100%;
  height: 100%;
}

.error-alert {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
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

.login-footer {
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

.system-info {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
  font-size: 11px;
  color: #94a3b8;
}

.version {
  font-weight: 600;
  color: #cbd5e1;
}

.status-indicator {
  display: flex;
  align-items: center;
  gap: 6px;
}

.status-dot {
  width: 8px;
  height: 8px;
  background: #10b981;
  border-radius: 50%;
  animation: pulse 2s infinite;
  box-shadow: 0 0 8px rgba(16, 185, 129, 0.5);
}

@keyframes pulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.6; transform: scale(1.1); }
}

/* Responsive Design */
@media (max-width: 640px) {
  .login-card {
    max-width: 460px;
    padding: 32px 24px;
    margin: 16px;
  }
  
  .level-cards {
    grid-template-columns: 1fr;
    gap: 12px;
  }
  
  .logo-wrapper {
    flex-direction: column;
    text-align: center;
  }
  
  .logo-text {
    text-align: center;
  }
  
  .logo-title {
    font-size: 26px;
  }
  
  .welcome-title {
    font-size: 22px;
  }
}

@media (max-width: 480px) {
  .login-container {
    padding: 0;
  }
  
  .login-card {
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
  
  .login-btn {
    padding: 14px 20px;
    font-size: 15px;
  }
  
  .btn-text {
    font-size: 15px;
  }
}
</style>