<template>
  <div class="laporan-page">
    <!-- Header -->
    <header class="content-header">
      <div class="header-left">
        <h1 class="page-title">📊 Laporan Transaksi</h1>
        <p class="page-subtitle">Riwayat transaksi dan analisis penjualan</p>
      </div>
      <div class="header-right">
        <!-- Date Display -->
        <div class="date-display">
          <span class="date-icon">📅</span>
          <span class="date-text">{{ currentDate }}</span>
        </div>
        
        <!-- User Profile -->
        <div class="user-profile">
          <span class="user-name">{{ userInfo?.username || 'Kasir' }}</span>
          <span class="user-role">{{ formatRole(userInfo?.level) }}</span>
        </div>
      </div>
    </header>

    <!-- Navigation Menu -->
    <nav class="page-nav">
      <button 
        v-for="item in menuItems" 
        :key="item.id"
        @click="navigateTo(item.path)"
        :class="['nav-btn', { 'active': $route.path === item.path }]"
      >
        <span class="nav-icon">{{ item.icon }}</span>
        <span class="nav-text">{{ item.name }}</span>
      </button>
    </nav>

    <!-- Main Content -->
    <div class="page-content">
      <!-- Filter Section -->
      <div class="filter-section">
        <div class="filter-header">
          <h3>🔍 Filter Transaksi</h3>
          <div class="filter-actions">
            <button @click="exportToExcel" class="export-btn" :disabled="filteredTransactions.length === 0">
              <span class="export-icon">📊</span>
              Export Excel
            </button>
          </div>
        </div>

        <!-- Filter Controls -->
        <div class="filter-controls">
          <!-- Date Range -->
          <div class="filter-group">
            <label class="filter-label">Tanggal</label>
            <div class="date-range-inputs">
              <div class="date-input-group">
                <span class="date-icon">📅</span>
                <input 
                  type="date" 
                  v-model="filter.startDate"
                  class="date-input"
                />
              </div>
              <span class="date-separator">s/d</span>
              <div class="date-input-group">
                <span class="date-icon">📅</span>
                <input 
                  type="date" 
                  v-model="filter.endDate"
                  class="date-input"
                />
              </div>
            </div>
          </div>

          <!-- Search -->
          <div class="filter-group search-group">
            <label class="filter-label">Cari Transaksi</label>
            <div class="search-input-group">
              <span class="search-icon">🔍</span>
              <input 
                type="text" 
                v-model="filter.search"
                placeholder="Cari ID Transaksi atau nama kasir..."
                class="search-input"
              />
            </div>
          </div>
        </div>

        <div class="filter-buttons">
          <button @click="resetFilters" class="reset-btn">
            <span class="reset-icon">🔄</span>
            Reset Filter
          </button>
          <button @click="applyFilters" class="apply-btn">
            <span class="apply-icon">✓</span>
            Terapkan Filter
          </button>
        </div>
      </div>

      <!-- Stats Overview -->
      <div class="stats-overview">
        <div class="stats-grid">
          <!-- Total Transaksi -->
          <div class="stat-card">
            <div class="stat-content">
              <div class="stat-info">
                <p class="stat-label">Total Transaksi</p>
                <p class="stat-value">{{ formatNumber(totalTransactions) }}</p>
              </div>
              <div class="stat-icon total">
                <span>💰</span>
              </div>
            </div>
          </div>

          <!-- Total Pendapatan -->
          <div class="stat-card">
            <div class="stat-content">
              <div class="stat-info">
                <p class="stat-label">Total Pendapatan</p>
                <p class="stat-value">{{ formatCurrency(totalRevenue) }}</p>
              </div>
              <div class="stat-icon revenue">
                <span>📈</span>
              </div>
            </div>
          </div>

          <!-- Total Keuntungan -->
          <div class="stat-card">
            <div class="stat-content">
              <div class="stat-info">
                <p class="stat-label">Total Keuntungan</p>
                <p class="stat-value">{{ formatCurrency(totalProfit) }}</p>
              </div>
              <div class="stat-icon profit">
                <span>💸</span>
              </div>
            </div>
          </div>

          <!-- Rata-rata Transaksi -->
          <div class="stat-card">
            <div class="stat-content">
              <div class="stat-info">
                <p class="stat-label">Rata-rata Transaksi</p>
                <p class="stat-value">{{ formatCurrency(averageTransaction) }}</p>
              </div>
              <div class="stat-icon average">
                <span>📊</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Transactions Table -->
      <div class="transactions-section">
        <div class="section-header">
          <h3>📋 Riwayat Transaksi</h3>
          <div class="section-actions">
            <div class="pagination-info">
              Menampilkan {{ pagination.from }}-{{ pagination.to }} dari {{ pagination.total }} transaksi
            </div>
            <div class="pagination-controls">
              <button @click="prevPage" :disabled="pagination.currentPage === 1" class="page-btn">
                ←
              </button>
              <span class="page-info">
                Halaman {{ pagination.currentPage }} dari {{ pagination.totalPages }}
              </span>
              <button @click="nextPage" :disabled="pagination.currentPage === pagination.totalPages" class="page-btn">
                →
              </button>
            </div>
          </div>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="loading-state">
          <div class="loading-spinner"></div>
          <p>Memuat data transaksi...</p>
        </div>

        <!-- Error State -->
        <div v-if="error" class="error-state">
          <div class="error-content">
            <span class="error-icon">⚠️</span>
            <span class="error-text">{{ error }}</span>
            <button @click="loadTransactions" class="retry-btn">
              Coba Lagi
            </button>
          </div>
        </div>

        <!-- Transactions Table -->
        <div v-if="!loading && !error" class="transactions-table-container">
          <table class="transactions-table">
            <thead>
              <tr>
                <th class="text-center">No</th>
                <th>ID Transaksi</th>
                <th>Tanggal</th>
                <th>Kasir</th>
                <th>Produk</th>
                <th>Total Harga</th>
                <th>Keuntungan</th>
                <th class="text-center">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(transaction, index) in paginatedTransactions" :key="transaction.id_transaksi">
                <td class="text-center">{{ pagination.from + index }}</td>
                <td class="transaction-id">
                  <span class="id-code">{{ transaction.id_transaksi }}</span>
                  <button @click="copyTransactionId(transaction.id_transaksi)" class="copy-btn" title="Salin ID">
                    📋
                  </button>
                </td>
                <td class="transaction-date">
                  <div class="date-time">
                    <span class="date">{{ formatDate(transaction.tanggal_pembelian) }}</span>
                    <span class="time">{{ formatTime(transaction.created_at) }}</span>
                  </div>
                </td>
                <td class="transaction-admin">
                  <span class="admin-name">{{ getKasirName(transaction) }}</span>
                  <span v-if="transaction.is_current_user" class="current-user-badge">(Anda)</span>
                </td>
                <td class="transaction-product">
                  <span class="product-name">{{ getProductName(transaction) }}</span>
                  <span v-if="getProductCount(transaction) > 1" class="product-count">
                    +{{ getProductCount(transaction) - 1 }} item lainnya
                  </span>
                </td>
                <td class="transaction-total">
                  <span class="total-amount">{{ formatCurrency(transaction.total_harga) }}</span>
                </td>
                <td class="transaction-profit">
                  <span class="profit-amount">{{ formatCurrency(transaction.total_keuntungan) }}</span>
                </td>
                <td class="transaction-actions text-center">
                  <div class="action-buttons">
                    <button @click="viewInvoice(transaction)" class="action-btn view" title="Lihat Struk">
                      👁️
                    </button>
                    <button 
                      @click="deleteTransaction(transaction)" 
                      class="action-btn delete" 
                      title="Hapus"
                      :disabled="!canDeleteTransaction(transaction)"
                    >
                      🗑️
                    </button>
                  </div>
                </td>
              </tr>

              <!-- Empty State -->
              <tr v-if="paginatedTransactions.length === 0">
                <td colspan="8" class="empty-state">
                  <div class="empty-content">
                    <div class="empty-icon">📊</div>
                    <h4>Tidak ada transaksi ditemukan</h4>
                    <p>Coba ubah filter pencarian Anda</p>
                    <button @click="resetFilters" class="reset-filter-btn">
                      Reset Filter
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination Footer -->
        <div v-if="!loading && !error && paginatedTransactions.length > 0" class="pagination-footer">
          <div class="pagination-info">
            Menampilkan {{ pagination.from }}-{{ pagination.to }} dari {{ pagination.total }} transaksi
          </div>
          <div class="pagination-controls">
            <button @click="firstPage" :disabled="pagination.currentPage === 1" class="page-btn">
              « First
            </button>
            <button @click="prevPage" :disabled="pagination.currentPage === 1" class="page-btn">
              ← Prev
            </button>
            
            <div class="page-numbers">
              <button 
                v-for="page in getPageNumbers()" 
                :key="page"
                @click="goToPage(page)"
                :class="['page-number', { 'active': page === pagination.currentPage }]"
              >
                {{ page }}
              </button>
            </div>
            
            <button @click="nextPage" :disabled="pagination.currentPage === pagination.totalPages" class="page-btn">
              Next →
            </button>
            <button @click="lastPage" :disabled="pagination.currentPage === pagination.totalPages" class="page-btn">
              Last »
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Invoice Modal (SAMA SEPERTI DI TRANSAKSI.VUE) -->
    <div v-if="showInvoiceModal" class="modal-overlay">
      <div class="modal-content invoice-modal">
        <div class="modal-header">
          <h3>Struk Pembayaran</h3>
          <button @click="closeInvoiceModal" class="close-btn">×</button>
        </div>
        
        <div class="modal-body">
          <div class="invoice-content" ref="invoiceContent">
            <!-- Header -->
            <div class="invoice-header">
              <h2>SMK NEGERI 71 JAKARTA</h2>
              <p>Jl. Contoh No. 123, Jakarta</p>
              <p>Telp: (021) 1234-5678</p>
            </div>
            
            <!-- Info -->
            <div class="invoice-info">
              <div class="info-row">
                <span>Tanggal:</span>
                <span>{{ formatInvoiceDateTime(selectedTransaction?.tanggal_pembelian) }}</span>
              </div>
              <div class="info-row">
                <span>No. Transaksi:</span>
                <span>{{ selectedTransaction?.id_transaksi }}</span>
              </div>
              <div class="info-row">
                <span>Kasir:</span>
                <span>{{ getKasirName(selectedTransaction) }}</span>
              </div>
              <div class="info-row">
                <span>Metode Bayar:</span>
                <span>{{ getPaymentMethod(selectedTransaction) === 'tunai' ? 'Tunai' : 'Non-Tunai' }}</span>
              </div>
            </div>
            
            <!-- Divider -->
            <hr>
            
            <!-- Items -->
            <div class="invoice-items">
              <div class="table-header">
                <div class="col-no">No</div>
                <div class="col-item">Item</div>
                <div class="col-qty">Qty</div>
                <div class="col-price">Harga</div>
                <div class="col-total">Total</div>
              </div>
              
              <div class="table-body">
                <div 
                  v-for="(item, index) in getTransactionItems(selectedTransaction)" 
                  :key="index"
                  class="table-row"
                >
                  <div class="col-no">{{ index + 1 }}</div>
                  <div class="col-item">
                    <div class="item-name">{{ item.nama_produk || 'Produk ' + (item.id_produk || '?') }}</div>
                    <div class="item-code">{{ item.id_produk || 'N/A' }}</div>
                  </div>
                  <div class="col-qty">{{ item.quantity }}</div>
                  <div class="col-price">{{ formatCurrency(item.harga || 0) }}</div>
                  <div class="col-total">{{ formatCurrency(item.subtotal || 0) }}</div>
                </div>
              </div>
            </div>
            
            <!-- Divider -->
            <hr>
            
            <!-- Totals -->
            <div class="invoice-totals">
              <div class="total-row">
                <span>Subtotal:</span>
                <span>{{ formatCurrency(selectedTransaction?.total_harga) }}</span>
              </div>
              
              <div v-if="selectedTransaction?.total_keuntungan" class="total-row">
                <span>Keuntungan:</span>
                <span>{{ formatCurrency(selectedTransaction.total_keuntungan) }}</span>
              </div>
              
              <!-- Cash Details -->
              <div v-if="getPaymentMethod(selectedTransaction) === 'tunai'" class="cash-details">
                <div class="total-row">
                  <span>Bayar:</span>
                  <span>{{ formatCurrency(getCashReceived(selectedTransaction)) }}</span>
                </div>
                <div class="total-row">
                  <span>Kembali:</span>
                  <span>{{ formatCurrency(getChangeAmount(selectedTransaction)) }}</span>
                </div>
              </div>
              
              <div class="total-row grand-total">
                <span>TOTAL:</span>
                <span>{{ formatCurrency(selectedTransaction?.total_harga) }}</span>
              </div>
            </div>
            
            <!-- Status -->
            <div class="invoice-status">
              <div class="status-text">*** LUNAS ***</div>
              <div class="status-time">{{ formatInvoiceTime(selectedTransaction?.tanggal_pembelian) }}</div>
            </div>
            
            <!-- Footer -->
            <div class="invoice-footer">
              <p class="thank-you">Terima kasih atas kunjungan Anda</p>
              <p class="footer-note">
                Barang yang sudah dibeli tidak dapat ditukar/dikembalikan
              </p>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closeInvoiceModal" class="btn btn-secondary">
            Tutup
          </button>
          <button @click="printInvoice" class="btn btn-primary">
            🖨️ Cetak
          </button>
        </div>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div v-if="showDeleteModal" class="modal-overlay delete-modal-overlay">
      <div class="modal-content delete-modal-content">
        <div class="modal-header delete-modal-header">
          <h3>⚠️ Hapus Transaksi</h3>
          <button @click="closeDeleteModal" class="close-button">×</button>
        </div>
        
        <div class="modal-body delete-modal-body">
          <div class="delete-confirmation">
            <div class="warning-icon">⚠️</div>
            <h4>Apakah Anda yakin ingin menghapus transaksi ini?</h4>
            <p class="delete-info">
              ID Transaksi: <strong>{{ transactionToDelete?.id_transaksi }}</strong><br>
              Tanggal: {{ formatDate(transactionToDelete?.tanggal_pembelian) }}<br>
              Total: {{ formatCurrency(transactionToDelete?.total_harga) }}<br>
              Kasir: {{ getKasirName(transactionToDelete) }}
            </p>
            <p class="warning-text">
              <strong>PERINGATAN:</strong> Tindakan ini tidak dapat dibatalkan!
            </p>
          </div>
        </div>

        <div class="modal-footer delete-modal-footer">
          <button @click="closeDeleteModal" class="btn btn-secondary">
            Batal
          </button>
          <button @click="confirmDelete" class="btn btn-danger" :disabled="deleting">
            <span v-if="deleting" class="loading-spinner-small"></span>
            <span v-else>Hapus Transaksi</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Success Notification -->
    <div v-if="showNotification" class="notification" :class="notificationType">
      <div class="notification-content">
        <span class="notification-icon">{{ notificationIcon }}</span>
        <span class="notification-text">{{ notificationMessage }}</span>
        <button @click="closeNotification" class="close-notification">×</button>
      </div>
    </div>
  </div>
