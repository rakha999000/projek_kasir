<template>
  <div class="kasir-page">
    <!-- Header -->
    <header class="content-header">
      <div class="header-left">
        <button class="sidebar-toggle" @click="toggleSidebar">
          <span class="toggle-icon">☰</span>
        </button>
        <h1 class="page-title">📦 Produk</h1>
      </div>
      <div class="header-right">
        <!-- Cart Icon -->
        <button @click="navigateTo('/kasir/transaksi')" class="cart-icon-btn">
          <span class="cart-icon">🛒</span>
          <span v-if="cartItems.length > 0" class="cart-badge">{{ cartItems.length }}</span>
        </button>
        
        <!-- User Profile -->
        <div class="user-profile-dropdown">
          <button class="user-profile-trigger" @click="toggleUserDropdown">
            <div class="user-avatar">
              <img 
                v-if="userInfo?.gambar" 
                :src="getAdminPhoto(userInfo.gambar)" 
                :alt="userInfo.username"
                class="avatar-image"
                @error="handleAvatarError"
              />
              <span v-else class="avatar-initials">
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
            
            <button @click="navigateToProfile" class="dropdown-item">
              <span class="item-icon">👤</span>
              <span class="item-text">Edit Profil</span>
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

    <div class="main-container">
      <!-- Sidebar -->
      <aside class="sidebar" :class="{ 'sidebar-collapsed': !sidebarOpen }">
        <nav class="sidebar-nav">
          <button 
            v-for="item in menuItems" 
            :key="item.id"
            @click="navigateTo(item.path)"
            :class="['sidebar-btn', { 'active': $route.path === item.path }]"
          >
            <span class="sidebar-icon">{{ item.icon }}</span>
            <span class="sidebar-text" v-if="sidebarOpen">{{ item.name }}</span>
          </button>
        </nav>
        
        <!-- Sidebar Toggle Button -->
        <button class="sidebar-collapse-btn" @click="toggleSidebar">
          <span class="collapse-icon">{{ sidebarOpen ? '‹' : '›' }}</span>
        </button>
      </aside>

      <!-- Main Content -->
      <main class="main-content" :class="{ 'content-expanded': !sidebarOpen }">
        <!-- Action Bar -->
        <div class="action-bar">
          <div class="action-left">
            <button @click="openAddProduct" class="add-btn">
              <span class="btn-icon">+</span>
              Tambah Produk
            </button>
            <button @click="showScannerGuide" class="scanner-guide-btn">
              <span class="btn-icon">📡</span>
              Panduan Scanner
            </button>
          </div>
          <div class="action-right">
            <div class="search-box">
              <div class="search-icon">🔍</div>
              <input 
                type="text" 
                v-model="searchQuery"
                placeholder="Cari produk..."
                class="search-input"
                @input="handleSearch"
                ref="searchInput"
              />
              <div v-if="searchQuery" class="search-clear" @click="clearSearch">
                ✕
              </div>
            </div>
          </div>
        </div>
        
        <!-- Kategori Filter -->
        <div class="category-filter-section">
          <h3>Kategori Produk</h3>
          <div class="category-filter">
            <select v-model="selectedCategory" class="category-dropdown" @change="handleCategoryChange">
              <option value="">Semua Produk</option>
              <option v-for="category in categories" :key="category.id" :value="category.id">
                {{ category.kategori }}
              </option>
            </select>
          </div>
        </div>
        
        <!-- Products Grid -->
        <div class="products-section">
          <!-- Section Header with Pagination Info -->
          <div class="section-header">
            <h3>📦 Daftar Produk</h3>
            <p class="section-subtitle">
              {{ displayedProducts.length }} produk ditemukan
              <span v-if="totalPages > 1" class="pagination-info-mini">
                (Halaman {{ currentPage }} dari {{ totalPages }})
              </span>
            </p>
          </div>

          <div class="products-grid">
            <!-- Products -->
            <div 
              v-for="product in paginatedProducts" 
              :key="product.id_produk"
              class="product-card"
            >
              <!-- Product Header -->
              <div class="product-header">
                <div class="product-image" @click="openPesanModal(product)">
                  <img :src="getProductImage(product.gambar)" :alt="product.nama_produk" 
                       @error="handleImageError" />
                  <div class="product-badge">
                    <!-- Status Badge - Pre-Order atau Stok -->
                    <span v-if="product.ketersediaan === 'tidak_tersedia'" class="stock-count preorder">
                      Pre-Order
                    </span>
                    <span v-else class="stock-count" :class="getStockClass(product.stok)">
                      {{ product.stok }} stok
                    </span>
                  </div>
                </div>
                <div class="product-actions">
                  <button @click.stop="editProduct(product)" class="action-btn edit" title="Edit">
                    <span class="action-icon">✏️</span>
                  </button>
                  <button @click.stop="deleteProduct(product.id_produk)" class="action-btn delete" title="Hapus">
                    <span class="action-icon">🗑️</span>
                  </button>
                </div>
              </div>
              
              <!-- Product Info -->
              <div class="product-info">
                <h3 class="product-name" @click="openPesanModal(product)">
                  {{ product.nama_produk }}
                </h3>
                <div class="product-code-display">
                  <span class="code-label">KODE:</span>
                  <span class="code-value">{{ product.id_produk }}</span>
                </div>
                <p class="product-category">{{ getCategoryName(product.fid_kategori) }}</p>
                <p class="product-price">{{ formatCurrency(parseFloat(product.harga_jual || 0)) }}</p>
                <p class="product-estimasi">⏱️ {{ getEstimasiText(product.estimasi) }}</p>

                <div class="product-description" v-if="product.deskripsi">
                  <span class="description-icon">📝</span>
                  <p class="description-text">{{ product.deskripsi }}</p>
                </div>

                <div class="product-status" :class="getStatusClass(product)">
                  {{ getStatusText(product) }}
                </div>
              </div>

              <!-- Product Footer - PO TETAP BISA DIPESAN MESKI STOK 0 -->
              <div class="product-footer">
                <button 
                  @click="openPesanModal(product)" 
                  class="pesan-btn"
                  :disabled="product.ketersediaan === 'tersedia' && product.stok === 0"
                >
                  <span class="pesan-icon">🛒</span>
                  {{ product.ketersediaan === 'tidak_tersedia' ? 'Pre-Order' : 'Pesan' }}
                </button>
              </div>

              <div class="product-hover-effect"></div>
            </div>
            
            <!-- Add Product Card -->
            <div class="product-card add-card" @click="openAddProduct">
              <div class="add-card-content">
                <div class="add-icon">+</div>
                <h3>Tambah Produk Baru</h3>
                <p>Klik untuk menambah produk baru</p>
              </div>
              <div class="add-card-hover"></div>
            </div>
          </div>

          <!-- PAGINATION CONTROLS -->
          <div v-if="totalPages > 1" class="pagination-wrapper">
            <div class="pagination-container">
              <div class="pagination-info-display">
                <span class="pagination-text">
                  Menampilkan {{ startItem + 1 }}-{{ endItem }} dari {{ displayedProducts.length }} produk
                </span>
              </div>
              
              <div class="pagination-controls">
                <button 
                  @click="prevPage" 
                  :disabled="currentPage === 1"
                  class="pagination-nav-btn prev-btn"
                  title="Halaman sebelumnya"
                >
                  <span class="nav-icon">←</span>
                  Sebelumnya
                </button>
                
                <div class="pagination-numbers">
                  <button 
                    v-for="page in visiblePages" 
                    :key="page"
                    @click="goToPage(page)"
                    :class="['page-btn', { active: page === currentPage }]"
                  >
                    {{ page }}
                  </button>
                  
                  <span v-if="showEllipsis" class="page-ellipsis">...</span>
                </div>
                
                <button 
                  @click="nextPage" 
                  :disabled="currentPage === totalPages"
                  class="pagination-nav-btn next-btn"
                  title="Halaman berikutnya"
                >
                  Berikutnya
                  <span class="nav-icon">→</span>
                </button>
              </div>
              
              <div class="pagination-jump">
                <span class="jump-label">Lompat ke:</span>
                <input 
                  type="number" 
                  v-model.number="jumpPage"
                  min="1"
                  :max="totalPages"
                  @keyup.enter="jumpToPage"
                  class="jump-input"
                  placeholder="Halaman"
                />
                <button @click="jumpToPage" class="jump-go-btn">
                  Go
                </button>
              </div>
            </div>
          </div>

          <!-- Empty State -->
          <div v-if="displayedProducts.length === 0 && !loading" class="empty-state">
            <div class="empty-illustration">
              <div class="empty-icon">📦</div>
              <h3>Tidak ada produk ditemukan</h3>
              <p v-if="searchQuery">Coba ubah kata kunci pencarian Anda</p>
              <p v-else>Mulai dengan menambahkan produk pertama Anda</p>
              <button @click="openAddProduct" class="empty-action-btn">
                + Tambah Produk Pertama
              </button>
            </div>
          </div>

          <!-- Loading State -->
          <div v-if="loading" class="loading-state">
            <div class="loading-content">
              <div class="loading-spinner"></div>
              <p>Memuat data produk...</p>
            </div>
          </div>
        </div>
      </main>
    </div>

    <!-- STEP 1: Modal Pilih Jumlah - PO BISA DIPESAN (TANPA INFO STOK) -->
    <div v-if="showPesanModal" class="modal-overlay">
      <div class="modal-content pesan-modal">
        <div class="modal-header">
          <h3>🛒 Pesan Produk</h3>
          <button @click="closePesanModal" class="close-button">×</button>
        </div>
        
        <div class="modal-body">
          <div v-if="selectedProduct" class="pesan-content">
            <!-- Product Info -->
            <div class="product-pesan-info">
              <h4 class="product-pesan-name">{{ selectedProduct.nama_produk }}</h4>
              <div class="product-pesan-details">
                <div class="pesan-detail-row">
                  <span class="detail-label">Kode:</span>
                  <span class="detail-value code">{{ selectedProduct.id_produk }}</span>
                </div>
                <div class="pesan-detail-row">
                  <span class="detail-label">Harga:</span>
                  <span class="detail-value price">{{ formatCurrency(parseFloat(selectedProduct.harga_jual || 0)) }}</span>
                </div>
                <!-- TAMPILKAN STOK HANYA UNTUK PRODUK TERSEDIA -->
                <div v-if="selectedProduct.ketersediaan === 'tersedia'" class="pesan-detail-row">
                  <span class="detail-label">Stok Tersedia:</span>
                  <span class="detail-value stock" :class="getStockClass(selectedProduct.stok)">
                    {{ selectedProduct.stok }} unit
                  </span>
                </div>
                <div class="pesan-detail-row">
                  <span class="detail-label">Status:</span>
                  <span class="detail-value status" :class="getStatusClass(selectedProduct)">
                    {{ getStatusText(selectedProduct) }}
                  </span>
                </div>
                <!-- Estimasi Product -->
                <div class="pesan-detail-row">
                  <span class="detail-label">Estimasi:</span>
                  <span class="detail-value estimasi">
                    {{ getEstimasiText(selectedProduct.estimasi) }}
                  </span>
                </div>
              </div>
            </div>

            <!-- PILIHAN ESTIMASI UNTUK PRODUK TERSEDIA -->
            <div v-if="selectedProduct.ketersediaan === 'tersedia'" class="estimasi-selection-section">
              <div class="estimasi-header">
                <h5>⏱️ Pilih Estimasi Pengambilan</h5>
              </div>
              <div class="estimasi-options">
                <label class="estimasi-option">
                  <input 
                    type="radio" 
                    v-model="selectedEstimasi" 
                    value="langsung_ambil"
                  />
                  <div class="estimasi-option-content">
                    <span class="estimasi-label">Langsung Ambil</span>
                    <span class="estimasi-desc">Produk bisa diambil langsung setelah pesan</span>
                  </div>
                </label>
                <label class="estimasi-option">
                  <input 
                    type="radio" 
                    v-model="selectedEstimasi" 
                    value="7_hari_kerja"
                  />
                  <div class="estimasi-option-content">
                    <span class="estimasi-label">7 Hari Kerja</span>
                    <span class="estimasi-desc">Produk tersedia dalam 7 hari kerja</span>
                  </div>
                </label>
              </div>
            </div>

            <!-- INFO UNTUK PRE-ORDER (TETAP BISA DIPESAN - TANPA INFO STOK) -->
            <div v-if="selectedProduct.ketersediaan === 'tidak_tersedia'" class="estimasi-info preorder-info">
              <div class="info-icon">⏱️</div>
              <div class="info-content">
                <strong>Estimasi Pre-Order: 7 Hari Kerja</strong>
                <p>Produk pre-order akan tersedia dalam 7 hari kerja setelah pemesanan</p>
                <p class="stock-info unlimited">Jumlah tidak terbatas</p>
              </div>
            </div>

            <!-- Quantity Selection - UNTUK PO TIDAK ADA BATASAN MAKS -->
            <div class="quantity-selection-section">
              <div class="quantity-header">
                <h5>Pilih Jumlah</h5>
                <span v-if="selectedProduct.ketersediaan === 'tersedia'" class="max-quantity">
                  Maks: {{ selectedProduct.stok }}
                </span>
                <span v-else class="max-quantity preorder">
                  Tidak Terbatas
                </span>
              </div>
              
              <div class="quantity-controls-large">
                <button @click="decreasePesanQuantity" class="qty-btn-large minus" :disabled="pesanQuantity <= 1">−</button>
                <div class="quantity-display-large">
                  <input 
                    type="number" 
                    v-model.number="pesanQuantity"
                    min="1"
                    :max="selectedProduct.ketersediaan === 'tersedia' ? selectedProduct.stok : 999999"
                    class="quantity-input-large"
                    @change="validatePesanQuantity"
                  />
                  <span class="quantity-unit">pcs</span>
                </div>
                <button @click="increasePesanQuantity" class="qty-btn-large plus" 
                  :disabled="selectedProduct.ketersediaan === 'tersedia' && pesanQuantity >= selectedProduct.stok"
                >+</button>
              </div>
              
              <div class="quantity-preview">
                <div class="preview-row">
                  <span>Jumlah:</span>
                  <span>{{ pesanQuantity }} pcs</span>
                </div>
                <div class="preview-row">
                  <span>Harga Satuan:</span>
                  <span>{{ formatCurrency(parseFloat(selectedProduct.harga_jual || 0)) }}</span>
                </div>
                <div class="preview-row">
                  <span>Estimasi:</span>
                  <span class="estimasi-value">{{ getEstimasiText(selectedEstimasi || selectedProduct.estimasi) }}</span>
                </div>
                <div class="preview-row total">
                  <strong>Subtotal:</strong>
                  <strong class="subtotal-amount">{{ formatCurrency(parseFloat(selectedProduct.harga_jual || 0) * pesanQuantity) }}</strong>
                </div>
              </div>
            </div>

            <!-- Scanner Hint -->
            <div class="scanner-hint-section">
              <div class="scanner-hint-content">
                <span class="hint-icon">📡</span>
                <div class="hint-text">
                  <p><strong>Tips Scanner:</strong></p>
                  <p>Setelah klik "Selanjutnya", scanner akan aktif dan Anda bisa scan barcode untuk menambah ke keranjang secara otomatis.</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closePesanModal" class="cancel-btn">
            Batal
          </button>
          <button 
            @click="proceedToScanner" 
            class="next-btn"
            :disabled="pesanQuantity < 1"
          >
            <span class="next-icon">➡️</span>
            Selanjutnya
          </button>
        </div>
      </div>
    </div>

    <!-- STEP 2: Modal Scanner -->
    <div v-if="showScannerModal" class="modal-overlay">
      <div class="modal-content scanner-modal">
        <div class="modal-header">
          <h3>📡 Scan Barcode</h3>
          <button @click="closeScannerModal" class="close-button">×</button>
        </div>
        
        <div class="modal-body">
          <div class="scanner-content">
            <!-- Product Summary -->
            <div class="product-scanner-summary">
              <div class="scanner-summary-row">
                <span class="summary-label">Produk:</span>
                <span class="summary-value">{{ scannerProduct?.nama_produk }}</span>
              </div>
              <div class="scanner-summary-row">
                <span class="summary-label">Jumlah:</span>
                <span class="summary-value">{{ scannerQuantity }} pcs</span>
              </div>
              <div class="scanner-summary-row">
                <span class="summary-label">Estimasi:</span>
                <span class="summary-value estimasi">{{ getEstimasiText(scannerProduct?.estimasi_dipesan || scannerProduct?.estimasi) }}</span>
              </div>
              <div class="scanner-summary-row">
                <span class="summary-label">Total:</span>
                <span class="summary-value price">{{ formatCurrency(parseFloat(scannerProduct?.harga_jual || 0) * scannerQuantity) }}</span>
              </div>
            </div>

            <!-- Barcode Display -->
            <div class="barcode-display-section">
              <div class="barcode-header">
                <h4 class="barcode-title">
                  <span class="barcode-icon">📟</span>
                  SCAN BARCODE BERIKUT
                </h4>
                <div class="scanner-status-badge active">
                  <span class="scanner-dot-small"></span>
                  SCANNER AKTIF
                </div>
              </div>
              
              <div class="barcode-display-container">
                <canvas :id="'barcode-scanner-' + scannerProduct?.id_produk" class="barcode-canvas-scanner"></canvas>
              </div>
              
              <div class="barcode-info">
                <div class="barcode-info-row">
                  <span class="barcode-label">Kode Produk:</span>
                  <span class="barcode-value code">{{ scannerProduct?.id_produk }}</span>
                </div>
                <div class="barcode-info-row">
                  <span class="barcode-label">Nama:</span>
                  <span class="barcode-value">{{ scannerProduct?.nama_produk }}</span>
                </div>
                <div class="barcode-info-row">
                  <span class="barcode-label">Estimasi:</span>
                  <span class="barcode-value estimasi">{{ getEstimasiText(scannerProduct?.estimasi_dipesan || scannerProduct?.estimasi) }}</span>
                </div>
              </div>
            </div>

            <!-- Scanner Instructions -->
            <div class="scanner-instructions">
              <div class="instructions-header">
                <span class="instructions-icon">💡</span>
                <h5>Cara Penggunaan:</h5>
              </div>
              <div class="instructions-steps">
                <div class="instruction-step">
                  <span class="step-number">1</span>
                  <p>Arahkan scanner ke barcode di atas</p>
                </div>
                <div class="instruction-step">
                  <span class="step-number">2</span>
                  <p>Tunggu suara "beep" konfirmasi</p>
                </div>
                <div class="instruction-step">
                  <span class="step-number">3</span>
                  <p>Produk akan otomatis masuk ke keranjang</p>
                </div>
              </div>
            </div>

            <!-- Alternative Methods -->
            <div class="alternative-methods">
              <button @click="confirmWithoutScan" class="manual-confirm-btn">
                <span class="manual-icon">✅</span>
                Konfirmasi Tanpa Scan
              </button>
              <button @click="changeQuantity" class="change-quantity-btn">
                <span class="change-icon">✏️</span>
                Ubah Jumlah
              </button>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="backToPesanModal" class="back-btn">
            <span class="back-icon">⬅️</span>
            Kembali
          </button>
          <button @click="closeScannerModal" class="close-scanner-btn">
            Tutup
          </button>
        </div>
      </div>
    </div>

    <!-- Add/Edit Product Modal -->
    <div v-if="showProductModal" class="modal-overlay">
      <div class="modal-content product-modal">
        <!-- Header -->
        <div class="modal-header">
          <div class="modal-header-content">
            <h3>{{ isEditingProduct ? '✏️ Edit Produk' : '➕ Tambah Produk' }}</h3>
            <p>{{ isEditingProduct ? 'Perbarui informasi produk' : 'Isi detail produk baru' }}</p>
          </div>
          <button @click="closeProductModal" class="close-button">×</button>
        </div>

        <!-- Body -->
        <div class="modal-body">
          <form @submit.prevent="saveProduct" class="product-form-simple">
            <!-- Gambar -->
            <div class="form-section-simple">
              <label class="form-label-simple">Gambar Produk (Opsional)</label>
              <div class="image-upload-simple">
                <div 
                  class="image-dropzone-simple"
                  :class="{ 'has-image': filePreview }"
                  @click="triggerFileInput"
                >
                  <div v-if="!filePreview" class="upload-placeholder-simple">
                    <span class="upload-icon-simple">📷</span>
                    <p>Klik untuk upload</p>
                    <small>JPG, PNG (max 2MB)</small>
                  </div>
                  <img v-else :src="filePreview" alt="Preview" class="image-preview-simple" />
                </div>
                <input type="file" ref="fileInput" @change="handleFileSelect" accept="image/*" class="file-input-hidden" />
              </div>
            </div>

            <!-- Nama Produk -->
            <div class="form-section-simple">
              <label class="form-label-simple">Nama Produk *</label>
              <input 
                type="text" 
                v-model="productForm.nama_produk"
                placeholder="Contoh: Susu Frisian Flag"
                class="form-input-simple"
                :class="{ 'error': productErrors.nama_produk }"
              />
              <div v-if="productErrors.nama_produk" class="error-message-simple">{{ productErrors.nama_produk }}</div>
            </div>

            <!-- Kategori & Stok -->
            <div class="form-row-simple">
              <div class="form-section-simple">
                <label class="form-label-simple">Kategori *</label>
                <select 
                  v-model="productForm.fid_kategori"
                  class="form-select-simple"
                  :class="{ 'error': productErrors.fid_kategori }"
                >
                  <option value="">Pilih Kategori</option>
                  <option v-for="category in categories" :key="category.id" :value="category.id">
                    {{ category.kategori }}
                  </option>
                </select>
                <div v-if="productErrors.fid_kategori" class="error-message-simple">{{ productErrors.fid_kategori }}</div>
              </div>

              <div class="form-section-simple">
                <label class="form-label-simple">Stok *</label>
                <input 
                  type="number" 
                  v-model.number="productForm.stok"
                  placeholder="0"
                  min="0"
                  class="form-input-simple"
                  :class="{ 'error': productErrors.stok }"
                  :disabled="productForm.ketersediaan === 'tidak_tersedia'"
                />
                <div v-if="productErrors.stok" class="error-message-simple">{{ productErrors.stok }}</div>
              </div>
            </div>

            <!-- Harga Modal & Jual -->
            <div class="form-row-simple">
              <div class="form-section-simple">
                <label class="form-label-simple">Harga Modal *</label>
                <div class="input-with-icon-simple">
                  <span class="input-icon-simple">Rp</span>
                  <input 
                    type="text" 
                    v-model="productForm.modal"
                    placeholder="10000"
                    @input="formatCurrencyInput('modal')"
                    class="form-input-simple"
                    :class="{ 'error': productErrors.modal }"
                  />
                </div>
                <div v-if="productErrors.modal" class="error-message-simple">{{ productErrors.modal }}</div>
              </div>

              <div class="form-section-simple">
                <label class="form-label-simple">Harga Jual *</label>
                <div class="input-with-icon-simple">
                  <span class="input-icon-simple">Rp</span>
                  <input 
                    type="text" 
                    v-model="productForm.harga_jual"
                    placeholder="15000"
                    @input="formatCurrencyInput('harga_jual')"
                    class="form-input-simple"
                    :class="{ 'error': productErrors.harga_jual }"
                  />
                </div>
                <div v-if="productErrors.harga_jual" class="error-message-simple">{{ productErrors.harga_jual }}</div>
              </div>
            </div>

            <!-- Keuntungan - Auto calculate -->
            <div v-if="showProfit" class="profit-display-simple">
              <div class="profit-row-simple">
                <span>Keuntungan:</span>
                <span class="profit-value-simple">{{ calculateProfitDisplay() }}</span>
              </div>
            </div>

            <!-- Status Ketersediaan -->
            <div class="form-section-simple">
              <label class="form-label-simple">Status Ketersediaan *</label>
              <select 
                v-model="productForm.ketersediaan" 
                class="form-select-simple"
                @change="handleKetersediaanChange"
              >
                <option value="tersedia">Tersedia</option>
                <option value="tidak_tersedia">Tidak Tersedia (Pre-Order)</option>
              </select>
              <div v-if="productForm.ketersediaan === 'tidak_tersedia'" class="info-message-simple">
                <span class="info-icon">ℹ️</span>
                <span>Stok akan diatur otomatis menjadi 0 untuk produk pre-order</span>
              </div>
            </div>

            <!-- Estimasi Pengambilan -->
            <div class="form-section-simple">
              <label class="form-label-simple">Estimasi Pengambilan</label>
              <select 
                v-model="productForm.estimasi" 
                class="form-select-simple"
                :disabled="productForm.ketersediaan === 'tidak_tersedia'"
              >
                <option value="langsung_ambil">Langsung Ambil</option>
                <option value="7_hari_kerja">7 Hari Kerja</option>
              </select>
              <div v-if="productForm.ketersediaan === 'tidak_tersedia'" class="info-message-simple">
                <span class="info-icon">ℹ️</span>
                <span>Estimasi otomatis 7 Hari Kerja untuk produk Pre-Order</span>
              </div>
            </div>

            <!-- Deskripsi -->
            <div class="form-section-simple">
              <label class="form-label-simple">Deskripsi (Opsional)</label>
              <textarea 
                v-model="productForm.deskripsi"
                placeholder="Tulis deskripsi produk..."
                rows="3"
                class="form-textarea-simple"
                maxlength="500"
              ></textarea>
              <div class="char-counter">
                {{ productForm.deskripsi?.length || 0 }}/500 karakter
              </div>
            </div>
          </form>
        </div>

        <!-- Footer -->
        <div class="modal-footer-simple">
          <button @click="closeProductModal" class="cancel-btn-simple">
            Batal
          </button>
          <button 
            @click="saveProduct" 
            class="save-btn-simple"
            :disabled="!isProductFormValid || saving"
          >
            <span v-if="saving">Menyimpan...</span>
            <span v-else>{{ isEditingProduct ? 'Perbarui' : 'Simpan' }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Scanner Guide Modal -->
    <div v-if="showScannerGuideModal" class="modal-overlay">
      <div class="modal-content scanner-guide-modal">
        <div class="modal-header">
          <h3>📡 Panduan Penggunaan Scanner</h3>
          <button @click="closeScannerGuide" class="close-button">×</button>
        </div>

        <div class="modal-body">
          <div class="guide-content">
            <div class="guide-section">
              <div class="guide-icon">🔍</div>
              <h4>Cara Menggunakan Scanner</h4>
              <div class="guide-steps">
                <div class="guide-step">
                  <span class="step-number">1</span>
                  <p>Klik tombol "Scanner" atau tekan tombol di keyboard untuk mengaktifkan scanner</p>
                </div>
                <div class="guide-step">
                  <span class="step-number">2</span>
                  <p>Arahkan scanner ke barcode produk</p>
                </div>
                <div class="guide-step">
                  <span class="step-number">3</span>
                  <p>Tunggu suara "beep" konfirmasi</p>
                </div>
                <div class="guide-step">
                  <span class="step-number">4</span>
                  <p>Produk akan otomatis ditambahkan ke keranjang</p>
                </div>
              </div>
            </div>

            <div class="guide-section">
              <div class="guide-icon">⚙️</div>
              <h4>Tips Penggunaan</h4>
              <ul class="guide-tips">
                <li>Pastikan scanner dalam kondisi baik dan terhubung</li>
                <li>Jaga jarak scanner dengan barcode sekitar 10-15 cm</li>
                <li>Hindari cahaya langsung yang mengganggu</li>
                <li>Scanner aktif secara otomatis saat di halaman produk</li>
              </ul>
            </div>

            <div class="guide-section">
              <div class="guide-icon">🚨</div>
              <h4>Troubleshooting</h4>
              <div class="guide-troubleshoot">
                <div class="troubleshoot-item">
                  <strong>Barcode tidak terdeteksi:</strong>
                  <p>Coba bersihkan lensa scanner atau periksa koneksi</p>
                </div>
                <div class="troubleshoot-item">
                  <strong>Produk tidak ditemukan:</strong>
                  <p>Pastikan kode produk sudah benar dan tersimpan di database</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closeScannerGuide" class="confirm-btn">
            <span class="confirm-icon">✅</span>
            Mengerti
          </button>
        </div>
      </div>
    </div>

    <!-- Notifications -->
    <div v-if="showSuccess" class="notification success">
      <div class="notification-content">
        <span class="notification-icon">✅</span>
        <span class="notification-text">{{ successMessage }}</span>
        <button @click="hideSuccessNotification" class="close-notification">×</button>
      </div>
    </div>

    <div v-if="showError" class="notification error">
      <div class="notification-content">
        <span class="notification-icon">❌</span>
        <span class="notification-text">{{ errorMessage }}</span>
        <button @click="hideErrorNotification" class="close-notification">×</button>
      </div>
    </div>

    <div v-if="scannerNotification" class="notification scanner">
      <div class="notification-content">
        <span class="notification-icon">📡</span>
        <span class="notification-text">{{ scannerNotification }}</span>
        <button @click="hideScannerNotification" class="close-notification">×</button>
      </div>
    </div>

    <!-- Floating Action Buttons -->
    <div class="fab-container">
      <button class="fab cart-fab" @click="navigateTo('/kasir/transaksi')" v-show="cartItems.length > 0">
        <span class="fab-icon">🛒</span>
        <span class="fab-badge">{{ cartItems.length }}</span>
      </button>
      <button class="fab top-fab" @click="scrollToTop" v-show="showFAB">
        <span class="fab-icon">⬆️</span>
      </button>
    </div>
  </div>
</template>

<script setup>
// Import JsBarcode menggunakan dynamic import
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue'
import { useRouter, useRoute } from 'vue-router'

let JsBarcode = null
if (process.client) {
  import('jsbarcode').then(module => {
    JsBarcode = module.default || module
  })
}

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
const showProductModal = ref(false)
const showPesanModal = ref(false)
const showScannerModal = ref(false)
const productForm = ref({
  nama_produk: '',
  stok: 0,
  modal: '',
  harga_jual: '',
  fid_kategori: '',
  deskripsi: '',
  ketersediaan: 'tersedia',
  estimasi: 'langsung_ambil'
})
const productErrors = ref({})
const isEditingProduct = ref(false)
const editingProductId = ref(null)
const selectedCategory = ref("")
const sidebarOpen = ref(true)

// File upload states
const selectedFile = ref(null)
const filePreview = ref('')
const saving = ref(false)

// Pesan modal states
const selectedProduct = ref(null)
const pesanQuantity = ref(1)
const selectedEstimasi = ref('') // State untuk estimasi yang dipilih

// Scanner modal states
const scannerProduct = ref(null)
const scannerQuantity = ref(1)

// Search and Filter
const searchQuery = ref('')
const searchInput = ref(null)

// Notification states
const showSuccess = ref(false)
const showError = ref(false)
const successMessage = ref('')
const errorMessage = ref('')
const scannerNotification = ref('')

// Cart states
const cartItems = ref([])

// User states
const userInfo = ref(null)
const showUserDropdown = ref(false)

// Scanner states
const scannerActiveProduk = ref(true)
const scannerBufferProduk = ref('')
const scannerTimeoutProduk = ref(null)
const scannerDelayProduk = 50
const lastScanTimeProduk = ref(null)
const showScannerGuideModal = ref(false)

// UI states
const showFAB = ref(false)

// Menu items
const menuItems = [
  { id: 'kategori', name: 'Kategori', icon: '📁', path: '/kasir/kategori' },
  { id: 'produk', name: 'Produk', icon: '📦', path: '/kasir/produk' },
  { id: 'transaksi', name: 'Transaksi', icon: '💳', path: '/kasir/transaksi' },
  { id: 'laporan', name: 'Laporan', icon: '📊', path: '/kasir/laporan' }
]

// Pagination states
const currentPage = ref(1)
const productsPerPage = ref(4)
const jumpPage = ref(null)

// Computed Properties
const isProductFormValid = computed(() => {
  return productForm.value.nama_produk &&
         productForm.value.stok >= 0 &&
         productForm.value.fid_kategori &&
         productForm.value.modal &&
         productForm.value.harga_jual
})

const showProfit = computed(() => {
  const modal = cleanNumber(productForm.value.modal)
  const hargaJual = cleanNumber(productForm.value.harga_jual)
  return modal > 0 && hargaJual > 0
})

const displayedProducts = computed(() => {
  let filtered = products.value

  // Filter by category
  if (selectedCategory.value) {
    filtered = filtered.filter(product => product.fid_kategori == selectedCategory.value)
  }

  // Filter by search query
  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(product => 
      product.nama_produk.toLowerCase().includes(query) ||
      getCategoryName(product.fid_kategori).toLowerCase().includes(query) ||
      product.id_produk.toString().includes(query)
    )
  }

  return filtered
})

