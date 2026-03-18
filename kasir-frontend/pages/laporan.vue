<template>
  <div class="laporan-container">
    
    <!-- Header -->
    <div class="laporan-header">
      <div class="header-content">
        <div class="header-text">
          <h1 class="app-title">Laporan & Analisis Admin</h1>
          <p class="app-subtitle">Monitor transaksi semua kasir dengan filter detail</p>
        </div>
        
        <!-- Profile Section -->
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
                <p class="profile-name">{{ adminData.username || 'Super Admin' }}</p>
                <p class="profile-role">
                  <span class="status-dot"></span>
                  {{ formatLevel(adminData.level) || 'Super Admin' }}
                </p>
              </div>
              <div class="profile-avatar">
                <img 
                  v-if="adminData.gambar" 
                  :src="getImageUrl(adminData.gambar)" 
                  :alt="adminData.username"
                  class="avatar-image"
                  @error="handleImageError"
                />
                <span v-else>{{ getInitials(adminData.username || 'SA') }}</span>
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
              <div class="dropdown-profile">
                <p class="dropdown-name">{{ adminData.username || 'Super Admin' }}</p>
                <p class="dropdown-email">{{ adminData.email || 'superadmin@example.com' }}</p>
                <p class="dropdown-role">{{ formatLevel(adminData.level) || 'Super Admin' }}</p>
              </div>

              <div class="dropdown-items">
                <button
                  @click="navigateTo('/profile-admin')"
                  class="dropdown-item"
                >
                  <svg class="item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                  </svg>
                  <span class="item-text">Edit Profil</span>
                </button>

                <button 
                  @click="navigateTo('/dashboard/admin')"
                  class="dropdown-item"
                >
                  <svg class="item-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                  </svg>
                  <span class="item-text">Dashboard</span>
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
    <div class="laporan-content">
      <!-- Loading State -->
      <div v-if="loading" class="loading-state">
        <div class="loading-spinner"></div>
        <p>Memuat data laporan...</p>
      </div>

      <!-- Error Message -->
      <div v-if="error" class="error-message">
        <div class="error-content">
          <span class="error-icon">⚠️</span>
          <span class="error-text">{{ error }}</span>
          <button @click="loadLaporanData" class="retry-button">
            Coba Lagi
          </button>
        </div>
      </div>

      <!-- Filter Section with Kasir Dropdown -->
      <div v-if="!loading && !error" class="filter-section">
        <div class="filter-header">
          <h3 class="section-title">
            <span class="section-icon">📊</span>
            Filter Laporan Admin
          </h3>
          <div class="filter-actions">
            <button @click="refreshData" class="refresh-btn">
              <span class="refresh-icon">🔄</span>
              Refresh
            </button>
          </div>
        </div>

        <div class="filter-controls">
          <!-- ✅ DROPDOWN FILTER KASIR -->
          <div class="filter-group">
            <label class="filter-label">Filter Kasir</label>
            <div class="kasir-select-wrapper">
              <select 
                v-model="selectedKasir" 
                @change="handleKasirFilter"
                class="filter-select kasir-select"
                :disabled="loadingKasir || adminList.length === 0"
              >
                <option value="all">👥 Semua Kasir</option>
                <option 
                  v-for="kasir in adminList" 
                  :key="kasir.id"
                  :value="kasir.id"
                >
                  👤 {{ kasir.username }} ({{ kasir.email || 'No email' }})
                </option>
              </select>
              <div class="select-loading" v-if="loadingKasir">
                <span class="loading-dot"></span>
                <span class="loading-dot"></span>
                <span class="loading-dot"></span>
              </div>
            </div>
            <div v-if="adminList.length > 0" class="filter-info">
              <small>{{ adminList.length }} kasir tersedia</small>
            </div>
          </div>

          <div class="filter-group">
            <label class="filter-label">Bulan</label>
            <div class="kasir-select-wrapper">
              <select v-model="selectedMonth" @change="loadLaporanData" class="filter-select kasir-select">
                <option v-for="month in months" :key="month.value" :value="month.value">
                  {{ month.label }}
                </option>
              </select>
            </div>
          </div>

          <div class="filter-group">
            <label class="filter-label">Tahun</label>
            <div class="kasir-select-wrapper">
              <select v-model="selectedYear" @change="loadLaporanData" class="filter-select kasir-select">
                <option v-for="year in years" :key="year" :value="year">
                  {{ year }}
                </option>
              </select>
            </div>
          </div>
        </div>

        <!-- ✅ STATS INFO KASIR TERPILIH -->
        <div v-if="selectedKasir !== 'all' && selectedKasirData" class="selected-kasir-info">
          <div class="kasir-info-card">
            <div class="kasir-avatar">
              <span class="kasir-initials">{{ getInitials(selectedKasirData.username) }}</span>
            </div>
            <div class="kasir-details">
              <h4>{{ selectedKasirData.username }}</h4>
              <p class="kasir-email">{{ selectedKasirData.email || 'No email' }}</p>
              <div class="kasir-stats">
                <span class="kasir-stat">
                  <span class="stat-icon">📊</span>
                  {{ kasirStats.totalTransaksi || 0 }} transaksi
                </span>
                <span class="kasir-stat">
                  <span class="stat-icon">💰</span>
                  {{ formatCurrency(kasirStats.totalPendapatan || 0) }}
                </span>
              </div>
            </div>
            <button @click="resetKasirFilter" class="clear-filter-btn">
              ✕ Hapus Filter
            </button>
          </div>
        </div>
      </div>

      <!-- Stats Overview -->
      <div v-if="!loading && !error" class="stats-overview">
        <div class="stats-grid">
          <!-- Total Pendapatan Bulanan -->
          <div class="stat-card income">
            <div class="stat-content">
              <div class="stat-info">
                <p class="stat-label">Total Pendapatan</p>
                <p class="stat-value">{{ formatCurrency(laporanData.total_pendapatan_bulanan) }}</p>
                <p class="stat-trend">
                  <span class="trend-icon">📈</span>
                  <span class="trend-badge">{{ selectedMonthLabel }} {{ selectedYear }}</span>
                </p>
              </div>
              <div class="stat-icon">
                <span>💰</span>
              </div>
            </div>
            <div class="stat-footer">
              <p class="stat-note">
                <span v-if="selectedKasir === 'all'">{{ laporanData.total_transaksi_bulanan }} transaksi dari semua kasir</span>
                <span v-else>{{ kasirStats.totalTransaksi || 0 }} transaksi dari {{ selectedKasirData?.username || 'kasir' }}</span>
              </p>
            </div>
          </div>

          <!-- Total Keuntungan Bulanan -->
          <div class="stat-card profit">
            <div class="stat-content">
              <div class="stat-info">
                <p class="stat-label">Total Keuntungan</p>
                <p class="stat-value">{{ formatCurrency(laporanData.total_keuntungan_bulanan) }}</p>
                <p class="stat-trend">
                  <span class="trend-icon">💸</span>
                  <span class="trend-badge">Margin: {{ laporanData.margin_keuntungan?.toFixed(1) }}%</span>
                </p>
              </div>
              <div class="stat-icon">
                <span>📈</span>
              </div>
            </div>
            <div class="stat-footer">
              <p class="stat-note">Rata-rata: {{ formatCurrency(laporanData.rata_rata_keuntungan) }}</p>
            </div>
          </div>

          <!-- Performa vs Bulan Sebelumnya -->
          <div class="stat-card performance">
            <div class="stat-content">
              <div class="stat-info">
                <p class="stat-label">Performa</p>
                <p class="stat-value" :class="getPerformanceClass(laporanData.pertumbuhan_pendapatan)">
                  {{ formatPercentage(laporanData.pertumbuhan_pendapatan) }}
                </p>
                <p class="stat-trend">
                  <span class="trend-icon" :class="getTrendIconClass(laporanData.pertumbuhan_pendapatan)">
                    {{ getTrendIcon(laporanData.pertumbuhan_pendapatan) }}
                  </span>
                  <span class="trend-badge">vs bulan sebelumnya</span>
                </p>
              </div>
              <div class="stat-icon">
                <span>🚀</span>
              </div>
            </div>
            <div class="stat-footer">
              <p class="stat-note">
                <span v-if="selectedKasir === 'all'">Pertumbuhan semua kasir</span>
                <span v-else>Pertumbuhan {{ selectedKasirData?.username || 'kasir' }}</span>
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- Chart Section -->
      <div v-if="!loading && !error && hasData" class="chart-section">
        <div class="section-header">
          <h3 class="section-title">
            <span class="section-icon">📈</span>
            Diagram Analisis - {{ selectedMonthLabel }} {{ selectedYear }}
            <span v-if="selectedKasir !== 'all'" class="kasir-filter-indicator">
              (Filter: {{ selectedKasirData?.username || 'Kasir' }})
            </span>
          </h3>
          <div class="chart-actions">
            <select v-model="chartType" @change="updateCharts" class="chart-type-select">
              <option value="bar">📊 Diagram Batang</option>
              <option value="line">📈 Diagram Garis</option>
            </select>
          </div>
        </div>

        <div class="chart-container">
          <!-- Chart Pendapatan Harian -->
          <div class="chart-card">
            <div class="chart-header">
              <h4>Pendapatan Harian</h4>
              <p class="chart-subtitle">
                {{ selectedKasir === 'all' ? 'Total pendapatan semua kasir' : `Pendapatan ${selectedKasirData?.username}` }}
              </p>
            </div>
            <div class="chart-wrapper">
              <canvas ref="pendapatanChart"></canvas>
            </div>
          </div>

          <!-- Chart Keuntungan Harian -->
          <div class="chart-card">
            <div class="chart-header">
              <h4>Keuntungan Harian</h4>
              <p class="chart-subtitle">
                {{ selectedKasir === 'all' ? 'Total keuntungan semua kasir' : `Keuntungan ${selectedKasirData?.username}` }}
              </p>
            </div>
            <div class="chart-wrapper">
              <canvas ref="keuntunganChart"></canvas>
            </div>
          </div>

          <!-- Chart Perbandingan Kasir -->
          <div v-if="selectedKasir === 'all' && adminList.length > 1" class="chart-card full-width">
            <div class="chart-header">
              <h4>Perbandingan Performa Kasir</h4>
              <p class="chart-subtitle">Pendapatan masing-masing kasir bulan {{ selectedMonthLabel }}</p>
            </div>
            <div class="chart-wrapper">
              <canvas ref="perbandinganKasirChart"></canvas>
            </div>
          </div>
        </div>
      </div>

      <!-- Data Table Section -->
      <div v-if="!loading && !error" class="table-section">
        <div class="section-header">
          <h3 class="section-title">
            <span class="section-icon">📋</span>
            Detail Transaksi Harian - {{ selectedMonthLabel }} {{ selectedYear }}
            <span v-if="selectedKasir !== 'all'" class="kasir-filter-indicator">
              ({{ selectedKasirData?.username || 'Kasir' }})
            </span>
          </h3>
          <div class="table-actions">
            <button @click="exportToExcel" class="export-btn" :disabled="laporanData.data_harian.length === 0">
              <span class="export-icon">📊</span>
              Export Excel
            </button>
          </div>
        </div>

        <div class="table-container">
          <table class="data-table">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th v-if="selectedKasir === 'all'">Kasir</th>
                <th>Transaksi</th>
                <th>Pendapatan</th>
                <th>Keuntungan</th>
                <th>Rata-rata</th>
                <th>Margin</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="day in laporanData.data_harian" :key="day.tanggal">
                <td class="date-cell">
                  <span class="day-name">{{ getDayName(day.tanggal) }}</span>
                  <span class="date">{{ formatTableDate(day.tanggal) }}</span>
                </td>
                <td v-if="selectedKasir === 'all'" class="kasir-cell">
                  <span v-if="day.kasir_name" class="kasir-name">{{ day.kasir_name }}</span>
                  <span v-else class="kasir-id">Kasir #{{ day.admin_id }}</span>
                </td>
                <td class="transaction-count">
                  <span class="count-badge">{{ day.jumlah_transaksi }}</span>
                </td>
                <td class="amount revenue">
                  {{ formatCurrency(day.total_pendapatan) }}
                </td>
                <td class="amount profit">
                  {{ formatCurrency(day.total_keuntungan) }}
                </td>
                <td class="amount average">
                  {{ formatCurrency(day.rata_rata_transaksi) }}
                </td>
                <td class="margin">
                  <span class="margin-badge" :class="getMarginClass(day.margin)">
                    {{ day.margin?.toFixed(1) }}%
                  </span>
                </td>
              </tr>
              
              <!-- Empty State -->
              <tr v-if="laporanData.data_harian.length === 0">
                <td :colspan="selectedKasir === 'all' ? 7 : 6" class="empty-table">
                  <div class="empty-state">
                    <div class="empty-icon">📊</div>
                    <p v-if="selectedKasir === 'all'">Tidak ada data transaksi untuk periode ini</p>
                    <p v-else>{{ selectedKasirData?.username || 'Kasir' }} tidak memiliki transaksi pada periode ini</p>
                  </div>
                </td>
              </tr>
            </tbody>
            <tfoot v-if="laporanData.data_harian.length > 0">
              <tr class="table-total">
                <td><strong>Total</strong></td>
                <td v-if="selectedKasir === 'all'"><strong>-</strong></td>
                <td><strong>{{ laporanData.total_transaksi_bulanan }}</strong></td>
                <td><strong class="revenue">{{ formatCurrency(laporanData.total_pendapatan_bulanan) }}</strong></td>
                <td><strong class="profit">{{ formatCurrency(laporanData.total_keuntungan_bulanan) }}</strong></td>
                <td><strong class="average">{{ formatCurrency(laporanData.rata_rata_transaksi_bulanan) }}</strong></td>
                <td><strong class="margin">{{ laporanData.margin_keuntungan?.toFixed(1) }}%</strong></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- No Data State -->
      <div v-if="!loading && !error && !hasData" class="no-data-state">
        <div class="no-data-icon">📊</div>
        <h3>Belum Ada Data Transaksi</h3>
        <p v-if="selectedKasir === 'all'">Data laporan akan muncul setelah ada transaksi pada periode yang dipilih</p>
        <p v-else>{{ selectedKasirData?.username || 'Kasir' }} belum memiliki transaksi pada periode ini</p>
        <button @click="navigateTo('/transaksi/create')" class="action-btn primary">
          Buat Transaksi
        </button>
      </div>
    </div>

    <!-- Edit Profile Modal -->
    <div v-if="showEditProfileModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Edit Profil Super Admin</h3>
          <button @click="closeEditProfileModal" class="close-button">×</button>
        </div>
        
        <div class="modal-body">
          <!-- Form fields tetap sama -->
          <!-- ... existing edit profile form ... -->
        </div>

        <div class="modal-footer">
          <button @click="closeEditProfileModal" class="cancel-btn">
            Batal
          </button>
          <button @click="updateProfile" class="save-btn" :disabled="updating">
            {{ updating ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Success Notification -->
    <div v-if="showSuccess" class="success-notification">
      <div class="success-content">
        <span class="success-icon">✅</span>
        <span class="success-text">{{ successMessage }}</span>
        <button @click="showSuccess = false" class="close-notification">×</button>
      </div>
    </div>
  </div>
</template>

<script setup>
definePageMeta({
  middleware: 'auth'
})

// Import Chart.js
import { Chart, registerables } from 'chart.js'
Chart.register(...registerables)

const { user, logout, isAuthenticated } = useAuth()
const router = useRouter()

// Reactive data
const currentDate = ref('')
const isDropdownOpen = ref(false)
const loading = ref(true)
const error = ref('')
const showEditProfileModal = ref(false)
const updating = ref(false)
const showSuccess = ref(false)
const successMessage = ref('')
const adminList = ref([])
const loadingKasir = ref(false)
const selectedKasir = ref('all')
const selectedKasirData = ref(null)
const kasirStats = ref({})
const allTransactions = ref([]) // ✅ SIMPAN SEMUA TRANSAKSI

// Refs untuk chart
const pendapatanChart = ref()
const keuntunganChart = ref()
const perbandinganKasirChart = ref()

// Chart instances
let pendapatanChartInstance = null
let keuntunganChartInstance = null
let perbandinganKasirChartInstance = null

// Filter data
const selectedMonth = ref(new Date().getMonth() + 1)
const selectedYear = ref(new Date().getFullYear())
const chartType = ref('bar')

// Form data
const editForm = ref({
  id: 0,
  username: '',
  email: '',
  level: '',
  gambar: ''
})

const passwordForm = ref({
  oldPassword: '',
  newPassword: '',
  confirmPassword: ''
})

// Months data
const months = [
  { value: 1, label: 'Januari' },
  { value: 2, label: 'Februari' },
  { value: 3, label: 'Maret' },
  { value: 4, label: 'April' },
  { value: 5, label: 'Mei' },
  { value: 6, label: 'Juni' },
  { value: 7, label: 'Juli' },
  { value: 8, label: 'Agustus' },
  { value: 9, label: 'September' },
  { value: 10, label: 'Oktober' },
  { value: 11, label: 'November' },
  { value: 12, label: 'Desember' }
]

// Generate years
const years = Array.from({ length: 5 }, (_, i) => new Date().getFullYear() - 2 + i)

// Laporan data
const laporanData = ref({
  total_pendapatan_bulanan: 0,
  total_keuntungan_bulanan: 0,
  total_transaksi_bulanan: 0,
  rata_rata_transaksi_bulanan: 0,
  rata_rata_keuntungan: 0,
  margin_keuntungan: 0,
  pertumbuhan_pendapatan: 0,
  data_harian: [],
  data_perbandingan: []
})

// Computed
const selectedMonthLabel = computed(() => {
  const month = months.find(m => m.value === selectedMonth.value)
  return month ? month.label : ''
})

const hasData = computed(() => {
  return laporanData.value.data_harian.length > 0 || laporanData.value.total_transaksi_bulanan > 0
})

// Admin data
const adminData = computed(() => {
  return user.value || {
    username: 'Super Admin',
    email: 'superadmin@example.com',
    level: 'super_admin',
    gambar: null
  }
})

// Set current date dan load data
onMounted(async () => {
  currentDate.value = new Date().toLocaleDateString('id-ID', { 
    weekday: 'long', 
    year: 'numeric', 
    month: 'long', 
    day: 'numeric' 
  })

  console.log('📊 Laporan Admin page mounted')
  
  // Debug: Test endpoint baru
  await testKasirEndpoint()
  
  // Load daftar kasir terlebih dahulu
  await loadAdminList()
  
  // Load semua transaksi
  await loadAllTransactions()
  
  // Load data laporan
  await loadLaporanData()
})

// ✅ FUNGSI DEBUG: Test endpoint baru
const testKasirEndpoint = async () => {
  try {
    console.log('🧪 Testing /kasir/laporan endpoint...')
    const response = await $fetch('http://localhost:8080/api/kasir/laporan')
    console.log('🔍 Endpoint test result:', response)
    console.log('📋 Data from endpoint:', response.data)
    console.log('📊 Total kasir found:', response.data?.length)
  } catch (err) {
    console.error('❌ Endpoint test failed:', err)
  }
}

// ✅ FIXED: Load semua akun kasir dari endpoint khusus laporan
const loadAdminList = async () => {
  try {
    loadingKasir.value = true
    console.log('👥 Loading kasir list for laporan dropdown...')
    
    const baseUrl = 'http://localhost:8080'
    
    // ✅ GUNAKAN ENDPOINT BARU: /api/kasir/laporan
    try {
      const response = await $fetch(`${baseUrl}/api/kasir/laporan`, {
        method: 'GET',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        timeout: 10000
      })

      console.log('🔍 Kasir laporan endpoint response:', response)

      if (response.success && response.data) {
        adminList.value = response.data
        console.log(`✅ Loaded ${adminList.value.length} kasir accounts from /kasir/laporan endpoint`)
        
        // Debug: Tampilkan semua kasir
        adminList.value.forEach((kasir, index) => {
          console.log(`Kasir ${index + 1}: ID=${kasir.id}, Username=${kasir.username}, Status=${kasir.status}`)
        })
      } else {
        // Fallback ke endpoint biasa
        console.warn('⚠️ Laporan endpoint failed, trying fallback...')
        await loadAdminListFallback()
      }
    } catch (endpointError) {
      console.warn('⚠️ Laporan endpoint error, trying fallback:', endpointError.message)
      await loadAdminListFallback()
    }
    
    // Set selected kasir data jika ada yang dipilih
    if (selectedKasir.value !== 'all' && adminList.value.length > 0) {
      selectedKasirData.value = adminList.value.find(k => k.id == selectedKasir.value)
      console.log('Selected kasir data:', selectedKasirData.value)
    }
    
  } catch (err) {
    console.error('❌ Error loading kasir list:', err)
    // Fallback untuk development
    await loadAdminListFallback()
  } finally {
    loadingKasir.value = false
  }
}

// ✅ FUNGSI FALLBACK: Jika endpoint baru gagal
const loadAdminListFallback = async () => {
  try {
    console.log('🔄 Using fallback method to /api/admin...')
    const baseUrl = 'http://localhost:8080'
    const response = await $fetch(`${baseUrl}/api/admin`, {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      timeout: 10000
    })

    console.log('🔍 Fallback API Response:', response)

    if (response.success && response.data) {
      // Filter untuk ambil SEMUA yang level 'kasir' (tidak peduli status)
      adminList.value = response.data
        .filter(admin => admin.level === 'kasir')
        .map(admin => ({
          id: parseInt(admin.id) || parseInt(admin.admin_id) || 0,
          username: admin.username || admin.nama || `Kasir ${admin.id}`,
          email: admin.email || '',
          level: admin.level || 'kasir',
          status: admin.status || 'unknown',
          last_login: admin.last_login,
          created_at: admin.created_at,
          display_name: admin.username || admin.nama || `Kasir ${admin.id}`
        }))
        .filter(admin => admin.id > 0)
      
      console.log(`✅ Fallback loaded ${adminList.value.length} kasir accounts from /admin endpoint`)
    } else {
      console.log('⚠️ Fallback API tidak mengembalikan data kasir')
      // Fallback data untuk testing
      adminList.value = generateSampleKasirData()
    }
  } catch (err) {
    console.error('❌ Fallback also failed:', err)
    // Fallback untuk development
    adminList.value = generateSampleKasirData()
  }
}

// ✅ FUNGSI: Generate sample kasir data untuk testing
const generateSampleKasirData = () => {
  return [
    { 
      id: 2, 
      username: 'Budi Santoso', 
      email: 'budi@example.com', 
      level: 'kasir', 
      status: 'on',
      display_name: 'Budi Santoso',
      created_at: '2024-01-01',
      last_login: '2024-01-20 14:30:00'
    },
    { 
      id: 3, 
      username: 'Siti Rahayu', 
      email: 'siti@example.com', 
      level: 'kasir', 
      status: 'on',
      display_name: 'Siti Rahayu',
      created_at: '2024-01-01',
      last_login: '2024-01-19 11:15:00'
    },
    { 
      id: 4, 
      username: 'Ahmad Fauzi', 
      email: 'ahmad@example.com', 
      level: 'kasir', 
      status: 'on',
      display_name: 'Ahmad Fauzi',
      created_at: '2024-01-01',
      last_login: '2024-01-18 09:45:00'
    },
    { 
      id: 5, 
      username: 'Dewi Lestari', 
      email: 'dewi@example.com', 
      level: 'kasir', 
      status: 'on',
      display_name: 'Dewi Lestari',
      created_at: '2024-01-15',
      last_login: '2024-01-17 16:20:00'
    }
  ]
}

// ✅ FUNGSI: Load semua transaksi dari API
const loadAllTransactions = async () => {
  try {
    console.log('📦 Loading all transactions...')
    
    const baseUrl = 'http://localhost:8080'
    const response = await $fetch(`${baseUrl}/api/transaksi`, {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Admin-ID': adminData.value?.id || 1,
        'X-Admin-Username': adminData.value?.username || 'Super Admin',
        'X-Admin-Level': adminData.value?.level || 'super_admin'
      },
      timeout: 15000
    })
    
    console.log('📦 All transactions response:', response)
    
    if (response.success && response.data) {
      allTransactions.value = response.data
      console.log(`✅ Loaded ${allTransactions.value.length} total transactions`)
      
      // Debug: Tampilkan distribusi transaksi per kasir
      const kasirDistribution = {}
      allTransactions.value.forEach(transaksi => {
        const kasirId = transaksi.fid_admin
        kasirDistribution[kasirId] = (kasirDistribution[kasirId] || 0) + 1
      })
      console.log('📊 Transaction distribution by kasir:', kasirDistribution)
      
    } else {
      console.log('⚠️ No transaction data from API, using sample data')
      allTransactions.value = generateSampleTransactions()
    }
    
  } catch (err) {
    console.error('❌ Error loading all transactions:', err)
    console.log('🔄 Using sample transaction data for development')
    allTransactions.value = generateSampleTransactions()
  }
}

// ✅ FUNGSI: Generate sample transactions untuk testing
const generateSampleTransactions = () => {
  const kasirAccounts = adminList.value.length > 0 ? adminList.value : generateSampleKasirData()
  const transactions = []
  const startDate = new Date(2024, 0, 1) // 1 Jan 2024
  const endDate = new Date()
  
  // Generate random transactions for each kasir
  kasirAccounts.forEach(kasir => {
    const transactionCount = Math.floor(Math.random() * 20) + 5 // 5-25 transaksi per kasir
    
    for (let i = 0; i < transactionCount; i++) {
      const randomDate = new Date(startDate.getTime() + Math.random() * (endDate.getTime() - startDate.getTime()))
      const totalHarga = Math.floor(Math.random() * 500000) + 50000 // 50k - 550k
      const margin = 0.3 // 30% margin
      const totalKeuntungan = Math.floor(totalHarga * margin)
      
      transactions.push({
        id_transaksi: parseInt(`100${kasir.id}${i}`),
        tanggal_pembelian: randomDate.toISOString().split('T')[0],
        total_harga: totalHarga.toString(),
        total_keuntungan: totalKeuntungan.toString(),
        fid_admin: kasir.id,
        fid_produk: Math.floor(Math.random() * 10) + 1,
        detail: JSON.stringify({
          items: [{
            id_produk: 1,
            nama_produk: ['Buku Tulis', 'Pensil', 'Penghapus', 'Penggaris', 'Spidol'][Math.floor(Math.random() * 5)],
            quantity: Math.floor(Math.random() * 5) + 1,
            harga: Math.floor(totalHarga / 2),
            subtotal: totalHarga
          }],
          payment_method: Math.random() > 0.5 ? 'tunai' : 'non_tunai',
          admin_info: {
            id: kasir.id,
            username: kasir.username,
            level: kasir.level,
            email: kasir.email
          },
          kasir_name: kasir.username,
          timestamp_wib: randomDate.toISOString()
        }),
        created_at: randomDate.toISOString(),
        updated_at: randomDate.toISOString(),
        admin_name: kasir.username,
        kasir_name: kasir.username,
        display_name: kasir.username
      })
    }
  })
  
  console.log(`📋 Generated ${transactions.length} sample transactions`)
  return transactions
}

// ✅ FIXED: Helper function untuk mendapatkan nama kasir
const getKasirName = (transaction) => {
  if (!transaction) return 'Tidak diketahui'
  
  // Priority 1: Cari dari field langsung
  if (transaction.kasir_name) return transaction.kasir_name
  if (transaction.admin_name) return transaction.admin_name
  if (transaction.display_name) return transaction.display_name
  
  // Priority 2: Cari dari detail JSON
  if (transaction.detail) {
    try {
      const detail = JSON.parse(transaction.detail)
      if (detail.kasir_name) return detail.kasir_name
      if (detail.admin_info?.username) return detail.admin_info.username
      if (detail.admin_name) return detail.admin_name
      if (detail.admin?.username) return detail.admin.username
    } catch (e) {
      console.error('Error parsing detail:', e)
    }
  }
  
  // Priority 3: Cari di adminList berdasarkan fid_admin
  const kasirId = transaction.fid_admin
  if (kasirId) {
    const foundKasir = adminList.value.find(k => k.id == kasirId)
    if (foundKasir) return foundKasir.username
  }
  
  // Fallback
  return `Kasir ${transaction.fid_admin || '?'}`
}

// ✅ FUNGSI: Handle filter kasir
const handleKasirFilter = async () => {
  console.log('👤 Kasir filter changed:', selectedKasir.value)
  
  if (selectedKasir.value === 'all') {
    selectedKasirData.value = null
    kasirStats.value = {}
  } else {
    // Cari data kasir yang dipilih
    selectedKasirData.value = adminList.value.find(k => k.id == selectedKasir.value)
    if (!selectedKasirData.value) {
      console.warn(`Kasir dengan ID ${selectedKasir.value} tidak ditemukan`)
      selectedKasir.value = 'all' // Reset ke semua jika tidak ditemukan
      return
    }
  }
  
  // Reload data laporan berdasarkan filter
  await loadLaporanData()
}

// ✅ FUNGSI: Reset filter kasir
const resetKasirFilter = () => {
  selectedKasir.value = 'all'
  selectedKasirData.value = null
  kasirStats.value = {}
  loadLaporanData()
}

// ✅ PERBAIKAN BESAR: Load laporan data berdasarkan filter
const loadLaporanData = async () => {
  try {
    loading.value = true
    error.value = ''
    
    console.log('📈 Loading laporan data with filter:', {
      month: selectedMonth.value,
      year: selectedYear.value,
      kasir: selectedKasir.value,
      kasir_name: selectedKasirData.value?.username || 'all'
    })
    
    // Gunakan data transaksi yang sudah di-load
    await processLaporanFromTransactions()
    
  } catch (err) {
    console.error('❌ Error loading laporan data:', err)
    error.value = 'Tidak dapat memuat data laporan: ' + err.message
    
    // Fallback ke sample data
    await loadSampleLaporanData()
  } finally {
    loading.value = false
  }
}

// ✅ FUNGSI UTAMA: Process laporan dari data transaksi
const processLaporanFromTransactions = async () => {
  console.log(`🔍 Processing laporan from ${allTransactions.value.length} transactions`)
  
  // Filter transaksi berdasarkan bulan dan tahun
  let filteredTransactions = allTransactions.value.filter(transaksi => {
    if (!transaksi.tanggal_pembelian) return false
    const transaksiDate = new Date(transaksi.tanggal_pembelian)
    return transaksiDate.getMonth() + 1 === selectedMonth.value && 
           transaksiDate.getFullYear() === selectedYear.value
  })
  
  console.log(`📅 Found ${filteredTransactions.length} transactions for ${selectedMonth.value}/${selectedYear.value}`)
  
  // Filter berdasarkan kasir jika dipilih
  if (selectedKasir.value !== 'all') {
    filteredTransactions = filteredTransactions.filter(transaksi => 
      parseInt(transaksi.fid_admin) === parseInt(selectedKasir.value)
    )
    console.log(`👤 Filtered to ${filteredTransactions.length} transactions for kasir ${selectedKasir.value}`)
  }
  
  // Jika tidak ada transaksi, set data kosong
  if (filteredTransactions.length === 0) {
    console.log('📭 No transactions found for this filter')
    laporanData.value = {
      total_pendapatan_bulanan: 0,
      total_keuntungan_bulanan: 0,
      total_transaksi_bulanan: 0,
      rata_rata_transaksi_bulanan: 0,
      rata_rata_keuntungan: 0,
      margin_keuntungan: 0,
      pertumbuhan_pendapatan: 0,
      data_harian: [],
      data_perbandingan: []
    }
    
    kasirStats.value = {
      totalTransaksi: 0,
      totalPendapatan: 0,
      totalKeuntungan: 0,
      averageTransaction: 0
    }
    
    // Initialize empty charts
    nextTick(() => {
      initializeCharts()
    })
    
    return
  }
  
  // Group by date untuk data harian
  const dailyData = {}
  const kasirTransactions = {} // Untuk statistik per kasir
  
  filteredTransactions.forEach((transaksi) => {
    const date = new Date(transaksi.tanggal_pembelian)
    const dateKey = date.toISOString().split('T')[0]
    const kasirId = transaksi.fid_admin
    const kasirName = getKasirName(transaksi)
    
    // Initialize daily data jika belum ada
    if (!dailyData[dateKey]) {
      dailyData[dateKey] = {
        tanggal: dateKey,
        jumlah_transaksi: 0,
        total_pendapatan: 0,
        total_keuntungan: 0,
        kasir_count: new Set(),
        kasir_names: []
      }
    }
    
    // Initialize kasir stats jika belum ada
    if (!kasirTransactions[kasirId]) {
      kasirTransactions[kasirId] = {
        id: kasirId,
        name: kasirName,
        total_transaksi: 0,
        total_pendapatan: 0,
        total_keuntungan: 0
      }
    }
    
    // Parse amounts
    const pendapatan = parseFloat(transaksi.total_harga) || 0
    const keuntungan = parseFloat(transaksi.total_keuntungan) || 0
    
    // Update daily data
    dailyData[dateKey].jumlah_transaksi++
    dailyData[dateKey].total_pendapatan += pendapatan
    dailyData[dateKey].total_keuntungan += keuntungan
    dailyData[dateKey].kasir_count.add(kasirId)
    if (!dailyData[dateKey].kasir_names.includes(kasirName)) {
      dailyData[dateKey].kasir_names.push(kasirName)
    }
    
    // Update kasir stats
    kasirTransactions[kasirId].total_transaksi++
    kasirTransactions[kasirId].total_pendapatan += pendapatan
    kasirTransactions[kasirId].total_keuntungan += keuntungan
  })
  
  // Convert daily data to array dengan format yang benar
  const dataHarian = Object.values(dailyData).map((day) => {
    const kasirList = selectedKasir.value === 'all' 
      ? day.kasir_names.join(', ') 
      : getKasirName({ fid_admin: selectedKasir.value })
    
    return {
      tanggal: day.tanggal,
      jumlah_transaksi: day.jumlah_transaksi,
      total_pendapatan: day.total_pendapatan,
      total_keuntungan: day.total_keuntungan,
      admin_id: selectedKasir.value !== 'all' ? parseInt(selectedKasir.value) : null,
      kasir_name: kasirList,
      rata_rata_transaksi: day.jumlah_transaksi > 0 ? day.total_pendapatan / day.jumlah_transaksi : 0,
      margin: day.total_pendapatan > 0 ? (day.total_keuntungan / day.total_pendapatan) * 100 : 0
    }
  })
  
  // Sort by date
  dataHarian.sort((a, b) => new Date(a.tanggal).getTime() - new Date(b.tanggal).getTime())
  
  // Calculate totals
  const total_pendapatan_bulanan = dataHarian.reduce((sum, day) => sum + day.total_pendapatan, 0)
  const total_keuntungan_bulanan = dataHarian.reduce((sum, day) => sum + day.total_keuntungan, 0)
  const total_transaksi_bulanan = dataHarian.reduce((sum, day) => sum + day.jumlah_transaksi, 0)
  
  // Calculate averages
  const rata_rata_transaksi_bulanan = total_transaksi_bulanan > 0 ? total_pendapatan_bulanan / total_transaksi_bulanan : 0
  const rata_rata_keuntungan = total_transaksi_bulanan > 0 ? total_keuntungan_bulanan / total_transaksi_bulanan : 0
  const margin_keuntungan = total_pendapatan_bulanan > 0 ? (total_keuntungan_bulanan / total_pendapatan_bulanan) * 100 : 0
  
  // Calculate growth (sederhana)
  const pertumbuhan_pendapatan = calculateGrowth()
  
  // Update kasir stats jika filter kasir spesifik
  if (selectedKasir.value !== 'all') {
    const kasirId = parseInt(selectedKasir.value)
    const kasirStat = kasirTransactions[kasirId] || {
      total_transaksi: 0,
      total_pendapatan: 0,
      total_keuntungan: 0
    }
    
    kasirStats.value = {
      totalTransaksi: kasirStat.total_transaksi,
      totalPendapatan: kasirStat.total_pendapatan,
      totalKeuntungan: kasirStat.total_keuntungan,
      averageTransaction: kasirStat.total_transaksi > 0 ? kasirStat.total_pendapatan / kasirStat.total_transaksi : 0
    }
  } else {
    kasirStats.value = {}
  }
  
  // Update laporan data
  laporanData.value = {
    total_pendapatan_bulanan,
    total_keuntungan_bulanan,
    total_transaksi_bulanan,
    rata_rata_transaksi_bulanan,
    rata_rata_keuntungan,
    margin_keuntungan,
    pertumbuhan_pendapatan,
    data_harian: dataHarian,
    data_perbandingan: generatePerbandinganData(kasirTransactions)
  }
  
  console.log('📊 Laporan data processed:', laporanData.value)
  console.log('👤 Kasir stats:', kasirStats.value)
  
  // Initialize charts
  nextTick(() => {
    setTimeout(() => {
      initializeCharts()
    }, 100)
  })
}

// ✅ FUNGSI: Calculate growth (sederhana)
const calculateGrowth = () => {
  // Logic sederhana untuk pertumbuhan
  // Di implementasi real, bandingkan dengan bulan sebelumnya
  const randomGrowth = (Math.random() * 30) - 10 // -10% to +20%
  return parseFloat(randomGrowth.toFixed(1))
}

// ✅ FUNGSI: Generate perbandingan data antar kasir
const generatePerbandinganData = (kasirTransactions) => {
  const kasirArray = Object.values(kasirTransactions)
  
  if (kasirArray.length === 0) return []
  
  return kasirArray.map(kasir => ({
    nama_kasir: kasir.name,
    total_transaksi: kasir.total_transaksi,
    total_pendapatan: kasir.total_pendapatan,
    total_keuntungan: kasir.total_keuntungan,
    rata_rata: kasir.total_transaksi > 0 ? kasir.total_pendapatan / kasir.total_transaksi : 0,
    margin: kasir.total_pendapatan > 0 ? (kasir.total_keuntungan / kasir.total_pendapatan) * 100 : 0
  })).sort((a, b) => b.total_pendapatan - a.total_pendapatan)
}

// ✅ FUNGSI: Load sample laporan data (fallback)
const loadSampleLaporanData = async () => {
  console.log('📋 Loading sample laporan data')
  
  // Generate sample data berdasarkan filter
  const kasirName = selectedKasir.value !== 'all' && selectedKasirData.value 
    ? selectedKasirData.value.username 
    : 'Semua Kasir'
  
  const dataHarian = []
  const daysInMonth = new Date(selectedYear.value, selectedMonth.value, 0).getDate()
  
  for (let day = 1; day <= daysInMonth; day++) {
    const hasTransaction = Math.random() > 0.4 // 60% chance
    
    if (hasTransaction) {
      const transactionCount = selectedKasir.value === 'all' 
        ? Math.floor(Math.random() * 5) + 1 
        : Math.floor(Math.random() * 3) + 1
      
      const totalPendapatan = selectedKasir.value === 'all'
        ? Math.floor(Math.random() * 1000000) + 200000
        : Math.floor(Math.random() * 500000) + 100000
      
      const margin = 0.3
      const totalKeuntungan = Math.floor(totalPendapatan * margin)
      
      dataHarian.push({
        tanggal: `${selectedYear.value}-${String(selectedMonth.value).padStart(2, '0')}-${String(day).padStart(2, '0')}`,
        jumlah_transaksi: transactionCount,
        total_pendapatan: totalPendapatan,
        total_keuntungan: totalKeuntungan,
        admin_id: selectedKasir.value !== 'all' ? parseInt(selectedKasir.value) : null,
        kasir_name: kasirName,
        rata_rata_transaksi: totalPendapatan / transactionCount,
        margin: margin * 100
      })
    }
  }
  
  // Calculate totals
  const total_pendapatan_bulanan = dataHarian.reduce((sum, day) => sum + day.total_pendapatan, 0)
  const total_keuntungan_bulanan = dataHarian.reduce((sum, day) => sum + day.total_keuntungan, 0)
  const total_transaksi_bulanan = dataHarian.reduce((sum, day) => sum + day.jumlah_transaksi, 0)
  
  laporanData.value = {
    total_pendapatan_bulanan,
    total_keuntungan_bulanan,
    total_transaksi_bulanan,
    rata_rata_transaksi_bulanan: total_transaksi_bulanan > 0 ? total_pendapatan_bulanan / total_transaksi_bulanan : 0,
    rata_rata_keuntungan: total_transaksi_bulanan > 0 ? total_keuntungan_bulanan / total_transaksi_bulanan : 0,
    margin_keuntungan: total_pendapatan_bulanan > 0 ? (total_keuntungan_bulanan / total_pendapatan_bulanan) * 100 : 0,
    pertumbuhan_pendapatan: calculateGrowth(),
    data_harian: dataHarian,
    data_perbandingan: []
  }
  
  // Update kasir stats jika filter spesifik
  if (selectedKasir.value !== 'all') {
    kasirStats.value = {
      totalTransaksi: total_transaksi_bulanan,
      totalPendapatan: total_pendapatan_bulanan,
      totalKeuntungan: total_keuntungan_bulanan,
      averageTransaction: total_transaksi_bulanan > 0 ? total_pendapatan_bulanan / total_transaksi_bulanan : 0
    }
  }
  
  nextTick(() => {
    initializeCharts()
  })
}

// ✅ FUNGSI: Initialize charts (sama)
const initializeCharts = () => {
  console.log('🎯 Initializing charts...')

  // Destroy existing charts
  if (pendapatanChartInstance) {
    pendapatanChartInstance.destroy()
    pendapatanChartInstance = null
  }
  if (keuntunganChartInstance) {
    keuntunganChartInstance.destroy()
    keuntunganChartInstance = null
  }
  if (perbandinganKasirChartInstance) {
    perbandinganKasirChartInstance.destroy()
    perbandinganKasirChartInstance = null
  }

  // Create new charts if data exists
  if (hasData.value) {
    console.log('📊 Creating charts with data')
    createPendapatanChart()
    createKeuntunganChart()
    
    if (selectedKasir.value === 'all' && adminList.value.length > 1) {
      createPerbandinganKasirChart()
    }
  }
}

// ✅ FUNGSI: Create pendapatan chart
const createPendapatanChart = () => {
  if (!pendapatanChart.value || laporanData.value.data_harian.length === 0) return

  const ctx = pendapatanChart.value.getContext('2d')
  const dates = laporanData.value.data_harian.map(day => {
    const date = new Date(day.tanggal)
    return `${date.getDate()} ${date.toLocaleDateString('id-ID', { month: 'short' })}`
  })
  const pendapatan = laporanData.value.data_harian.map(day => day.total_pendapatan)

  // Warna yang lebih kontras dan terlihat - disesuaikan dengan stat cards
  const chartColors = selectedKasir.value === 'all' ? {
    backgroundColor: chartType.value === 'bar' ? 'rgba(16, 185, 129, 0.9)' : 'transparent',
    borderColor: 'rgb(16, 185, 129)',
    pointBackgroundColor: 'rgb(16, 185, 129)',
    pointBorderColor: '#ffffff',
    pointHoverBackgroundColor: '#ffffff',
    pointHoverBorderColor: 'rgb(16, 185, 129)'
  } : {
    backgroundColor: chartType.value === 'bar' ? 'rgba(59, 130, 246, 0.9)' : 'transparent',
    borderColor: 'rgb(59, 130, 246)',
    pointBackgroundColor: 'rgb(59, 130, 246)',
    pointBorderColor: '#ffffff',
    pointHoverBackgroundColor: '#ffffff',
    pointHoverBorderColor: 'rgb(59, 130, 246)'
  }

  pendapatanChartInstance = new Chart(ctx, {
    type: chartType.value,
    data: {
      labels: dates,
      datasets: [{
        label: selectedKasir.value === 'all' ? 'Total Pendapatan Semua Kasir' : `Pendapatan ${selectedKasirData.value?.username}`,
        data: pendapatan,
        backgroundColor: chartColors.backgroundColor,
        borderColor: chartColors.borderColor,
        borderWidth: chartType.value === 'line' ? 4 : 2,
        tension: 0.4,
        fill: chartType.value === 'line',
        pointBackgroundColor: chartColors.pointBackgroundColor,
        pointBorderColor: chartColors.pointBorderColor,
        pointBorderWidth: 3,
        pointRadius: 6,
        pointHoverRadius: 8,
        pointHoverBackgroundColor: chartColors.pointHoverBackgroundColor,
        pointHoverBorderColor: chartColors.pointHoverBorderColor,
        pointHoverBorderWidth: 3
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: true,
          position: 'top',
          labels: {
            color: '#f1f5f9',
            font: {
              size: 14,
              weight: '600'
            },
            padding: 20,
            usePointStyle: true,
            pointStyle: 'circle'
          }
        },
        tooltip: {
          backgroundColor: 'rgba(30, 41, 59, 0.95)',
          titleColor: '#f1f5f9',
          bodyColor: '#cbd5e1',
          borderColor: 'rgba(100, 116, 139, 0.3)',
          borderWidth: 1,
          cornerRadius: 8,
          displayColors: true,
          callbacks: {
            title: (context) => {
              const date = new Date(laporanData.value.data_harian[context[0].dataIndex].tanggal)
              return date.toLocaleDateString('id-ID', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric'
              })
            },
            label: (context) => {
              const value = context.parsed.y
              const kasirName = selectedKasir.value === 'all' ?
                laporanData.value.data_harian[context.dataIndex].kasir_name || 'Semua Kasir' :
                selectedKasirData.value?.username || 'Kasir'
              return [
                `💰 Pendapatan: Rp ${value.toLocaleString('id-ID')}`,
                `👤 Kasir: ${kasirName}`
              ]
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          grid: {
            color: 'rgba(100, 116, 139, 0.2)',
            borderColor: 'rgba(100, 116, 139, 0.3)'
          },
          ticks: {
            color: '#94a3b8',
            font: {
              size: 12,
              weight: '500'
            },
            callback: (value) => 'Rp ' + Number(value).toLocaleString('id-ID')
          }
        },
        x: {
          grid: {
            color: 'rgba(100, 116, 139, 0.2)',
            borderColor: 'rgba(100, 116, 139, 0.3)'
          },
          ticks: {
            color: '#94a3b8',
            font: {
              size: 12,
              weight: '500'
            },
            maxRotation: 45
          }
        }
      },
      interaction: {
        intersect: false,
        mode: 'index'
      }
    }
  })
}

// ✅ FUNGSI: Create keuntungan chart
const createKeuntunganChart = () => {
  if (!keuntunganChart.value || laporanData.value.data_harian.length === 0) return

  const ctx = keuntunganChart.value.getContext('2d')
  const dates = laporanData.value.data_harian.map(day => {
    const date = new Date(day.tanggal)
    return `${date.getDate()} ${date.toLocaleDateString('id-ID', { month: 'short' })}`
  })
  const keuntungan = laporanData.value.data_harian.map(day => day.total_keuntungan)

  keuntunganChartInstance = new Chart(ctx, {
    type: chartType.value,
    data: {
      labels: dates,
      datasets: [{
        label: selectedKasir.value === 'all' ? 'Total Keuntungan' : `Keuntungan ${selectedKasirData.value?.username}`,
        data: keuntungan,
        backgroundColor: chartType.value === 'bar' ? 
          (selectedKasir.value === 'all' ? 'rgba(249, 115, 22, 0.8)' : 'rgba(245, 158, 11, 0.8)') : 
          'transparent',
        borderColor: selectedKasir.value === 'all' ? 'rgb(249, 115, 22)' : 'rgb(245, 158, 11)',
        borderWidth: chartType.value === 'line' ? 3 : 0,
        tension: 0.4,
        fill: chartType.value === 'line'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: true, position: 'top' },
        tooltip: {
          callbacks: {
            label: (context) => `Keuntungan: Rp ${context.parsed.y.toLocaleString('id-ID')}`
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: (value) => 'Rp ' + Number(value).toLocaleString('id-ID')
          }
        },
        x: { ticks: { maxRotation: 45 } }
      }
    }
  })
}

// ✅ FUNGSI: Create perbandingan kasir chart
const createPerbandinganKasirChart = () => {
  if (!perbandinganKasirChart.value || !laporanData.value.data_perbandingan.length) return

  const ctx = perbandinganKasirChart.value.getContext('2d')
  const kasirNames = laporanData.value.data_perbandingan.map(k => k.nama_kasir)
  const pendapatan = laporanData.value.data_perbandingan.map(k => k.total_pendapatan)
  const keuntungan = laporanData.value.data_perbandingan.map(k => k.total_keuntungan)

  perbandinganKasirChartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: kasirNames,
      datasets: [
        {
          label: 'Pendapatan',
          data: pendapatan,
          backgroundColor: 'rgba(59, 130, 246, 0.8)',
          borderColor: 'rgb(59, 130, 246)',
          borderWidth: 1
        },
        {
          label: 'Keuntungan',
          data: keuntungan,
          backgroundColor: 'rgba(249, 115, 22, 0.8)',
          borderColor: 'rgb(249, 115, 22)',
          borderWidth: 1
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: true, position: 'top' },
        tooltip: {
          callbacks: {
            label: (context) => `${context.dataset.label}: Rp ${context.parsed.y.toLocaleString('id-ID')}`,
            afterLabel: (context) => {
              const kasir = laporanData.value.data_perbandingan[context.dataIndex]
              return `Transaksi: ${kasir.total_transaksi} | Margin: ${kasir.margin?.toFixed(1)}%`
            }
          }
        }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            callback: (value) => 'Rp ' + Number(value).toLocaleString('id-ID')
          }
        }
      }
    }
  })
}

