<template>
  <div class="kasir-page">
    <!-- Header -->
    <header class="content-header">
      <div class="header-left">
        <button class="sidebar-toggle" @click="toggleSidebar">
          <span class="toggle-icon">☰</span>
        </button>
        <h1 class="page-title">📁 Kategori Produk</h1>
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
            <button @click="openAddCategory" class="add-btn">
              <span class="btn-icon">+</span>
              Tambah Kategori
            </button>
          </div>
          <div class="action-right">
            <div class="search-box">
              <div class="search-icon">🔍</div>
              <input 
                type="text" 
                v-model="searchQuery"
                placeholder="Cari kategori..."
                class="search-input"
                @input="handleSearch"
              />
              <div v-if="searchQuery" class="search-clear" @click="clearSearch">
                ✕
              </div>
            </div>
          </div>
        </div>
        
        <!-- Categories Grid -->
        <div class="categories-section">
          <div class="section-header">
            <h3>📂 Daftar Kategori</h3>
            <p class="section-subtitle">{{ filteredCategories.length }} kategori ditemukan</p>
          </div>

          <div class="categories-grid">
            <div 
              v-for="category in paginatedCategories" 
              :key="category.id"
              class="category-card"
            >
              <div class="category-header">
                <div class="category-image" @click="navigateToProducts(category.id)">
                  <img :src="getCategoryImage(category.gambar)" :alt="category.kategori" 
                       @error="handleImageError" />
                  <div class="category-badge">
                    <span class="product-count">{{ getProductCountByCategory(category.id) }}</span>
                    <span class="product-text">produk</span>
                  </div>
                </div>
                <div class="category-actions">
                  <button @click.stop="editCategory(category)" class="action-btn edit" title="Edit">
                    <span class="action-icon">✏️</span>
                  </button>
                  <button @click.stop="deleteCategory(category.id)" class="action-btn delete" title="Hapus">
                    <span class="action-icon">🗑️</span>
                  </button>
                </div>
              </div>
              
              <div class="category-info">
                <h3 class="category-name" @click="navigateToProducts(category.id)">
                  {{ category.kategori }}
                </h3>
              </div>

              <div class="category-hover-effect"></div>
            </div>
            
            <!-- Add Category Card -->
            <div class="category-card add-card" @click="openAddCategory">
              <div class="add-card-content">
                <div class="add-icon">+</div>
                <h3>Tambah Kategori Baru</h3>
                <p>Klik untuk menambah kategori produk baru</p>
              </div>
              <div class="add-card-hover"></div>
            </div>
          </div>

          <!-- Empty State -->
          <div v-if="filteredCategories.length === 0 && !loading" class="empty-state">
            <div class="empty-illustration">
              <div class="empty-icon">📁</div>
              <h3>Tidak ada kategori ditemukan</h3>
              <p v-if="searchQuery">Coba ubah kata kunci pencarian Anda</p>
              <p v-else>Mulai dengan menambahkan kategori pertama Anda</p>
              <button @click="openAddCategory" class="empty-action-btn">
                + Tambah Kategori Pertama
              </button>
            </div>
          </div>

          <!-- Loading State -->
          <div v-if="loading" class="loading-state">
            <div class="loading-content">
              <div class="loading-spinner"></div>
              <p>Memuat data kategori...</p>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="totalPages > 1" class="pagination">
            <button @click="prevPage" class="page-btn" :disabled="currentPage === 1">
              ‹ Sebelumnya
            </button>
            
            <div class="page-numbers">
              <button 
                v-for="page in visiblePages" 
                :key="page" 
                @click="goToPage(page)" 
                class="page-number" 
                :class="{ 'active': currentPage === page }"
              >
                {{ page }}
              </button>
              
              <!-- Ellipsis -->
              <span v-if="showLeftEllipsis" class="ellipsis">…</span>
              <span v-if="showRightEllipsis" class="ellipsis">…</span>
            </div>
            
            <button @click="nextPage" class="page-btn" :disabled="currentPage === totalPages">
              Selanjutnya ›
            </button>
          </div>
        </div>
      </main>
    </div>

    <!-- Add/Edit Category Modal -->
    <div v-if="showCategoryModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h3>{{ isEditingCategory ? '✏️ Edit Kategori' : '➕ Tambah Kategori' }}</h3>
          <button @click="closeCategoryModal" class="close-button">×</button>
        </div>
        
        <div class="modal-body">
          <div class="form-group">
            <label>Nama Kategori <span class="required">*</span></label>
            <input 
              type="text" 
              v-model="categoryForm.kategori"
              class="form-input"
              placeholder="Masukkan nama kategori"
              :class="{ 'error': categoryError }"
              maxlength="50"
            />
            <div class="input-help">
              Maksimal 50 karakter. Saat ini: {{ categoryForm.kategori.length }}/50
            </div>
            <span v-if="categoryError" class="error-text">{{ categoryError }}</span>
          </div>

          <div class="form-group">
            <label>Gambar Kategori</label>
            <div class="upload-area" 
                 @click="triggerFileInput" 
                 @dragover.prevent="isDragging = true"
                 @dragleave.prevent="isDragging = false"
                 @drop.prevent="handleDrop"
                 :class="{ 'dragover': isDragging, 'has-file': selectedFile }">
              <div class="upload-content">
                <span class="upload-icon">📷</span>
                <p class="upload-text" v-if="!selectedFile">
                  Klik atau drag & drop file di sini
                </p>
                <p class="upload-text" v-else>
                  File terpilih: {{ selectedFile.name }}
                </p>
                <p class="upload-subtext">Format: JPG, PNG, GIF, WebP (Maks. 2MB)</p>
              </div>
              <input 
                type="file" 
                ref="fileInput"
                @change="handleFileSelect"
                accept="image/*"
                class="file-input"
              />
            </div>
          </div>

          <div v-if="filePreview" class="file-preview">
            <img :src="filePreview" alt="Preview" class="preview-image" />
            <div class="file-info">
              <p class="file-name" v-if="selectedFile">{{ selectedFile.name }}</p>
              <p class="file-size" v-if="selectedFile">{{ formatFileSize(selectedFile.size) }}</p>
              <button @click="removeFile" class="remove-file-btn">Hapus Gambar</button>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closeCategoryModal" class="cancel-btn">
            Batal
          </button>
          <button @click="saveCategory" class="save-btn" :disabled="saving || !categoryForm.kategori">
            <span v-if="saving" class="loading-spinner-small"></span>
            {{ saving ? 'Menyimpan...' : 'Simpan' }}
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

    <!-- Error Notification -->
    <div v-if="showError" class="error-notification">
      <div class="error-content">
        <span class="error-icon">❌</span>
        <span class="error-text">{{ errorMessage }}</span>
        <button @click="showError = false" class="close-notification">×</button>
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