const totalProducts = computed(() => displayedProducts.value.length)

const totalPages = computed(() => Math.ceil(totalProducts.value / productsPerPage.value))

const startItem = computed(() => (currentPage.value - 1) * productsPerPage.value)

const endItem = computed(() => Math.min(startItem.value + productsPerPage.value, totalProducts.value))

const paginatedProducts = computed(() => {
  return displayedProducts.value.slice(startItem.value, endItem.value)
})

const visiblePages = computed(() => {
  const maxVisible = 5
  let start = Math.max(1, currentPage.value - Math.floor(maxVisible / 2))
  let end = Math.min(totalPages.value, start + maxVisible - 1)
  
  if (end - start + 1 < maxVisible) {
    start = Math.max(1, end - maxVisible + 1)
  }
  
  return Array.from({ length: end - start + 1 }, (_, i) => start + i)
})

const showEllipsis = computed(() => {
  return totalPages.value > 5 && currentPage.value < totalPages.value - 2
})

// ===== METHODS UNTUK PAGINATION =====
const prevPage = () => {
  if (currentPage.value > 1) {
    currentPage.value--
    scrollToProductsSection()
  }
}

const nextPage = () => {
  if (currentPage.value < totalPages.value) {
    currentPage.value++
    scrollToProductsSection()
  }
}