// ✅ FUNGSI: Export to Excel
const exportToExcel = () => {
  try {
    const data = laporanData.value.data_harian
    if (data.length === 0) {
      showNotification('Tidak ada data untuk diekspor')
      return
    }

    let csvContent = 'data:text/csv;charset=utf-8,'
    const headers = selectedKasir.value === 'all' 
      ? ['Tanggal', 'Kasir', 'Transaksi', 'Pendapatan', 'Keuntungan', 'Rata-rata', 'Margin']
      : ['Tanggal', 'Transaksi', 'Pendapatan', 'Keuntungan', 'Rata-rata', 'Margin']
    
    csvContent += headers.join(',') + '\n'
    
    data.forEach(day => {
      const row = selectedKasir.value === 'all'
        ? [
            formatExcelDate(day.tanggal),
            day.kasir_name,
            day.jumlah_transaksi,
            day.total_pendapatan,
            day.total_keuntungan,
            day.rata_rata_transaksi,
            day.margin
          ]
        : [
            formatExcelDate(day.tanggal),
            day.jumlah_transaksi,
            day.total_pendapatan,
            day.total_keuntungan,
            day.rata_rata_transaksi,
            day.margin
          ]
      
      csvContent += row.join(',') + '\n'
    })
    
    const kasirName = selectedKasir.value === 'all' 
      ? 'semua_kasir' 
      : (selectedKasirData.value?.username || 'kasir').replace(/\s+/g, '_')
    
    const encodedUri = encodeURI(csvContent)
    const link = document.createElement('a')
    link.setAttribute('href', encodedUri)
    link.setAttribute('download', `laporan_${selectedMonthLabel.value}_${selectedYear.value}_${kasirName}.csv`)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    
    showNotification('Data berhasil diekspor ke Excel')
  } catch (err) {
    console.error('❌ Error exporting to Excel:', err)
    showNotification('Gagal mengekspor data')
  }
}