</template>

<script setup>
definePageMeta({
  middleware: 'auth'
})

const { $api } = useNuxtApp()
const router = useRouter()
const route = useRoute()

// State
const transactions = ref([])
const filteredTransactions = ref([])
const loading = ref(false)
const error = ref('')
const userInfo = ref(null)
const currentDate = ref('')

// Filter state
const filter = ref({
  startDate: '',
  endDate: '',
  search: ''
})

// Pagination state
const pagination = ref({
  currentPage: 1,
  perPage: 10,
  total: 0,
  totalPages: 1,
  from: 0,
  to: 0
})

// Modal states
const showInvoiceModal = ref(false)
const selectedTransaction = ref(null)
const invoiceContent = ref(null)

// Delete modal states
const showDeleteModal = ref(false)
const transactionToDelete = ref(null)
const deleting = ref(false)

// Notification states
const showNotification = ref(false)
const notificationMessage = ref('')
const notificationType = ref('success')
const notificationIcon = ref('')

// Menu items
const menuItems = [
  { id: 'kategori', name: '📁 Kategori', icon: '📁', path: '/kasir/kategori' },
  { id: 'produk', name: '📦 Produk', icon: '📦', path: '/kasir/produk' },
  { id: 'transaksi', name: '💳 Transaksi', icon: '💳', path: '/kasir/transaksi' },
  { id: 'laporan', name: '📊 Laporan', icon: '📊', path: '/kasir/laporan' }
]