const goToPage = (page) => {
  if (page >= 1 && page <= totalPages.value && page !== currentPage.value) {
    currentPage.value = page
    scrollToProductsSection()
  }
}

const jumpToPage = () => {
  if (jumpPage.value && jumpPage.value >= 1 && jumpPage.value <= totalPages.value) {
    goToPage(jumpPage.value)
    jumpPage.value = null
  }
}

const scrollToProductsSection = () => {
  const productsSection = document.querySelector('.products-section')
  if (productsSection) {
    productsSection.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

// Methods
const loadData = async () => {
  try {
    loading.value = true
    const [productsRes, categoriesRes] = await Promise.all([
      $api.getProduk(),
      $api.getKategori()
    ])
    
    if (productsRes.success) {
      products.value = productsRes.data || []
      console.log('Products loaded:', products.value)
      currentPage.value = 1
    }
    if (categoriesRes.success) {
      categories.value = categoriesRes.data || []
      console.log('Categories loaded:', categories.value)
    }
  } catch (error) {
    console.error('Error loading data:', error)
    showErrorNotification('Gagal memuat data: ' + error.message)
  } finally {
    loading.value = false
  }
}

// Helper functions for number formatting
const cleanNumber = (value) => {
  if (!value) return 0
  const cleaned = value.toString().replace(/[^\d]/g, '')
  return parseInt(cleaned) || 0
}

const formatCurrencyInput = (field) => {
  let value = productForm.value[field] || ''
  const cleaned = value.replace(/[^\d]/g, '')
  const numValue = parseInt(cleaned) || 0
  
  if (numValue > 0) {
    productForm.value[field] = numValue.toLocaleString('id-ID')
  } else {
    productForm.value[field] = ''
  }
}

const calculateProfitDisplay = () => {
  const modal = cleanNumber(productForm.value.modal)
  const hargaJual = cleanNumber(productForm.value.harga_jual)
  const profit = hargaJual - modal
  return formatCurrency(profit)
}

// ===== HANDLE KETERSEDIAAN CHANGE =====
const handleKetersediaanChange = () => {
  // Jika memilih "tidak_tersedia" (pre-order)
  if (productForm.value.ketersediaan === 'tidak_tersedia') {
    productForm.value.stok = 0 // Stok otomatis 0
    productForm.value.estimasi = '7_hari_kerja' // Estimasi otomatis 7 hari kerja
  }
}

// ===== SCANNER HANDLER =====
const handleScannerInputProduk = (event) => {
  // Cek apakah di input field
  const activeElement = document.activeElement
  const isInputField = activeElement.tagName === 'INPUT' || 
                      activeElement.tagName === 'TEXTAREA' ||
                      activeElement.tagName === 'SELECT'
  
  // Jika di input field, biarkan normal (untuk manual input)
  if (isInputField) {
    return
  }
  
  // Jika TIDAK di input field, tangani sebagai scanner
  event.preventDefault()
  event.stopPropagation()
  
  console.log('Scanner key pressed in produk.vue:', event.key)
  
  // Skip tombol khusus
  if (event.ctrlKey || event.altKey || event.metaKey || 
      event.key === 'Control' || event.key === 'Alt' || 
      event.key === 'Meta' || event.key === 'Shift') {
    return
  }
  
  // Cek waktu scan (mencegah double)
  const now = Date.now()
  if (lastScanTimeProduk.value && (now - lastScanTimeProduk.value) < 50) {
    return
  }
  
  // Handle backspace
  if (event.key === 'Backspace') {
    if (scannerBufferProduk.value.length > 0) {
      scannerBufferProduk.value = scannerBufferProduk.value.slice(0, -1)
    }
    return
  }
  
  // Handle Enter (end of scan)
  if (event.key === 'Enter') {
    console.log('Enter pressed in produk.vue, processing barcode:', scannerBufferProduk.value)
    
    if (scannerBufferProduk.value && scannerBufferProduk.value.length > 0) {
      processBarcodeInProduk(scannerBufferProduk.value)
      scannerBufferProduk.value = ''
    }
    
    if (scannerTimeoutProduk.value) {
      clearTimeout(scannerTimeoutProduk.value)
    }
    
    lastScanTimeProduk.value = now
    return
  }
  
  // Tambahkan karakter ke buffer
  if (event.key && event.key.length === 1) {
    scannerBufferProduk.value += event.key
    console.log('Buffer in produk.vue:', scannerBufferProduk.value)
    
    // Reset timeout
    if (scannerTimeoutProduk.value) {
      clearTimeout(scannerTimeoutProduk.value)
    }
    
    // Auto-process jika tidak ada Enter (setelah delay)
    scannerTimeoutProduk.value = setTimeout(() => {
      if (scannerBufferProduk.value && scannerBufferProduk.value.length >= 1) {
        console.log('Auto-processing in produk.vue:', scannerBufferProduk.value)
        processBarcodeInProduk(scannerBufferProduk.value)
        scannerBufferProduk.value = ''
      }
    }, 100)
    
    lastScanTimeProduk.value = now
  }
}

// Process barcode di produk.vue
const processBarcodeInProduk = async (barcode) => {
  console.log('📡 Processing barcode in produk.vue:', barcode)
  
  try {
    const cleanBarcode = barcode.trim()
    
    if (!cleanBarcode) {
      showScannerNotification('❌ Barcode tidak valid!')
      playErrorSound()
      return
    }
    
    // Cari produk berdasarkan id_produk
    const product = findProductById(cleanBarcode)
    
    if (product) {
      console.log('✅ Found product in produk.vue:', product.nama_produk)
      
      // Simpan ke localStorage untuk transaksi.vue
      const scanData = {
        product: {
          id_produk: product.id_produk,
          nama_produk: product.nama_produk,
          harga_jual: product.harga_jual,
          modal: product.modal,
          stok: product.stok,
          ketersediaan: product.ketersediaan,
          fid_kategori: product.fid_kategori
        },
        timestamp: new Date().getTime(),
        quantity: 1,
        source: 'produk_page'
      }
      
      if (process.client) {
        localStorage.setItem('last_scanned_product', JSON.stringify(scanData))
        localStorage.setItem('scan_pending', 'true')
        
        console.log('✅ Scan data saved to localStorage from produk.vue')
      }
      
      // Tampilkan notifikasi
      showScannerNotification(`✅ "${product.nama_produk}" siap ditambahkan ke transaksi`)
      
      // Play success sound
      playBeepSound()
      
      // Navigasi otomatis ke halaman transaksi setelah 1 detik
      setTimeout(() => {
        navigateTo('/kasir/transaksi')
      }, 800)
    } else {
      console.log('❌ Product not found in produk.vue with id_produk:', cleanBarcode)
      showScannerNotification(`❌ Produk tidak ditemukan! ID: ${cleanBarcode}`)
      playErrorSound()
    }
  } catch (error) {
    console.error('Error processing barcode in produk.vue:', error)
    showScannerNotification('❌ Gagal memproses barcode')
    playErrorSound()
  }
}

// Helper untuk mencari produk
const findProductById = (idProduk) => {
  return products.value.find(p => 
    p.id_produk.toString() === idProduk.toString()
  )
}

// Scanner Functions
const showScannerGuide = () => {
  showScannerGuideModal.value = true
}

const closeScannerGuide = () => {
  showScannerGuideModal.value = false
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

// Search and Filter Methods
const handleSearch = () => {
  currentPage.value = 1
}

const clearSearch = () => {
  searchQuery.value = ''
  currentPage.value = 1
  if (searchInput.value) {
    searchInput.value.focus()
  }
}

const handleCategoryChange = () => {
  currentPage.value = 1
}

// Pesan Modal Functions - PO BISA DIPESAN MESKI STOK 0
const openPesanModal = (product) => {
  // CEK STOK HANYA UNTUK PRODUK TERSEDIA
  if (product.ketersediaan === 'tersedia' && product.stok === 0) {
    showErrorNotification('Stok produk habis!')
    return
  }
  
  selectedProduct.value = product
  pesanQuantity.value = 1
  selectedEstimasi.value = product.estimasi // Set estimasi default dari product
  showPesanModal.value = true
}

const closePesanModal = () => {
  showPesanModal.value = false
  selectedProduct.value = null
  pesanQuantity.value = 1
  selectedEstimasi.value = ''
}

const increasePesanQuantity = () => {
  if (selectedProduct.value) {
    if (selectedProduct.value.ketersediaan === 'tersedia') {
      // Untuk produk tersedia, batasi sesuai stok
      if (pesanQuantity.value < selectedProduct.value.stok) {
        pesanQuantity.value++
      }
    } else {
      // Untuk PO, tidak ada batasan
      pesanQuantity.value++
    }
  }
}

const decreasePesanQuantity = () => {
  if (pesanQuantity.value > 1) {
    pesanQuantity.value--
  }
}

const validatePesanQuantity = () => {
  if (pesanQuantity.value < 1) pesanQuantity.value = 1
  
  if (selectedProduct.value) {
    if (selectedProduct.value.ketersediaan === 'tersedia') {
      // Untuk produk tersedia, batasi sesuai stok
      if (pesanQuantity.value > selectedProduct.value.stok) {
        pesanQuantity.value = selectedProduct.value.stok
      }
    }
    // Untuk PO, tidak ada batasan atas
  }
}

// Updated proceedToScanner to include selected estimasi
const proceedToScanner = () => {
  if (selectedProduct.value) {
    scannerProduct.value = {
      ...selectedProduct.value,
      estimasi_dipesan: selectedEstimasi.value || selectedProduct.value.estimasi
    }
    scannerQuantity.value = pesanQuantity.value
    showPesanModal.value = false
    showScannerModal.value = true
    
    // Generate barcode untuk modal scanner
    nextTick(() => {
      generateScannerBarcode()
    })
  }
}

// Scanner Modal Functions
const generateScannerBarcode = () => {
  if (scannerProduct.value && JsBarcode) {
    const barcodeId = `barcode-scanner-${scannerProduct.value.id_produk}`
    nextTick(() => {
      try {
        JsBarcode(`#${barcodeId}`, scannerProduct.value.id_produk.toString(), {
          format: "CODE128",
          width: 3,
          height: 120,
          displayValue: true,
          fontSize: 16,
          background: "transparent",
          lineColor: "#1e293b",
          margin: 20
        })
      } catch (error) {
        console.error('Error generating scanner barcode:', error)
      }
    })
  }
}

const closeScannerModal = () => {
  showScannerModal.value = false
  scannerProduct.value = null
  scannerQuantity.value = 1
}

const backToPesanModal = () => {
  showScannerModal.value = false
  selectedProduct.value = scannerProduct.value
  pesanQuantity.value = scannerQuantity.value
  selectedEstimasi.value = scannerProduct.value?.estimasi_dipesan || scannerProduct.value?.estimasi
  showPesanModal.value = true
}

// Updated confirmWithoutScan to include estimasi
const confirmWithoutScan = () => {
  if (scannerProduct.value) {
    const productWithEstimasi = {
      ...scannerProduct.value,
      estimasi_dipesan: scannerProduct.value.estimasi_dipesan || scannerProduct.value.estimasi
    }
    addToCart(productWithEstimasi, scannerQuantity.value)
    showSuccessNotification(`✅ "${scannerProduct.value.nama_produk}" (${scannerQuantity.value} pcs) ditambahkan ke keranjang!`)
    closeScannerModal()
  }
}

const changeQuantity = () => {
  backToPesanModal()
}

// Product CRUD Methods
const openAddProduct = () => {
  productForm.value = {
    nama_produk: '',
    stok: 0,
    modal: '',
    harga_jual: '',
    fid_kategori: '',
    deskripsi: '',
    ketersediaan: 'tersedia',
    estimasi: 'langsung_ambil'
  }
  productErrors.value = {}
  isEditingProduct.value = false
  editingProductId.value = null
  selectedFile.value = null
  filePreview.value = ''
  showProductModal.value = true
}

const editProduct = (product) => {
  console.log('Editing product:', product)
  
  const modalDisplay = product.modal ? parseInt(product.modal).toLocaleString('id-ID') : ''
  const hargaJualDisplay = product.harga_jual ? parseInt(product.harga_jual).toLocaleString('id-ID') : ''
  
  productForm.value = {
    nama_produk: product.nama_produk,
    stok: product.stok,
    modal: modalDisplay,
    harga_jual: hargaJualDisplay,
    fid_kategori: product.fid_kategori,
    deskripsi: product.deskripsi || '',
    ketersediaan: product.ketersediaan,
    estimasi: product.estimasi
  }
  productErrors.value = {}
  isEditingProduct.value = true
  editingProductId.value = product.id_produk
  selectedFile.value = null
  filePreview.value = product.gambar || ''
  showProductModal.value = true
}

const closeProductModal = () => {
  showProductModal.value = false
  productForm.value = {
    nama_produk: '',
    stok: 0,
    modal: '',
    harga_jual: '',
    fid_kategori: '',
    deskripsi: '',
    ketersediaan: 'tersedia',
    estimasi: 'langsung_ambil'
  }
  productErrors.value = {}
  selectedFile.value = null
  filePreview.value = ''
}

// SAVE PRODUCT
const saveProduct = async () => {
  try {
    saving.value = true
    productErrors.value = {}

    console.log('Saving product:', productForm.value)

    // Validation
    if (!productForm.value.nama_produk.trim()) {
      productErrors.value.nama_produk = 'Nama produk wajib diisi'
      return
    }
    if (!productForm.value.fid_kategori) {
      productErrors.value.fid_kategori = 'Kategori wajib dipilih'
      return
    }
    if (productForm.value.stok < 0) {
      productErrors.value.stok = 'Stok tidak boleh negatif'
      return
    }
    
    const cleanModal = cleanNumber(productForm.value.modal)
    const cleanHargaJual = cleanNumber(productForm.value.harga_jual)
    
    console.log('Cleaned values:', { cleanModal, cleanHargaJual })
    
    if (cleanModal < 0) {
      productErrors.value.modal = 'Modal tidak boleh negatif'
      return
    }
    
    if (cleanHargaJual < 0) {
      productErrors.value.harga_jual = 'Harga jual tidak boleh negatif'
      return
    }
    
    if (cleanHargaJual < cleanModal) {
      productErrors.value.harga_jual = 'Harga jual harus lebih besar dari modal'
      return
    }

    // Prepare form data
    const formData = {
      nama_produk: productForm.value.nama_produk.trim(),
      stok: productForm.value.stok,
      modal: cleanModal.toString(),
      harga_jual: cleanHargaJual.toString(),
      fid_kategori: productForm.value.fid_kategori,
      deskripsi: productForm.value.deskripsi || '',
      ketersediaan: productForm.value.ketersediaan,
      estimasi: productForm.value.estimasi
    }

    // Add image if exists
    if (selectedFile.value) {
      formData.gambar = filePreview.value
    } else if (filePreview.value && !selectedFile.value) {
      formData.gambar = filePreview.value
    }

    console.log('Form data to send:', formData)

    let response
    if (isEditingProduct.value) {
      response = await $api.updateProduk(editingProductId.value, formData)
    } else {
      response = await $api.createProduk(formData)
    }

    console.log('API Response:', response)

    if (response.success) {
      showSuccessNotification(
        isEditingProduct.value ? 'Produk berhasil diperbarui' : 'Produk berhasil ditambahkan'
      )
      closeProductModal()
      await loadData()
    } else {
      if (response.errors) {
        Object.keys(response.errors).forEach(key => {
          productErrors.value[key] = response.errors[key][0]
        })
        
        const errorMessages = Object.values(response.errors).flat().join(', ')
        showErrorNotification(`Validasi gagal: ${errorMessages}`)
      } else {
        throw new Error(response.message || 'Gagal menyimpan produk')
      }
    }

  } catch (err) {
    console.error('❌ Error saving product:', err)
    
    let userMessage = 'Gagal menyimpan produk: '
    
    if (err.data) {
      if (err.data.errors) {
        const errorDetails = Object.values(err.data.errors).flat().join(', ')
        userMessage += errorDetails
        Object.keys(err.data.errors).forEach(key => {
          productErrors.value[key] = err.data.errors[key][0]
        })
      } else if (err.data.message) {
        userMessage += err.data.message
      }
    } else if (err.message) {
      userMessage += err.message
    }
    
    showErrorNotification(userMessage)
  } finally {
    saving.value = false
  }
}

// ===== PERBAIKAN: DELETE PRODUCT DENGAN CEK STOK =====
const deleteProduct = async (id) => {
  const product = products.value.find(prod => prod.id_produk === id)
  
  if (!product) return
  
  // CEK STOK - Jika stok > 0, TIDAK BISA DIHAPUS
  if (product.stok > 0) {
    showErrorNotification(`Tidak dapat menghapus produk "${product.nama_produk}" karena masih memiliki stok ${product.stok}. Kosongkan stok terlebih dahulu.`)
    return
  }
  
  // CEK STATUS - Jika status "tidak_tersedia" (PO), beri warning tapi tetap bisa dihapus jika stok 0
  if (product.ketersediaan === 'tidak_tersedia' && product.stok === 0) {
    if (!confirm(`Produk "${product.nama_produk}" adalah produk Pre-Order dengan stok 0. Yakin ingin menghapus?`)) {
      return
    }
  } else {
    // Produk biasa dengan stok 0
    if (!confirm(`Apakah Anda yakin ingin menghapus produk "${product.nama_produk}"?`)) return
  }

  try {
    const response = await $api.deleteProduk(id)

    if (response.success) {
      showSuccessNotification('Produk berhasil dihapus')
      await loadData()
    } else {
      throw new Error(response.message || 'Gagal menghapus produk')
    }

  } catch (err) {
    console.error('Error deleting product:', err)
    
    // Tangani error dari backend
    if (err.response?.data?.message) {
      showErrorNotification(err.response.data.message)
    } else {
      showErrorNotification('Gagal menghapus produk: ' + err.message)
    }
  }
}

// Cart Methods - PO BISA DITAMBAH KE KERANJANG
const addToCart = (product, qty = 1) => {
  // CEK STOK HANYA UNTUK PRODUK TERSEDIA
  if (product.ketersediaan === 'tersedia' && product.stok === 0) {
    showErrorNotification('Stok produk habis!')
    return
  }

  const existingItem = cartItems.value.find(item => item.id_produk === product.id_produk)
  
  if (existingItem) {
    const newQuantity = existingItem.quantity + qty
    // CEK STOK HANYA UNTUK PRODUK TERSEDIA
    if (product.ketersediaan === 'tersedia' && newQuantity > product.stok) {
      showErrorNotification('Stok tidak mencukupi!')
      return
    }
    existingItem.quantity = newQuantity
    // Update estimasi jika ada
    if (product.estimasi_dipesan) {
      existingItem.estimasi_dipesan = product.estimasi_dipesan
    }
  } else {
    cartItems.value.push({
      ...product,
      quantity: qty,
      estimasi_dipesan: product.estimasi_dipesan || product.estimasi
    })
  }

  // Save to localStorage
  if (process.client) {
    localStorage.setItem('cart', JSON.stringify(cartItems.value))
  }

  // Play sound
  playBeepSound()
}

// File Upload Methods
const triggerFileInput = () => {
  document.querySelector('.file-input-hidden').click()
}

const handleFileSelect = (event) => {
  const file = event.target.files[0]
  if (file) {
    validateAndSetFile(file)
  }
}

const validateAndSetFile = (file) => {
  if (!file.type.startsWith('image/')) {
    showErrorNotification('Hanya file gambar yang diizinkan')
    return
  }

  if (file.size > 2 * 1024 * 1024) {
    showErrorNotification('Ukuran file maksimal 2MB')
    return
  }

  const reader = new FileReader()
  reader.onload = (e) => {
    const base64 = e.target.result
    selectedFile.value = file
    filePreview.value = base64
  }
  reader.readAsDataURL(file)
}

// Helper Methods
const getCategoryName = (categoryId) => {
  const category = categories.value.find(cat => cat.id == categoryId)
  return category ? category.kategori : 'Tidak ada kategori'
}

const getProductImage = (gambar) => {
  if (!gambar) {
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjIwMCIgaGVpZ2h0PSIyMDAiIGZpbGw9IiNGM0Y0RjYiLz48cmVjdCB4PSI1MCIgeT0iNTAiIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjOUNBM0FGIi8+PC9zdmc+'
  }
  
  if (gambar.startsWith('data:image')) {
    return gambar
  }
  
  return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjIwMCIgaGVpZ2h0PSIyMDAiIGZpbGw9IiNGM0Y0RjYiLz48cmVjdCB4PSI1MCIgeT0iNTAiIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjOUNBM0FGIi8+PC9zdmc+'
}

const handleImageError = (event) => {
  event.target.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjIwMCIgaGVpZ2h0PSIyMDAiIGZpbGw9IiNGM0Y0RjYiLz48cmVjdCB4PSI1MCIgeT0iNTAiIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIiBmaWxsPSIjOUNBM0FGIi8+PC9zdmc+'
}

const getStockClass = (stock) => {
  if (stock === 0) return 'out-of-stock'
  if (stock < 10) return 'low-stock'
  return 'in-stock'
}

const getStatusClass = (product) => {
  if (product.ketersediaan === 'tidak_tersedia') return 'status-preorder'
  if (product.stok === 0) return 'status-out-of-stock'
  if (product.stok < 10) return 'status-low-stock'
  return 'status-available'
}

const getStatusText = (product) => {
  if (product.ketersediaan === 'tidak_tersedia') return 'Pre-Order'
  if (product.stok === 0) return 'Habis'
  if (product.stok < 10) return 'Stok Menipis'
  return 'Tersedia'
}

const getEstimasiText = (estimasi) => {
  return estimasi === 'langsung_ambil' ? 'Langsung Ambil' : '7 Hari Kerja'
}

const formatCurrency = (amount) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0
  }).format(amount || 0)
}

