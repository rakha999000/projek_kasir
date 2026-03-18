<template>
  <div class="dashboard-container">
    
    <!-- Header -->
    <div class="dashboard-header">
      <div class="header-content">
        <div class="header-text">
          <h1 class="app-title">Admin Dashboard</h1>
          <p class="app-subtitle">Sistem Manajemen Kasir Pameran SMKN 71</p>
        </div>
        
        <!-- Profile Section dengan Dropdown -->
        <div class="profile-section">
          <div class="date-display">
            <span class="date-icon">📅</span>
            <span class="date-text">{{ currentDate }}</span>
          </div>
          
          <!-- Profile Dropdown -->
          <div class="profile-dropdown">
            <button 
              @click="toggleDropdown"
              class="profile-button"
            >
              <div class="profile-info">
                <p class="profile-name">{{ adminData.username || 'Admin' }}</p>
                <p class="profile-role">
                  <span class="status-dot"></span>
                  {{ formatLevel(adminData.level) || 'Administrator' }}
                </p>
              </div>
              
              <!-- PERBAIKAN: Gunakan foto jika ada, fallback ke initials -->
              <div class="profile-avatar">
                <img 
                  v-if="adminData.gambar" 
                  :src="getAdminPhoto(adminData.gambar)" 
                  :alt="adminData.username"
                  class="avatar-image"
                  @error="handleAvatarError"
                />
                <span v-else class="avatar-initials">
                  {{ getInitials(adminData.username || 'Admin') }}
                </span>
              </div>
              
              <svg 
                class="dropdown-arrow" 
                :class="{ 'rotated': isDropdownOpen }"
                fill="none" 
                stroke="currentColor" 
                viewBox="0 0 24 24"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
              </svg>
            </button>

            <!-- Dropdown Menu -->
            <div 
              v-if="isDropdownOpen"
              class="dropdown-menu"
            >
              <!-- Profile Info dengan Foto -->
              <div class="dropdown-profile">
                <div class="dropdown-avatar">
                  <img 
                    v-if="adminData.gambar" 
                    :src="getAdminPhoto(adminData.gambar)" 
                    :alt="adminData.username"
                    class="dropdown-avatar-image"
                    @error="handleAvatarError"
                  />
                  <div v-else class="dropdown-avatar-initials">
                    {{ getInitials(adminData.username || 'Admin') }}
                  </div>
                </div>
                <div class="dropdown-profile-info">
                  <p class="dropdown-name">{{ adminData.username || 'Admin' }}</p>
                  <p class="dropdown-email">{{ adminData.email || 'admin@example.com' }}</p>
                  <p class="dropdown-role">{{ formatLevel(adminData.level) || 'Administrator' }}</p>
                </div>
              </div>

              <!-- Menu Items -->
              <div class="dropdown-items">
                <button 
                  @click="editProfile"
                  class="dropdown-item"
                >
                  <svg class="item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                  <span class="item-text">Edit Profil</span>
                </button>

                <button 
                  @click="logoutUser"
                  class="dropdown-item logout"
                >
                  <svg class="item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                  </svg>
                  <span class="item-text">Logout</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main Content -->
    <div class="dashboard-content">
      <!-- Success Message -->
      <div v-if="showSuccess" class="success-message">
        <div class="success-content">
          <span class="success-icon">✅</span>
          <div>
            <h3 class="success-title">Login Berhasil!</h3>
            <p class="success-text">Selamat datang di dashboard KasirApp.</p>
          </div>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="loading-state">
        <div class="loading-spinner"></div>
        <p>Memuat data dashboard...</p>
      </div>

      <!-- Error Message -->
      <div v-if="error" class="error-message">
        <div class="error-content">
          <span class="error-icon">⚠️</span>
          <span class="error-text">{{ error }}</span>
          <button @click="loadDashboardStats" class="retry-button">
            Coba Lagi
          </button>
        </div>
      </div>

      <!-- Stats Grid -->
      <div v-if="!loading && !error" class="stats-grid">
        
        <!-- Total Pendapatan -->
        <div class="stat-card income">
          <div class="stat-content">
            <div class="stat-info">
              <p class="stat-label">Total Pendapatan</p>
              <p class="stat-value">{{ formatCurrency(stats.total_pendapatan) }}</p>
              <p class="stat-trend">
                <span class="trend-icon">📈</span>
                <span class="trend-badge">Hari ini: {{ formatCurrency(stats.pendapatan_hari_ini) }}</span>
              </p>
            </div>
            <div class="stat-icon">
              <span>💰</span>
            </div>
          </div>
          <div class="stat-footer">
            <p class="stat-note">{{ stats.total_transaksi }} total transaksi</p>
          </div>
        </div>

        <!-- Total Transaksi -->
        <div class="stat-card transactions">
          <div class="stat-content">
            <div class="stat-info">
              <p class="stat-label">Total Transaksi</p>
              <p class="stat-value">{{ stats.total_transaksi }}</p>
              <p class="stat-trend">
                <span class="trend-icon">🧾</span>
                <span class="trend-badge">{{ stats.transaksi_hari_ini }} transaksi hari ini</span>
              </p>
            </div>
            <div class="stat-icon">
              <span>📊</span>
            </div>
          </div>
          <div class="stat-footer">
            <p class="stat-note">Rata-rata: {{ formatCurrency(stats.rata_rata_transaksi) }}</p>
          </div>
        </div>

        <!-- Total Keuntungan -->
        <div class="stat-card profit">
          <div class="stat-content">
            <div class="stat-info">
              <p class="stat-label">Total Keuntungan</p>
              <p class="stat-value">{{ formatCurrency(stats.total_keuntungan) }}</p>
              <p class="stat-trend">
                <span class="trend-icon">💸</span>
                <span class="trend-badge">Hari ini: {{ formatCurrency(stats.keuntungan_hari_ini) }}</span>
              </p>
            </div>
            <div class="stat-icon">
              <span>📈</span>
            </div>
          </div>
          <div class="stat-footer">
            <p class="stat-note">Data real-time dari sistem</p>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div v-if="!loading && !error" class="quick-actions">
        <h3 class="section-title">
          <span class="section-icon">🚀</span>
          Quick Actions
        </h3>
        
        <div class="actions-grid">
          <!-- Admin Management -->
          <button @click="navigateTo('/admin/persetujuan')" class="action-btn primary">
            <span class="action-icon">👨‍💼</span>
            <span class="action-text">Kelola Admin</span>
          </button>
          
          <!-- Laporan -->
          <button @click="navigateTo('/laporan')" class="action-btn info">
            <span class="action-icon">📊</span>
            <span class="action-text">Lihat Laporan</span>
          </button>
        </div>
      </div>

      <!-- Recent Transactions -->
      <div v-if="!loading && !error" class="recent-transactions">
        <div class="section-header">
          <h3 class="section-title">
            <span class="section-icon">⏰</span>
            Transaksi Terbaru
          </h3>
          <button @click="navigateTo('/transaksi')" class="view-all-btn">
            Lihat Semua
            <span class="view-all-icon">→</span>
          </button>
        </div>

        <div class="transactions-list">
          <div 
            v-for="transaction in stats.transaksi_terbaru" 
            :key="transaction.id" 
            class="transaction-item"
            @click="viewTransaction(transaction.id)"
          >
            <div class="transaction-icon">
              <span>🛍️</span>
            </div>
            <div class="transaction-info">
              <p class="transaction-id">{{ transaction.id }}</p>
              <p class="transaction-details">
                {{ transaction.items }} items • {{ transaction.customer }}
              </p>
            </div>
            <div class="transaction-amount">
              <p class="amount">{{ formatCurrency(transaction.amount) }}</p>
              <p class="transaction-profit" v-if="transaction.profit && transaction.profit > 0">
                +{{ formatCurrency(transaction.profit) }}
              </p>
              <p class="transaction-time">
                <span class="time-icon">🕒</span>
                {{ transaction.time }}
              </p>
            </div>
          </div>
          
          <!-- Empty State -->
          <div v-if="stats.transaksi_terbaru.length === 0" class="empty-state">
            <div class="empty-icon">📝</div>
            <p>Belum ada transaksi</p>
            <button @click="navigateTo('/transaksi/create')" class="empty-action-btn">
              Buat Transaksi Pertama
            </button>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup lang="ts">