// Computed
const totalTransactions = computed(() => {
  return filteredTransactions.value.length
})

const totalRevenue = computed(() => {
  return filteredTransactions.value.reduce((total, transaction) => {
    const harga = parseFloat(transaction.total_harga) || 0
    return total + harga
  }, 0)
})

const totalProfit = computed(() => {
  return filteredTransactions.value.reduce((total, transaction) => {
    const keuntungan = parseFloat(transaction.total_keuntungan) || 0
    return total + keuntungan
  }, 0)
})

const averageTransaction = computed(() => {
  return totalTransactions.value > 0 ? totalRevenue.value / totalTransactions.value : 0
})

const paginatedTransactions = computed(() => {
  const start = (pagination.value.currentPage - 1) * pagination.value.perPage
  const end = start + pagination.value.perPage
  return filteredTransactions.value.slice(start, end)
})

// Methods
const loadUserInfo = () => {
  if (process.client) {
    const savedUser = localStorage.getItem('admin_user')
    if (savedUser) {
      try {
        const userData = JSON.parse(savedUser)
        console.log('👤 Parsed user data for laporan:', userData)

        // Handle different response formats
        if (userData.user) {
          userInfo.value = {
            id: userData.user.id,
            username: userData.user.username,
            email: userData.user.email,
            level: userData.user.level,
            gambar: userData.user.gambar
          }
        } else if (userData.data && userData.data.user) {
          userInfo.value = {
            id: userData.data.user.id,
            username: userData.data.user.username,
            email: userData.data.user.email,
            level: userData.data.user.level,
            gambar: userData.data.user.gambar
          }
        } else if (userData.id) {
          userInfo.value = {
            id: userData.id,
            username: userData.username,
            email: userData.email,
            level: userData.level,
            gambar: userData.gambar
          }
        } else {
          userInfo.value = {
            id: 1,
            username: 'Kasir',
            level: 'kasir'
          }
        }

        console.log('✅ User info loaded for laporan:', userInfo.value)

        if (!userInfo.value.id) {
          console.warn('⚠️ User ID is empty, setting to 1')
          userInfo.value.id = 1
        }

      } catch (e) {
        console.error('❌ Error parsing user data:', e)
        userInfo.value = { id: 1, username: 'Kasir', level: 'kasir' }
      }
    } else {
      console.warn('⚠️ No user data found in localStorage')
      userInfo.value = { id: 1, username: 'Kasir', level: 'kasir' }
    }
  }
}

// Fungsi untuk mendapatkan nama kasir dari transaksi
const getKasirName = (transaction) => {
  if (!transaction) return 'Tidak diketahui'
  
  // Cek field baru yang ditambahkan di TransaksiController
  if (transaction.kasir_name) {
    return transaction.kasir_name
  }
  
  // Cek apakah ada admin_name dari query database
  if (transaction.admin_name) {
    return transaction.admin_name
  }
  
  // Cek apakah ada display_name
  if (transaction.display_name) {
    return transaction.display_name
  }
  
  // Coba ambil dari JSON detail
  if (transaction.detail) {
    try {
      const detail = JSON.parse(transaction.detail)
      
      // Cek field baru dari controller yang sudah diperbaiki
      if (detail.kasir_name) {
        return detail.kasir_name
      }
      
      if (detail.admin_info?.username) {
        return detail.admin_info.username
      }
      
      if (detail.admin_name) {
        return detail.admin_name
      }
      
      if (detail.kasir) {
        return detail.kasir
      }
      
      if (detail.username) {
        return detail.username
      }
      
      if (detail.admin_username) {
        return detail.admin_username
      }
      
      if (detail.admin && detail.admin.username) {
        return detail.admin.username
      }
      
    } catch (e) {
      console.error('❌ Error parsing detail JSON:', e)
    }
  }
  
  // Jika tidak ada, return dengan ID admin
  const adminId = transaction.fid_admin || '?'
  return 'Admin ' + adminId
}

// Fungsi untuk mendapatkan nama produk
const getProductName = (transaction) => {
  if (transaction.fid_produk) {
    return 'Produk ' + transaction.fid_produk
  }
  
  // Coba ambil dari detail
  if (transaction.detail) {
    try {
      const detail = JSON.parse(transaction.detail)
      if (detail.items && detail.items.length > 0) {
        const firstItem = detail.items[0]
        return firstItem.nama_produk || 'Produk ' + (firstItem.id_produk || '?')
      }
    } catch (e) {
      console.error('Error parsing detail for product name:', e)
    }
  }
  
  return 'Tidak ada produk'
}

// Fungsi untuk mendapatkan jumlah produk
const getProductCount = (transaction) => {
  if (!transaction?.detail) return 1
  
  try {
    const detail = JSON.parse(transaction.detail)
    if (detail.items && Array.isArray(detail.items)) {
      return detail.items.length
    }
  } catch (e) {
    console.error('Error parsing detail for product count:', e)
  }
  
  return 1
}

// Fungsi untuk mendapatkan items dari transaksi
const getTransactionItems = (transaction) => {
  if (!transaction?.detail) return []
  
  try {
    const detail = JSON.parse(transaction.detail)
    if (detail.items && Array.isArray(detail.items)) {
      return detail.items
    }
  } catch (e) {
    console.error('Error parsing detail for items:', e)
  }
  
  return []
}

// Fungsi untuk mendapatkan metode pembayaran
const getPaymentMethod = (transaction) => {
  if (!transaction?.detail) return ''
  
  try {
    const detail = JSON.parse(transaction.detail)
    if (detail.payment_method) {
      return detail.payment_method
    }
    if (detail.payment_details?.method) {
      return detail.payment_details.method
    }
  } catch (e) {
    console.error('Error parsing detail for payment method:', e)
  }
  
  return ''
}

// Fungsi untuk mendapatkan uang yang diterima
const getCashReceived = (transaction) => {
  if (!transaction?.detail) return 0
  
  try {
    const detail = JSON.parse(transaction.detail)
    if (detail.payment_details?.cash_received) {
      return parseFloat(detail.payment_details.cash_received) || 0
    }
  } catch (e) {
    console.error('Error parsing detail for cash received:', e)
  }
  
  return 0
}

// Fungsi untuk mendapatkan jumlah kembalian
const getChangeAmount = (transaction) => {
  if (!transaction?.detail) return 0
  
  try {
    const detail = JSON.parse(transaction.detail)
    if (detail.payment_details?.change) {
      return parseFloat(detail.payment_details.change) || 0
    }
  } catch (e) {
    console.error('Error parsing detail for change amount:', e)
  }
  
  return 0
}

// ✅ PERBAIKAN: Load transactions menggunakan endpoint /transaksi
const loadTransactions = async () => {
  try {
    loading.value = true
    error.value = ''
    
    console.log('📊 Loading transactions...')
    console.log('👤 User info from localStorage:', userInfo.value)
    
    // Debug: cek apakah ada data user
    if (process.client) {
      const savedUser = localStorage.getItem('admin_user')
      console.log('🔍 Raw localStorage admin_user:', savedUser)
    }
    
    // Prepare headers dengan user info
    const headers = {
      'X-Admin-ID': userInfo.value?.id || 1,
      'X-Admin-Username': userInfo.value?.username || 'Kasir',
      'X-Admin-Level': userInfo.value?.level || 'kasir',
      'X-Admin-Email': userInfo.value?.email || '',
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    }
    
    console.log('📤 Sending headers:', headers)
    
    // Gunakan endpoint /transaksi (bukan /transaksi/my)
    const response = await $fetch('http://localhost:8080/api/transaksi', {
      method: 'GET',
      headers: headers
    })
    
    console.log('✅ API Response:', response)
    
    if (response.success && response.data) {
      // Simpan semua transaksi untuk user ini
      transactions.value = response.data.map(transaction => {
        // Tambahkan flag untuk menandai transaksi milik user yang login
        return {
          ...transaction,
          is_current_user: true // Karena endpoint /transaksi sudah filter berdasarkan user
        }
      })
      
      console.log(`📊 Transactions loaded: ${transactions.value.length}`)
      
      if (transactions.value.length > 0) {
        console.log('🔍 Sample transactions:')
        transactions.value.slice(0, 3).forEach((t, i) => {
          console.log(`${i + 1}. ID: ${t.id_transaksi}, Kasir: "${getKasirName(t)}", Admin ID: ${t.fid_admin}, Total: ${t.total_harga}`)
        })
      }
      
      applyFilters()
      updatePagination()
      
    } else {
      throw new Error(response.message || 'Gagal memuat data transaksi')
    }
    
  } catch (err) {
    console.error('❌ Error loading transactions:', err)
    error.value = err.message || 'Terjadi kesalahan saat memuat data transaksi'
    
    // Fallback ke sample data
    console.log('⚠️ Loading sample data...')
    loadSampleData()
  } finally {
    loading.value = false
  }
}