// User Profile Functions
const getAdminPhoto = (gambar) => {
  if (!gambar) {
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIgpmaWxsPSIjRjNGNEY2Ii8+CjxjaXJjbGUgY3g9IjEwMCIgY3k9IjgwIiByPSI0MCIgZmlsbD0iIzlDQTNBRiIvPgo8cGF0aCBkPSJNNDAgMTYwQzQwIDEzOC41MTEgNTYuNTEyMiAxMjAgODAgMTIwSDEyMEMxNDMuNDg4IDEyMCAxNjAgMTM4LjUxMSAxNjAgMTYwVjE2MEg0MFYxNjBaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='
  }
  return gambar
}

const handleAvatarError = (event) => {
  const img = event.target
  img.src = getAdminPhoto(null)
}

const getUserInitials = () => {
  const name = userInfo.value?.username || 'Kasir'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

// UI Functions
const scrollToTop = () => {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const navigateTo = (path) => {
  router.push(path)
}

const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

const toggleUserDropdown = () => {
  showUserDropdown.value = !showUserDropdown.value
}

const navigateToProfile = () => {
  showUserDropdown.value = false
  navigateTo('/profile-kasir')
}

const handleLogout = async () => {
  if (!confirm('Apakah Anda yakin ingin logout?')) return

  try {
    const { logout } = useAuth()
    await logout()
  } catch (error) {
    console.error('Logout error:', error)
  }
}

// Close dropdown ketika klik di luar
const closeDropdownOnClickOutside = (event) => {
  if (!event.target.closest('.user-profile-dropdown')) {
    showUserDropdown.value = false
  }
}

// Notification Functions
const hideSuccessNotification = () => {
  showSuccess.value = false
}

const hideErrorNotification = () => {
  showError.value = false
}

const hideScannerNotification = () => {
  scannerNotification.value = ''
}

const showSuccessNotification = (message) => {
  successMessage.value = message
  showSuccess.value = true
  setTimeout(() => {
    showSuccess.value = false
  }, 3000)
}

const showErrorNotification = (message) => {
  errorMessage.value = message
  showError.value = true
  setTimeout(() => {
    showError.value = false
  }, 5000)
}

const showScannerNotification = (message) => {
  scannerNotification.value = message
  setTimeout(() => {
    scannerNotification.value = ''
  }, 3000)
}

// Load user info
const loadUserInfo = () => {
  if (process.client) {
    const savedUser = localStorage.getItem('admin_user')
    if (savedUser) {
      try {
        const userData = JSON.parse(savedUser)
        userInfo.value = userData
      } catch (e) {
        console.error('Error parsing user data:', e)
      }
    }
  }
}

// Load cart from localStorage
const loadCartFromStorage = () => {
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
  }
}

// Lifecycle Hooks
onMounted(() => {
  loadUserInfo()
  loadData()
  loadCartFromStorage()
  
  // Event listener untuk close dropdown
  if (process.client) {
    document.addEventListener('click', closeDropdownOnClickOutside)
    
    // Setup scanner listener untuk produk.vue
    document.addEventListener('keydown', handleScannerInputProduk, true)
    
    // Show FAB when scrolling
    window.addEventListener('scroll', () => {
      showFAB.value = window.scrollY > 300
    })
    
    // Focus search input on load
    setTimeout(() => {
      if (searchInput.value) {
        searchInput.value.focus()
      }
    }, 100)
  }
})

onUnmounted(() => {
  if (process.client) {
    document.removeEventListener('click', closeDropdownOnClickOutside)
    document.removeEventListener('keydown', handleScannerInputProduk, true)
    
    if (scannerTimeoutProduk.value) {
      clearTimeout(scannerTimeoutProduk.value)
    }
  }
})
</script>

<style scoped>
/* ===== FIXES FOR MAIN LAYOUT ===== */
.kasir-page {
  min-height: 100vh;
  background: #f8fafc;
  font-family: 'Inter', sans-serif;
  width: 100%;
}

.main-container {
  display: flex;
  min-height: calc(100vh - 70px);
  width: 100%; 
}

.main-content {
  flex: 1;
  padding: 24px;
  transition: all 0.3s ease;
  max-height: calc(100vh - 70px);
  overflow-y: auto;
  overflow-x: hidden;
  width: 100%;
  box-sizing: border-box;
}

/* ===== ACTION BAR ===== */
.action-bar {
  background: white;
  border-radius: 16px;
  padding: 20px;
  margin-bottom: 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);
  border: 1px solid #f1f5f9;
  width: 100%;
  box-sizing: border-box;
  flex-wrap: wrap;
  gap: 12px;
}