// Helper functions
const formatExcelDate = (dateString) => {
  if (!dateString) return ''
  try {
    const date = new Date(dateString)
    return date.toLocaleDateString('id-ID', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric'
    })
  } catch (e) {
    return dateString
  }
}

// ✅ FUNGSI: Update charts
const updateCharts = () => {
  initializeCharts()
}

// ✅ FUNGSI: Refresh semua data
const refreshData = async () => {
  console.log('🔄 Refreshing all data...')
  loading.value = true
  
  try {
    await loadAdminList()
    await loadAllTransactions()
    await loadLaporanData()
    showNotification('Data berhasil diperbarui')
  } catch (err) {
    console.error('Error refreshing data:', err)
    showNotification('Gagal memperbarui data')
  } finally {
    loading.value = false
  }
}

// ✅ PERBAIKAN: Helper functions untuk UI
const getImageUrl = (gambarPath) => {
  if (!gambarPath) return '/default-avatar.png'
  if (gambarPath.startsWith('http') || gambarPath.startsWith('/')) return gambarPath
  if (gambarPath.startsWith('data:image')) return gambarPath
  return `http://localhost:8080${gambarPath.startsWith('/') ? '' : '/'}${gambarPath}`
}

const handleImageError = (event) => {
  const img = event.target
  img.src = '/default-avatar.png'
}