// Load sample data berdasarkan user yang login
const loadSampleData = () => {
  // Dapatkan ID user yang sedang login
  const currentId = userInfo.value?.id || 1
  const currentName = userInfo.value?.username || 'Kasir'
  
  console.log(`📋 Loading sample data for user ID: ${currentId} (${currentName})`)
  
  // Data sample untuk setiap user berbeda
  const sampleDataByUser = {
    1: [ // Super Admin
      {
        id_transaksi: 1001,
        tanggal_pembelian: '2024-01-20',
        total_harga: '125000',
        total_keuntungan: '37500',
        fid_admin: 1,
        fid_produk: 101,
        detail: JSON.stringify({
          items: [
            { id_produk: 1, nama_produk: 'Buku Tulis Sinar Dunia', quantity: 5, harga: 25000, subtotal: 125000 }
          ],
          payment_method: 'tunai',
          payment_details: {
            method: 'tunai',
            cash_received: 150000,
            change: 25000
          },
          admin_info: { id: 1, username: 'Super Admin', level: 'super_admin' },
          kasir_name: 'Super Admin',
          timestamp_wib: '2024-01-20T14:30:00+07:00'
        }),
        created_at: '2024-01-20T14:30:00',
        updated_at: '2024-01-20T14:30:00',
        is_current_user: true,
        kasir_name: 'Super Admin'
      }
    ],
    2: [ // Kasir 1 (Budi)
      {
        id_transaksi: 1003,
        tanggal_pembelian: '2024-01-19',
        total_harga: '75000',
        total_keuntungan: '22500',
        fid_admin: 2,
        fid_produk: 103,
        detail: JSON.stringify({
          items: [
            { id_produk: 3, nama_produk: 'Penggaris 30cm', quantity: 15, harga: 5000, subtotal: 75000 }
          ],
          payment_method: 'tunai',
          payment_details: {
            method: 'tunai',
            cash_received: 100000,
            change: 25000
          },
          admin_info: { id: 2, username: 'Budi Santoso', level: 'kasir' },
          kasir_name: 'Budi Santoso',
          timestamp_wib: '2024-01-19T11:15:00+07:00'
        }),
        created_at: '2024-01-19T11:15:00',
        updated_at: '2024-01-19T11:15:00',
        is_current_user: true,
        kasir_name: 'Budi Santoso'
      },
      {
        id_transaksi: 1004,
        tanggal_pembelian: '2024-01-17',
        total_harga: '50000',
        total_keuntungan: '15000',
        fid_admin: 2,
        fid_produk: 104,
        detail: JSON.stringify({
          items: [
            { id_produk: 4, nama_produk: 'Penghapus', quantity: 25, harga: 2000, subtotal: 50000 }
          ],
          payment_method: 'non_tunai',
          admin_info: { id: 2, username: 'Budi Santoso', level: 'kasir' },
          kasir_name: 'Budi Santoso',
          timestamp_wib: '2024-01-17T16:20:00+07:00'
        }),
        created_at: '2024-01-17T16:20:00',
        updated_at: '2024-01-17T16:20:00',
        is_current_user: true,
        kasir_name: 'Budi Santoso'
      }
    ],
    3: [ // Kasir 2 (Siti)
      {
        id_transaksi: 1005,
        tanggal_pembelian: '2024-01-18',
        total_harga: '200000',
        total_keuntungan: '60000',
        fid_admin: 3,
        fid_produk: 105,
        detail: JSON.stringify({
          items: [
            { id_produk: 5, nama_produk: 'Buku Gambar', quantity: 10, harga: 20000, subtotal: 200000 },
            { id_produk: 6, nama_produk: 'Pensil Warna', quantity: 5, harga: 8000, subtotal: 40000 }
          ],
          payment_method: 'tunai',
          payment_details: {
            method: 'tunai',
            cash_received: 250000,
            change: 50000
          },
          admin_info: { id: 3, username: 'Siti Rahayu', level: 'kasir' },
          kasir_name: 'Siti Rahayu',
          timestamp_wib: '2024-01-18T09:45:00+07:00'
        }),
        created_at: '2024-01-18T09:45:00',
        updated_at: '2024-01-18T09:45:00',
        is_current_user: true,
        kasir_name: 'Siti Rahayu'
      }
    ]
  }
  
  // Ambil data hanya untuk user yang sedang login
  const userTransactions = sampleDataByUser[currentId] || []
  
  console.log(`📋 Found ${userTransactions.length} sample transactions for user ID ${currentId}`)
  
  // Map data
  transactions.value = userTransactions.map(transaction => {
    return {
      ...transaction,
      display_name: getKasirName(transaction)
    }
  })
  
  console.log('✅ Sample data loaded for current user only')
  
  applyFilters()
  updatePagination()
}

// Fungsi untuk apply filter
const applyFilters = () => {
  let result = [...transactions.value]
  
  console.log('🔍 Applying filters...', {
    totalTransactions: result.length
  })
  
  // Apply date filter
  if (filter.value.startDate) {
    const startDate = new Date(filter.value.startDate)
    result = result.filter(transaction => {
      const transDate = new Date(transaction.tanggal_pembelian)
      return transDate >= startDate
    })
  }
  
  if (filter.value.endDate) {
    const endDate = new Date(filter.value.endDate)
    endDate.setHours(23, 59, 59, 999)
    result = result.filter(transaction => {
      const transDate = new Date(transaction.tanggal_pembelian)
      return transDate <= endDate
    })
  }
  
  // Apply search filter
  if (filter.value.search) {
    const searchTerm = filter.value.search.toLowerCase()
    result = result.filter(transaction => {
      const kasirName = getKasirName(transaction).toLowerCase()
      const transactionId = transaction.id_transaksi.toString().toLowerCase()
      
      return (
        transactionId.includes(searchTerm) ||
        kasirName.includes(searchTerm) ||
        (transaction.fid_produk && transaction.fid_produk.toString().toLowerCase().includes(searchTerm))
      )
    })
  }
  
  // Sort by date (newest first)
  result.sort((a, b) => {
    return new Date(b.created_at) - new Date(a.created_at)
  })
  
  filteredTransactions.value = result
  pagination.value.currentPage = 1
  updatePagination()
  
  console.log(`🔍 Filter applied: ${result.length} transactions found`)
}

// Reset filter
const resetFilters = () => {
  filter.value = {
    startDate: '',
    endDate: '',
    search: ''
  }
  applyFilters()
}

// Update pagination
const updatePagination = () => {
  pagination.value.total = filteredTransactions.value.length
  pagination.value.totalPages = Math.ceil(pagination.value.total / pagination.value.perPage)
  pagination.value.from = (pagination.value.currentPage - 1) * pagination.value.perPage + 1
  pagination.value.to = Math.min(pagination.value.currentPage * pagination.value.perPage, pagination.value.total)
}

// Pagination functions
const getPageNumbers = () => {
  const pages = []
  const maxPages = 5
  let start = Math.max(1, pagination.value.currentPage - Math.floor(maxPages / 2))
  let end = Math.min(pagination.value.totalPages, start + maxPages - 1)
  
  if (end - start + 1 < maxPages) {
    start = Math.max(1, end - maxPages + 1)
  }
  
  for (let i = start; i <= end; i++) {
    pages.push(i)
  }
  
  return pages
}

