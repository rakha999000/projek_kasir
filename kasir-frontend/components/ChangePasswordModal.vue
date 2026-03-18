<template>
  <div v-if="isOpen" class="modal-overlay" @click="closeModal">
    <div class="modal-content" @click.stop>
      <div class="modal-header">
        <h3 class="modal-title">
          <span class="modal-icon">🔒</span>
          Ubah Password
        </h3>
        <button @click="closeModal" class="modal-close">
          <svg class="close-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>

      <form @submit.prevent="changePassword" class="modal-form">
        <!-- Current Password -->
        <div class="input-group">
          <label class="input-label">
            <span class="label-text">Password Saat Ini</span>
            <span class="required-star">*</span>
          </label>
          <div class="input-wrapper" :class="{ 'focused': currentPasswordFocused, 'error': errors.currentPassword }">
            <span class="input-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 15V17M6 21H18C19.1046 21 20 20.1046 20 19V13C20 11.8954 19.1046 11 18 11H6C4.89543 11 4 11.8954 4 13V19C4 20.1046 4.89543 21 6 21Z" stroke="currentColor" stroke-width="2"/>
                <path d="M16 11V7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7V11" stroke="currentColor" stroke-width="2"/>
              </svg>
            </span>
            <input 
              v-model="form.currentPassword"
              :type="showCurrentPassword ? 'text' : 'password'"
              class="form-input"
              placeholder="Masukkan password saat ini"
              required
              @focus="currentPasswordFocused = true"
              @blur="currentPasswordFocused = false"
            >
            <button 
              type="button" 
              class="password-toggle"
              @click="showCurrentPassword = !showCurrentPassword"
            >
              <svg v-if="showCurrentPassword" class="eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
              </svg>
              <svg v-else class="eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
              </svg>
            </button>
            <div class="input-highlight"></div>
          </div>
          <p v-if="errors.currentPassword" class="input-error">{{ errors.currentPassword }}</p>
        </div>

        <!-- New Password -->
        <div class="input-group">
          <label class="input-label">
            <span class="label-text">Password Baru</span>
            <span class="required-star">*</span>
          </label>
          <div class="input-wrapper" :class="{ 'focused': newPasswordFocused, 'error': errors.newPassword }">
            <span class="input-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 15V17M6 21H18C19.1046 21 20 20.1046 20 19V13C20 11.8954 19.1046 11 18 11H6C4.89543 11 4 11.8954 4 13V19C4 20.1046 4.89543 21 6 21Z" stroke="currentColor" stroke-width="2"/>
                <path d="M16 11V7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7V11" stroke="currentColor" stroke-width="2"/>
              </svg>
            </span>
            <input 
              v-model="form.newPassword"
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
              class="password-toggle"
              @click="showNewPassword = !showNewPassword"
            >
              <svg v-if="showNewPassword" class="eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
              </svg>
              <svg v-else class="eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
              </svg>
            </button>
            <div class="input-highlight"></div>
          </div>
          <p class="input-note">Password harus 6-10 karakter</p>
          <p v-if="errors.newPassword" class="input-error">{{ errors.newPassword }}</p>
        </div>

        <!-- Confirm Password -->
        <div class="input-group">
          <label class="input-label">
            <span class="label-text">Konfirmasi Password Baru</span>
            <span class="required-star">*</span>
          </label>
          <div class="input-wrapper" :class="{ 'focused': confirmPasswordFocused, 'error': errors.confirmPassword }">
            <span class="input-icon">
              <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 15V17M6 21H18C19.1046 21 20 20.1046 20 19V13C20 11.8954 19.1046 11 18 11H6C4.89543 11 4 11.8954 4 13V19C4 20.1046 4.89543 21 6 21Z" stroke="currentColor" stroke-width="2"/>
                <path d="M16 11V7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7V11" stroke="currentColor" stroke-width="2"/>
              </svg>
            </span>
            <input 
              v-model="form.confirmPassword"
              :type="showConfirmPassword ? 'text' : 'password'"
              class="form-input"
              placeholder="Konfirmasi password baru"
              required
              @focus="confirmPasswordFocused = true"
              @blur="confirmPasswordFocused = false"
            >
            <button 
              type="button" 
              class="password-toggle"
              @click="showConfirmPassword = !showConfirmPassword"
            >
              <svg v-if="showConfirmPassword" class="eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
              </svg>
              <svg v-else class="eye-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
              </svg>
            </button>
            <div class="input-highlight"></div>
          </div>
          <p v-if="errors.confirmPassword" class="input-error">{{ errors.confirmPassword }}</p>
        </div>

        <!-- Error Message -->
        <div v-if="error" class="error-message">
          <div class="error-content">
            <span class="error-icon">⚠️</span>
            <span class="error-text">{{ error }}</span>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="modal-actions">
          <button 
            type="button" 
            @click="closeModal"
            class="cancel-button"
          >
            Batal
          </button>
          <button 
            type="submit" 
            :disabled="loading"
            class="save-button"
            :class="{ 'loading': loading }"
          >
            <div class="button-content">
              <div class="button-spinner" v-if="loading">
                <div class="spinner"></div>
              </div>
              <span class="button-text">
                {{ loading ? 'Mengubah...' : 'Ubah Password' }}
              </span>
            </div>
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
const { user } = useAuth()