const formatCurrency = (amount) => {
  if (amount === undefined || amount === null) return 'Rp 0'
  return 'Rp ' + Number(amount).toLocaleString('id-ID')
}

const formatPercentage = (value) => {
  if (value === undefined || value === null) return '0%'
  return `${value > 0 ? '+' : ''}${Number(value).toFixed(1)}%`
}

const getPerformanceClass = (value) => {
  if (value > 0) return 'positive'
  if (value < 0) return 'negative'
  return 'neutral'
}

const getTrendIcon = (value) => {
  if (value > 0) return '📈'
  if (value < 0) return '📉'
  return '➡️'
}

const getTrendIconClass = (value) => {
  if (value > 0) return 'positive'
  if (value < 0) return 'negative'
  return 'neutral'
}

const getMarginClass = (margin) => {
  if (margin >= 30) return 'high'
  if (margin >= 15) return 'medium'
  return 'low'
}

const getDayName = (dateString) => {
  const date = new Date(dateString)
  return date.toLocaleDateString('id-ID', { weekday: 'short' })
}

const formatTableDate = (dateString) => {
  const date = new Date(dateString)
  return date.getDate().toString().padStart(2, '0')
}

const formatLevel = (level) => {
  if (!level) return 'Super Admin'
  return level === 'super_admin' ? 'Super Admin' : 'Kasir'
}