const goToPage = (page) => {
  if (page >= 1 && page <= pagination.value.totalPages) {
    pagination.value.currentPage = page
  }
}

const firstPage = () => {
  pagination.value.currentPage = 1
}

const lastPage = () => {
  pagination.value.currentPage = pagination.value.totalPages
}

const prevPage = () => {
  if (pagination.value.currentPage > 1) {
    pagination.value.currentPage--
  }
}

const nextPage = () => {
  if (pagination.value.currentPage < pagination.value.totalPages) {
    pagination.value.currentPage++
  }
}

// Check if user can delete transaction
const canDeleteTransaction = (transaction) => {
  // Kasir hanya bisa hapus transaksi mereka sendiri
  if (userInfo.value?.level === 'kasir') {
    return transaction.is_current_user === true
  }
  
  // Super admin bisa hapus semua
  return true
}

// Modal Functions
const viewInvoice = (transaction) => {
  selectedTransaction.value = transaction
  showInvoiceModal.value = true
  console.log('🧾 Viewing invoice for transaction:', transaction.id_transaksi)
  console.log('👤 Kasir name:', getKasirName(transaction))
}

const closeInvoiceModal = () => {
  showInvoiceModal.value = false
  selectedTransaction.value = null
}

// Invoice printing function (SAMA DENGAN DI TRANSAKSI.VUE)
const printInvoice = () => {
  if (process.client && invoiceContent.value) {
    const printWindow = window.open('', '_blank')
    const content = invoiceContent.value.innerHTML
    
    printWindow.document.write(`
      <!DOCTYPE html>
      <html>
      <head>
        <title>Struk Pembayaran</title>
        <style>
          body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            padding: 10px;
            max-width: 80mm;
            margin: 0 auto;
          }
          .invoice-header {
            text-align: center;
            margin-bottom: 10px;
          }
          .invoice-header h2 {
            font-size: 16px;
            margin: 5px 0;
          }
          .invoice-info {
            margin-bottom: 10px;
          }
          .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
          }
          hr {
            border: none;
            border-top: 1px dashed #000;
            margin: 10px 0;
          }
          .table-header, .table-row {
            display: flex;
            margin-bottom: 5px;
          }
          .col-no { width: 10%; }
          .col-item { width: 40%; }
          .col-qty { width: 15%; text-align: center; }
          .col-price { width: 20%; text-align: right; }
          .col-total { width: 15%; text-align: right; }
          .item-code {
            font-size: 10px;
            color: #666;
          }
          .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
          }
          .grand-total {
            font-weight: bold;
            margin-top: 10px;
            padding-top: 10px;
            border-top: 2px solid #000;
          }
          .invoice-status {
            text-align: center;
            margin: 15px 0;
          }
          .status-text {
            font-weight: bold;
          }
          .status-time {
            font-size: 11px;
            color: #666;
          }
          .invoice-footer {
            text-align: center;
            margin-top: 15px;
            font-size: 11px;
          }
          .thank-you {
            font-weight: bold;
            margin-bottom: 5px;
          }
          .footer-note {
            font-size: 10px;
            color: #666;
          }
          @media print {
            @page { margin: 0; }
            body { padding: 5mm; }
          }
        </style>
      </head>
      <body>
        ${content}
      </body>
      </html>
    `)
    
    printWindow.document.close()
    printWindow.focus()
    
    setTimeout(() => {
      printWindow.print()
      printWindow.close()
    }, 250)
  }
}

// Delete Functions
const deleteTransaction = (transaction) => {
  // Cek permission
  if (!canDeleteTransaction(transaction)) {
    showNotificationMessage('❌ Anda hanya bisa menghapus transaksi Anda sendiri', 'error', '❌')
    return
  }
  
  transactionToDelete.value = transaction
  showDeleteModal.value = true
}

const closeDeleteModal = () => {
  showDeleteModal.value = false
  transactionToDelete.value = null
  deleting.value = false
}

const confirmDelete = async () => {
  try {
    deleting.value = true
    const transactionId = transactionToDelete.value.id_transaksi
    
    console.log('🗑️ Deleting transaction:', transactionId)
    
    try {
      // Prepare headers
      const headers = {
        'X-Admin-ID': userInfo.value?.id || 1,
        'X-Admin-Username': userInfo.value?.username || 'Kasir',
        'X-Admin-Level': userInfo.value?.level || 'kasir',
        'X-Admin-Email': userInfo.value?.email || '',
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
      
      const response = await $fetch(`http://localhost:8080/api/transaksi/${transactionId}`, {
        method: 'DELETE',
        headers: headers
      })
      
      if (response.success) {
        const index = transactions.value.findIndex(t => t.id_transaksi === transactionId)
        if (index !== -1) {
          transactions.value.splice(index, 1)
          applyFilters()
        }
        
        showNotificationMessage('✅ Transaksi berhasil dihapus', 'success', '🗑️')
      } else {
        throw new Error(response.message || 'Gagal menghapus transaksi')
      }
      
    } catch (apiError) {
      console.log('⚠️ API delete failed, using local delete:', apiError)
      
      // Simulate successful deletion locally
      await new Promise(resolve => setTimeout(resolve, 500))
      
      const index = transactions.value.findIndex(t => t.id_transaksi === transactionId)
      if (index !== -1) {
        transactions.value.splice(index, 1)
        applyFilters()
      }
      
      showNotificationMessage('✅ Transaksi dihapus (local)', 'success', '🗑️')
    }
    
    closeDeleteModal()
    
  } catch (err) {
    console.error('❌ Error deleting transaction:', err)
    showNotificationMessage('❌ Gagal menghapus transaksi', 'error', '❌')
  } finally {
    deleting.value = false
  }
}

// Export to Excel hanya transaksi user yang login
const exportToExcel = async () => {
  try {
    if (filteredTransactions.value.length === 0) {
      showNotificationMessage('❌ Tidak ada data untuk diekspor', 'error', '❌')
      return
    }
    
    showNotificationMessage('📊 Mengekspor ke Excel...', 'info', '📊')
    
    const headers = ['ID Transaksi', 'Tanggal', 'Waktu', 'Nama Kasir', 'Produk ID', 'Total Harga', 'Total Keuntungan']
    const rows = filteredTransactions.value.map(transaction => {
      return [
        transaction.id_transaksi,
        formatDate(transaction.tanggal_pembelian),
        formatTime(transaction.created_at),
        getKasirName(transaction),
        transaction.fid_produk || '0',
        transaction.total_harga,
        transaction.total_keuntungan || '0'
      ]
    })
    
    const csvContent = [
      headers.join(','),
      ...rows.map(row => row.join(','))
    ].join('\n')
    
    const blob = new Blob(['\ufeff' + csvContent], { type: 'text/csv;charset=utf-8' })
    const url = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `transaksi_${userInfo.value?.username || 'kasir'}_${formatDate(new Date())}.csv`
    document.body.appendChild(a)
    a.click()
    document.body.removeChild(a)
    window.URL.revokeObjectURL(url)
    
    showNotificationMessage(`✅ Data ${userInfo.value?.username} berhasil diekspor`, 'success', '✅')
    
  } catch (err) {
    console.error('Error exporting to Excel:', err)
    showNotificationMessage('❌ Gagal mengekspor data', 'error', '❌')
  }
}

// Helper Functions
const formatDate = (dateString) => {
  if (!dateString || dateString === '0000-00-00') return '-'
  try {
    const date = new Date(dateString)
    if (isNaN(date.getTime())) return dateString
    return date.toLocaleDateString('id-ID', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric'
    })
  } catch (e) {
    return dateString
  }
}

const formatTime = (dateString) => {
  if (!dateString) return '-'
  try {
    const date = new Date(dateString)
    if (isNaN(date.getTime())) return dateString
    return date.toLocaleTimeString('id-ID', {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit'
    })
  } catch (e) {
    return dateString
  }
}

const formatInvoiceDateTime = (dateString) => {
  if (!dateString) return '-'
  try {
    const date = new Date(dateString)
    if (isNaN(date.getTime())) return dateString
    
    const day = date.getDate().toString().padStart(2, '0')
    const month = (date.getMonth() + 1).toString().padStart(2, '0')
    const year = date.getFullYear()
    const hours = date.getHours().toString().padStart(2, '0')
    const minutes = date.getMinutes().toString().padStart(2, '0')
    
    return `${day}/${month}/${year} ${hours}:${minutes}`
  } catch (e) {
    return dateString
  }
}