definePageMeta({
  middleware: 'auth'
})

// Gunakan useAuth() untuk mendapatkan data user
const { user, logout, isAuthenticated } = useAuth()
const router = useRouter()

// Reactive data
const currentDate = ref('')
const isDropdownOpen = ref(false)
const showSuccess = ref(false)
const loading = ref(true)
const error = ref('')

// Stats data dengan default values
const stats = ref({
  total_pendapatan: 0,
  total_transaksi: 0,
  pendapatan_hari_ini: 0,
  transaksi_hari_ini: 0,
  rata_rata_transaksi: 0,
  total_keuntungan: 0,
  keuntungan_hari_ini: 0,
  transaksi_terbaru: []
})

// Set current date
onMounted(() => {
  currentDate.value = new Date().toLocaleDateString('id-ID', { 
    weekday: 'long', 
    year: 'numeric', 
    month: 'long', 
    day: 'numeric' 
  })

  console.log('🏠 Dashboard mounted')
  console.log('👤 Current user:', user.value)
  console.log('🔐 Auth status:', isAuthenticated.value)
  
  // Load dashboard stats
  loadDashboardStats()
  
  // Show success message hanya jika baru login
  if (process.client) {
    const justLoggedIn = sessionStorage.getItem('just_logged_in')
    if (justLoggedIn) {
      showSuccess.value = true
      sessionStorage.removeItem('just_logged_in')
      
      // Hide success message after 5 seconds
      setTimeout(() => {
        showSuccess.value = false
      }, 5000)
    }
  }
})