// State
const categories = ref([])
const products = ref([])
const loading = ref(false)
const showCategoryModal = ref(false)
const categoryForm = ref({
  id: null,
  kategori: '',
  gambar: null
})
const isEditingCategory = ref(false)
const categoryError = ref('')
const saving = ref(false)
const sidebarOpen = ref(true)

// Search and Filter
const searchQuery = ref('')

// File upload states
const isDragging = ref(false)
const selectedFile = ref(null)
const filePreview = ref('')

// Notification states
const showSuccess = ref(false)
const showError = ref(false)
const successMessage = ref('')
const errorMessage = ref('')

const cartItems = ref([])
const userInfo = ref(null)
const showFAB = ref(false)
const showUserDropdown = ref(false)

// Menu items untuk kasir
const menuItems = [
  { id: 'kategori', name: 'Kategori', icon: '📁', path: '/kasir/kategori' },
  { id: 'produk', name: 'Produk', icon: '📦', path: '/kasir/produk' },
  { id: 'transaksi', name: 'Transaksi', icon: '💳', path: '/kasir/transaksi' },
  { id: 'laporan', name: 'Laporan', icon: '📊', path: '/kasir/laporan' }
]

// Computed
const filteredCategories = computed(() => {
  let filtered = categories.value

  if (searchQuery.value) {
    const query = searchQuery.value.toLowerCase()
    filtered = filtered.filter(category => 
      category.kategori.toLowerCase().includes(query)
    )
  }

  return filtered
})

// Pagination: tampilkan maksimal 5 kategori per halaman
const currentPage = ref(1)
const pageSize = ref(5)

const totalPages = computed(() => {
  return Math.max(1, Math.ceil(filteredCategories.value.length / pageSize.value))
})

const pages = computed(() => {
  return Array.from({ length: totalPages.value }, (_, i) => i + 1)
})