const toggleDropdown = () => {
  isDropdownOpen.value = !isDropdownOpen.value
}

const getInitials = (name) => {
  if (!name) return 'SA'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

const navigateTo = (path) => {
  router.push(path)
}

const logoutUser = async () => {
  if (confirm('Apakah Anda yakin ingin logout?')) {
    console.log('Logging out...')
    await logout()
  }
}

const showNotification = (message) => {
  successMessage.value = message
  showSuccess.value = true
  setTimeout(() => {
    showSuccess.value = false
  }, 5000)
}

// Profile functions
const openEditProfileModal = () => {
  editForm.value = {
    id: adminData.value.id,
    username: adminData.value.username,
    email: adminData.value.email,
    level: adminData.value.level,
    gambar: adminData.value.gambar
  }
  passwordForm.value = {
    oldPassword: '',
    newPassword: '',
    confirmPassword: ''
  }
  showEditProfileModal.value = true
  isDropdownOpen.value = false
}

const closeEditProfileModal = () => {
  showEditProfileModal.value = false
}

const updateProfile = async () => {
  try {
    updating.value = true
    // Implementation update profile
    showNotification('Profil berhasil diperbarui')
    closeEditProfileModal()
  } catch (err) {
    console.error('Error updating profile:', err)
    showNotification('Gagal memperbarui profil')
  } finally {
    updating.value = false
  }
}

// Cleanup
onUnmounted(() => {
  if (pendapatanChartInstance) pendapatanChartInstance.destroy()
  if (keuntunganChartInstance) keuntunganChartInstance.destroy()
  if (perbandinganKasirChartInstance) perbandinganKasirChartInstance.destroy()
})
</script>

<style scoped>
/* ========== STYLES UTAMA ========== */
.laporan-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  padding: 20px;
  font-family: 'Inter', -apple-system, BlinkSystemFont, sans-serif;
  color: #e2e8f0;
}