// Props
const props = defineProps<{
  isOpen: boolean
}>()

// Emits
const emit = defineEmits<{
  'update:isOpen': [value: boolean]
  'success': []
}>()

// Reactive data
const loading = ref(false)
const error = ref('')
const showCurrentPassword = ref(false)
const showNewPassword = ref(false)
const showConfirmPassword = ref(false)
const currentPasswordFocused = ref(false)
const newPasswordFocused = ref(false)
const confirmPasswordFocused = ref(false)

// Form data
const form = ref({
  currentPassword: '',
  newPassword: '',
  confirmPassword: ''
})

// Errors
const errors = ref({
  currentPassword: '',
  newPassword: '',
  confirmPassword: ''
})

// Close modal
const closeModal = () => {
  resetForm()
  emit('update:isOpen', false)
}

// Reset form
const resetForm = () => {
  form.value = {
    currentPassword: '',
    newPassword: '',
    confirmPassword: ''
  }
  errors.value = {
    currentPassword: '',
    newPassword: '',
    confirmPassword: ''
  }
  error.value = ''
  loading.value = false
}

// Validate form
const validateForm = () => {
  let isValid = true
  errors.value = { currentPassword: '', newPassword: '', confirmPassword: '' }

  if (!form.value.currentPassword) {
    errors.value.currentPassword = 'Password saat ini harus diisi'
    isValid = false
  }

  if (!form.value.newPassword) {
    errors.value.newPassword = 'Password baru harus diisi'
    isValid = false
  } else if (form.value.newPassword.length < 6 || form.value.newPassword.length > 10) {
    errors.value.newPassword = 'Password harus 6-10 karakter'
    isValid = false
  }

  if (!form.value.confirmPassword) {
    errors.value.confirmPassword = 'Konfirmasi password harus diisi'
    isValid = false
  } else if (form.value.newPassword !== form.value.confirmPassword) {
    errors.value.confirmPassword = 'Konfirmasi password tidak cocok'
    isValid = false
  }

  return isValid
}