.action-left, .action-right {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

/* ===== PRODUCTS SECTION ===== */
.products-section {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);
  border: 1px solid #f1f5f9;
  margin-bottom: 40px;
  width: 100%;
  box-sizing: border-box;
  overflow: hidden;
}

.section-header {
  margin-bottom: 24px;
  z-index: 5;
  background: white;
  padding: 10px 0;
  border-radius: 8px;
  width: 100%;
  box-sizing: border-box;
}

.section-header h3 {
  font-size: 1.25rem;
  font-weight: 700;
  color: #1e293b;
  margin: 0 0 4px 0;
  width: 100%;
  box-sizing: border-box;
}

.section-subtitle {
  color: #64748b;
  font-size: 0.875rem;
  margin: 0;
  width: 100%;
  box-sizing: border-box;
}

.pagination-info-mini {
  margin-left: 10px;
  padding: 4px 8px;
  background: #f1f5f9;
  border-radius: 6px;
  font-size: 0.75rem;
  color: #64748b;
  border: 1px solid #e5e7eb;
}

/* ===== PAGINATION STYLES ===== */
.pagination-wrapper {
  margin-top: 30px;
  padding: 20px;
  background: #f8fafc;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
}

.pagination-container {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

.pagination-info-display {
  text-align: center;
}

.pagination-text {
  font-size: 0.875rem;
  color: #64748b;
  font-weight: 500;
  padding: 8px 16px;
  background: white;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  display: inline-block;
}

.pagination-controls {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 15px;
}

.pagination-nav-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  border: 1px solid #e5e7eb;
  background: white;
  color: #374151;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  min-width: 120px;
  justify-content: center;
}