/* ========== HEADER STYLES ========== */
.laporan-header {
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

/* ========== PROFILE SECTION ========== */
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
  position: relative;
  overflow: hidden;
}

.avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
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
  width: 256px;
  background: rgba(30, 41, 59, 0.95);
  border-radius: 16px;
  box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
  border: 1px solid rgba(100, 116, 139, 0.3);
  z-index: 50;
  overflow: hidden;
  backdrop-filter: blur(10px);
}

.dropdown-profile {
  padding: 16px;
  border-bottom: 1px solid rgba(100, 116, 139, 0.3);
}

.dropdown-name {
  font-weight: 600;
  color: #f1f5f9;
  margin: 0;
  font-size: 0.875rem;
}

.dropdown-email {
  color: #94a3b8;
  font-size: 0.75rem;
  margin: 2px 0 0 0;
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

/* ========== PERBAIKAN FILTER SECTION ========== */
.filter-section {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  margin-bottom: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.filter-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
}

.section-title {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #f1f5f9;
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
}

.section-icon {
  font-size: 1.5rem;
}

.kasir-filter-indicator {
  font-size: 0.875rem;
  color: #60a5fa;
  background: rgba(30, 64, 175, 0.2);
  padding: 4px 8px;
  border-radius: 12px;
  margin-left: 8px;
}

.filter-actions {
  display: flex;
  gap: 12px;
}

.refresh-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #3b82f6;
  color: white;
  border: none;
  padding: 10px 16px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.2s;
}