// Load dashboard stats from API
const loadDashboardStats = async () => {
  try {
    loading.value = true
    error.value = ''
    
    console.log('📊 Loading dashboard stats...')
    
    const response = await $fetch('http://localhost:8080/api/dashboard/stats', {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
    })
    
    console.log('📈 Dashboard stats response:', response)
    
    if (response.success) {
      // Pastikan semua data ada, gunakan default values jika tidak ada
      stats.value = {
        total_pendapatan: response.data?.total_pendapatan || 0,
        total_transaksi: response.data?.total_transaksi || 0,
        pendapatan_hari_ini: response.data?.pendapatan_hari_ini || 0,
        transaksi_hari_ini: response.data?.transaksi_hari_ini || 0,
        rata_rata_transaksi: response.data?.rata_rata_transaksi || 0,
        total_keuntungan: response.data?.total_keuntungan || 0,
        keuntungan_hari_ini: response.data?.keuntungan_hari_ini || 0,
        transaksi_terbaru: response.data?.transaksi_terbaru || []
      }
      console.log('✅ Dashboard stats loaded successfully')
    } else {
      throw new Error(response.message || 'Gagal memuat data dashboard')
    }
    
  } catch (err: any) {
    console.error('❌ Error loading dashboard stats:', err)
    error.value = err.message || 'Terjadi kesalahan saat memuat data dashboard'
    
    // Set default data jika error
    stats.value = {
      total_pendapatan: 0,
      total_transaksi: 0,
      pendapatan_hari_ini: 0,
      transaksi_hari_ini: 0,
      rata_rata_transaksi: 0,
      total_keuntungan: 0,
      keuntungan_hari_ini: 0,
      transaksi_terbaru: []
    }
  } finally {
    loading.value = false
  }
}

// Format currency dengan safety check
const formatCurrency = (amount: number) => {
  if (amount === undefined || amount === null) return 'Rp 0'
  return 'Rp ' + amount.toLocaleString('id-ID')
}

// Helper function untuk foto - PERBAIKAN DEFAULT AVATAR
const getAdminPhoto = (gambar: string | null) => {
  if (!gambar) {
    // Gunakan placeholder online atau base64 default
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxjaXJjbGUgY3g9IjEwMCIgY3k9IjgwIiByPSI0MCIgZmlsbD0iIzlDQTNBRiIvPgo8cGF0aCBkPSJNNDAgMTYwQzQwIDEzOC41MTEgNTYuNTEyMjAxMjAgODAgMTIwSDEyMEMxNDMuNDg4IDEyMCAxNjAgMTM4LjUxMSAxNjAgMTYwVjE2MEg0MFYxNjBaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='
  }
  return gambar
}

// Handle avatar image error
const handleAvatarError = (event: Event) => {
  const img = event.target as HTMLImageElement
  img.src = getAdminPhoto(null)
}

// Refresh data
const refreshData = () => {
  loadDashboardStats()
}

// View transaction details
const viewTransaction = (transactionId: string) => {
  const id = transactionId.replace('TRX-', '')
  navigateTo(`/transaksi/${id}`)
}