const paginatedCategories = computed(() => {
  const start = (currentPage.value - 1) * pageSize.value
  return filteredCategories.value.slice(start, start + pageSize.value)
})

// show up to N page buttons (visual pagination), keep items per page = 5
const maxPageButtons = 5

const visiblePages = computed(() => {
  const total = totalPages.value
  const max = Math.min(maxPageButtons, total)
  if (total <= max) return Array.from({ length: total }, (_, i) => i + 1)

  // center current page within visible range when possible
  let start = currentPage.value - Math.floor(max / 2)
  if (start < 1) start = 1
  let end = start + max - 1
  if (end > total) {
    end = total
    start = total - max + 1
  }
  return Array.from({ length: end - start + 1 }, (_, i) => start + i)
})

const showLeftEllipsis = computed(() => {
  return visiblePages.value.length && visiblePages.value[0] > 2
})
const showRightEllipsis = computed(() => {
  return visiblePages.value.length && visiblePages.value[visiblePages.value.length - 1] < totalPages.value - 1
})

const goToPage = (p) => {
  if (p >= 1 && p <= totalPages.value) currentPage.value = p
}
const nextPage = () => {
  if (currentPage.value < totalPages.value) currentPage.value++
}
const prevPage = () => {
  if (currentPage.value > 1) currentPage.value--
}

/* Load data */
const loadData = async () => {
  try {
    loading.value = true
    const [categoriesRes, productsRes] = await Promise.all([
      $api.getKategori(),
      $api.getProduk()
    ])
    
    if (categoriesRes.success) {
      categories.value = categoriesRes.data || []
      console.log('Categories loaded:', categories.value)
    }
    if (productsRes.success) products.value = productsRes.data || []
  } catch (error) {
    console.error('Error loading data:', error)
    showErrorNotification('Gagal memuat data: ' + error.message)
  } finally {
    loading.value = false
  }
}

// Search and Filter methods
const handleSearch = () => {
  // Debounce search if needed
}

const clearSearch = () => {
  searchQuery.value = ''
}

// Category methods
const openAddCategory = () => {
  categoryForm.value = {
    id: null,
    kategori: '',
    gambar: null
  }
  isEditingCategory.value = false
  selectedFile.value = null
  filePreview.value = ''
  categoryError.value = ''
  showCategoryModal.value = true
}

const editCategory = (category) => {
  categoryForm.value = {
    id: category.id,
    kategori: category.kategori,
    gambar: category.gambar
  }
  isEditingCategory.value = true
  selectedFile.value = null
  filePreview.value = category.gambar || ''
  categoryError.value = ''
  showCategoryModal.value = true
}

const closeCategoryModal = () => {
  showCategoryModal.value = false
  categoryForm.value = {
    id: null,
    kategori: '',
    gambar: null
  }
  selectedFile.value = null
  filePreview.value = ''
  isDragging.value = false
  categoryError.value = ''
}

// Save Category dengan Base64
const saveCategory = async () => {
  try {
    saving.value = true
    categoryError.value = ''

    if (!categoryForm.value.kategori.trim()) {
      categoryError.value = 'Nama kategori wajib diisi'
      return
    }

    if (categoryForm.value.kategori.length > 50) {
      categoryError.value = 'Nama kategori maksimal 50 karakter'
      return
    }

    const formData = {
      kategori: categoryForm.value.kategori.trim(),
      gambar: selectedFile.value ? filePreview.value : null
    }

    console.log('Mengirim request kategori:', {
      kategori: formData.kategori,
      hasImage: !!formData.gambar,
      isEditing: isEditingCategory.value
    })

    let response
    if (isEditingCategory.value) {
      response = await $api.updateKategori(categoryForm.value.id, formData)
    } else {
      response = await $api.createKategori(formData)
    }

    if (response.success) {
      showSuccessNotification(
        isEditingCategory.value ? 'Kategori berhasil diperbarui' : 'Kategori berhasil ditambahkan'
      )
      closeCategoryModal()
      await loadData()
    } else {
      if (response.errors?.kategori) {
        categoryError.value = response.errors.kategori[0]
      } else {
        throw new Error(response.message || 'Gagal menyimpan kategori')
      }
    }

  } catch (err) {
    console.error('Error saving category:', err)
    
    let userMessage = 'Gagal menyimpan kategori: '
    
    if (err.message.includes('Nama kategori wajib diisi')) {
      categoryError.value = 'Nama kategori wajib diisi'
      userMessage = 'Nama kategori wajib diisi'
    } else if (err.message.includes('Nama kategori sudah ada')) {
      categoryError.value = 'Nama kategori sudah ada'
      userMessage = 'Nama kategori sudah ada'
    } else if (err.message.includes('404')) {
      userMessage = 'Endpoint tidak ditemukan. Periksa koneksi server.'
    } else if (err.message.includes('405')) {
      userMessage = 'Method tidak diizinkan. Periksa route backend.'
    } else if (err.message.includes('500')) {
      userMessage = 'Terjadi kesalahan server. Periksa log backend.'
    } else {
      userMessage += err.message
    }
    
    showErrorNotification(userMessage)
  } finally {
    saving.value = false
  }
}