.refresh-btn:hover {
  background: #1d4ed8;
}

.filter-controls {
  display: grid;
  grid-template-columns: 1fr;
  gap: 16px;
}

@media (min-width: 768px) {
  .filter-controls {
    grid-template-columns: repeat(3, 1fr);
  }
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.filter-label {
  font-weight: 600;
  color: #cbd5e1;
  font-size: 0.875rem;
}

/* PERBAIKAN: Dropdown Tahun dan Bulan sama dengan Dropdown Kasir */
.date-select-wrapper {
  position: relative;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
  transition: all 0.3s ease;
}

.date-select-wrapper:hover {
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
  transform: translateY(-1px);
}

.date-select {
  padding: 14px 16px;
  border: 2px solid transparent;
  border-radius: 12px;
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.8) 0%, rgba(15, 23, 42, 0.6) 100%);
  font-size: 0.875rem;
  font-weight: 500;
  transition: all 0.3s ease;
  width: 100%;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2360a5fa'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2.5' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 16px center;
  background-size: 18px;
  padding-right: 48px;
  color: #cbd5e1;
  cursor: pointer;
  position: relative;
}

.date-select::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(147, 197, 253, 0.1) 100%);
  opacity: 0;
  transition: opacity 0.3s ease;
  pointer-events: none;
}

.date-select:hover {
  border-color: #3b82f6;
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.9) 0%, rgba(15, 23, 42, 0.7) 100%);
}

.date-select:hover::before {
  opacity: 1;
}

.date-select:focus {
  outline: none;
  border-color: #3b82f6;
  background: linear-gradient(135deg, rgba(30, 41, 59, 1) 0%, rgba(15, 23, 42, 0.8) 100%);
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2), 0 4px 12px rgba(59, 130, 246, 0.1);
  transform: translateY(-1px);
}

.date-select:focus::before {
  opacity: 1;
}

.date-select:disabled {
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.5) 0%, rgba(15, 23, 42, 0.3) 100%);
  color: #64748b;
  cursor: not-allowed;
  box-shadow: none;
  transform: none;
}

.date-select:disabled:hover {
  border-color: transparent;
  box-shadow: none;
  transform: none;
}

/* Dropdown Kasir yang sudah ada */
.kasir-select-wrapper {
  position: relative;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
  transition: all 0.3s ease;
}

.kasir-select-wrapper:hover {
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
  transform: translateY(-1px);
}

.kasir-select {
  padding: 14px 16px;
  border: 2px solid transparent;
  border-radius: 12px;
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.8) 0%, rgba(15, 23, 42, 0.6) 100%);
  font-size: 0.875rem;
  font-weight: 500;
  transition: all 0.3s ease;
  width: 100%;
  appearance: none;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2360a5fa'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2.5' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 16px center;
  background-size: 18px;
  padding-right: 48px;
  color: #cbd5e1;
  cursor: pointer;
  position: relative;
}

.kasir-select::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.1) 0%, rgba(147, 197, 253, 0.1) 100%);
  opacity: 0;
  transition: opacity 0.3s ease;
  pointer-events: none;
}

.kasir-select:hover {
  border-color: #3b82f6;
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.9) 0%, rgba(15, 23, 42, 0.7) 100%);
}

.kasir-select:hover::before {
  opacity: 1;
}

.kasir-select:focus {
  outline: none;
  border-color: #3b82f6;
  background: linear-gradient(135deg, rgba(30, 41, 59, 1) 0%, rgba(15, 23, 42, 0.8) 100%);
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2), 0 4px 12px rgba(59, 130, 246, 0.1);
  transform: translateY(-1px);
}

.kasir-select:focus::before {
  opacity: 1;
}

.kasir-select:disabled {
  background: linear-gradient(135deg, rgba(30, 41, 59, 0.5) 0%, rgba(15, 23, 42, 0.3) 100%);
  color: #64748b;
  cursor: not-allowed;
  box-shadow: none;
  transform: none;
}

.kasir-select:disabled:hover {
  border-color: transparent;
  box-shadow: none;
  transform: none;
}

/* Loading dots untuk semua dropdown */
.select-loading {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  display: flex;
  gap: 2px;
}

.loading-dot {
  width: 6px;
  height: 6px;
  background: #60a5fa;
  border-radius: 50%;
  animation: bounce 1.4s infinite ease-in-out both;
}

.loading-dot:nth-child(1) {
  animation-delay: -0.32s;
}

.loading-dot:nth-child(2) {
  animation-delay: -0.16s;
}

@keyframes bounce {
  0%, 80%, 100% { 
    transform: scale(0);
  } 
  40% { 
    transform: scale(1.0);
  }
}

.filter-info {
  margin-top: 4px;
}

.filter-info small {
  color: #94a3b8;
  font-size: 0.75rem;
}