.pagination-nav-btn:hover:not(:disabled) {
  background: #3b82f6;
  color: white;
  border-color: #3b82f6;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.pagination-nav-btn:disabled {
  background: #f3f4f6;
  color: #9ca3af;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

.nav-icon {
  font-size: 0.875rem;
}

.pagination-numbers {
  display: flex;
  align-items: center;
  gap: 6px;
}

.page-btn {
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid #e5e7eb;
  background: white;
  color: #374151;
  border-radius: 8px;
  font-size: 0.875rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
}

.page-btn:hover:not(.active) {
  background: #f1f5f9;
  border-color: #d1d5db;
  transform: translateY(-2px);
}

.page-btn.active {
  background: #3b82f6;
  color: white;
  border-color: #3b82f6;
  font-weight: 600;
  transform: scale(1.05);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.page-ellipsis {
  padding: 0 8px;
  color: #64748b;
  font-size: 0.875rem;
}

.pagination-jump {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 10px;
}

.jump-label {
  font-size: 0.875rem;
  color: #64748b;
  font-weight: 500;
}

.jump-input {
  width: 70px;
  padding: 8px 12px;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  font-size: 0.875rem;
  text-align: center;
  transition: all 0.3s ease;
}

.jump-input:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.jump-input::placeholder {
  color: #9ca3af;
}

.jump-go-btn {
  padding: 8px 16px;
  background: #3b82f6;
  color: white;
  border: none;
  border-radius: 6px;
  font-size: 0.875rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
}

.jump-go-btn:hover {
  background: #2563eb;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

/* ===== PRODUCTS GRID ===== */
.products-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
  width: 100%;
  box-sizing: border-box;
}

.product-card {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  overflow: hidden;
  transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  position: relative;
  animation: fadeInUp 0.5s ease forwards;
  opacity: 0;
  width: 100%;
  box-sizing: border-box;
  max-width: 100%;
}

.product-card:nth-child(1) { animation-delay: 0.1s; }
.product-card:nth-child(2) { animation-delay: 0.2s; }
.product-card:nth-child(3) { animation-delay: 0.3s; }
.product-card:nth-child(4) { animation-delay: 0.4s; }
.product-card:nth-child(5) { animation-delay: 0.5s; }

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

.product-card:hover {
  transform: translateY(-8px) scale(1.02);
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
  border-color: #3b82f6;
}

/* Product Header */
.product-header {
  position: relative;
}

.product-image {
  height: 180px;
  position: relative;
  overflow: hidden;
  cursor: pointer;
}

.product-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

.product-card:hover .product-image img {
  transform: scale(1.12);
}

.product-badge {
  position: absolute;
  top: 12px;
  left: 12px;
}

.stock-count {
  padding: 8px 16px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  backdrop-filter: blur(10px);
  background: rgba(255, 255, 255, 0.95);
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.8);
  display: inline-block;
}

.stock-count.in-stock {
  background: rgba(209, 250, 229, 0.95);
  color: #065f46;
  border-color: rgba(167, 243, 208, 0.8);
}

.stock-count.low-stock {
  background: rgba(254, 243, 199, 0.95);
  color: #d97706;
  border-color: rgba(253, 230, 138, 0.8);
}

.stock-count.out-of-stock {
  background: rgba(254, 226, 226, 0.95);
  color: #dc2626;
  border-color: rgba(252, 165, 165, 0.8);
}

.stock-count.preorder {
  background: rgba(254, 249, 195, 0.95);
  color: #854d0e;
  border-color: rgba(253, 224, 71, 0.8);
}

.product-actions {
  position: absolute;
  top: 12px;
  right: 12px;
  display: flex;
  gap: 6px;
  opacity: 0;
  transform: translateY(-10px);
  transition: all 0.3s ease;
}

.product-card:hover .product-actions {
  opacity: 1;
  transform: translateY(0);
}

.action-btn {
  background: rgba(255, 255, 255, 0.95);
  border: none;
  padding: 8px;
  border-radius: 8px;
  cursor: pointer;
  backdrop-filter: blur(10px);
  transition: all 0.3s ease;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(255, 255, 255, 0.8);
}

.action-btn:hover {
  background: white;
  transform: scale(1.15);
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
}

.action-btn.edit:hover {
  background: #dbeafe;
}

.action-btn.delete:hover {
  background: #fef2f2;
}

.action-icon {
  font-size: 0.875rem;
}

/* Product Info */
.product-info {
  padding: 16px;
}

.product-name {
  font-weight: 700;
  color: #1e293b;
  margin: 0 0 8px 0;
  font-size: 1.125rem;
  line-height: 1.3;
  min-height: 2.6em;
  transition: color 0.3s ease;
  cursor: pointer;
}

.product-card:hover .product-name {
  color: #3b82f6;
}

.product-code-display {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
  padding: 6px 10px;
  background: #f8fafc;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
}

.code-label {
  font-size: 0.75rem;
  font-weight: 700;
  color: #64748b;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.code-value {
  font-family: 'Courier New', monospace;
  font-weight: 800;
  color: #1e293b;
  font-size: 0.875rem;
}

.product-category {
  color: #64748b;
  font-size: 0.875rem;
  margin: 0 0 8px 0;
  line-height: 1.5;
  padding: 4px 10px;
  background: #f1f5f9;
  border-radius: 20px;
  display: inline-block;
}

.product-price {
  font-weight: 800;
  color: #1e293b;
  font-size: 1.25rem;
  margin: 0 0 8px 0;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.product-estimasi {
  color: #64748b;
  font-size: 0.75rem;
  margin: 0 0 12px 0;
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  background: #f8fafc;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
  display: inline-block;
}

.product-description {
  margin-bottom: 12px;
  padding: 8px 10px;
  background: #f8fafc;
  border-radius: 8px;
  border-left: 3px solid #3b82f6;
  display: flex;
  align-items: flex-start;
  gap: 6px;
}

.description-icon {
  font-size: 0.875rem;
  color: #3b82f6;
}

.description-text {
  margin: 0;
  font-size: 0.8rem;
  color: #475569;
  line-height: 1.5;
}

.product-status {
  display: inline-block;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.status-available {
  background: linear-gradient(135deg, #d1fae5, #a7f3d0);
  color: #065f46;
  border: 1px solid #a7f3d0;
}

.status-low-stock {
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  color: #d97706;
  border: 1px solid #fde68a;
}

.status-out-of-stock {
  background: linear-gradient(135deg, #fee2e2, #fca5a5);
  color: #dc2626;
  border: 1px solid #fca5a5;
}

.status-preorder {
  background: linear-gradient(135deg, #fef9c3, #fde047);
  color: #854d0e;
  border: 1px solid #fde047;
}

/* Product Footer */
.product-footer {
  padding: 0 16px 16px 16px;
}

.pesan-btn {
  width: 100%;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  color: white;
  border: none;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
  position: relative;
  overflow: hidden;
}

.pesan-btn::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
  transition: left 0.5s ease;
}

.pesan-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #2563eb, #1e40af);
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
}

.pesan-btn:hover:not(:disabled)::before {
  left: 100%;
}

.pesan-btn:disabled {
  background: #9ca3af;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

.pesan-btn:disabled::before {
  display: none;
}

.pesan-icon {
  font-size: 1rem;
}

.product-hover-effect {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(139, 92, 246, 0.1));
  opacity: 0;
  transition: opacity 0.3s ease;
  pointer-events: none;
}

.product-card:hover .product-hover-effect {
  opacity: 1;
}

/* Add Card */
.add-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  border: 2px dashed #d1d5db;
  background: #f8fafc;
  text-align: center;
  padding: 40px 20px;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
  border-radius: 14px;
}

.add-card:hover {
  border-color: #3b82f6;
  background: #f0f9ff;
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.15);
}

.add-card-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  position: relative;
  z-index: 2;
}

.add-icon {
  font-size: 2.5rem;
  color: #3b82f6;
  margin-bottom: 6px;
  font-weight: 300;
}

.add-card h3 {
  font-weight: 600;
  color: #1e293b;
  margin: 0;
  font-size: 1rem;
}

.add-card p {
  color: #64748b;
  font-size: 0.8rem;
  margin: 0;
  line-height: 1.4;
}

.add-card-hover {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(135deg, rgba(59, 130, 246, 0.05), rgba(139, 92, 246, 0.05));
  opacity: 0;
  transition: opacity 0.3s ease;
}

.add-card:hover .add-card-hover {
  opacity: 1;
}

/* ===== SEARCH BOX ===== */
.search-box {
  position: relative;
  max-width: 300px;
  width: 100%;
  min-width: 200px;
}

.search-input {
  width: 100%;
  padding: 12px 48px 12px 48px;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  font-size: 0.9rem;
  transition: all 0.3s ease;
  background: white;
  font-weight: 500;
  box-sizing: border-box;
}

.search-input:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
  transform: translateY(-1px);
}

.search-input::placeholder {
  color: #9ca3af;
}

.search-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: #64748b;
  font-size: 1rem;
}

.search-clear {
  position: absolute;
  right: 14px;
  top: 50%;
  transform: translateY(-50%);
  cursor: pointer;
  color: #64748b;
  padding: 6px;
  border-radius: 6px;
  transition: all 0.2s;
  font-size: 0.875rem;
}

.search-clear:hover {
  background: #f1f5f9;
  color: #374151;
}

/* ===== CATEGORY FILTER ===== */
.category-filter-section {
  background: white;
  border-radius: 16px;
  padding: 20px;
  margin-bottom: 24px;
  box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);
  border: 1px solid #f1f5f9;
  width: 100%;
  box-sizing: border-box;
}

.category-filter {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  width: 100%;
}

.category-dropdown {
  padding: 12px 16px;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  font-size: 0.875rem;
  font-weight: 500;
  background: white;
  color: #374151;
  cursor: pointer;
  transition: all 0.3s ease;
  min-width: 200px;
  appearance: none;
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
  background-position: right 12px center;
  background-repeat: no-repeat;
  background-size: 16px;
  padding-right: 40px;
}

.category-dropdown:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
  transform: translateY(-1px);
}

.category-dropdown:hover {
  border-color: #3b82f6;
}

/* ===== EMPTY STATE ===== */
.empty-state {
  text-align: center;
  padding: 60px 20px;
  color: #64748b;
  grid-column: 1 / -1;
}

.empty-illustration {
  max-width: 350px;
  margin: 0 auto;
}

.empty-icon {
  font-size: 3.5rem;
  margin-bottom: 16px;
  opacity: 0.5;
}

.empty-illustration h3 {
  font-size: 1.25rem;
  font-weight: 700;
  color: #374151;
  margin: 0 0 8px 0;
}

.empty-illustration p {
  margin: 0 0 20px 0;
  line-height: 1.5;
  font-size: 0.9rem;
}

.empty-action-btn {
  background: #3b82f6;
  color: white;
  border: none;
  padding: 12px 24px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
  font-size: 0.9rem;
}

.empty-action-btn:hover {
  background: #2563eb;
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(37, 99, 235, 0.4);
}

/* ===== LOADING STATE ===== */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  color: #64748b;
  grid-column: 1 / -1;
}

.loading-content {
  text-align: center;
}

.loading-spinner {
  width: 50px;
  height: 50px;
  border: 3px solid #f1f5f9;
  border-top: 3px solid #3b82f6;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  margin-bottom: 16px;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* ===== MODAL OVERLAY ===== */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2000;
  padding: 20px;
  backdrop-filter: blur(8px);
  animation: fadeIn 0.4s ease;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

.modal-content {
  background: white;
  border-radius: 20px;
  width: 100%;
  max-width: 500px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.3);
  border: 1px solid rgba(255, 255, 255, 0.2);
  animation: slideUp 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
  position: relative;
}

.modal-content::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, #3b82f6, #8b5cf6, #06b6d4);
  border-radius: 20px 20px 0 0;
}

@keyframes slideUp {
  from {
    transform: translateY(30px) scale(0.95);
    opacity: 0;
  }
  to {
    transform: translateY(0) scale(1);
    opacity: 1;
  }
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 20px 0 20px;
  margin-bottom: 0;
}

.modal-header h3 {
  margin: 0;
  font-size: 1.125rem;
  font-weight: 700;
  color: #1e293b;
}

.close-button {
  background: none;
  border: none;
  font-size: 1.375rem;
  cursor: pointer;
  color: #6b7280;
  padding: 6px;
  border-radius: 6px;
  transition: all 0.2s;
}

.close-button:hover {
  background: #f1f5f9;
  color: #374151;
}

.modal-body {
  padding: 20px;
}

.modal-footer {
  display: flex;
  gap: 10px;
  padding: 0 20px 20px 20px;
}

/* ===== SIMPLIFIED PRODUCT MODAL ===== */
.product-modal {
  max-width: 500px;
  max-height: 85vh;
  background: white;
  border-radius: 16px;
  box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
}

.product-modal .modal-header {
  background: linear-gradient(135deg, #3b82f6, #2563eb);
  color: white;
  padding: 20px;
  border-radius: 16px 16px 0 0;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
}

.modal-header-content {
  flex: 1;
}

.product-modal .modal-header h3 {
  margin: 0 0 6px 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: white;
}

.product-modal .modal-header p {
  margin: 0;
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.9);
  opacity: 0.9;
}

.product-modal .close-button {
  background: rgba(255, 255, 255, 0.2);
  border: none;
  color: white;
  width: 32px;
  height: 32px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 1.25rem;
  flex-shrink: 0;
  margin-left: 10px;
}

.product-modal .close-button:hover {
  background: rgba(255, 255, 255, 0.3);
  transform: rotate(90deg);
}

.product-modal .modal-body {
  padding: 20px;
  max-height: 60vh;
  overflow-y: auto;
}