const deleteCategory = async (id) => {
  const category = categories.value.find(cat => cat.id === id)
  const productCount = getProductCountByCategory(id)
  
  let message = 'Apakah Anda yakin ingin menghapus kategori ini?'
  if (productCount > 0) {
    message += `\n\nPerhatian: Kategori ini memiliki ${productCount} produk. Produk-produk tersebut akan kehilangan kategori.`
  }

  if (!confirm(message)) return

  try {
    const response = await $api.deleteKategori(id)

    if (response.success) {
      showSuccessNotification('Kategori berhasil dihapus')
      await loadData()
    } else {
      throw new Error(response.message || 'Gagal menghapus kategori')
    }

  } catch (err) {
    console.error('Error deleting category:', err)
    showErrorNotification('Gagal menghapus kategori: ' + err.message)
  }
}

// Navigasi ke produk berdasarkan kategori
const navigateToProducts = (categoryId) => {
  router.push({
    path: '/kasir/produk',
    query: { kategori: categoryId }
  })
}

// Upload gambar Base64
const triggerFileInput = () => {
  document.querySelector('.file-input').click()
}

const handleFileSelect = (event) => {
  const file = event.target.files[0]
  if (file) {
    validateAndSetFile(file)
  }
}

const handleDrop = (event) => {
  isDragging.value = false
  const file = event.dataTransfer.files[0]
  if (file) {
    validateAndSetFile(file)
  }
}

// Fungsi untuk convert file ke Base64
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

const removeFile = () => {
  selectedFile.value = null
  filePreview.value = ''
  if (document.querySelector('.file-input')) {
    document.querySelector('.file-input').value = ''
  }
}

const formatFileSize = (bytes) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

// Helper methods
const getProductCountByCategory = (categoryId) => {
  return products.value.filter(product => product.fid_kategori == categoryId).length
}

const getCategoryImage = (gambar) => {
  if (!gambar) {
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjIwMCIgaGVpZ2h0PSIyMDAiIGZpbGw9IiNGM0Y0RjYiLz48Y2lyY2xlIGN4PSIxMDAiIGN5PSI4MCIgcj0iMzAiIGZpbGw9IiM5Q0EzQUYiLz48cmVjdCB4PSI2MCIgeT0iMTIwIiB3aWR0aD0iODAiIGhlaWdodD0iMjAiIHJ4PSIxMCIgZmlsbD0iIzlDQTNBRiIvPjwvc3ZnPg=='
  }
  
  if (gambar.startsWith('data:image')) {
    return gambar
  }
  
  console.warn('Gambar masih path file, gunakan base64:', gambar)
  return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjIwMCIgaGVpZ2h0PSIyMDAiIGZpbGw9IiNGM0Y0RjYiLz48Y2lyY2xlIGN4PSIxMDAiIGN5PSI4MCIgcj0iMzAiIGZpbGw9IiM5Q0EzQUYiLz48cmVjdCB4PSI2MCIgeT0iMTIwIiB3aWR0aD0iODAiIGhlaWdodD0iMjAiIHJ4PSIxMCIgZmlsbD0iIzlDQTNBRiIvPjwvc3ZnPg=='
}

const handleImageError = (event) => {
  console.log('Image failed to load, using fallback:', event.target.src)
  event.target.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjIwMCIgaGVpZ2h0PSIyMDAiIGZpbGw9IiNGM0Y0RjYiLz48Y2lyY2xlIGN4PSIxMDAiIGN5PSI4MCIgcj0iMzAiIGZpbGw9IiM5Q0EzQUYiLz48cmVjdCB4PSI2MCIgeT0iMTIwIiB3aWR0aD0iODAiIGhlaWdodD0iMjAiIHJ4PSIxMCIgZmlsbD0iIzlDQTNBRiIvPjwvc3ZnPg=='
  event.target.onerror = null
}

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