// Change password function
const changePassword = async () => {
  if (!validateForm()) {
    return
  }

  try {
    loading.value = true
    error.value = ''

    console.log('🔄 Changing password...')
    console.log('👤 User ID:', user.value?.id)

    // ✅ SESUAI DENGAN METHOD changePassword DI AdminController
    const response = await $fetch('http://localhost:8080/api/admin/change-password', {
      method: 'POST',
      body: {
        id: user.value?.id,
        oldPassword: form.value.currentPassword,
        newPassword: form.value.newPassword,
        confirmPassword: form.value.confirmPassword
      },
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
    }).catch((err) => {
      console.error('❌ API Error:', err)
      throw new Error(err.data?.message || 'Gagal menghubungi server Laravel')
    })

    console.log('📩 API Response:', response)

    if (response.success) {
      console.log('✅ Password changed successfully')
      
      // Reset form and close modal
      resetForm()
      emit('update:isOpen', false)
      emit('success')
      
      // Show success message (bisa ditambahkan toast notification)
      if (process.client) {
        alert('Password berhasil diubah!')
      }
    } else {
      throw new Error(response.message || 'Gagal mengubah password')
    }

  } catch (err: any) {
    console.error('❌ Change password error:', err)
    error.value = err.message || 'Terjadi kesalahan saat mengubah password'
  } finally {
    loading.value = false
  }
}

// Close modal when pressing ESC
const handleKeydown = (event: KeyboardEvent) => {
  if (event.key === 'Escape') {
    closeModal()
  }
}

// Listen for ESC key
onMounted(() => {
  document.addEventListener('keydown', handleKeydown)
})

onUnmounted(() => {
  document.removeEventListener('keydown', handleKeydown)
})
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
  animation: fadeIn 0.3s ease-out;
}

.modal-content {
  background: white;
  border-radius: 20px;
  padding: 32px;
  width: 100%;
  max-width: 480px;
  max-height: 90vh;
  overflow-y: auto;
  animation: slideUp 0.3s ease-out;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24px;
}

.modal-title {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #111827;
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
}

.modal-icon {
  font-size: 1.5rem;
}

.modal-close {
  background: none;
  border: none;
  padding: 8px;
  border-radius: 8px;
  cursor: pointer;
  color: #6b7280;
  transition: all 0.3s;
}

.modal-close:hover {
  background: #f3f4f6;
  color: #374151;
}

.close-icon {
  width: 20px;
  height: 20px;
}

.modal-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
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

.input-wrapper.error {
  border-color: #ef4444;
}

.input-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: #9ca3af;
  width: 20px;
  height: 20px;
  transition: color 0.3s ease;
  z-index: 2;
}

.input-wrapper.focused .input-icon {
  color: #667eea;
}

.input-wrapper.error .input-icon {
  color: #ef4444;
}

.input-icon svg {
  width: 100%;
  height: 100%;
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
  padding-right: 80px;
}

.form-input::placeholder {
  color: #9ca3af;
}

.password-toggle {
  position: absolute;
  right: 16px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: #9ca3af;
  cursor: pointer;
  padding: 4px;
  border-radius: 4px;
  transition: color 0.3s;
  z-index: 2;
}

.password-toggle:hover {
  color: #667eea;
}

.eye-icon {
  width: 18px;
  height: 18px;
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

.input-wrapper.error .input-highlight {
  background: #ef4444;
}

.input-note {
  color: #6b7280;
  font-size: 0.75rem;
  margin: 8px 0 0 0;
}

.input-error {
  color: #ef4444;
  font-size: 0.75rem;
  margin: 8px 0 0 0;
  font-weight: 500;
}

.error-message {
  background: #fef2f2;
  color: #dc2626;
  border-radius: 12px;
  padding: 16px;
  border: 1px solid #fecaca;
  animation: shake 0.5s ease-in-out;
}

.error-content {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.error-icon {
  width: 20px;
  height: 20px;
  color: #dc2626;
  flex-shrink: 0;
  margin-top: 1px;
}

.error-text {
  font-weight: 500;
  font-size: 14px;
  line-height: 1.4;
}

.modal-actions {
  display: flex;
  gap: 16px;
  justify-content: flex-end;
  padding-top: 16px;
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

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(30px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

/* Responsive */
@media (max-width: 640px) {
  .modal-content {
    padding: 24px;
    margin: 20px;
  }
  
  .modal-title {
    font-size: 1.25rem;
  }
  
  .modal-actions {
    flex-direction: column;
  }
  
  .cancel-button,
  .save-button {
    width: 100%;
  }
}
</style>