.product-form-simple {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-section-simple {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.form-label-simple {
  font-size: 0.875rem;
  font-weight: 600;
  color: #374151;
  margin: 0;
}

.form-label-simple::after {
  content: ' *';
  color: #ef4444;
}

.form-input-simple,
.form-select-simple,
.form-textarea-simple {
  padding: 12px 14px;
  border: 1.5px solid #e5e7eb;
  border-radius: 8px;
  font-size: 0.875rem;
  color: #374151;
  transition: all 0.3s ease;
  background: white;
  width: 100%;
  box-sizing: border-box;
}

.form-input-simple:focus,
.form-select-simple:focus,
.form-textarea-simple:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.form-input-simple.error,
.form-select-simple.error {
  border-color: #ef4444;
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
}

.form-input-simple:disabled,
.form-select-simple:disabled {
  background: #f3f4f6;
  color: #6b7280;
  cursor: not-allowed;
  border-color: #d1d5db;
}

.form-textarea-simple {
  resize: vertical;
  min-height: 80px;
  font-family: inherit;
  line-height: 1.5;
}

.error-message-simple {
  font-size: 0.75rem;
  color: #ef4444;
  margin-top: 4px;
  font-weight: 500;
}

.form-row-simple {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

/* Image Upload Simplified */
.image-upload-simple {
  margin-top: 4px;
}

.image-dropzone-simple {
  border: 2px dashed #d1d5db;
  border-radius: 10px;
  padding: 30px 20px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  background: #f8fafc;
}

.image-dropzone-simple:hover {
  border-color: #3b82f6;
  background: #f0f9ff;
}

.image-dropzone-simple.has-image {
  border: none;
  padding: 0;
  background: transparent;
}

.upload-placeholder-simple {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
  color: #6b7280;
}

.upload-icon-simple {
  font-size: 2.5rem;
  opacity: 0.5;
  margin-bottom: 5px;
}

.upload-placeholder-simple p {
  margin: 0;
  font-weight: 500;
  font-size: 0.95rem;
}

.upload-placeholder-simple small {
  font-size: 0.75rem;
  color: #9ca3af;
  margin-top: 2px;
}

.image-preview-simple {
  width: 100%;
  height: 160px;
  object-fit: cover;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  border: 1px solid #e5e7eb;
}

.file-input-hidden {
  display: none;
}

/* Price Input with Icon */
.input-with-icon-simple {
  position: relative;
}

.input-icon-simple {
  position: absolute;
  left: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: #6b7280;
  font-weight: 500;
  font-size: 0.875rem;
}

.input-with-icon-simple .form-input-simple {
  padding-left: 36px;
}

/* Profit Display Simplified */
.profit-display-simple {
  background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
  border: 1px solid #bae6fd;
  border-radius: 8px;
  padding: 14px 16px;
  margin: 5px 0;
}

.profit-row-simple {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.9rem;
  color: #0369a1;
}

.profit-value-simple {
  font-weight: 700;
  color: #059669;
  font-size: 0.95rem;
}

/* Info Message untuk Pre-Order */
.info-message-simple {
  margin-top: 6px;
  padding: 8px 10px;
  background: #fef9c3;
  border-radius: 6px;
  font-size: 0.8rem;
  color: #854d0e;
  display: flex;
  align-items: center;
  gap: 8px;
  border: 1px solid #fde047;
}

.info-icon {
  font-size: 0.875rem;
}

/* Char Counter */
.char-counter {
  font-size: 0.75rem;
  color: #64748b;
  text-align: right;
  margin-top: 4px;
}

/* Modal Footer Simplified */
.modal-footer-simple {
  padding: 20px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  gap: 12px;
  background: #f8fafc;
  border-radius: 0 0 16px 16px;
}

.cancel-btn-simple {
  flex: 1;
  padding: 12px 20px;
  background: white;
  border: 1.5px solid #e5e7eb;
  border-radius: 8px;
  color: #374151;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  font-size: 0.875rem;
}

.cancel-btn-simple:hover {
  background: #f3f4f6;
  border-color: #d1d5db;
  transform: translateY(-1px);
}

.save-btn-simple {
  flex: 2;
  padding: 12px 20px;
  background: linear-gradient(135deg, #10b981, #059669);
  border: none;
  border-radius: 8px;
  color: white;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(16, 185, 129, 0.2);
  font-size: 0.875rem;
}

.save-btn-simple:hover:not(:disabled) {
  background: linear-gradient(135deg, #059669, #047857);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.save-btn-simple:disabled {
  background: #9ca3af;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
  opacity: 0.6;
}

/* ===== PESAN MODAL ===== */
.pesan-modal {
  max-width: 450px;
}

.pesan-content {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.product-pesan-info {
  background: #f8fafc;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #e5e7eb;
}

.product-pesan-name {
  margin: 0 0 16px 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: #1e293b;
  text-align: center;
}

.product-pesan-details {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.pesan-detail-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
  border-bottom: 1px dashed #e5e7eb;
}

.pesan-detail-row:last-child {
  border-bottom: none;
}

.detail-label {
  font-size: 0.875rem;
  color: #64748b;
  font-weight: 500;
}

.detail-value {
  font-size: 0.875rem;
  font-weight: 600;
  color: #1e293b;
}

.detail-value.code {
  font-family: 'Courier New', monospace;
  color: #3b82f6;
}

.detail-value.price {
  color: #10b981;
  font-size: 1rem;
}

.detail-value.stock {
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
}

.detail-value.stock.in-stock {
  background: #d1fae5;
  color: #065f46;
}

.detail-value.stock.low-stock {
  background: #fef3c7;
  color: #d97706;
}

.detail-value.stock.out-of-stock {
  background: #fee2e2;
  color: #dc2626;
}

.detail-value.stock.preorder {
  background: #fef9c3;
  color: #854d0e;
}

.detail-value.status {
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
}

.detail-value.status.status-available {
  background: #d1fae5;
  color: #065f46;
}

.detail-value.status.status-low-stock {
  background: #fef3c7;
  color: #d97706;
}

.detail-value.status.status-out-of-stock {
  background: #fee2e2;
  color: #dc2626;
}

.detail-value.status.status-preorder {
  background: #fef9c3;
  color: #854d0e;
}

.detail-value.estimasi {
  font-weight: 600;
  color: #3b82f6;
  background: #dbeafe;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
}

/* Estimasi Selection */
.estimasi-selection-section {
  background: white;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #e5e7eb;
  margin-top: 16px;
}

.estimasi-header {
  margin-bottom: 16px;
}

.estimasi-header h5 {
  margin: 0;
  font-size: 1rem;
  font-weight: 600;
  color: #1e293b;
  display: flex;
  align-items: center;
  gap: 8px;
}

.estimasi-options {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.estimasi-option {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
  background: #f8fafc;
}

.estimasi-option:hover {
  border-color: #3b82f6;
  background: #f0f9ff;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.1);
}

.estimasi-option input[type="radio"] {
  width: 18px;
  height: 18px;
  margin-top: 2px;
  accent-color: #3b82f6;
  cursor: pointer;
}

.estimasi-option-content {
  flex: 1;
}

.estimasi-label {
  font-weight: 600;
  color: #1e293b;
  font-size: 0.9rem;
  display: block;
  margin-bottom: 4px;
}

.estimasi-desc {
  font-size: 0.75rem;
  color: #64748b;
  display: block;
}

/* Estimasi Info untuk Pre-Order */
.estimasi-info {
  background: #fef9c3;
  border-radius: 12px;
  padding: 16px;
  border: 1px solid #fde047;
  margin: 16px 0;
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.estimasi-info .info-icon {
  font-size: 1.5rem;
  color: #854d0e;
}

.estimasi-info .info-content {
  flex: 1;
}

.estimasi-info .info-content strong {
  display: block;
  color: #854d0e;
  font-size: 0.9rem;
  margin-bottom: 4px;
}

.estimasi-info .info-content p {
  margin: 0;
  color: #854d0e;
  font-size: 0.8rem;
  opacity: 0.9;
}

/* Info stok untuk pre-order */
.stock-info.unlimited {
  font-size: 0.8rem;
  margin-top: 4px;
  color: #854d0e;
  font-weight: 500;
  background: rgba(254, 249, 195, 0.5);
  padding: 4px 8px;
  border-radius: 4px;
  display: inline-block;
}

.max-quantity.preorder {
  background: #fef9c3;
  color: #854d0e;
  border-color: #fde047;
}

/* Style untuk input quantity PO */
.quantity-input-large:not(:disabled) {
  border-color: #f59e0b;
}

.quantity-input-large:focus:not(:disabled) {
  border-color: #d97706;
  box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.1);
}

/* Quantity Selection */
.quantity-selection-section {
  background: white;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #e5e7eb;
}

.quantity-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.quantity-header h5 {
  margin: 0;
  font-size: 1rem;
  font-weight: 600;
  color: #1e293b;
}

.max-quantity {
  font-size: 0.75rem;
  color: #64748b;
  background: #f1f5f9;
  padding: 4px 10px;
  border-radius: 20px;
  border: 1px solid #e5e7eb;
}

.quantity-controls-large {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 20px;
  margin-bottom: 20px;
}

.qty-btn-large {
  width: 50px;
  height: 50px;
  background: #3b82f6;
  color: white;
  border: none;
  border-radius: 12px;
  cursor: pointer;
  font-weight: 700;
  font-size: 1.5rem;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.qty-btn-large:hover:not(:disabled) {
  background: #2563eb;
  transform: scale(1.05);
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
}

.qty-btn-large:disabled {
  background: #d1d5db;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

.qty-btn-large.minus {
  background: #6b7280;
}

.qty-btn-large.minus:hover:not(:disabled) {
  background: #4b5563;
}

.quantity-display-large {
  display: flex;
  align-items: center;
  gap: 10px;
}

.quantity-input-large {
  width: 80px;
  padding: 12px;
  border: 2px solid #3b82f6;
  border-radius: 10px;
  text-align: center;
  font-weight: 700;
  font-size: 1.5rem;
  transition: all 0.3s ease;
  background: white;
}

.quantity-input-large:focus {
  outline: none;
  border-color: #1d4ed8;
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
}

.quantity-unit {
  font-size: 1rem;
  font-weight: 600;
  color: #64748b;
}

.quantity-preview {
  background: #f8fafc;
  border-radius: 10px;
  padding: 16px;
  border: 1px solid #e5e7eb;
}

.preview-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  padding-bottom: 8px;
  border-bottom: 1px dashed #e5e7eb;
}

.preview-row:last-child {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.preview-row.total {
  border-top: 2px solid #e5e7eb;
  padding-top: 12px;
  margin-top: 12px;
  font-size: 1.125rem;
}

.estimasi-value {
  font-weight: 500;
  color: #3b82f6;
  font-size: 0.8rem;
  padding: 2px 8px;
  background: #dbeafe;
  border-radius: 12px;
}

.subtotal-amount {
  color: #3b82f6;
  font-weight: 700;
}

.scanner-hint-section {
  background: #f0f9ff;
  border-radius: 10px;
  padding: 16px;
  border: 1px solid #bae6fd;
}

.scanner-hint-content {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.hint-icon {
  font-size: 1.5rem;
  color: #0369a1;
  flex-shrink: 0;
}

.hint-text p {
  margin: 0;
  color: #0369a1;
  font-size: 0.875rem;
  line-height: 1.5;
}

.hint-text p:first-child {
  font-weight: 600;
  margin-bottom: 4px;
}

/* ===== SCANNER MODAL ===== */
.scanner-modal {
  max-width: 500px;
}

.scanner-content {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.product-scanner-summary {
  background: #f8fafc;
  border-radius: 12px;
  padding: 16px;
  border: 1px solid #e5e7eb;
}

.scanner-summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  padding-bottom: 8px;
  border-bottom: 1px dashed #e5e7eb;
}

.scanner-summary-row:last-child {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.summary-label {
  font-size: 0.875rem;
  color: #64748b;
  font-weight: 500;
}

.summary-value {
  font-size: 0.875rem;
  font-weight: 600;
  color: #1e293b;
}

.summary-value.price {
  color: #10b981;
  font-size: 1rem;
}

.summary-value.estimasi {
  color: #3b82f6;
  background: #dbeafe;
  padding: 2px 8px;
  border-radius: 12px;
}

.barcode-display-section {
  background: linear-gradient(135deg, #f8fafc, #f1f5f9);
  padding: 20px;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
}

.barcode-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.barcode-title {
  font-size: 0.875rem;
  font-weight: 700;
  color: #1e293b;
  margin: 0;
  display: flex;
  align-items: center;
  gap: 6px;
}

.barcode-icon {
  font-size: 1.125rem;
}

.scanner-status-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  background: #f3f4f6;
  color: #6b7280;
  border: 1px solid #e5e7eb;
}

.scanner-status-badge.active {
  background: #d1fae5;
  color: #065f46;
  border-color: #a7f3d0;
  animation: pulse 2s infinite;
}

.scanner-dot-small {
  width: 8px;
  height: 8px;
  background: #10b981;
  border-radius: 50%;
  animation: pulse 1s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.5; transform: scale(1.2); }
}

.barcode-display-container {
  background: white;
  padding: 24px;
  border-radius: 10px;
  border: 2px dashed #d1d5db;
  margin-bottom: 16px;
  text-align: center;
  position: relative;
  overflow: hidden;
}

.barcode-display-container::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, #3b82f6, #8b5cf6);
}

.barcode-canvas-scanner {
  width: 100%;
  height: 120px;
}

.barcode-info {
  background: white;
  padding: 12px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
}

.barcode-info-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 6px;
}

.barcode-info-row:last-child {
  margin-bottom: 0;
}

.barcode-label {
  font-size: 0.75rem;
  color: #64748b;
  font-weight: 500;
}

.barcode-value {
  font-size: 0.75rem;
  font-weight: 600;
  color: #1e293b;
}

.barcode-value.code {
  font-family: 'Courier New', monospace;
  color: #3b82f6;
}

.barcode-value.estimasi {
  color: #3b82f6;
  background: #dbeafe;
  padding: 2px 8px;
  border-radius: 12px;
}

.scanner-instructions {
  background: #f0f9ff;
  border-radius: 10px;
  padding: 16px;
  border: 1px solid #bae6fd;
}

.instructions-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}

.instructions-icon {
  font-size: 1.25rem;
  color: #0369a1;
}

.instructions-header h5 {
  margin: 0;
  font-size: 0.875rem;
  font-weight: 600;
  color: #0369a1;
}

.instructions-steps {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.instruction-step {
  display: flex;
  align-items: center;
  gap: 10px;
}

.step-number {
  width: 24px;
  height: 24px;
  background: #3b82f6;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.75rem;
  flex-shrink: 0;
}

.instruction-step p {
  margin: 0;
  color: #0369a1;
  font-size: 0.75rem;
  line-height: 1.4;
}

.alternative-methods {
  display: flex;
  gap: 10px;
}

.manual-confirm-btn {
  flex: 2;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: linear-gradient(135deg, #10b981, #059669);
  color: white;
  border: none;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.manual-confirm-btn:hover {
  background: linear-gradient(135deg, #059669, #047857);
  transform: translateY(-2px);
}

.change-quantity-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: #8b5cf6;
  color: white;
  border: none;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.change-quantity-btn:hover {
  background: #7c3aed;
  transform: translateY(-2px);
}

/* Modal Footer Buttons */
.cancel-btn {
  flex: 1;
  background: #f3f4f6;
  color: #374151;
  border: none;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  font-size: 0.9rem;
}

.cancel-btn:hover {
  background: #e5e7eb;
  transform: translateY(-1px);
}

.next-btn {
  flex: 2;
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  color: white;
  border: none;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
  font-size: 0.9rem;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.next-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #2563eb, #1e40af);
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(59, 130, 246, 0.4);
}

.next-btn:disabled {
  background: #9ca3af;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

.next-icon {
  font-size: 1rem;
}

.back-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: #6b7280;
  color: white;
  border: none;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.back-btn:hover {
  background: #4b5563;
  transform: translateY(-1px);
}

.back-icon {
  font-size: 1rem;
}

.close-scanner-btn {
  flex: 1;
  background: #f3f4f6;
  color: #374151;
  border: none;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.close-scanner-btn:hover {
  background: #e5e7eb;
  transform: translateY(-1px);
}

/* ===== NOTIFICATIONS ===== */
.notification {
  position: fixed;
  top: 20px;
  right: 20px;
  border-radius: 12px;
  padding: 14px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  z-index: 1001;
  animation: slideInRight 0.3s ease-out;
  max-width: 350px;
  backdrop-filter: blur(10px);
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

.notification.success {
  background: white;
  border-left: 4px solid #10b981;
}

.notification.error {
  background: white;
  border-left: 4px solid #ef4444;
}

.notification.scanner {
  background: white;
  border-left: 4px solid #3b82f6;
}

.notification-content {
  display: flex;
  align-items: center;
  gap: 10px;
}

.notification-icon {
  font-size: 1.125rem;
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
  font-size: 1rem;
  transition: all 0.2s;
}

.close-notification:hover {
  background: #f1f5f9;
}

/* ===== FLOATING ACTION BUTTONS ===== */
.fab-container {
  position: fixed;
  bottom: 20px;
  right: 20px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  z-index: 99;
}

.fab {
  width: 50px;
  height: 50px;
  border: none;
  border-radius: 50%;
  cursor: pointer;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  backdrop-filter: blur(10px);
}

.fab:hover {
  transform: translateY(-4px) scale(1.1);
  box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);
}

.cart-fab {
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
}

.top-fab {
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
}

.fab-icon {
  font-size: 1.125rem;
  color: white;
}

.fab-badge {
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

/* ===== HEADER & SIDEBAR ===== */
.content-header {
  background: white;
  padding: 16px 24px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 1px 10px rgba(0, 0, 0, 0.08);
  position: sticky;
  top: 0;
  z-index: 100;
  backdrop-filter: blur(10px);
  width: 100%;
  box-sizing: border-box;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 16px;
}

.sidebar-toggle {
  background: none;
  border: none;
  padding: 8px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
  display: none;
}

.sidebar-toggle:hover {
  background: #f1f5f9;
}

.toggle-icon {
  font-size: 1.25rem;
  color: #64748b;
}

.header-left .page-title {
  font-size: 1.5rem;
  font-weight: 800;
  color: #1e293b;
  margin: 0;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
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
  padding: 10px;
  border-radius: 10px;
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
  top: -6px;
  right: -6px;
  background: #ef4444;
  color: white;
  border-radius: 50%;
  width: 18px;
  height: 18px;
  font-size: 0.7rem;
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
  padding: 6px 10px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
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

.avatar-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.avatar-initials {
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

/* Sidebar */
.sidebar {
  width: 260px;
  background: white;
  border-right: 1px solid #e5e7eb;
  transition: all 0.3s ease;
  position: relative;
  flex-shrink: 0;
  height: calc(100vh - 70px);
  position: sticky;
  top: 70px;
}

.sidebar-collapsed {
  width: 70px;
}

.sidebar-nav {
  padding: 20px 0;
}

.sidebar-btn {
  display: flex;
  align-items: center;
  gap: 12px;
  width: 100%;
  padding: 14px 20px;
  border: none;
  background: none;
  cursor: pointer;
  transition: all 0.3s ease;
  color: #64748b;
  font-weight: 500;
  position: relative;
}

.sidebar-btn:hover {
  background: #f8fafc;
  color: #1e293b;
}

.sidebar-btn.active {
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  color: white;
  box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
}

.sidebar-btn.active::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 4px;
  background: #3b82f6;
}

.sidebar-icon {
  font-size: 1.125rem;
  width: 24px;
  text-align: center;
  flex-shrink: 0;
}

.sidebar-text {
  font-size: 0.875rem;
  font-weight: 500;
  white-space: nowrap;
  transition: opacity 0.3s ease;
}

.sidebar-collapsed .sidebar-text {
  opacity: 0;
  width: 0;
  overflow: hidden;
}

.sidebar-collapse-btn {
  position: absolute;
  bottom: 20px;
  right: -12px;
  width: 24px;
  height: 24px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 50%;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.3s ease;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.sidebar-collapse-btn:hover {
  background: #f8fafc;
  transform: scale(1.1);
}

.collapse-icon {
  font-size: 0.75rem;
  color: #64748b;
  font-weight: bold;
}

.content-expanded {
  margin-left: 0;
}

/* Custom scrollbar untuk main content */
.main-content::-webkit-scrollbar {
  width: 12px;
}

.main-content::-webkit-scrollbar-track {
  background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
  border-radius: 8px;
  margin: 4px;
}

.main-content::-webkit-scrollbar-thumb {
  background: linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%);
  border-radius: 8px;
  border: 2px solid #f8fafc;
  transition: all 0.3s ease;
}

.main-content::-webkit-scrollbar-thumb:hover {
  background: linear-gradient(180deg, #94a3b8 0%, #64748b 100%);
}

.main-content::-webkit-scrollbar-thumb:active {
  background: linear-gradient(180deg, #64748b 0%, #475569 100%);
}

.main-content::-webkit-scrollbar-corner {
  background: #f8fafc;
}

.add-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  background: linear-gradient(135deg, #10b981, #059669);
  color: white;
  border: none;
  padding: 12px 20px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.add-btn:hover {
  background: linear-gradient(135deg, #059669, #047857);
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(16, 185, 129, 0.4);
}

.scanner-guide-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  background: linear-gradient(135deg, #8b5cf6, #7c3aed);
  color: white;
  border: none;
  padding: 12px 20px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(139, 92, 246, 0.3);
}

.scanner-guide-btn:hover {
  background: linear-gradient(135deg, #7c3aed, #6d28d9);
  transform: translateY(-2px);
  box-shadow: 0 6px 18px rgba(124, 58, 237, 0.4);
}

.btn-icon {
  font-size: 1.125rem;
}

/* ===== RESPONSIVE DESIGN ===== */
@media (max-width: 1024px) {
  .sidebar {
    position: fixed;
    left: 0;
    top: 70px;
    bottom: 0;
    z-index: 90;
    transform: translateX(-100%);
    box-shadow: 10px 0 30px rgba(0, 0, 0, 0.1);
  }
  
  .sidebar.sidebar-collapsed {
    transform: translateX(-100%);
  }
  
  .sidebar-open .sidebar {
    transform: translateX(0);
  }
  
  .main-content {
    margin-left: 0 !important;
  }
  
  .sidebar-toggle {
    display: block;
  }
  
  .sidebar-collapse-btn {
    display: none;
  }
  
  .products-grid {
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
  }
}

@media (max-width: 768px) {
  .main-content {
    padding: 16px;
  }
  
  .content-header {
    padding: 14px 16px;
  }
  
  .header-left {
    gap: 12px;
  }
  
  .page-title {
    font-size: 1.25rem;
  }
  
  .action-bar {
    flex-direction: column;
    gap: 14px;
    align-items: stretch;
    padding: 16px;
  }
  
  .action-right {
    justify-content: center;
  }
  
  .search-box {
    max-width: none;
  }
  
  .products-grid {
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
  }
  
  .products-section {
    padding: 20px;
  }
  
  .modal-content {
    margin: 16px;
    max-height: calc(100vh - 32px);
  }
  
  .alternative-methods {
    flex-direction: column;
  }
  
  .pagination-controls {
    flex-direction: column;
  }
}

@media (max-width: 480px) {
  .products-grid {
    grid-template-columns: 1fr;
  }
  
  .product-card {
    margin: 0;
  }
  
  .product-info {
    padding: 16px;
  }
  
  .empty-state {
    padding: 40px 16px;
  }
  
  .notification {
    right: 16px;
    left: 16px;
    max-width: none;
  }
  
  .header-right {
    gap: 10px;
  }
  
  .user-name {
    display: none;
  }
  
  .modal-footer {
    flex-direction: column;
  }
  
  .fab-container {
    bottom: 16px;
    right: 16px;
  }
  
  .fab {
    width: 44px;
    height: 44px;
  }
  
  .fab-icon {
    font-size: 1rem;
  }
  
  .quantity-controls-large {
    flex-direction: column;
    gap: 10px;
  }
  
  .qty-btn-large {
    width: 40px;
    height: 40px;
    font-size: 1.25rem;
  }
  
  .quantity-display-large {
    flex-direction: column;
    gap: 5px;
  }
  
  .pagination-nav-btn {
    width: 100%;
  }
  
  .pagination-numbers {
    justify-content: center;
    flex-wrap: wrap;
  }
  
  .form-row-simple {
    grid-template-columns: 1fr;
    gap: 16px;
  }
}

/* Smooth scroll for the entire page */
html {
  scroll-behavior: smooth;
}

/* Glass morphism effect for sticky elements */
.content-header,
.section-header {
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  background: rgba(255, 255, 255, 0.9);
}

/* Gradient border for cards on hover */
.product-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  border-radius: 14px;
  padding: 2px;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6, #3b82f6);
  -webkit-mask: 
    linear-gradient(#fff 0 0) content-box, 
    linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  opacity: 0;
  transition: opacity 0.3s ease;
  z-index: -1;
}

.product-card:hover::before {
  opacity: 1;
}
</style>