// User Profile Functions
const getUserInitials = () => {
  const name = userInfo.value?.username || 'Kasir'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

const scrollToTop = () => {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const navigateTo = (path) => {
  router.push(path)
}

// Sidebar Functions
const toggleSidebar = () => {
  sidebarOpen.value = !sidebarOpen.value
}

// User Dropdown Functions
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

// Notification methods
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

// Load user info
const loadUserInfo = () => {
  if (process.client) {
    const savedUser = localStorage.getItem('admin_user')
    if (savedUser) {
      try {
        const userData = JSON.parse(savedUser)
        userInfo.value = userData
        console.log('User info loaded:', userInfo.value)
      } catch (e) {
        console.error('Error parsing user data:', e)
      }
    }
  }
}

onMounted(() => {
  loadUserInfo()
  loadData()
  
  // Load cart from localStorage
  if (process.client) {
    const savedCart = localStorage.getItem('cart')
    if (savedCart) {
      cartItems.value = JSON.parse(savedCart)
    }
    
    // Event listener untuk close dropdown
    document.addEventListener('click', closeDropdownOnClickOutside)
  }

  // Show FAB when scrolling
  window.addEventListener('scroll', () => {
    showFAB.value = window.scrollY > 300
  })
})

onUnmounted(() => {
  if (process.client) {
    document.removeEventListener('click', closeDropdownOnClickOutside)
  }
})

watch(searchQuery, () => {
  currentPage.value = 1
})

watch(filteredCategories, () => {
  if (currentPage.value > totalPages.value) currentPage.value = totalPages.value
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

/* Main Container */
.main-container {
  display: flex;
  min-height: calc(100vh - 70px);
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

/* Main Content */
.main-content {
  flex: 1;
  padding: 24px;
  transition: all 0.3s ease;
  overflow-x: auto;
  max-height: calc(100vh - 70px);
  overflow-y: auto;
}

.content-expanded {
  margin-left: 0;
}

/* Action Bar */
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
  position: sticky;
  top: 0;
  z-index: 10;
  backdrop-filter: blur(10px);
}

.action-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.action-left .add-btn {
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

.action-right {
  display: flex;
  align-items: center;
  gap: 12px;
}

.search-box {
  position: relative;
  max-width: 300px;
}

.search-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: #64748b;
  font-size: 1rem;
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

/* Categories Section */
.categories-section {
  background: white;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 2px 15px rgba(0, 0, 0, 0.08);
  border: 1px solid #f1f5f9;
  margin-bottom: 40px;
}

.section-header {
  margin-bottom: 24px;
  position: sticky;
  top: 80px;
  z-index: 5;
  background: white;
  padding: 10px 0;
  border-radius: 8px;
}

.section-header h3 {
  font-size: 1.25rem;
  font-weight: 700;
  color: #1e293b;
  margin: 0 0 4px 0;
}

.section-subtitle {
  color: #64748b;
  font-size: 0.875rem;
  margin: 0;
}

/* Categories Grid */
.categories-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
}

.category-card {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  overflow: hidden;
  transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  position: relative;
  cursor: pointer;
}

.category-card:hover {
  transform: translateY(-8px) scale(1.02);
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
  border-color: #3b82f6;
}

.category-header {
  position: relative;
}

.category-image {
  height: 160px;
  position: relative;
  overflow: hidden;
  cursor: pointer;
}

.category-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
}

.category-card:hover .category-image img {
  transform: scale(1.12);
}

.category-badge {
  position: absolute;
  top: 12px;
  left: 12px;
  background: rgba(255, 255, 255, 0.95);
  padding: 6px 10px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  gap: 4px;
  backdrop-filter: blur(10px);
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
  border: 1px solid rgba(255, 255, 255, 0.8);
}

.product-count {
  font-weight: 800;
  color: #1e293b;
  font-size: 1rem;
}

.product-text {
  color: #64748b;
  font-size: 0.7rem;
  font-weight: 600;
}

.category-actions {
  position: absolute;
  top: 12px;
  right: 12px;
  display: flex;
  gap: 6px;
  opacity: 0;
  transform: translateY(-10px);
  transition: all 0.3s ease;
}

.category-card:hover .category-actions {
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

.category-info {
  padding: 16px;
  text-align: center;
}

.category-name {
  font-weight: 700;
  color: #1e293b;
  margin: 0;
  font-size: 1.125rem;
  line-height: 1.3;
  cursor: pointer;
  transition: color 0.3s ease;
  padding: 8px 0;
}

.category-name:hover {
  color: #3b82f6;
}

.category-hover-effect {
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

.category-card:hover .category-hover-effect {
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

/* Empty State */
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

/* Loading State */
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

/* Modal Styles */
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
  padding: 20px;
  backdrop-filter: blur(4px);
}

.modal-content {
  background: white;
  border-radius: 18px;
  width: 100%;
  max-width: 480px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.25);
  border: 1px solid #f1f5f9;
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

.save-btn {
  flex: 1;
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
}

.save-btn:hover:not(:disabled) {
  background: linear-gradient(135deg, #2563eb, #1e40af);
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(59, 130, 246, 0.4);
}

.save-btn:disabled {
  background: #9ca3af;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

/* Form styles */
.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 6px;
  font-weight: 600;
  color: #374151;
  font-size: 0.875rem;
}

.form-input {
  width: 100%;
  padding: 12px 14px;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  font-size: 0.9rem;
  transition: all 0.3s ease;
  background: white;
  font-weight: 500;
}

.form-input:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
  transform: translateY(-1px);
}

.form-input.error {
  border-color: #ef4444;
}

.input-help {
  font-size: 0.75rem;
  color: #6b7280;
  margin-top: 4px;
}

.error-text {
  color: #ef4444;
  font-size: 0.8rem;
  margin-top: 4px;
  display: block;
  font-weight: 500;
}

.required {
  color: #ef4444;
}

/* Upload Area */
.upload-area {
  border: 2px dashed #d1d5db;
  border-radius: 14px;
  padding: 30px 20px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s ease;
  background: #f9fafb;
  position: relative;
}

.upload-area:hover, .upload-area.dragover {
  border-color: #3b82f6;
  background: #f0f9ff;
  transform: translateY(-2px);
}

.upload-area.has-file {
  border-color: #10b981;
  background: #f0fdf4;
}

.upload-content {
  pointer-events: none;
}

.upload-icon {
  font-size: 2rem;
  margin-bottom: 10px;
  display: block;
  opacity: 0.7;
}

.upload-text {
  font-weight: 600;
  color: #374151;
  margin: 0 0 4px 0;
  font-size: 0.9rem;
}

.upload-subtext {
  color: #6b7280;
  font-size: 0.8rem;
  margin: 0;
}

.file-input {
  display: none;
}

/* File Preview */
.file-preview {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 16px;
  background: #f8fafc;
  border-radius: 10px;
  margin-top: 14px;
  border: 1px solid #e5e7eb;
}

.preview-image {
  width: 70px;
  height: 70px;
  object-fit: cover;
  border-radius: 10px;
  border: 2px solid #e5e7eb;
}

.file-info {
  flex: 1;
}

.file-name {
  font-weight: 600;
  color: #374151;
  margin: 0 0 4px 0;
  font-size: 0.85rem;
}

.file-size {
  color: #6b7280;
  font-size: 0.75rem;
  margin: 0;
}

.remove-file-btn {
  background: #ef4444;
  color: white;
  border: none;
  padding: 8px 14px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 0.8rem;
  font-weight: 600;
  transition: all 0.3s ease;
}

.remove-file-btn:hover {
  background: #dc2626;
  transform: translateY(-1px);
}

/* Notifications */
.success-notification {
  position: fixed;
  top: 20px;
  right: 20px;
  background: white;
  border-left: 4px solid #10b981;
  border-radius: 10px;
  padding: 14px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  z-index: 1001;
  animation: slideInRight 0.3s ease-out;
  max-width: 350px;
}

.error-notification {
  position: fixed;
  top: 20px;
  right: 20px;
  background: white;
  border-left: 4px solid #ef4444;
  border-radius: 10px;
  padding: 14px;
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  z-index: 1001;
  animation: slideInRight 0.3s ease-out;
  max-width: 350px;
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
  gap: 10px;
}

.success-icon, .error-icon {
  font-size: 1.125rem;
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
}

.close-notification:hover {
  background: #f1f5f9;
}

.loading-spinner-small {
  width: 14px;
  height: 14px;
  border: 2px solid transparent;
  border-top: 2px solid white;
  border-radius: 50%;
  animation: spin 1s linear infinite;
  display: inline-block;
  margin-right: 6px;
}

/* Floating Action Button */
.fab {
  position: fixed;
  bottom: 20px;
  right: 20px;
  width: 50px;
  height: 50px;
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
  font-size: 1.125rem;
  color: white;
}

/* Responsive Design */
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
  
  .categories-grid {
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
  
  .categories-grid {
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
  }
  
  .categories-section {
    padding: 20px;
  }
  
  .modal-content {
    margin: 16px;
    max-height: calc(100vh - 32px);
  }
}

@media (max-width: 480px) {
  .categories-grid {
    grid-template-columns: 1fr;
  }
  
  .category-card {
    margin: 0;
  }
  
  .empty-state {
    padding: 40px 16px;
  }
  
  .success-notification,
  .error-notification {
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
  
  .fab {
    bottom: 16px;
    right: 16px;
    width: 44px;
    height: 44px;
  }
  
  .fab-icon {
    font-size: 1rem;
  }
}

/* Smooth scrolling untuk seluruh halaman */
.main-content {
  scroll-behavior: smooth;
}

/* Custom scrollbar untuk main content */
.main-content::-webkit-scrollbar {
  width: 8px;
}

.main-content::-webkit-scrollbar-track {
  background: #f1f5f9;
  border-radius: 4px;
}

.main-content::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 4px;
}

.main-content::-webkit-scrollbar-thumb:hover {
  background: #94a3b8;
}

/* Sticky efek saat scroll */
.action-bar.sticky,
.section-header.sticky {
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  background: rgba(255, 255, 255, 0.9);
}

/* Animasi fade in untuk card */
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

.category-card {
  animation: fadeInUp 0.5s ease forwards;
  animation-delay: calc(var(--index, 0) * 0.1s);
  opacity: 0;
}

.category-card:nth-child(1) { --index: 1; }
.category-card:nth-child(2) { --index: 2; }
.category-card:nth-child(3) { --index: 3; }
.category-card:nth-child(4) { --index: 4; }
.category-card:nth-child(5) { --index: 5; }
.category-card:nth-child(6) { --index: 6; }
.category-card:nth-child(7) { --index: 7; }
.category-card:nth-child(8) { --index: 8; }
.category-card:nth-child(9) { --index: 9; }
.category-card:nth-child(10) { --index: 10; }

/* Hover efek untuk card */
.category-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  border-radius: 14px;
  padding: 2px;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  -webkit-mask: 
    linear-gradient(#fff 0 0) content-box, 
    linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask-composite: exclude;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.category-card:hover::before {
  opacity: 1;
}

/* Responsive image untuk card */
.category-image img {
  object-position: center;
}

/* Pagination */
.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  margin-top: 32px;
  padding: 16px 0;
}

.page-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 10px 16px;
  background: white;
  border: 2px solid #e5e7eb;
  border-radius: 8px;
  color: #374151;
  font-weight: 600;
  font-size: 0.875rem;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.page-btn:hover:not(:disabled) {
  background: #f8fafc;
  border-color: #d1d5db;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.page-btn:disabled {
  background: #f3f4f6;
  color: #9ca3af;
  cursor: not-allowed;
  border-color: #e5e7eb;
  box-shadow: none;
  transform: none;
}

.page-numbers {
  display: flex;
  align-items: center;
  gap: 4px;
}

.page-number {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  background: white;
  border: 2px solid #e5e7eb;
  border-radius: 8px;
  color: #374151;
  font-weight: 600;
  font-size: 0.875rem;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.page-number:hover {
  background: #f8fafc;
  border-color: #3b82f6;
  color: #3b82f6;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
}

.page-number.active {
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
  border-color: #3b82f6;
  color: white;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
}

.page-number.active:hover {
  background: linear-gradient(135deg, #2563eb, #1e40af);
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(59, 130, 246, 0.4);
}

.ellipsis {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  color: #6b7280;
  font-weight: 600;
  font-size: 1.125rem;
  user-select: none;
}

/* Loading skeleton untuk card */
@keyframes shimmer {
  0% {
    background-position: -200px 0;
  }
  100% {
    background-position: 200px 0;
  }
}

.loading-skeleton {
  background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
  background-size: 200px 100%;
  animation: shimmer 1.5s infinite;
  border-radius: 14px;
  height: 200px;
}
</style>