// Admin data dari useAuth()
const adminData = computed(() => {
  return user.value || {
    username: 'Admin',
    email: 'admin@example.com',
    level: 'super_admin',
    gambar: null
  }
})

// Format level untuk display
const formatLevel = (level: string | undefined) => {
  if (!level) return 'Administrator'
  return level === 'super_admin' ? 'Super Admin' : 'Kasir'
}

const toggleDropdown = () => {
  isDropdownOpen.value = !isDropdownOpen.value
}

// Get initials from name
const getInitials = (name: string) => {
  if (!name || name === 'Loading...') return 'A'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

// Edit profile function
const editProfile = () => {
  navigateTo('/profile-admin')
}

// Navigation function
const navigateTo = (path: string) => {
  router.push(path)
}

// Logout function
const logoutUser = async () => {
  if (confirm('Apakah Anda yakin ingin logout?')) {
    console.log('Logging out...')
    await logout()
  }
}

// Close dropdown when clicking outside
const handleClickOutside = (event: Event) => {
  const dropdown = (event.target as Element).closest('.profile-dropdown')
  if (!dropdown) {
    isDropdownOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>

<style scoped>
.dashboard-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  padding: 20px;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  color: #e2e8f0;
}

/* Header Styles */
.dashboard-header {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  margin-bottom: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
  backdrop-filter: blur(10px);
}

.header-content {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

@media (min-width: 1024px) {
  .header-content {
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
  }
}

.header-text {
  text-align: center;
}

@media (min-width: 1024px) {
  .header-text {
    text-align: left;
  }
}

.app-title {
  font-size: 2rem;
  font-weight: 900;
  background: linear-gradient(135deg, #60a5fa, #a78bfa);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  margin: 0;
  line-height: 1.2;
}

.app-subtitle {
  color: #94a3b8;
  font-size: 1.125rem;
  margin: 8px 0 0 0;
}

.profile-section {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
  flex-wrap: wrap;
}

.date-display {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(30, 64, 175, 0.2);
  padding: 8px 16px;
  border-radius: 12px;
  font-size: 0.875rem;
  font-weight: 600;
  color: #93c5fd;
  border: 1px solid rgba(59, 130, 246, 0.3);
}

.date-icon {
  font-size: 1rem;
}

.profile-dropdown {
  position: relative;
}

.profile-button {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 8px;
  border-radius: 12px;
  background: transparent;
  border: none;
  cursor: pointer;
  transition: background-color 0.2s;
}

.profile-button:hover {
  background: rgba(255, 255, 255, 0.05);
}

.profile-info {
  text-align: right;
  display: none;
}

@media (min-width: 640px) {
  .profile-info {
    display: block;
  }
}

.profile-name {
  font-weight: 700;
  color: #f1f5f9;
  margin: 0;
  font-size: 0.875rem;
}

.profile-role {
  color: #34d399;
  font-size: 0.75rem;
  margin: 2px 0 0 0;
  display: flex;
  align-items: center;
  gap: 4px;
}

.status-dot {
  width: 6px;
  height: 6px;
  background: #10b981;
  border-radius: 50%;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

/* Profile Avatar */
.profile-avatar {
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
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
  border: 2px solid rgba(59, 130, 246, 0.5);
  overflow: hidden;
  position: relative;
}

.avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.avatar-initials {
  font-weight: 700;
  font-size: 1rem;
}

.dropdown-arrow {
  width: 16px;
  height: 16px;
  color: #94a3b8;
  transition: transform 0.2s;
}

.dropdown-arrow.rotated {
  transform: rotate(180deg);
}

.dropdown-menu {
  position: absolute;
  right: 0;
  top: 100%;
  margin-top: 8px;
  width: 280px;
  background: rgba(30, 41, 59, 0.95);
  border-radius: 16px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
  border: 1px solid rgba(100, 116, 139, 0.3);
  z-index: 50;
  overflow: hidden;
  backdrop-filter: blur(10px);
}

/* Dropdown Profile */
.dropdown-profile {
  padding: 20px;
  border-bottom: 1px solid rgba(100, 116, 139, 0.3);
  display: flex;
  align-items: center;
  gap: 12px;
}

.dropdown-avatar {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: 700;
  font-size: 0.875rem;
  overflow: hidden;
  flex-shrink: 0;
}

.dropdown-avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.dropdown-avatar-initials {
  font-weight: 700;
  font-size: 0.875rem;
}

.dropdown-profile-info {
  flex: 1;
  min-width: 0;
}

.dropdown-name {
  font-weight: 600;
  color: #f1f5f9;
  margin: 0;
  font-size: 0.875rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dropdown-email {
  color: #94a3b8;
  font-size: 0.75rem;
  margin: 2px 0 0 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.dropdown-role {
  color: #34d399;
  font-size: 0.75rem;
  font-weight: 500;
  margin: 4px 0 0 0;
}

.dropdown-items {
  padding: 8px 0;
}

.dropdown-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  background: none;
  border: none;
  color: #cbd5e1;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 0.875rem;
}

.dropdown-item:hover {
  background: rgba(30, 64, 175, 0.2);
  color: #60a5fa;
}

.dropdown-item.logout:hover {
  background: rgba(220, 38, 38, 0.2);
  color: #fca5a5;
}

.item-icon {
  width: 16px;
  height: 16px;
}

/* Success Message */
.success-message {
  background: rgba(21, 128, 61, 0.15);
  border: 1px solid rgba(34, 197, 94, 0.3);
  border-radius: 16px;
  padding: 24px;
  margin-bottom: 24px;
  animation: slideDown 0.5s ease-out;
}

.success-content {
  display: flex;
  align-items: center;
  gap: 12px;
}

.success-icon {
  font-size: 1.5rem;
}

.success-title {
  color: #86efac;
  font-weight: 600;
  margin: 0;
  font-size: 1.125rem;
}

.success-text {
  color: #bbf7d0;
  margin: 4px 0 0 0;
  font-size: 0.875rem;
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

/* Loading State */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px;
  background: rgba(30, 41, 59, 0.8);
  border-radius: 20px;
  margin-bottom: 24px;
  text-align: center;
  border: 1px solid rgba(100, 116, 139, 0.3);
}

.loading-spinner {
  width: 50px;
  height: 50px;
  border: 4px solid rgba(30, 41, 59, 0.5);
  border-top: 4px solid #60a5fa;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 20px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Error Message */
.error-message {
  background: rgba(220, 38, 38, 0.15);
  border: 1px solid rgba(248, 113, 113, 0.3);
  border-radius: 16px;
  padding: 24px;
  margin-bottom: 24px;
  animation: shake 0.5s ease-in-out;
}

.error-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.error-icon {
  font-size: 1.5rem;
  flex-shrink: 0;
}

.error-text {
  color: #fca5a5;
  font-weight: 500;
  flex: 1;
}

.retry-button {
  background: #dc2626;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.2s;
}

.retry-button:hover {
  background: #b91c1c;
}

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 20px;
  margin-bottom: 24px;
}

@media (min-width: 768px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (min-width: 1024px) {
  .stats-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

.stat-card {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border-left: 4px solid;
  transition: transform 0.3s, box-shadow 0.3s;
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
  background: rgba(30, 41, 59, 1);
}

.stat-card.income {
  border-left-color: #10b981;
}

.stat-card.transactions {
  border-left-color: #60a5fa;
}

.stat-card.profit {
  border-left-color: #fbbf24;
}

.stat-content {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 16px;
}

.stat-info {
  flex: 1;
}

.stat-label {
  color: #94a3b8;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin: 0 0 8px 0;
}

.stat-value {
  color: #f1f5f9;
  font-size: 1.875rem;
  font-weight: 900;
  margin: 0 0 8px 0;
  line-height: 1;
}

.stat-trend {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
}

.trend-icon {
  font-size: 1rem;
}

.trend-badge {
  background: rgba(16, 185, 129, 0.2);
  color: #34d399;
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 600;
}

.stat-card.transactions .trend-badge {
  background: rgba(59, 130, 246, 0.2);
  color: #93c5fd;
}

.stat-card.profit .trend-badge {
  background: rgba(245, 158, 11, 0.2);
  color: #fbbf24;
}

.stat-icon {
  width: 48px;
  height: 48px;
  background: rgba(16, 185, 129, 0.2);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: #34d399;
}

.stat-card.transactions .stat-icon {
  background: rgba(59, 130, 246, 0.2);
  color: #93c5fd;
}

.stat-card.profit .stat-icon {
  background: rgba(245, 158, 11, 0.2);
  color: #fbbf24;
}

.stat-footer {
  border-top: 1px solid rgba(100, 116, 139, 0.3);
  padding-top: 12px;
}

.stat-note {
  color: #94a3b8;
  font-size: 0.75rem;
  font-weight: 500;
  margin: 0;
}

/* Quick Actions */
.quick-actions {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  margin-bottom: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.section-title {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #f1f5f9;
  font-size: 1.25rem;
  font-weight: 700;
  margin: 0 0 20px 0;
}

.section-icon {
  font-size: 1.25rem;
}

.actions-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 16px;
}

@media (min-width: 768px) {
  .actions-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

.action-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 20px;
  border: none;
  border-radius: 16px;
  font-weight: 700;
  font-size: 1rem;
  cursor: pointer;
  transition: all 0.3s;
  color: white;
  text-align: center;
}

.action-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.35);
}

.action-btn.primary {
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
}

.action-btn.info {
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
}

.action-icon {
  font-size: 1.25rem;
  transition: transform 0.3s;
}

.action-btn:hover .action-icon {
  transform: scale(1.1);
}

/* Recent Transactions */
.recent-transactions {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.view-all-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  background: none;
  border: none;
  color: #60a5fa;
  font-weight: 700;
  font-size: 0.875rem;
  cursor: pointer;
  transition: color 0.2s;
  padding: 8px 12px;
  border-radius: 8px;
}

.view-all-btn:hover {
  color: #93c5fd;
  background: rgba(30, 64, 175, 0.2);
}

.view-all-icon {
  font-size: 1rem;
}

.transactions-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.transaction-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px;
  border: 1px solid rgba(100, 116, 139, 0.3);
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s;
  background: rgba(15, 23, 42, 0.5);
}

.transaction-item:hover {
  background: rgba(30, 41, 59, 0.8);
  border-color: #475569;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}

.transaction-icon {
  width: 48px;
  height: 48px;
  background: linear-gradient(135deg, #10b981, #047857);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 1.25rem;
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
  transition: transform 0.3s;
  flex-shrink: 0;
}

.transaction-item:hover .transaction-icon {
  transform: scale(1.1);
}

.transaction-info {
  flex: 1;
  min-width: 0;
}

.transaction-id {
  font-weight: 700;
  color: #f1f5f9;
  margin: 0;
  font-size: 1rem;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.transaction-details {
  color: #94a3b8;
  margin: 4px 0 0 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 0.875rem;
}

.transaction-amount {
  text-align: right;
  flex-shrink: 0;
}

.amount {
  font-weight: 700;
  color: #f1f5f9;
  margin: 0;
  font-size: 1rem;
}

.transaction-profit {
  color: #34d399;
  font-size: 0.75rem;
  font-weight: 600;
  margin: 2px 0 0 0;
  background: rgba(16, 185, 129, 0.2);
  padding: 2px 6px;
  border-radius: 6px;
  display: inline-block;
}

.transaction-time {
  color: #94a3b8;
  font-size: 0.75rem;
  margin: 4px 0 0 0;
  display: flex;
  align-items: center;
  gap: 4px;
}

.time-icon {
  font-size: 0.75rem;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #94a3b8;
}

.empty-icon {
  font-size: 3rem;
  margin-bottom: 16px;
  opacity: 0.5;
}

.empty-state p {
  margin: 0 0 20px 0;
  font-size: 1.125rem;
}

.empty-action-btn {
  background: #3b82f6;
  color: white;
  border: none;
  padding: 12px 24px;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.2s;
}

.empty-action-btn:hover {
  background: #1d4ed8;
}

/* Responsive Design */
@media (max-width: 768px) {
  .dashboard-container {
    padding: 16px;
  }
  
  .dashboard-header {
    padding: 16px;
  }
  
  .app-title {
    font-size: 1.5rem;
  }
  
  .app-subtitle {
    font-size: 1rem;
  }
  
  .profile-section {
    flex-direction: column;
    gap: 12px;
  }
  
  .date-display {
    width: 100%;
    justify-content: center;
  }
  
  .profile-info {
    display: none;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .actions-grid {
    grid-template-columns: 1fr;
  }
  
  .dropdown-menu {
    width: 250px;
    right: -20px;
  }
}

@media (max-width: 480px) {
  .dashboard-container {
    padding: 12px;
  }
  
  .stat-card {
    padding: 16px;
  }
  
  .stat-value {
    font-size: 1.5rem;
  }
  
  .transaction-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  
  .transaction-amount {
    text-align: left;
    width: 100%;
  }
}
</style>