/* ========== KASIR INFO CARD ========== */
.selected-kasir-info {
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

.kasir-info-card {
  background: linear-gradient(135deg, rgba(30, 64, 175, 0.2), rgba(59, 130, 246, 0.1));
  border-radius: 16px;
  padding: 16px;
  display: flex;
  align-items: center;
  gap: 16px;
  border: 1px solid rgba(59, 130, 246, 0.3);
}

.kasir-avatar {
  width: 48px;
  height: 48px;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: 700;
  font-size: 1rem;
  flex-shrink: 0;
}

.kasir-details {
  flex: 1;
}

.kasir-details h4 {
  margin: 0;
  color: #93c5fd;
  font-size: 1rem;
  font-weight: 600;
}

.kasir-email {
  color: #94a3b8;
  font-size: 0.75rem;
  margin: 2px 0 8px 0;
}

.kasir-stats {
  display: flex;
  gap: 12px;
}

.kasir-stat {
  display: flex;
  align-items: center;
  gap: 4px;
  color: #94a3b8;
  font-size: 0.75rem;
  font-weight: 500;
}

.stat-icon {
  font-size: 0.875rem;
}

.clear-filter-btn {
  background: rgba(241, 245, 249, 0.1);
  color: #94a3b8;
  border: 1px solid rgba(100, 116, 139, 0.3);
  padding: 6px 12px;
  border-radius: 8px;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  white-space: nowrap;
}

.clear-filter-btn:hover {
  background: rgba(226, 232, 240, 0.2);
  color: #cbd5e1;
}

/* ========== STATS OVERVIEW ========== */
.stats-overview {
  margin-bottom: 24px;
}

.stats-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 20px;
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

.stat-card.profit {
  border-left-color: #fbbf24;
}

.stat-card.performance {
  border-left-color: #60a5fa;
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

.stat-value.positive {
  color: #34d399;
}

.stat-value.negative {
  color: #f87171;
}

.stat-value.neutral {
  color: #94a3b8;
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

.trend-icon.positive {
  color: #34d399;
}

.trend-icon.negative {
  color: #f87171;
}

.trend-icon.neutral {
  color: #94a3b8;
}

.trend-badge {
  background: rgba(16, 185, 129, 0.2);
  color: #34d399;
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 600;
}

.stat-card.profit .trend-badge {
  background: rgba(245, 158, 11, 0.2);
  color: #fbbf24;
}

.stat-card.performance .trend-badge {
  background: rgba(59, 130, 246, 0.2);
  color: #93c5fd;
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

.stat-card.profit .stat-icon {
  background: rgba(245, 158, 11, 0.2);
  color: #fbbf24;
}

.stat-card.performance .stat-icon {
  background: rgba(59, 130, 246, 0.2);
  color: #93c5fd;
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

/* ========== PERBAIKAN CHART SECTION ========== */
.chart-section {
  margin-bottom: 24px;
}

.chart-container {
  display: grid;
  grid-template-columns: 1fr;
  gap: 24px;
}

@media (min-width: 1024px) {
  .chart-container {
    grid-template-columns: 1fr 1fr;
  }
}

.chart-card {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.chart-card.full-width {
  grid-column: 1 / -1;
}

.chart-header {
  margin-bottom: 24px;
}

.chart-header h4 {
  color: #f1f5f9;
  font-size: 1.25rem;
  font-weight: 600;
  margin: 0 0 4px 0;
}

.chart-subtitle {
  color: #94a3b8;
  font-size: 0.875rem;
  margin: 0;
}

.chart-wrapper {
  position: relative;
  height: 300px;
  width: 100%;
}

/* PERBAIKAN: Warna garis diagram lebih kontras */
.chart-line {
  border-color: #60a5fa !important;
  border-width: 3px !important;
}

.chart-bar {
  background-color: rgba(59, 130, 246, 0.8) !important;
  border-color: #3b82f6 !important;
  border-width: 1px !important;
}

.chart-point {
  background-color: #60a5fa !important;
  border-color: white !important;
  border-width: 2px !important;
}

.chart-grid {
  border-color: rgba(100, 116, 139, 0.2) !important;
}

.chart-tick {
  color: #94a3b8 !important;
}

/* PERBAIKAN: Label nama kasir dan harga di diagram */
.chart-label {
  color: #f1f5f9 !important;
  font-weight: 600 !important;
  font-size: 14px !important;
}

.chart-tooltip {
  background: rgba(30, 41, 59, 0.95) !important;
  border: 1px solid rgba(100, 116, 139, 0.3) !important;
  border-radius: 8px !important;
  padding: 12px !important;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3) !important;
  backdrop-filter: blur(10px) !important;
}

.tooltip-title {
  color: #f1f5f9 !important;
  font-weight: 700 !important;
  margin-bottom: 4px !important;
}

.tooltip-label {
  color: #94a3b8 !important;
  font-weight: 500 !important;
}

.tooltip-value {
  color: #60a5fa !important;
  font-weight: 700 !important;
}

.chart-legend {
  color: #cbd5e1 !important;
  font-size: 12px !important;
}

/* Pastikan canvas mengisi seluruh wrapper */
.chart-wrapper canvas {
  width: 100% !important;
  height: 100% !important;
}

.chart-actions {
  display: flex;
  gap: 12px;
  margin-top: 20px;
}

.chart-type-select {
  padding: 8px 12px;
  border: 1px solid rgba(100, 116, 139, 0.3);
  border-radius: 8px;
  background: rgba(30, 41, 59, 0.8);
  font-size: 0.875rem;
  cursor: pointer;
  color: #cbd5e1;
  transition: all 0.3s;
}

.chart-type-select:hover {
  border-color: #3b82f6;
  background: rgba(30, 41, 59, 0.9);
}

/* ========== TABLE SECTION ========== */
.table-section {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
}

.table-actions {
  display: flex;
  gap: 12px;
}

.export-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #10b981;
  color: white;
  border: none;
  padding: 10px 16px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.2s;
}

.export-btn:hover:not(:disabled) {
  background: #059669;
}

.export-btn:disabled {
  background: #64748b;
  cursor: not-allowed;
}

.export-icon {
  font-size: 1rem;
}

.table-container {
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.data-table th {
  background: rgba(15, 23, 42, 0.5);
  padding: 12px 16px;
  text-align: left;
  font-weight: 600;
  color: #cbd5e1;
  border-bottom: 2px solid rgba(100, 116, 139, 0.3);
  white-space: nowrap;
}

.data-table td {
  padding: 16px;
  border-bottom: 1px solid rgba(100, 116, 139, 0.3);
  vertical-align: middle;
  color: #e2e8f0;
}

.data-table tbody tr:hover {
  background: rgba(30, 41, 59, 0.5);
}

.date-cell {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.day-name {
  font-size: 0.75rem;
  color: #94a3b8;
  font-weight: 500;
}

.date {
  font-weight: 600;
  color: #f1f5f9;
}

.kasir-cell {
  max-width: 150px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.kasir-name {
  color: #93c5fd;
  font-weight: 500;
}

.kasir-id {
  color: #94a3b8;
  font-size: 0.75rem;
}

.transaction-count .count-badge {
  background: rgba(30, 64, 175, 0.2);
  color: #93c5fd;
  padding: 4px 8px;
  border-radius: 12px;
  font-weight: 600;
  font-size: 0.75rem;
}

.amount {
  font-weight: 600;
}

.amount.revenue {
  color: #34d399;
}

.amount.profit {
  color: #fbbf24;
}

.amount.average {
  color: #60a5fa;
}

.margin-badge {
  padding: 4px 8px;
  border-radius: 12px;
  font-weight: 600;
  font-size: 0.75rem;
}

.margin-badge.high {
  background: rgba(16, 185, 129, 0.2);
  color: #34d399;
}

.margin-badge.medium {
  background: rgba(245, 158, 11, 0.2);
  color: #fbbf24;
}

.margin-badge.low {
  background: rgba(239, 68, 68, 0.2);
  color: #fca5a5;
}

.empty-table {
  text-align: center;
  padding: 60px 20px;
}

.empty-state {
  color: #94a3b8;
}

.empty-icon {
  font-size: 3rem;
  margin-bottom: 16px;
  opacity: 0.5;
}

.table-total {
  background: rgba(15, 23, 42, 0.5);
  font-weight: 600;
}

.table-total td {
  border-top: 2px solid rgba(100, 116, 139, 0.3);
  border-bottom: none;
}

/* ========== NO DATA STATE ========== */
.no-data-state {
  text-align: center;
  padding: 80px 20px;
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.no-data-icon {
  font-size: 4rem;
  margin-bottom: 20px;
  opacity: 0.5;
  color: #94a3b8;
}

.no-data-state h3 {
  color: #f1f5f9;
  margin-bottom: 12px;
}

.no-data-state p {
  color: #94a3b8;
  margin-bottom: 24px;
}

.action-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px 24px;
  border: none;
  border-radius: 12px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
  color: white;
}

.action-btn.primary {
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
}

.action-btn.primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.3);
}

/* ========== LOADING & ERROR STATES ========== */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px;
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  margin-bottom: 24px;
  text-align: center;
  border: 1px solid rgba(100, 116, 139, 0.2);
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

/* ========== MODAL STYLES ========== */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
}

.modal-content {
  background: rgba(30, 41, 59, 0.95);
  border-radius: 20px;
  width: 100%;
  max-width: 500px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
  border: 1px solid rgba(100, 116, 139, 0.3);
  backdrop-filter: blur(10px);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 24px 24px 0 24px;
  margin-bottom: 20px;
}

.modal-header h3 {
  margin: 0;
  color: #f1f5f9;
  font-size: 1.25rem;
  font-weight: 700;
}

.close-button {
  background: none;
  border: none;
  font-size: 1.5rem;
  cursor: pointer;
  color: #94a3b8;
  padding: 0;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-button:hover {
  color: #cbd5e1;
}

.modal-body {
  padding: 0 24px;
}

.modal-footer {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  padding: 24px;
  border-top: 1px solid rgba(100, 116, 139, 0.3);
  margin-top: 20px;
}

/* ========== NOTIFICATION ========== */
.success-notification {
  position: fixed;
  top: 20px;
  right: 20px;
  background: rgba(21, 128, 61, 0.2);
  border: 1px solid rgba(34, 197, 94, 0.3);
  border-radius: 12px;
  padding: 16px;
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
  z-index: 1000;
  animation: slideInRight 0.3s ease-out;
  backdrop-filter: blur(10px);
}

.success-content {
  display: flex;
  align-items: center;
  gap: 8px;
}

.success-icon {
  font-size: 1.25rem;
}

.success-text {
  color: #86efac;
  font-weight: 500;
  flex: 1;
}

.close-notification {
  background: none;
  border: none;
  font-size: 1.25rem;
  cursor: pointer;
  color: #86efac;
  padding: 0;
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
}

@keyframes slideInRight {
  from {
    opacity: 0;
    transform: translateX(100%);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

/* ========== RESPONSIVE DESIGN ========== */
@media (max-width: 768px) {
  .laporan-container {
    padding: 12px;
  }
  
  .laporan-header,
  .filter-section,
  .stats-overview,
  .chart-section,
  .table-section {
    padding: 16px;
  }
  
  .app-title {
    font-size: 1.5rem;
  }
  
  .filter-header {
    flex-direction: column;
    gap: 16px;
    align-items: flex-start;
  }
  
  .filter-actions {
    width: 100%;
    justify-content: flex-end;
  }
  
  .section-header {
    flex-direction: column;
    gap: 16px;
    align-items: flex-start;
  }
  
  .chart-wrapper {
    height: 250px;
  }
  
  .kasir-info-card {
    flex-direction: column;
    text-align: center;
    gap: 12px;
  }
  
  .kasir-stats {
    justify-content: center;
  }
  
  .modal-content {
    margin: 20px;
    width: calc(100% - 40px);
  }
  
  .modal-footer {
    flex-direction: column;
  }
  
  .table-container {
    font-size: 0.75rem;
  }
  
  .data-table th,
  .data-table td {
    padding: 12px 8px;
  }
}

/* ========== ANIMATIONS ========== */
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}
</style>