const formatInvoiceTime = (date) => {
  if (!date) return ''
  const d = new Date(date)
  const hours = d.getHours().toString().padStart(2, '0')
  const minutes = d.getMinutes().toString().padStart(2, '0')
  const seconds = d.getSeconds().toString().padStart(2, '0')
  return `${hours}:${minutes}:${seconds}`
}

const formatCurrency = (amount) => {
  if (!amount) return 'Rp 0'
  try {
    const numAmount = typeof amount === 'string' ? parseFloat(amount) : (amount || 0)
    if (isNaN(numAmount)) return 'Rp 0'
    return new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
      minimumFractionDigits: 0
    }).format(numAmount)
  } catch (e) {
    return 'Rp 0'
  }
}

const formatNumber = (number) => {
  try {
    const num = typeof number === 'string' ? parseFloat(number) : (number || 0)
    if (isNaN(num)) return '0'
    return new Intl.NumberFormat('id-ID').format(num)
  } catch (e) {
    return '0'
  }
}

const formatRole = (level) => {
  return level === 'super_admin' ? 'Super Admin' : 
         level === 'kasir' ? 'Kasir' : 'User'
}

const formatDetailJson = (detail) => {
  try {
    if (!detail) return 'Tidak ada detail tambahan'
    const parsed = JSON.parse(detail)
    return JSON.stringify(parsed, null, 2)
  } catch (e) {
    return detail
  }
}

const copyTransactionId = (id) => {
  navigator.clipboard.writeText(id.toString())
    .then(() => {
      showNotificationMessage('✅ ID transaksi berhasil disalin', 'success', '📋')
    })
    .catch(err => {
      console.error('Failed to copy:', err)
      showNotificationMessage('❌ Gagal menyalin ID', 'error', '❌')
    })
}

// Notification Functions
const showNotificationMessage = (message, type = 'success', icon = '') => {
  notificationMessage.value = message
  notificationType.value = type
  notificationIcon.value = icon
  showNotification.value = true
  
  setTimeout(() => {
    closeNotification()
  }, type === 'error' ? 5000 : 3000)
}

const closeNotification = () => {
  showNotification.value = false
}

// Navigation
const navigateTo = (path) => {
  router.push(path)
}

// Lifecycle Hooks
onMounted(() => {
  console.log('🚀 Laporan page mounted')
  
  loadUserInfo()
  
  // Tunggu userInfo di-load dulu
  nextTick(async () => {
    await loadTransactions()
  })
  
  // Set current date
  currentDate.value = new Date().toLocaleDateString('id-ID', { 
    weekday: 'long', 
    year: 'numeric', 
    month: 'long', 
    day: 'numeric' 
  })
  
  // Set default date range (last 30 days)
  const endDate = new Date()
  const startDate = new Date()
  startDate.setDate(startDate.getDate() - 30)
  
  filter.value.endDate = endDate.toISOString().split('T')[0]
  filter.value.startDate = startDate.toISOString().split('T')[0]
  
  // Apply initial filters setelah transaksi di-load
  nextTick(() => {
    applyFilters()
  })
})

// Watch for user info changes
watch(() => userInfo.value, (newUser) => {
  console.log('👤 User info updated, reloading transactions...')
  if (newUser) {
    loadTransactions()
  }
}, { deep: true })
</script>

<style scoped>
/* ===== BASE STYLES ===== */
.laporan-page {
  min-height: 100vh;
  background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

/* ===== HEADER STYLES ===== */
.content-header {
  background: white;
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  flex-direction: column;
  gap: 16px;
  box-shadow: 0 1px 10px rgba(0, 0, 0, 0.08);
  position: sticky;
  top: 0;
  z-index: 100;
  backdrop-filter: blur(10px);
}

@media (min-width: 768px) {
  .content-header {
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
  }
}

.header-left {
  flex: 1;
}

.page-title {
  font-size: 1.75rem;
  font-weight: 800;
  color: #1e293b;
  margin: 0;
  background: linear-gradient(135deg, #3730a3, #8b5cf6);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.page-subtitle {
  color: #64748b;
  margin: 4px 0 0 0;
  font-size: 0.875rem;
}

.header-right {
  display: flex;
  flex-direction: column;
  gap: 12px;
  align-items: flex-start;
}

@media (min-width: 768px) {
  .header-right {
    flex-direction: row;
    align-items: center;
    gap: 20px;
  }
}

.date-display {
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
  color: white;
  padding: 8px 16px;
  border-radius: 10px;
  font-size: 0.875rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
  box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
}

.date-icon {
  font-size: 1rem;
}

.user-profile {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 8px 16px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
}

.user-name {
  font-weight: 600;
  color: #374151;
  font-size: 0.875rem;
}

.user-role {
  background: #dbeafe;
  color: #1d4ed8;
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 600;
}

/* ===== NAVIGATION MENU ===== */
.page-nav {
  background: white;
  padding: 16px 24px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  gap: 8px;
  overflow-x: auto;
  position: sticky;
  top: 96px;
  z-index: 90;
  backdrop-filter: blur(10px);
}

.nav-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 20px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 500;
  color: #64748b;
  white-space: nowrap;
  transition: all 0.3s ease;
}

.nav-btn:hover {
  background: #f1f5f9;
  color: #374151;
  transform: translateY(-1px);
}

.nav-btn.active {
  background: linear-gradient(135deg, #3730a3, #8b5cf6);
  color: white;
  border-color: #8b5cf6;
  box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
}

.nav-icon {
  font-size: 1.125rem;
}

.nav-text {
  font-size: 0.875rem;
  font-weight: 500;
}

/* ===== PAGE CONTENT ===== */
.page-content {
  padding: 24px;
  max-width: 1400px;
  margin: 0 auto;
}

/* ===== FILTER SECTION ===== */
.filter-section {
  background: white;
  border-radius: 16px;
  padding: 24px;
  margin-bottom: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  border: 1px solid #e5e7eb;
}

.filter-header {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 20px;
}

@media (min-width: 768px) {
  .filter-header {
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
  }
}

.filter-header h3 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: #1e293b;
}

.filter-actions {
  display: flex;
  gap: 8px;
}

.export-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  background: #10b981;
  color: white;
  border: none;
  padding: 10px 16px;
  border-radius: 10px;
  cursor: pointer;
  font-size: 0.875rem;
  font-weight: 600;
  transition: all 0.3s ease;
}

.export-btn:hover {
  background: #059669;
  transform: translateY(-1px);
}

.filter-controls {
  display: grid;
  grid-template-columns: 1fr;
  gap: 16px;
  margin-bottom: 20px;
}

@media (min-width: 768px) {
  .filter-controls {
    grid-template-columns: repeat(2, 1fr);
  }
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.filter-label {
  font-weight: 600;
  color: #374151;
  font-size: 0.875rem;
}

.search-group {
  grid-column: 1 / -1;
}

@media (min-width: 768px) {
  .search-group {
    grid-column: span 2;
  }
}

.search-input-group {
  position: relative;
  display: flex;
  align-items: center;
}

.search-icon {
  position: absolute;
  left: 12px;
  color: #64748b;
  font-size: 1rem;
}

.search-input {
  width: 100%;
  padding: 10px 12px 10px 40px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 0.875rem;
  transition: all 0.3s ease;
}

.search-input:focus {
  outline: none;
  border-color: #8b5cf6;
  box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
}

.date-range-inputs {
  display: flex;
  align-items: center;
  gap: 8px;
}

.date-input-group {
  flex: 1;
  position: relative;
  display: flex;
  align-items: center;
}

.date-input-group .date-icon {
  position: absolute;
  left: 12px;
  color: #64748b;
  font-size: 1rem;
}

.date-input {
  width: 100%;
  padding: 10px 12px 10px 36px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 0.875rem;
  transition: all 0.3s ease;
}

.date-input:focus {
  outline: none;
  border-color: #8b5cf6;
  box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
}

.date-separator {
  color: #64748b;
  font-size: 0.875rem;
  font-weight: 500;
}

.filter-buttons {
  display: flex;
  gap: 12px;
}

.reset-btn {
  flex: 1;
  background: #f3f4f6;
  color: #374151;
  border: 1px solid #d1d5db;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  font-size: 0.875rem;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.reset-btn:hover {
  background: #e5e7eb;
  transform: translateY(-1px);
}

.apply-btn {
  flex: 1;
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
  color: white;
  border: none;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  font-size: 0.875rem;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
}

.apply-btn:hover {
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(124, 58, 237, 0.4);
}

/* ===== STATS OVERVIEW ===== */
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
    grid-template-columns: repeat(4, 1fr);
  }
}

