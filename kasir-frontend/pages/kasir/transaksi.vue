<template>
  <div class="kasir-page">
    <!-- Sidebar Sederhana -->
    <div class="simple-sidebar">
      <div class="sidebar-header">
        <h3>Menu</h3>
      </div>
      <div class="sidebar-menu">
        <button 
          v-for="item in menuItems" 
          :key="item.id"
          @click="navigateTo(item.path)"
          :class="['menu-item', { 'active': $route.path === item.path }]"
        >
          <span class="menu-icon">{{ item.icon }}</span>
          <span class="menu-text">{{ item.name }}</span>
        </button>
      </div>
    </div>

    <!-- Content Utama -->
    <div class="main-content">
      <header class="content-header">
        <div class="header-left">
          <h1 class="page-title">💳 Transaksi</h1>
        </div>
        <div class="header-right">
          <!-- Cart Summary -->
          <div class="cart-summary-header">
            <span class="cart-summary-text">
              <span class="cart-icon">🛒</span>
              <span class="cart-count">{{ cartItems.length }} items</span>
              <span class="cart-total">{{ formatCurrency(cartTotal) }}</span>
            </span>
          </div>
          
          <!-- User Profile -->
          <div class="user-profile">
            <span class="user-name">{{ userInfo?.username || 'Kasir' }}</span>
            <span class="user-level">{{ formatLevel(userInfo?.level) }}</span>
          </div>
        </div>
      </header>

      <!-- Content -->
      <div class="page-content">
        <div class="transaction-section">
          <!-- Product Selection -->
          <div class="product-selection">
            <div class="section-header">
              <h3>📦 Pilih Produk</h3>
              <div class="section-actions">
                <button @click="showManualInput" class="btn btn-outline">
                  ⌨️ Input Manual
                </button>
                <button @click="clearSearch" class="btn btn-danger" v-if="searchQuery">
                  ✕ Clear
                </button>
              </div>
            </div>
            
            <!-- Manual Input Section -->
            <div v-if="showManualInputSection" class="manual-input-section">
              <div class="manual-input-header">
                <h4>Input Manual Kode Produk</h4>
                <button @click="hideManualInput" class="close-btn">×</button>
              </div>
              <div class="manual-input-content">
                <input 
                  type="text" 
                  v-model="manualInputCode"
                  placeholder="Masukkan kode produk..."
                  class="input-field"
                  @keydown.enter="processManualInput"
                  ref="manualInput"
                />
                <div class="manual-input-actions">
                  <button @click="clearManualInput" class="btn btn-secondary">
                    Clear
                  </button>
                  <button @click="processManualInput" class="btn btn-primary">
                    🔍 Cari Produk
                  </button>
                </div>
              </div>
            </div>
            
            <!-- Search Box -->
            <div class="search-box">
              <div class="search-icon">🔍</div>
              <input 
                type="text" 
                v-model="searchQuery"
                placeholder="Cari produk atau scan barcode..."
                class="search-input"
                ref="searchInput"
                @keydown="handleSearchKeydown"
              />
              <div v-if="searchQuery" class="search-clear" @click="clearSearch">
                ✕
              </div>
            </div>
            
            <!-- Products List -->
            <div class="products-list">
              <div 
                v-for="product in filteredProducts" 
                :key="product.id_produk"
                class="product-item"
                @click="addToCart(product)"
                :class="{ 
                  'disabled': product.ketersediaan === 'tersedia' && product.stok === 0
                }"
              >
                <div class="product-item-main">
                  <div class="product-item-left">
                    <h4 class="product-name">{{ product.nama_produk }}</h4>
                    <div class="product-details">
                      <span class="product-code">Kode: {{ product.id_produk }}</span>
                      <span class="product-category">{{ getCategoryName(product.fid_kategori) }}</span>
                    </div>
                    <!-- Tampilkan estimasi -->
                    <div class="product-estimasi">
                      <span class="estimasi-badge" :class="{ 'preorder': product.ketersediaan === 'tidak_tersedia' }">
                        ⏱️ {{ getEstimasiText(product.estimasi) }}
                        <span v-if="product.ketersediaan === 'tidak_tersedia'" class="preorder-label">(Pre-Order)</span>
                      </span>
                    </div>
                  </div>
                  <div class="product-item-right">
                    <div class="product-price">
                      {{ formatCurrency(parseFloat(product.harga_jual)) }}
                    </div>
                    <div class="product-stock">
                      <span v-if="product.ketersediaan === 'tidak_tersedia'" class="badge badge-warning">
                        PRE-ORDER
                      </span>
                      <span v-else-if="product.stok === 0" class="badge badge-danger">HABIS</span>
                      <span v-else class="badge badge-success">{{ product.stok }} stok</span>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Empty State -->
              <div v-if="filteredProducts.length === 0 && !loading" class="empty-state">
                <div class="empty-icon">📦</div>
                <h4>Tidak ada produk ditemukan</h4>
                <p v-if="searchQuery">Coba ubah kata kunci pencarian</p>
              </div>

              <!-- Loading State -->
              <div v-if="loading" class="loading-state">
                <div class="spinner"></div>
                <p>Memuat produk...</p>
              </div>
            </div>
          </div>
          
          <!-- Cart Section -->
          <div class="cart-section">
            <div class="section-header">
              <h3>🛒 Keranjang Belanja</h3>
              <div class="cart-actions">
                <button @click="clearCart" class="btn btn-danger" :disabled="cartItems.length === 0">
                  🗑️ Kosongkan
                </button>
                <div class="cart-total-display">
                  <span class="total-label">Total:</span>
                  <span class="total-amount">{{ formatCurrency(cartTotal) }}</span>
                </div>
              </div>
            </div>
            
            <!-- Cart Items -->
            <div class="cart-items">
              <div 
                v-for="item in cartItems" 
                :key="item.id_produk"
                class="cart-item"
              >
                <div class="cart-item-main">
                  <div class="cart-item-left">
                    <h4 class="item-name">{{ item.nama_produk }}</h4>
                    <div class="item-details">
                      <span class="item-code">Kode: {{ item.id_produk }}</span>
                      <span class="item-price">{{ formatCurrency(parseFloat(item.harga_jual)) }}</span>
                    </div>
                    <!-- Tampilkan estimasi di keranjang -->
                    <div class="item-estimasi">
                      <span class="estimasi-badge" :class="{ 'preorder': item.ketersediaan === 'tidak_tersedia' }">
                        ⏱️ {{ getEstimasiText(item.estimasi_dipesan || item.estimasi) }}
                        <span v-if="item.ketersediaan === 'tidak_tersedia'" class="preorder-label">(Pre-Order)</span>
                      </span>
                    </div>
                  </div>
                  <div class="cart-item-right">
                    <div class="item-total">
                      {{ formatCurrency(parseFloat(item.harga_jual) * item.quantity) }}
                    </div>
                    <div class="item-actions">
                      <button @click.stop="decreaseQuantity(item)" class="btn btn-sm btn-outline">−</button>
                      <span class="quantity">{{ item.quantity }}</span>
                      <button @click.stop="increaseQuantity(item)" class="btn btn-sm btn-outline">+</button>
                      <button @click.stop="removeFromCart(item)" class="btn btn-sm btn-danger">×</button>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Empty Cart -->
              <div v-if="cartItems.length === 0" class="empty-cart">
                <div class="empty-cart-icon">🛒</div>
                <h4>Keranjang Kosong</h4>
                <p>Pilih produk untuk menambahkan ke keranjang</p>
              </div>
            </div>
            
            <!-- Cart Summary -->
            <div v-if="cartItems.length > 0" class="cart-summary">
              <div class="summary-row">
                <span>Subtotal:</span>
                <span>{{ formatCurrency(cartTotal) }}</span>
              </div>
              <div class="summary-row">
                <span>Keuntungan:</span>
                <span>{{ formatCurrency(totalProfit) }}</span>
              </div>
              <div class="summary-row total">
                <strong>TOTAL:</strong>
                <strong>{{ formatCurrency(cartTotal) }}</strong>
              </div>
              <button @click="processPayment" class="btn btn-primary btn-block" :disabled="cartItems.length === 0">
                💳 PROSES PEMBAYARAN
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Modal -->
    <div v-if="showPaymentModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Proses Pembayaran</h3>
          <button @click="closePaymentModal" class="close-btn">×</button>
        </div>
        
        <div class="modal-body">
          <div class="payment-summary">
            <h4>Ringkasan Pembayaran</h4>
            <div class="payment-items">
              <div v-for="item in cartItems" :key="item.id_produk" class="payment-item">
                <div class="payment-item-left">
                  <span class="item-name">{{ item.nama_produk }}</span>
                  <span class="item-quantity">× {{ item.quantity }}</span>
                  <span v-if="item.ketersediaan === 'tidak_tersedia'" class="badge badge-warning small">PO</span>
                </div>
                <span class="item-subtotal">{{ formatCurrency(parseFloat(item.harga_jual) * item.quantity) }}</span>
              </div>
            </div>
            <div class="payment-totals">
              <div class="total-row">
                <span>Total:</span>
                <span>{{ formatCurrency(cartTotal) }}</span>
              </div>
            </div>
          </div>

          <div class="payment-method">
            <h4>Metode Pembayaran</h4>
            <div class="payment-methods">
              <button 
                @click="selectPaymentMethod('tunai')"
                :class="['method-btn', { 'active': paymentMethod === 'tunai' }]"
              >
                💰 Tunai
              </button>
              <button 
                @click="selectPaymentMethod('non_tunai')"
                :class="['method-btn', { 'active': paymentMethod === 'non_tunai' }]"
              >
                💳 Non-Tunai
              </button>
            </div>
          </div>

          <!-- Cash Input -->
          <div v-if="paymentMethod === 'tunai'" class="cash-section">
            <div class="form-group">
              <label>Jumlah Uang</label>
              <input 
                type="text" 
                v-model="cashAmount"
                placeholder="Masukkan jumlah uang"
                class="input-field"
                @input="formatCashInput"
                ref="cashInput"
              />
            </div>
            
            <div class="quick-amounts">
              <button 
                v-for="amount in quickAmounts" 
                :key="amount"
                @click="setQuickAmount(amount)"
                class="amount-btn"
              >
                {{ formatCurrency(amount) }}
              </button>
            </div>

            <!-- Change Calculation -->
            <div v-if="cashAmount && parseFloat(cashAmount.replace(/\./g, '')) > 0" class="change-section">
              <div class="change-row">
                <span>Total:</span>
                <span>{{ formatCurrency(cartTotal) }}</span>
              </div>
              <div class="change-row">
                <span>Bayar:</span>
                <span>{{ formatCurrency(parseFloat(cashAmount.replace(/\./g, ''))) }}</span>
              </div>
              <div class="change-row" :class="{ 'text-danger': changeAmount < 0 }">
                <span v-if="changeAmount >= 0">Kembali:</span>
                <span v-else>Kurang:</span>
                <span>{{ formatCurrency(Math.abs(changeAmount)) }}</span>
              </div>
            </div>
          </div>

          <!-- Non-Cash -->
          <div v-else-if="paymentMethod === 'non_tunai'" class="non-cash-section">
            <div class="info-box">
              <p>Transaksi akan diproses sebagai pembayaran non-tunai.</p>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closePaymentModal" class="btn btn-secondary">
            Batal
          </button>
          <button 
            @click="confirmPayment" 
            class="btn btn-primary"
            :disabled="paymentMethod === 'tunai' && (changeAmount < 0 || !cashAmount || parseFloat(cashAmount.replace(/\./g, '')) <= 0)"
          >
            {{ processingPayment ? 'Memproses...' : 'Konfirmasi' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Invoice Modal -->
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
                <span>{{ formatInvoiceDateTime(invoiceData.tanggal) }}</span>
              </div>
              <div class="info-row">
                <span>No. Transaksi:</span>
                <span>{{ invoiceData.id_transaksi }}</span>
              </div>
              <div class="info-row">
                <span>Kasir:</span>
                <span>{{ invoiceData.kasir }}</span>
              </div>
              <div class="info-row">
                <span>Metode Bayar:</span>
                <span>{{ invoiceData.metode_pembayaran }}</span>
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
                  v-for="(item, index) in invoiceData.items" 
                  :key="item.id_produk"
                  class="table-row"
                >
                  <div class="col-no">{{ index + 1 }}</div>
                  <div class="col-item">
                    <div class="item-name">{{ item.nama_produk }}</div>
                    <div class="item-code">{{ item.id_produk }}</div>
                    <div v-if="item.ketersediaan === 'tidak_tersedia'" class="item-preorder">
                      <span class="badge badge-warning small">Pre-Order</span>
                      <span class="estimasi-info">Estimasi: 7 Hari Kerja</span>
                    </div>
                  </div>
                  <div class="col-qty">{{ item.quantity }}</div>
                  <div class="col-price">{{ formatCurrency(item.harga) }}</div>
                  <div class="col-total">{{ formatCurrency(item.subtotal) }}</div>
                </div>
              </div>
            </div>
            
            <!-- Divider -->
            <hr>
            
            <!-- Totals -->
            <div class="invoice-totals">
              <div class="total-row">
                <span>Subtotal:</span>
                <span>{{ formatCurrency(invoiceData.total) }}</span>
              </div>
              
              <!-- Cash Details -->
              <div v-if="invoiceData.metode_pembayaran === 'Tunai' && invoiceData.payment_details" class="cash-details">
                <div class="total-row">
                  <span>Bayar:</span>
                  <span>{{ formatCurrency(invoiceData.payment_details.cash_received) }}</span>
                </div>
                <div class="total-row">
                  <span>Kembali:</span>
                  <span>{{ formatCurrency(invoiceData.payment_details.change) }}</span>
                </div>
              </div>
              
              <div class="total-row grand-total">
                <span>TOTAL:</span>
                <span>{{ formatCurrency(invoiceData.total) }}</span>
              </div>
            </div>
            
            <!-- Status -->
            <div class="invoice-status">
              <div class="status-text">*** LUNAS ***</div>
              <div class="status-time">{{ formatInvoiceTime(invoiceData.tanggal) }}</div>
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

    <!-- Notification -->
    <div v-if="showNotification" class="notification" :class="notificationType">
      <div class="notification-content">
        <span class="notification-text">{{ notificationMessage }}</span>
        <button @click="closeNotification" class="close-btn">×</button>
      </div>
    </div>
    
    <!-- Scanner Status Indicator -->
    <div v-if="scannerActive && scannerBuffer.length > 0" class="scanner-indicator">
      <div class="scanner-indicator-content">
        <span class="scanner-indicator-icon">📡</span>
        <span class="scanner-indicator-text">Scanning: {{ scannerBuffer }}</span>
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
const products = ref([])
const categories = ref([])
const loading = ref(false)
const searchQuery = ref('')
const cartItems = ref([])
const showPaymentModal = ref(false)
const paymentMethod = ref('tunai')
const userInfo = ref(null)
const showManualInputSection = ref(false)
const manualInputCode = ref('')

// Payment states
const cashAmount = ref('')
const quickAmounts = [10000, 20000, 50000, 100000, 500000, 1000000]
const changeAmount = computed(() => {
  if (!cashAmount.value || cartTotal.value === 0) return 0
  const cash = parseFloat(cashAmount.value.replace(/\./g, ''))
  return cash - cartTotal.value
})

// Invoice modal states
const showInvoiceModal = ref(false)
const invoiceData = ref({
  tanggal: null,
  kasir: '',
  metode_pembayaran: '',
  items: [],
  total: 0,
  id_transaksi: '',
  payment_details: null
})

// Notification states
const showNotification = ref(false)
const notificationMessage = ref('')
const notificationType = ref('success')

// Payment processing
const processingPayment = ref(false)

// ===== SCANNER SYSTEM =====
const scannerActive = ref(true)
const scannerBuffer = ref('')
const scannerTimeout = ref(null)
const scannerDelay = 100 // 100ms delay untuk mendeteksi akhir scan
const lastScanTime = ref(0)

// Refs
const searchInput = ref(null)
const manualInput = ref(null)
const cashInput = ref(null)
const invoiceContent = ref(null)

// Menu items untuk sidebar
const menuItems = [
  { id: 'kategori', name: 'Kategori', icon: '📁', path: '/kasir/kategori' },
  { id: 'produk', name: 'Produk', icon: '📦', path: '/kasir/produk' },
  { id: 'transaksi', name: 'Transaksi', icon: '💳', path: '/kasir/transaksi' },
  { id: 'laporan', name: 'Laporan', icon: '📊', path: '/kasir/laporan' }
]

// Computed
const cartTotal = computed(() => {
  return cartItems.value.reduce((total, item) => {
    return total + (parseFloat(item.harga_jual) * item.quantity)
  }, 0)
})

const totalProfit = computed(() => {
  return cartItems.value.reduce((total, item) => {
    const profit = parseFloat(item.keuntungan) || (parseFloat(item.harga_jual) - parseFloat(item.modal))
    return total + (profit * item.quantity)
  }, 0)
})

const filteredProducts = computed(() => {
  if (!searchQuery.value) return products.value
  
  const query = searchQuery.value.toLowerCase()
  return products.value.filter(product => 
    product.nama_produk.toLowerCase().includes(query) ||
    product.id_produk.toString().includes(query) ||
    getCategoryName(product.fid_kategori).toLowerCase().includes(query)
  )
})

// ===== SCANNER HANDLER =====
const handleKeyDown = (event) => {
  // Cek apakah di input field
  const activeElement = document.activeElement
  const isInputField = activeElement.tagName === 'INPUT' || 
                      activeElement.tagName === 'TEXTAREA' ||
                      activeElement.isContentEditable
  
  // Jika di input field, biarkan normal (untuk manual input)
  if (isInputField) {
    // Biarkan karakter masuk ke input field
    return
  }
  
  // Jika TIDAK di input field, tangani sebagai SCANNER untuk keranjang
  event.preventDefault()
  event.stopPropagation()
  
  console.log('Scanner key pressed in transaksi.vue:', event.key)
  
  // Skip modifier keys
  if (event.ctrlKey || event.altKey || event.metaKey || 
      event.key === 'Control' || event.key === 'Alt' || 
      event.key === 'Meta' || event.key === 'Shift') {
    return
  }
  
  // Cek waktu scan untuk mencegah double input
  const now = Date.now()
  if (lastScanTime.value && (now - lastScanTime.value) < 50) {
    return
  }
  
  // Handle backspace
  if (event.key === 'Backspace') {
    if (scannerBuffer.value.length > 0) {
      scannerBuffer.value = scannerBuffer.value.slice(0, -1)
    }
    return
  }
  
  // Handle Enter (end of scan)
  if (event.key === 'Enter') {
    console.log('Enter pressed, processing barcode:', scannerBuffer.value)
    
    if (scannerBuffer.value && scannerBuffer.value.length > 0) {
      processBarcode(scannerBuffer.value)
      scannerBuffer.value = ''
    }
    
    if (scannerTimeout.value) {
      clearTimeout(scannerTimeout.value)
    }
    
    lastScanTime.value = now
    return
  }
  
  // Tambahkan karakter ke buffer
  if (event.key && event.key.length === 1) {
    scannerBuffer.value += event.key
    console.log('Buffer:', scannerBuffer.value)
    
    // Reset timeout
    if (scannerTimeout.value) {
      clearTimeout(scannerTimeout.value)
    }
    
    // Auto-process jika tidak ada Enter (setelah delay)
    scannerTimeout.value = setTimeout(() => {
      if (scannerBuffer.value && scannerBuffer.value.length >= 1) {
        console.log('Auto-processing:', scannerBuffer.value)
        processBarcode(scannerBuffer.value)
        scannerBuffer.value = ''
      }
    }, scannerDelay)
    
    lastScanTime.value = now
  }
}

// Process barcode untuk menambah ke keranjang
const processBarcode = async (barcode) => {
  console.log('📡 Processing barcode for CART:', barcode)
  
  try {
    const cleanBarcode = barcode.trim()
    
    if (!cleanBarcode) {
      showNotificationMessage('❌ Barcode tidak valid!', 'error')
      playErrorSound()
      return
    }
    
    // Cari produk berdasarkan id_produk
    const product = findProductById(cleanBarcode)
    
    if (product) {
      console.log('✅ Found product:', product.nama_produk)
      
      // Langsung tambah ke keranjang
      addToCart(product, 1)
      
      // Tampilkan notifikasi
      showNotificationMessage(
        `✅ "${product.nama_produk}" ditambahkan ke keranjang`,
        'success'
      )
      
      // Play success sound
      playBeepSound()
    } else {
      console.log('❌ Product not found with id_produk:', cleanBarcode)
      showNotificationMessage(`❌ Produk tidak ditemukan! ID: ${cleanBarcode}`, 'error')
      playErrorSound()
    }
  } catch (error) {
    console.error('Error processing barcode:', error)
    showNotificationMessage('❌ Gagal memproses barcode', 'error')
    playErrorSound()
  }
}

// Helper untuk mencari produk
const findProductById = (idProduk) => {
  // Cari di data produk yang sudah dimuat
  return products.value.find(p => 
    p.id_produk.toString() === idProduk.toString()
  )
}

// ===== CHECK FOR SCANNED PRODUCT FROM produk.vue =====
const checkForScannedProduct = () => {
  if (process.client) {
    // Cek apakah ada scan pending dari produk.vue
    const scanPending = localStorage.getItem('scan_pending')
    const scannedData = localStorage.getItem('last_scanned_product')
    
    if (scanPending === 'true' && scannedData) {
      try {
        const scanData = JSON.parse(scannedData)
        console.log('📡 Found scanned product from produk.vue:', scanData)
        
        // Cari produk di database lokal
        const product = products.value.find(p => 
          p.id_produk.toString() === scanData.product.id_produk.toString()
        )
        
        if (product) {
          // Tambahkan ke keranjang
          addToCart(product, scanData.quantity || 1)
          
          // Tampilkan notifikasi
          showNotificationMessage(
            `✅ "${product.nama_produk}" ditambahkan ke keranjang`,
            'success'
          )
          
          // Play sound
          playBeepSound()
          
          // Reset scan status
          localStorage.removeItem('scan_pending')
          localStorage.removeItem('last_scanned_product')
          
          console.log('✅ Scan from produk.vue processed successfully')
        } else {
          // Jika produk tidak ditemukan di data lokal, cari di server
          loadProductByCode(scanData.product.id_produk)
        }
        
      } catch (error) {
        console.error('Error processing scanned data:', error)
        localStorage.removeItem('scan_pending')
        localStorage.removeItem('last_scanned_product')
      }
    }
  }
}

// Load product by code
const loadProductByCode = async (productCode) => {
  try {
    const response = await $api.getProdukByCode(productCode)
    if (response.success && response.data) {
      addToCart(response.data, 1)
      showNotificationMessage(
        `✅ "${response.data.nama_produk}" ditambahkan ke keranjang`,
        'success'
      )
      playBeepSound()
      
      // Reset scan status
      localStorage.removeItem('scan_pending')
      localStorage.removeItem('last_scanned_product')
    } else {
      showNotificationMessage(
        `❌ Produk tidak ditemukan! Kode: ${productCode}`,
        'error'
      )
      playErrorSound()
    }
  } catch (error) {
    console.error('Error loading product by code:', error)
    showNotificationMessage(
      `❌ Gagal memuat produk dengan kode: ${productCode}`,
      'error'
    )
    playErrorSound()
  }
}

// Manual Input Functions
const showManualInput = () => {
  showManualInputSection.value = true
  nextTick(() => {
    if (manualInput.value) {
      manualInput.value.focus()
    }
  })
}

const hideManualInput = () => {
  showManualInputSection.value = false
  manualInputCode.value = ''
}

const clearManualInput = () => {
  manualInputCode.value = ''
}

const processManualInput = () => {
  if (!manualInputCode.value.trim()) {
    showNotificationMessage('Masukkan kode produk terlebih dahulu!', 'error')
    return
  }
  
  const product = products.value.find(p => 
    p.id_produk.toString() === manualInputCode.value.trim()
  )
  
  if (product) {
    addToCart(product, 1)
    showNotificationMessage(`"${product.nama_produk}" ditambahkan ke keranjang!`, 'success')
  } else {
    showNotificationMessage(`Produk tidak ditemukan! Kode: ${manualInputCode.value}`, 'error')
  }
  
  hideManualInput()
}

const handleSearchKeydown = (event) => {
  if (event.ctrlKey && event.key === 'm') {
    event.preventDefault()
    showManualInput()
  }
}

// Cart Functions - MODIFIED untuk mendukung PO
const addToCart = (product, qty = 1) => {
  // CEK STOK HANYA UNTUK PRODUK TERSEDIA
  if (product.ketersediaan === 'tersedia' && product.stok === 0) {
    showNotificationMessage('Stok produk habis!', 'error')
    return
  }

  const existingItem = cartItems.value.find(item => item.id_produk === product.id_produk)
  
  if (existingItem) {
    const newQuantity = existingItem.quantity + qty
    // CEK STOK HANYA UNTUK PRODUK TERSEDIA
    if (product.ketersediaan === 'tersedia' && newQuantity > product.stok) {
      showNotificationMessage('Stok tidak mencukupi!', 'error')
      return
    }
    existingItem.quantity = newQuantity
  } else {
    if (product.ketersediaan === 'tersedia' && qty > product.stok) {
      showNotificationMessage('Stok tidak mencukupi!', 'error')
      return
    }
    cartItems.value.push({
      ...product,
      quantity: qty,
      estimasi_dipesan: product.estimasi // Simpan estimasi yang dipakai
    })
  }
  saveCart()
  
  // Update stok HANYA UNTUK PRODUK TERSEDIA
  if (product.ketersediaan === 'tersedia') {
    updateProductStock(product.id_produk, qty, 'decrease')
  }
}

const increaseQuantity = (item) => {
  if (item.ketersediaan === 'tersedia') {
    const product = products.value.find(p => p.id_produk === item.id_produk)
    if (item.quantity >= product.stok) {
      showNotificationMessage('Stok tidak mencukupi!', 'error')
      return
    }
    item.quantity += 1
    saveCart()
    updateProductStock(product.id_produk, 1, 'decrease')
  } else {
    // Untuk PO, tidak ada batasan stok
    item.quantity += 1
    saveCart()
  }
}

const decreaseQuantity = (item) => {
  if (item.quantity > 1) {
    item.quantity -= 1
    saveCart()
    if (item.ketersediaan === 'tersedia') {
      updateProductStock(item.id_produk, 1, 'increase')
    }
  } else {
    removeFromCart(item)
  }
}

const removeFromCart = (item) => {
  const index = cartItems.value.findIndex(cartItem => cartItem.id_produk === item.id_produk)
  if (index !== -1) {
    const quantity = cartItems.value[index].quantity
    cartItems.value.splice(index, 1)
    saveCart()
    if (item.ketersediaan === 'tersedia') {
      updateProductStock(item.id_produk, quantity, 'increase')
    }
    showNotificationMessage(`"${item.nama_produk}" dihapus dari keranjang`, 'info')
  }
}

const clearCart = () => {
  if (cartItems.value.length === 0) return
  
  if (confirm(`Apakah Anda yakin ingin mengosongkan keranjang? (${cartItems.value.length} items)`)) {
    // Kembalikan stok hanya untuk produk tersedia
    cartItems.value.forEach(item => {
      if (item.ketersediaan === 'tersedia') {
        updateProductStock(item.id_produk, item.quantity, 'increase')
      }
    })
    
    cartItems.value = []
    saveCart()
    showNotificationMessage('Keranjang berhasil dikosongkan', 'success')
  }
}

const saveCart = () => {
  if (process.client) {
    localStorage.setItem('cart', JSON.stringify(cartItems.value))
  }
}

const updateProductStock = (productId, quantity, action) => {
  const productIndex = products.value.findIndex(p => p.id_produk === productId)
  if (productIndex !== -1) {
    if (action === 'decrease') {
      products.value[productIndex].stok -= quantity
    } else {
      products.value[productIndex].stok += quantity
    }
  }
}

// Payment Functions
const processPayment = () => {
  if (cartItems.value.length === 0) {
    showNotificationMessage('Keranjang masih kosong!', 'error')
    return
  }
  
  showPaymentModal.value = true
  paymentMethod.value = 'tunai'
  cashAmount.value = ''
  
  nextTick(() => {
    if (cashInput.value) {
      cashInput.value.focus()
    }
  })
}

const closePaymentModal = () => {
  showPaymentModal.value = false
  paymentMethod.value = 'tunai'
  cashAmount.value = ''
  processingPayment.value = false
}

const selectPaymentMethod = (method) => {
  paymentMethod.value = method
  if (method === 'tunai') {
    nextTick(() => {
      if (cashInput.value) {
        cashInput.value.focus()
      }
    })
  }
}

const formatCashInput = () => {
  let value = cashAmount.value.replace(/[^\d]/g, '')
  
  if (value.length > 0) {
    value = parseInt(value).toString()
    value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
  }
  
  cashAmount.value = value
}

const setQuickAmount = (amount) => {
  cashAmount.value = amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.')
}

const confirmPayment = async () => {
  try {
    processingPayment.value = true
    
    // Validate cash amount for cash payment
    if (paymentMethod.value === 'tunai') {
      const cash = parseFloat(cashAmount.value.replace(/\./g, ''))
      if (!cash || cash <= 0) {
        showNotificationMessage('Masukkan jumlah uang yang diterima!', 'error')
        processingPayment.value = false
        return
      }
      
      if (changeAmount.value < 0) {
        showNotificationMessage('Uang yang diterima kurang!', 'error')
        processingPayment.value = false
        return
      }
    }
    
    // Prepare items with estimasi info
    const items = cartItems.value.map(item => ({
      id_produk: item.id_produk,
      nama_produk: item.nama_produk,
      quantity: item.quantity,
      harga: parseFloat(item.harga_jual),
      subtotal: parseFloat(item.harga_jual) * item.quantity,
      ketersediaan: item.ketersediaan,
      estimasi: item.estimasi_dipesan || item.estimasi
    }))
    
    // Prepare payment details
    const paymentDetails = {
      method: paymentMethod.value,
      total: cartTotal.value,
      total_profit: totalProfit.value
    }
    
    if (paymentMethod.value === 'tunai') {
      paymentDetails.cash_received = parseFloat(cashAmount.value.replace(/\./g, ''))
      paymentDetails.change = changeAmount.value
    }
    
    // Prepare transaction data
    const transactionData = {
      items: items,
      total_harga: cartTotal.value,
      total_keuntungan: totalProfit.value,
      payment_method: paymentMethod.value,
      payment_details: paymentDetails
    }
    
    try {
      // Call API
      const headers = {
        'X-Admin-ID': userInfo.value?.id || 1,
        'X-Admin-Username': userInfo.value?.username || 'Kasir',
        'X-Admin-Level': userInfo.value?.level || 'kasir',
        'X-Admin-Email': userInfo.value?.email || '',
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
      
      const response = await $fetch('/api/transaksi', {
        baseURL: 'http://localhost:8080',
        method: 'POST',
        headers: headers,
        body: JSON.stringify(transactionData)
      })
      
      if (response.success) {
        // Save data for invoice
        invoiceData.value = {
          tanggal: new Date(),
          kasir: userInfo.value?.username || 'Kasir',
          metode_pembayaran: paymentMethod.value === 'tunai' ? 'Tunai' : 'Non-Tunai',
          items: items,
          total: cartTotal.value,
          payment_details: paymentDetails,
          id_transaksi: response.data?.id_transaksi || 'TRX-' + Date.now()
        }
        
        // Reset cart
        cartItems.value = []
        saveCart()
        
        // Close payment modal and show invoice modal
        closePaymentModal()
        showInvoiceModal.value = true
        
        // Refresh product stock
        await loadData()
        
        showNotificationMessage('Transaksi berhasil!', 'success')
      } else {
        throw new Error(response.message || 'Gagal memproses transaksi')
      }
    } catch (apiError) {
      console.error('API Error:', apiError)
      
      // Fallback
      invoiceData.value = {
        tanggal: new Date(),
        kasir: userInfo.value?.username || 'Kasir',
        metode_pembayaran: paymentMethod.value === 'tunai' ? 'Tunai' : 'Non-Tunai',
        items: items,
        total: cartTotal.value,
        payment_details: paymentDetails,
        id_transaksi: 'TRX-' + Date.now()
      }
      
      // Reset cart
      cartItems.value = []
      saveCart()
      
      // Close payment modal and show invoice modal
      closePaymentModal()
      showInvoiceModal.value = true
      
      showNotificationMessage('Transaksi berhasil!', 'success')
    }
    
  } catch (error) {
    console.error('Error processing payment:', error)
    showNotificationMessage(`Gagal memproses pembayaran: ${error.message}`, 'error')
  } finally {
    processingPayment.value = false
  }
}

// Invoice Functions
const closeInvoiceModal = () => {
  showInvoiceModal.value = false
  invoiceData.value = {
    tanggal: null,
    kasir: '',
    metode_pembayaran: '',
    items: [],
    total: 0,
    id_transaksi: '',
    payment_details: null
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
          .item-preorder {
            font-size: 9px;
            margin-top: 2px;
          }
          .badge {
            display: inline-block;
            padding: 2px 4px;
            font-size: 8px;
            border-radius: 2px;
          }
          .badge-warning {
            background: #fff3cd;
            color: #664d03;
          }
          .estimasi-info {
            margin-left: 4px;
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
          .invoice-footer {
            text-align: center;
            margin-top: 15px;
            font-size: 11px;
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

// Helper Functions
const formatCurrency = (amount) => {
  const numAmount = typeof amount === 'string' ? parseFloat(amount) : (amount || 0)
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(numAmount)
}

const formatInvoiceDateTime = (date) => {
  if (!date) return ''
  const d = new Date(date)
  const day = d.getDate().toString().padStart(2, '0')
  const month = (d.getMonth() + 1).toString().padStart(2, '0')
  const year = d.getFullYear()
  const hours = d.getHours().toString().padStart(2, '0')
  const minutes = d.getMinutes().toString().padStart(2, '0')
  
  return `${day}/${month}/${year} ${hours}:${minutes}`
}

const getCategoryName = (categoryId) => {
  const category = categories.value.find(cat => cat.id == categoryId)
  return category ? category.kategori : '-'
}

const getEstimasiText = (estimasi) => {
  return estimasi === 'langsung_ambil' ? 'Langsung Ambil' : '7 Hari Kerja'
}

const formatLevel = (level) => {
  return level === 'super_admin' ? 'Super Admin' : 
         level === 'kasir' ? 'Kasir' : 'User'
}

const navigateTo = (path) => {
  router.push(path)
}

const clearSearch = () => {
  searchQuery.value = ''
}

// Audio Functions
const playBeepSound = () => {
  if (process.client) {
    try {
      const audioContext = new (window.AudioContext || window.webkitAudioContext)()
      const oscillator = audioContext.createOscillator()
      const gainNode = audioContext.createGain()
      
      oscillator.connect(gainNode)
      gainNode.connect(audioContext.destination)
      
      oscillator.frequency.value = 800
      oscillator.type = 'sine'
      
      gainNode.gain.setValueAtTime(0.3, audioContext.currentTime)
      gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1)
      
      oscillator.start(audioContext.currentTime)
      oscillator.stop(audioContext.currentTime + 0.1)
    } catch (e) {
      console.warn('Audio not supported')
    }
  }
}

const playErrorSound = () => {
  if (process.client) {
    try {
      const audioContext = new (window.AudioContext || window.webkitAudioContext)()
      const oscillator = audioContext.createOscillator()
      const gainNode = audioContext.createGain()
      
      oscillator.connect(gainNode)
      gainNode.connect(audioContext.destination)
      
      oscillator.frequency.value = 400
      oscillator.type = 'sine'
      
      gainNode.gain.setValueAtTime(0.3, audioContext.currentTime)
      gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3)
      
      oscillator.start(audioContext.currentTime)
      oscillator.stop(audioContext.currentTime + 0.3)
    } catch (e) {
      console.warn('Audio not supported')
    }
  }
}

// Load Data
const loadData = async () => {
  try {
    loading.value = true
    
    // Load products
    const productsRes = await $fetch('/api/produk', {
      baseURL: 'http://localhost:8080',
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
    })
    
    if (productsRes.success) {
      products.value = productsRes.data || []
    } else {
      console.error('Failed to load products:', productsRes.message)
      products.value = []
    }
    
    // Load categories
    const categoriesRes = await $fetch('/api/kategori', {
      baseURL: 'http://localhost:8080',
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      }
    })
    
    if (categoriesRes.success) {
      categories.value = categoriesRes.data || []
    } else {
      console.error('Failed to load categories:', categoriesRes.message)
      categories.value = []
    }
    
  } catch (error) {
    console.error('Error loading data:', error)
    showNotificationMessage('Gagal memuat data produk', 'error')
    loadSampleData()
  } finally {
    loading.value = false
  }
}

// Load sample data if API fails
const loadSampleData = () => {
  // Sample categories
  categories.value = [
    { id: 1, kategori: 'Alat Tulis' },
    { id: 2, kategori: 'Buku' },
    { id: 3, kategori: 'Seragam' },
    { id: 4, kategori: 'Alat Praktikum' }
  ]
  
  // Sample products (termasuk produk PO)
  products.value = [
    {
      id_produk: 1,
      nama_produk: 'Buku Tulis Sinar Dunia',
      harga_jual: '5000',
      modal: '3000',
      keuntungan: '2000',
      stok: 50,
      ketersediaan: 'tersedia',
      fid_kategori: 2,
      estimasi: 'langsung_ambil'
    },
    {
      id_produk: 2,
      nama_produk: 'Pulpen Standard',
      harga_jual: '3000',
      modal: '1500',
      keuntungan: '1500',
      stok: 100,
      ketersediaan: 'tersedia',
      fid_kategori: 1,
      estimasi: 'langsung_ambil'
    },
    {
      id_produk: 3,
      nama_produk: 'Penggaris 30cm',
      harga_jual: '4000',
      modal: '2000',
      keuntungan: '2000',
      stok: 30,
      ketersediaan: 'tersedia',
      fid_kategori: 1,
      estimasi: 'langsung_ambil'
    },
    {
      id_produk: 4,
      nama_produk: 'Penghapus',
      harga_jual: '2000',
      modal: '1000',
      keuntungan: '1000',
      stok: 80,
      ketersediaan: 'tersedia',
      fid_kategori: 1,
      estimasi: 'langsung_ambil'
    },
    // Contoh produk Pre-Order
    {
      id_produk: 5,
      nama_produk: 'Seragam Olahraga (Pre-Order)',
      harga_jual: '150000',
      modal: '100000',
      keuntungan: '50000',
      stok: 0,
      ketersediaan: 'tidak_tersedia',
      fid_kategori: 3,
      estimasi: '7_hari_kerja'
    },
    {
      id_produk: 6,
      nama_produk: 'Buku Paket K13 (Pre-Order)',
      harga_jual: '75000',
      modal: '50000',
      keuntungan: '25000',
      stok: 0,
      ketersediaan: 'tidak_tersedia',
      fid_kategori: 2,
      estimasi: '7_hari_kerja'
    }
  ]
}

// Notification Functions
const showNotificationMessage = (message, type = 'success') => {
  notificationMessage.value = message
  notificationType.value = type
  showNotification.value = true
  
  setTimeout(() => {
    closeNotification()
  }, 3000)
}

const closeNotification = () => {
  showNotification.value = false
}

// Load user info
const loadUserInfo = () => {
  if (process.client) {
    const savedUser = localStorage.getItem('admin_user')
    if (savedUser) {
      try {
        const userData = JSON.parse(savedUser)
        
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
        
        if (!userInfo.value.id) {
          userInfo.value.id = 1
        }
        
      } catch (e) {
        console.error('Error parsing user data:', e)
        userInfo.value = { id: 1, username: 'Kasir', level: 'kasir' }
      }
    } else {
      userInfo.value = { id: 1, username: 'Kasir', level: 'kasir' }
    }
  }
}

// Lifecycle Hooks
onMounted(() => {
  loadUserInfo()
  loadData()
  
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
    
    // Cek scan dari produk.vue saat pertama load
    checkForScannedProduct()
    
    // Setup scanner listener
    document.addEventListener('keydown', handleKeyDown, true)
    
    // Setup interval untuk cek scan dari produk.vue
    const scanCheckInterval = setInterval(() => {
      checkForScannedProduct()
    }, 1000)
    
    // Focus search input
    setTimeout(() => {
      if (searchInput.value) {
        searchInput.value.focus()
      }
    }, 500)
    
    // Cleanup interval on unmount
    onUnmounted(() => {
      clearInterval(scanCheckInterval)
    })
  }
})

onUnmounted(() => {
  if (process.client) {
    document.removeEventListener('keydown', handleKeyDown, true)
    
    if (scannerTimeout.value) {
      clearTimeout(scannerTimeout.value)
    }
  }
})
</script>

<style scoped>
/* CSS UTAMA - Tambahkan style baru untuk estimasi */
.estimasi-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 8px;
  background: #e7f1ff;
  color: #0d6efd;
  border-radius: 4px;
  font-size: 0.7rem;
  font-weight: 500;
  margin-top: 4px;
}

.estimasi-badge.preorder {
  background: #fff3cd;
  color: #664d03;
}

.preorder-label {
  font-size: 0.65rem;
  margin-left: 2px;
}

.item-estimasi {
  margin-top: 4px;
}

.badge.small {
  font-size: 0.65rem;
  padding: 2px 4px;
  margin-left: 4px;
}

/* CSS lainnya tetap sama seperti sebelumnya */
.simple-sidebar {
  width: 250px;
  background: #f8f9fa;
  border-right: 1px solid #dee2e6;
  display: flex;
  flex-direction: column;
  flex-shrink: 0;
}

.sidebar-header {
  padding: 1.5rem;
  border-bottom: 1px solid #dee2e6;
}

.sidebar-header h3 {
  margin: 0;
  color: #333;
  font-size: 1.25rem;
  font-weight: 600;
}

.sidebar-menu {
  flex: 1;
  padding: 1rem 0;
}

.menu-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.875rem 1.5rem;
  background: none;
  border: none;
  color: #495057;
  cursor: pointer;
  transition: all 0.2s;
  text-align: left;
}

.menu-item:hover {
  background: #e9ecef;
}

.menu-item.active {
  background: #0d6efd;
  color: white;
}

.menu-icon {
  font-size: 1.25rem;
  width: 24px;
  text-align: center;
}

.menu-text {
  font-size: 0.875rem;
  font-weight: 500;
}

/* Layout Utama */
.kasir-page {
  display: flex;
  min-height: 100vh;
  background: #f8f9fa;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.main-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

/* Header */
.content-header {
  background: white;
  padding: 1rem 1.5rem;
  border-bottom: 1px solid #dee2e6;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.page-title {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 600;
  color: #333;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.cart-summary-header {
  background: #f8f9fa;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  border: 1px solid #dee2e6;
}

.cart-summary-text {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 500;
  color: #495057;
}

.cart-icon {
  font-size: 1.25rem;
}

.cart-count {
  color: #0d6efd;
  background: #e7f1ff;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
  font-size: 0.875rem;
}

.cart-total {
  color: #198754;
  font-weight: 600;
}

.user-profile {
  padding: 0.5rem 1rem;
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  border-radius: 6px;
}

.user-name {
  font-weight: 500;
  color: #333;
}

.user-level {
  font-size: 0.75rem;
  color: #6c757d;
  margin-left: 0.5rem;
}

/* Page Content */
.page-content {
  flex: 1;
  padding: 1.5rem;
  overflow-y: auto;
}

.transaction-section {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.5rem;
  height: 100%;
}

/* Product Selection */
.product-selection {
  background: white;
  border-radius: 8px;
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  border: 1px solid #dee2e6;
  height: 100%;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1rem;
}

.section-header h3 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 600;
  color: #333;
}

/* Buttons */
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

.btn-sm {
  padding: 0.25rem 0.5rem;
  font-size: 0.75rem;
}

.btn-outline {
  background: white;
  border-color: #dee2e6;
  color: #495057;
}

.btn-outline:hover {
  background: #f8f9fa;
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

.btn-danger {
  background: #dc3545;
  border-color: #dc3545;
  color: white;
}

.btn-danger:hover {
  background: #bb2d3b;
  border-color: #b02a37;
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

.btn-block {
  display: block;
  width: 100%;
}

.btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Manual Input */
.manual-input-section {
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  border-radius: 6px;
  margin-bottom: 1rem;
}

.manual-input-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.75rem 1rem;
  background: #e9ecef;
  border-bottom: 1px solid #dee2e6;
}

.manual-input-header h4 {
  margin: 0;
  font-size: 0.875rem;
  font-weight: 600;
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

.manual-input-content {
  padding: 1rem;
}

/* Form Inputs */
.input-field {
  width: 100%;
  padding: 0.5rem 0.75rem;
  border: 1px solid #ced4da;
  border-radius: 6px;
  font-size: 0.875rem;
  transition: border-color 0.2s;
}

.input-field:focus {
  outline: none;
  border-color: #86b7fe;
  box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}

.search-box {
  position: relative;
  margin-bottom: 1rem;
}

.search-icon {
  position: absolute;
  left: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  color: #6c757d;
}

.search-input {
  width: 100%;
  padding: 0.5rem 0.75rem 0.5rem 2.25rem;
  border: 1px solid #ced4da;
  border-radius: 6px;
  font-size: 0.875rem;
}

.search-clear {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  cursor: pointer;
  color: #6c757d;
}

/* Products List */
.products-list {
  flex: 1;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.product-item {
  background: white;
  border: 1px solid #dee2e6;
  border-radius: 6px;
  padding: 1rem;
  cursor: pointer;
  transition: all 0.2s;
}

.product-item:hover:not(.disabled) {
  border-color: #86b7fe;
  box-shadow: 0 0 0 1px #86b7fe;
}

.product-item.disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.product-item-main {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
}

.product-name {
  margin: 0 0 0.5rem 0;
  font-size: 0.875rem;
  font-weight: 600;
  color: #333;
}

.product-details {
  display: flex;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.product-code {
  font-size: 0.75rem;
  color: #6c757d;
}

.product-category {
  font-size: 0.75rem;
  color: #6c757d;
}

.product-price {
  font-weight: 600;
  color: #333;
  font-size: 0.875rem;
  margin-bottom: 0.5rem;
}

/* Badges */
.badge {
  display: inline-block;
  padding: 0.25rem 0.5rem;
  font-size: 0.75rem;
  font-weight: 600;
  border-radius: 4px;
}

.badge-success {
  background: #d1e7dd;
  color: #0f5132;
}

.badge-danger {
  background: #f8d7da;
  color: #842029;
}

.badge-warning {
  background: #fff3cd;
  color: #664d03;
}

/* Empty States */
.empty-state, .empty-cart, .loading-state {
  text-align: center;
  padding: 2rem 1rem;
  color: #6c757d;
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
}

.empty-icon {
  font-size: 2rem;
  margin-bottom: 1rem;
  opacity: 0.5;
}

.spinner {
  width: 2rem;
  height: 2rem;
  border: 2px solid #dee2e6;
  border-top: 2px solid #0d6efd;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 1rem;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Cart Section */
.cart-section {
  background: white;
  border-radius: 8px;
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  border: 1px solid #dee2e6;
  height: 100%;
}

.cart-actions {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.cart-total-display {
  background: #f8f9fa;
  padding: 0.5rem 1rem;
  border-radius: 6px;
  border: 1px solid #dee2e6;
}

.total-label {
  font-size: 0.875rem;
  color: #6c757d;
}

.total-amount {
  font-weight: 600;
  color: #333;
  margin-left: 0.5rem;
}

.cart-items {
  flex: 1;
  overflow-y: auto;
  margin: 1rem 0;
}

.cart-item {
  padding: 1rem;
  border-bottom: 1px solid #dee2e6;
}

.cart-item:last-child {
  border-bottom: none;
}

.cart-item-main {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
}

.item-name {
  margin: 0 0 0.5rem 0;
  font-size: 0.875rem;
  font-weight: 600;
  color: #333;
}

.item-details {
  display: flex;
  gap: 1rem;
}

.item-code, .item-price {
  font-size: 0.75rem;
  color: #6c757d;
}

.item-total {
  font-weight: 600;
  color: #333;
  font-size: 0.875rem;
  margin-bottom: 0.5rem;
}

.item-actions {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.quantity {
  min-width: 2rem;
  text-align: center;
  font-weight: 600;
}

/* Cart Summary */
.cart-summary {
  border-top: 1px solid #dee2e6;
  padding-top: 1rem;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 0.5rem;
  color: #495057;
}

.summary-row.total {
  border-top: 1px solid #dee2e6;
  padding-top: 0.5rem;
  margin-top: 0.5rem;
  font-weight: 600;
  color: #333;
}

/* Modal */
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

.modal-body {
  padding: 1.5rem;
}

.modal-footer {
  display: flex;
  gap: 0.5rem;
  padding: 1rem 1.5rem;
  border-top: 1px solid #dee2e6;
  justify-content: flex-end;
}

/* Payment Modal */
.payment-items {
  max-height: 200px;
  overflow-y: auto;
  margin-bottom: 1rem;
}

.payment-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 0;
  border-bottom: 1px solid #dee2e6;
}

.payment-item:last-child {
  border-bottom: none;
}

.payment-item-left {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.item-name {
  font-weight: 500;
  color: #333;
}

.item-quantity {
  font-size: 0.75rem;
  color: #6c757d;
}

.payment-totals {
  background: #f8f9fa;
  padding: 1rem;
  border-radius: 6px;
  border: 1px solid #dee2e6;
  margin-bottom: 1rem;
}

.payment-methods {
  display: flex;
  gap: 0.5rem;
  margin-bottom: 1rem;
}

.method-btn {
  flex: 1;
  padding: 1rem;
  background: #f8f9fa;
  border: 1px solid #dee2e6;
  border-radius: 6px;
  cursor: pointer;
}

.method-btn.active {
  background: #e7f1ff;
  border-color: #86b7fe;
  color: #0d6efd;
}

.form-group {
  margin-bottom: 1rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.25rem;
  font-weight: 500;
  color: #333;
}

.quick-amounts {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
  margin-bottom: 1rem;
}

.amount-btn {
  padding: 0.5rem;
  background: white;
  border: 1px solid #dee2e6;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.75rem;
}

.change-section {
  background: #f8f9fa;
  padding: 1rem;
  border-radius: 6px;
  border: 1px solid #dee2e6;
}

.change-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 0.5rem;
}

.text-danger {
  color: #dc3545;
}

.info-box {
  background: #e7f1ff;
  padding: 1rem;
  border-radius: 6px;
  border: 1px solid #86b7fe;
}

/* Invoice Modal */
.invoice-modal {
  max-width: 600px;
}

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

/* Notification */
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
  justify-content: space-between;
  gap: 1rem;
}

.notification-text {
  flex: 1;
  font-weight: 500;
}

/* Scanner Indicator */
.scanner-indicator {
  position: fixed;
  bottom: 1rem;
  left: 1rem;
  background: white;
  border: 1px solid #dee2e6;
  border-radius: 6px;
  padding: 0.5rem 1rem;
  box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
  z-index: 3000;
}

.scanner-indicator-content {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.scanner-indicator-icon {
  font-size: 1rem;
  animation: pulse 1s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

.scanner-indicator-text {
  font-size: 0.875rem;
  font-weight: 500;
  color: #333;
}

/* Responsive */
@media (max-width: 1024px) {
  .transaction-section {
    grid-template-columns: 1fr;
    height: auto;
  }
  
  .product-selection, .cart-section {
    height: 400px;
  }
}

@media (max-width: 768px) {
  .simple-sidebar {
    width: 70px;
  }
  
  .sidebar-header h3,
  .menu-text {
    display: none;
  }
  
  .menu-item {
    justify-content: center;
    padding: 1rem;
  }
  
  .menu-icon {
    margin: 0;
  }
  
  .page-title {
    font-size: 1.25rem;
  }
  
  .modal-footer {
    flex-direction: column;
  }
  
  .btn {
    width: 100%;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 1rem;
  }
  
  .content-header {
    flex-direction: column;
    gap: 1rem;
    text-align: center;
  }
  
  .cart-item-main, .product-item-main {
    flex-direction: column;
  }
  
  .cart-actions {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>