.stat-card {
  background: white;
  border-radius: 16px;
  padding: 20px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  border: 1px solid #e5e7eb;
  transition: all 0.3s ease;
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
}

.stat-content {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.stat-info {
  flex: 1;
}

.stat-label {
  color: #64748b;
  font-size: 0.875rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin: 0 0 8px 0;
}

.stat-value {
  color: #1e293b;
  font-size: 1.5rem;
  font-weight: 800;
  margin: 0;
}

.stat-icon {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
}

.stat-icon.total {
  background: linear-gradient(135deg, #dbeafe, #93c5fd);
  color: #1d4ed8;
}

.stat-icon.revenue {
  background: linear-gradient(135deg, #dcfce7, #86efac);
  color: #065f46;
}

.stat-icon.profit {
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  color: #d97706;
}

.stat-icon.average {
  background: linear-gradient(135deg, #f3e8ff, #d8b4fe);
  color: #7c3aed;
}

/* ===== TRANSACTIONS SECTION ===== */
.transactions-section {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
  border: 1px solid #e5e7eb;
}

.section-header {
  display: flex;
  flex-direction: column;
  gap: 16px;
  margin-bottom: 20px;
}

@media (min-width: 768px) {
  .section-header {
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
  }
}

.section-header h3 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: #1e293b;
}

.section-actions {
  display: flex;
  flex-direction: column;
  gap: 12px;
  align-items: flex-start;
}

@media (min-width: 768px) {
  .section-actions {
    flex-direction: row;
    align-items: center;
    gap: 20px;
  }
}

.pagination-info {
  color: #64748b;
  font-size: 0.875rem;
}

.pagination-controls {
  display: flex;
  align-items: center;
  gap: 8px;
}

.page-btn {
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: #64748b;
  font-weight: 600;
  transition: all 0.3s ease;
}

.page-btn:hover:not(:disabled) {
  background: #e5e7eb;
  color: #374151;
}

.page-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.page-info {
  color: #64748b;
  font-size: 0.875rem;
  padding: 0 8px;
}

/* Loading State */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  color: #64748b;
}

.loading-spinner {
  width: 50px;
  height: 50px;
  border: 4px solid #f1f5f9;
  border-top: 4px solid #8b5cf6;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 20px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Error State */
.error-state {
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 12px;
  padding: 24px;
  margin-bottom: 20px;
}

.error-content {
  display: flex;
  flex-direction: column;
  gap: 12px;
  align-items: center;
  text-align: center;
}

@media (min-width: 768px) {
  .error-content {
    flex-direction: row;
    text-align: left;
  }
}

.error-icon {
  font-size: 2rem;
  color: #dc2626;
}

.error-text {
  color: #dc2626;
  font-weight: 500;
  flex: 1;
}

.retry-btn {
  background: #dc2626;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.retry-btn:hover {
  background: #b91c1c;
}

/* Transactions Table */
.transactions-table-container {
  overflow-x: auto;
  margin-bottom: 20px;
}

.transactions-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.transactions-table th {
  background: #f8fafc;
  padding: 12px 16px;
  text-align: left;
  font-weight: 600;
  color: #374151;
  border-bottom: 2px solid #e5e7eb;
  white-space: nowrap;
}

.transactions-table td {
  padding: 16px;
  border-bottom: 1px solid #e5e7eb;
  vertical-align: middle;
}

.transactions-table tbody tr:hover {
  background: #f9fafb;
}

.text-center {
  text-align: center;
}

/* Transaction ID */
.transaction-id {
  display: flex;
  align-items: center;
  gap: 8px;
}

.id-code {
  font-family: 'Courier New', monospace;
  color: #7c3aed;
  font-weight: 600;
  font-size: 0.75rem;
}

.copy-btn {
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  padding: 4px 8px;
  font-size: 0.75rem;
  color: #6b7280;
  transition: all 0.2s;
}

.copy-btn:hover {
  background: #e5e7eb;
  color: #374151;
}

/* Transaction Date */
.transaction-date {
  min-width: 120px;
}

.date-time {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.date {
  font-weight: 600;
  color: #374151;
}

.time {
  color: #6b7280;
  font-size: 0.75rem;
}

/* Transaction Admin */
.transaction-admin {
  min-width: 150px;
}

.admin-name {
  font-weight: 500;
  color: #374151;
}

.current-user-badge {
  background: #d1fae5;
  color: #065f46;
  padding: 2px 6px;
  border-radius: 4px;
  font-size: 0.75rem;
  margin-left: 6px;
}

.other-kasir-badge {
  background: #fee2e2;
  color: #dc2626;
  padding: 2px 6px;
  border-radius: 4px;
  font-size: 0.75rem;
  margin-left: 6px;
}

/* Transaction Product */
.transaction-product {
  min-width: 120px;
}

.product-name {
  font-weight: 500;
  color: #374151;
  display: block;
  margin-bottom: 4px;
}

.product-count {
  color: #6b7280;
  font-size: 0.75rem;
  font-style: italic;
}

/* Transaction Total & Profit */
.total-amount {
  font-weight: 700;
  color: #1e293b;
}

.profit-amount {
  font-weight: 600;
  color: #10b981;
}

/* Transaction Actions */
.transaction-actions {
  min-width: 100px;
}

.action-buttons {
  display: flex;
  gap: 8px;
  justify-content: center;
}

.action-btn {
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 0.875rem;
  transition: all 0.3s ease;
}

.action-btn:hover {
  transform: translateY(-1px);
}

.action-btn.view {
  color: #3b82f6;
}

.action-btn.view:hover {
  background: #dbeafe;
  border-color: #93c5fd;
}

.action-btn.delete {
  color: #ef4444;
}

.action-btn.delete:hover {
  background: #fee2e2;
  border-color: #fecaca;
}

.action-btn.delete:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.action-btn.delete:disabled:hover {
  background: #f8fafc;
  border-color: #e5e7eb;
  transform: none;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 60px 20px;
}

.empty-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  color: #6b7280;
}

.empty-icon {
  font-size: 3rem;
  opacity: 0.5;
  margin-bottom: 8px;
}

.empty-content h4 {
  margin: 0;
  font-size: 1.125rem;
  font-weight: 600;
  color: #374151;
}

.empty-content p {
  margin: 0 0 16px 0;
  font-size: 0.875rem;
}

.reset-filter-btn {
  background: #8b5cf6;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.reset-filter-btn:hover {
  background: #7c3aed;
  transform: translateY(-1px);
}

/* Pagination Footer */
.pagination-footer {
  display: flex;
  flex-direction: column;
  gap: 16px;
  padding-top: 20px;
  border-top: 1px solid #e5e7eb;
}

@media (min-width: 768px) {
  .pagination-footer {
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
  }
}

.page-numbers {
  display: flex;
  gap: 4px;
}

.page-number {
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  font-size: 0.875rem;
  font-weight: 500;
  color: #64748b;
  transition: all 0.3s ease;
}

.page-number:hover:not(.active) {
  background: #e5e7eb;
  color: #374151;
}

.page-number.active {
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
  color: white;
  border-color: #8b5cf6;
}

/* ===== INVOICE MODAL STYLES (SAMA DENGAN TRANSAKSI.VUE) ===== */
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
  z-index: 2000;
  padding: 1rem;
}

.modal-content {
  background: white;
  border-radius: 8px;
  width: 100%;
  max-width: 500px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.invoice-modal {
  max-width: 600px;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 1.5rem;
  border-bottom: 1px solid #dee2e6;
}

.modal-header h3 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 600;
  color: #333;
}

.close-btn {
  background: none;
  border: none;
  font-size: 1.25rem;
  cursor: pointer;
  color: #6c757d;
  padding: 0.25rem;
  border-radius: 4px;
}

.close-btn:hover {
  background: #dee2e6;
}

.modal-body {
  padding: 1.5rem;
}

/* Invoice Content */
.invoice-content {
  font-family: 'Courier New', monospace;
  font-size: 14px;
  color: #000;
}

.invoice-header {
  text-align: center;
  margin-bottom: 1rem;
}

.invoice-header h2 {
  margin: 0 0 0.5rem 0;
  font-size: 18px;
  font-weight: bold;
}

.invoice-header p {
  margin: 0 0 0.25rem 0;
  color: #666;
}

.invoice-info {
  margin-bottom: 1rem;
}

.info-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 0.25rem;
}

hr {
  border: none;
  border-top: 1px dashed #dee2e6;
  margin: 10px 0;
}

.invoice-items {
  margin: 1rem 0;
}

.table-header, .table-row {
  display: flex;
  margin-bottom: 0.5rem;
  padding-bottom: 0.5rem;
  border-bottom: 1px dashed #dee2e6;
}

.col-no { width: 10%; }
.col-item { width: 40%; }
.col-qty { width: 15%; text-align: center; }
.col-price { width: 20%; text-align: right; }
.col-total { width: 15%; text-align: right; }

.item-name {
  font-weight: 500;
  margin-bottom: 2px;
}

.item-code {
  font-size: 12px;
  color: #666;
}

.invoice-totals {
  margin: 1rem 0;
}

.total-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 0.5rem;
}

.cash-details {
  margin-top: 0.5rem;
  padding-top: 0.5rem;
  border-top: 1px dashed #dee2e6;
}

.grand-total {
  font-weight: bold;
  font-size: 16px;
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 2px solid #000;
}

.invoice-status {
  text-align: center;
  margin: 1.5rem 0;
}

.status-text {
  font-weight: bold;
  margin-bottom: 0.25rem;
}

.status-time {
  font-size: 12px;
  color: #666;
}

.invoice-footer {
  text-align: center;
  margin-top: 1.5rem;
  padding-top: 1rem;
  border-top: 1px dashed #dee2e6;
}

.thank-you {
  font-weight: bold;
  margin-bottom: 0.5rem;
}

.footer-note {
  font-size: 12px;
  color: #666;
}

.modal-footer {
  display: flex;
  gap: 0.5rem;
  padding: 1rem 1.5rem;
  border-top: 1px solid #dee2e6;
  justify-content: flex-end;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  border: 1px solid transparent;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.2s;
  text-decoration: none;
  font-size: 0.875rem;
}

.btn-primary {
  background: #0d6efd;
  border-color: #0d6efd;
  color: white;
}

.btn-primary:hover {
  background: #0b5ed7;
  border-color: #0a58ca;
}

.btn-secondary {
  background: #6c757d;
  border-color: #6c757d;
  color: white;
}

.btn-secondary:hover {
  background: #5c636a;
  border-color: #565e64;
}

/* Delete Modal */
.delete-modal-overlay {
  z-index: 2200;
}

.delete-modal-content {
  max-width: 500px;
}

.delete-modal-header {
  background: linear-gradient(135deg, #ef4444, #dc2626);
  color: white;
  padding: 24px;
  border-radius: 20px 20px 0 0;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.delete-modal-header h3 {
  margin: 0;
  color: white;
}

.delete-modal-body {
  padding: 24px;
}

.delete-confirmation {
  text-align: center;
}

.warning-icon {
  font-size: 3rem;
  color: #ef4444;
  margin-bottom: 16px;
}

.delete-confirmation h4 {
  margin: 0 0 16px 0;
  color: #1e293b;
  font-size: 1.25rem;
  font-weight: 600;
}

.delete-info {
  color: #64748b;
  margin-bottom: 16px;
  line-height: 1.6;
}

.warning-text {
  color: #ef4444;
  font-weight: 600;
  padding: 12px;
  background: #fef2f2;
  border-radius: 8px;
  border: 1px solid #fecaca;
}

.delete-modal-footer {
  display: flex;
  gap: 12px;
  padding: 24px;
  background: #f8fafc;
  border-radius: 0 0 20px 20px;
}

.btn-danger {
  background: #dc3545;
  border-color: #dc3545;
  color: white;
}

.btn-danger:hover {
  background: #bb2d3b;
  border-color: #b02a37;
}

.loading-spinner-small {
  width: 16px;
  height: 16px;
  border: 2px solid transparent;
  border-top: 2px solid white;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

/* Notifications */
.notification {
  position: fixed;
  bottom: 1rem;
  right: 1rem;
  background: white;
  border: 1px solid #dee2e6;
  border-radius: 6px;
  padding: 1rem;
  box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
  z-index: 3000;
  max-width: 300px;
  animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
  from {
    transform: translateX(100%);
    opacity: 0;
  }
  to {
    transform: translateX(0);
    opacity: 1;
  }
}

.notification.success {
  border-left: 4px solid #198754;
}

.notification.error {
  border-left: 4px solid #dc3545;
}

.notification.info {
  border-left: 4px solid #0dcaf0;
}

.notification-content {
  display: flex;
  align-items: center;
  gap: 12px;
}

.notification-icon {
  font-size: 1.25rem;
}

.notification-text {
  font-weight: 500;
  color: #374151;
  flex: 1;
  font-size: 0.875rem;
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
  transition: all 0.2s;
}

.close-notification:hover {
  background: #f1f5f9;
}

/* ===== RESPONSIVE DESIGN ===== */
@media (max-width: 768px) {
  .page-content {
    padding: 16px;
  }
  
  .content-header {
    padding: 16px;
  }
  
  .page-nav {
    padding: 12px 16px;
    top: 140px;
  }
  
  .filter-section,
  .transactions-section {
    padding: 16px;
  }
  
  .transactions-table {
    font-size: 0.75rem;
  }
  
  .transactions-table th,
  .transactions-table td {
    padding: 12px 8px;
  }
  
  .transaction-id {
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
  }
  
  .action-buttons {
    flex-direction: column;
  }
  
  .action-btn {
    width: 32px;
    height: 32px;
  }
  
  .modal-content {
    margin: 16px;
    max-height: calc(100vh - 32px);
  }
  
  .invoice-modal {
    margin: 16px;
  }
  
  .modal-header {
    padding: 16px;
  }
  
  .modal-body {
    padding: 16px;
  }
  
  .invoice-content {
    font-size: 12px;
  }
  
  .invoice-header h2 {
    font-size: 16px;
  }
  
  .modal-footer {
    padding: 16px;
    flex-direction: column;
  }
  
  .btn {
    width: 100%;
  }
}

@media (max-width: 480px) {
  .nav-text {
    display: none;
  }
  
  .nav-btn {
    padding: 8px;
  }
  
  .filter-controls {
    grid-template-columns: 1fr;
  }
  
  .date-range-inputs {
    flex-direction: column;
    gap: 8px;
  }
  
  .date-separator {
    text-align: center;
  }
  
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .section-actions {
    align-items: stretch;
  }
  
  .pagination-controls {
    flex-wrap: wrap;
    justify-content: center;
  }
  
  .page-info {
    width: 100%;
    text-align: center;
  }
  
  .invoice-modal {
    margin: 8px;
  }
  
  .col-no { width: 8%; }
  .col-item { width: 35%; }
  .col-qty { width: 15%; }
  .col-price { width: 20%; }
  .col-total { width: 22%; }
}

/* Scrollbar Styling */
.transactions-table-container::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

.transactions-table-container::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 4px;
}

.transactions-table-container::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 4px;
}

.transactions-table-container::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

/* Animation for table rows */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.transactions-table tbody tr {
  animation: fadeInUp 0.5s ease;
  animation-fill-mode: both;
}

.transactions-table tbody tr:nth-child(1) { animation-delay: 0.1s; }
.transactions-table tbody tr:nth-child(2) { animation-delay: 0.2s; }
.transactions-table tbody tr:nth-child(3) { animation-delay: 0.3s; }
.transactions-table tbody tr:nth-child(4) { animation-delay: 0.4s; }
.transactions-table tbody tr:nth-child(5) { animation-delay: 0.5s; }
</style>