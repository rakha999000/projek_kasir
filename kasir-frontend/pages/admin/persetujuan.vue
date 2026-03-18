<template>
  <div class="admin-approval-container">
    
    <!-- Header -->
    <div class="page-header">
      <button @click="goBack" class="back-button">
        <span class="back-icon">←</span>
        Back
      </button>
      <h1 class="page-title">Persetujuan Akun Kasir</h1>
      <p class="page-subtitle">Kelola pendaftaran dan status akun kasir</p>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="loading-state">
      <div class="loading-spinner"></div>
      <p>Memuat data admin...</p>
    </div>

    <!-- Error Message -->
    <div v-if="error" class="error-message">
      <div class="error-content">
        <span class="error-icon">⚠️</span>
        <span class="error-text">{{ error }}</span>
        <button @click="loadAdminData" class="retry-button">
          Coba Lagi
        </button>
      </div>
    </div>

    <!-- Admin List -->
    <div v-if="!loading && !error" class="admin-content">
      
      <!-- Tabel Menunggu Persetujuan -->
      <div class="table-section">
        <div class="section-header">
          <h3 class="section-title">
            <span class="section-icon">⏳</span>
            Menunggu Persetujuan
            <span class="badge">{{ pendingAdmins.length }}</span>
          </h3>
          <p class="section-description">
            Akun kasir yang baru mendaftar dan menunggu persetujuan
          </p>
          <div class="auto-delete-info">
            <span class="info-icon">⏰</span>
            Akun akan otomatis terhapus dalam 24 jam jika tidak disetujui
          </div>
        </div>
        
        <div class="table-container">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Foto Profil</th>
                <th>Username</th>
                <th>Email</th>
                <th>Tanggal Daftar</th>
                <th>Persetujuan</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="admin in pendingAdmins" :key="admin.id" class="pending-row">
                <td>
                  <div class="profile-photo-cell">
                    <img 
                      :src="getAdminPhoto(admin.gambar)" 
                      :alt="admin.username"
                      class="profile-photo"
                      @error="handleImageError"
                    />
                  </div>
                </td>
                <td>
                  <span class="username-badge">{{ admin.username }}</span>
                </td>
                <td class="email-cell">
                  <span class="email-text">{{ admin.email }}</span>
                </td>
                <td>
                  <span class="date-cell">{{ formatDate(admin.created_at) }}</span>
                </td>
                <td>
                  <div class="approval-buttons">
                    <button 
                      @click="approveAdmin(admin.id)"
                      class="approve-btn"
                    >
                      <span class="approve-icon">✅</span>
                      Setujui
                    </button>
                    <button 
                      @click="rejectAdmin(admin.id)"
                      class="reject-btn"
                    >
                      <span class="reject-icon">❌</span>
                      Tolak
                    </button>
                  </div>
                </td>
                <td>
                  <span class="status-badge pending">Menunggu</span>
                  <div class="countdown-timer" v-if="getRemainingTime(admin.created_at) > 0">
                    {{ formatTime(getRemainingTime(admin.created_at)) }}
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
          
          <!-- Empty State -->
          <div v-if="pendingAdmins.length === 0" class="empty-state">
            <div class="empty-icon">⏳</div>
            <p>Tidak ada akun kasir yang menunggu persetujuan</p>
            <p class="empty-description">
              Semua pendaftaran akun kasir telah diproses
            </p>
          </div>
        </div>
      </div>

      <!-- Tabel Admin Aktif -->
      <div class="table-section">
        <div class="section-header">
          <h3 class="section-title">
            <span class="section-icon">👥</span>
            Daftar Admin Aktif
            <span class="badge">{{ activeAdmins.length }}</span>
          </h3>
          <p class="section-description">
            Semua akun admin dan kasir yang aktif di sistem
          </p>
        </div>
        
        <div class="table-container">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Foto Profil</th>
                <th>Username</th>
                <th>Email</th>
                <th>Level</th>
                <th>Status</th>
                <th>Login Attempts</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr 
                v-for="admin in activeAdmins" 
                :key="admin.id"
              >
                <td>
                  <div class="profile-photo-cell">
                    <img 
                      :src="getAdminPhoto(admin.gambar)" 
                      :alt="admin.username"
                      class="profile-photo"
                      @error="handleImageError"
                    />
                  </div>
                </td>
                <td>
                  <span class="username-badge">{{ admin.username }}</span>
                </td>
                <td class="email-cell">
                  <span class="email-text">{{ admin.email }}</span>
                </td>
                <td>
                  <span :class="['level-badge', admin.level]">
                    {{ formatLevel(admin.level) }}
                  </span>
                </td>
                <td>
                  <span :class="['status-badge', admin.status]">
                    {{ formatStatus(admin.status) }}
                  </span>
                </td>
                <td>
                  <span class="attempts-cell" :class="{ 'high-attempts': admin.login_attemps > 3 }">
                    {{ admin.login_attemps }}
                  </span>
                </td>
                <td>
                  <div class="action-buttons">
                    <!-- Hanya bisa edit kasir -->
                    <button 
                      v-if="admin.level === 'kasir'"
                      @click="openEditModal(admin)"
                      class="action-btn edit"
                      title="Edit Kasir"
                    >
                      ✏️
                    </button>
                    <button 
                      v-if="admin.level === 'kasir'"
                      @click="openPhotoModal(admin)"
                      class="action-btn photo"
                      title="Edit Foto Profil"
                    >
                      📷
                    </button>
                    <button 
                      v-if="admin.level === 'kasir'"
                      @click="resetPassword(admin.id)"
                      class="action-btn reset"
                      title="Reset Password"
                    >
                      🔄
                    </button>
                    <button 
                      v-if="admin.level === 'kasir' && admin.status === 'on'" 
                      @click="toggleStatus(admin.id, 'off')"
                      class="action-btn suspend"
                      title="Nonaktifkan"
                    >
                      ⏸️
                    </button>
                    <button 
                      v-if="admin.level === 'kasir' && admin.status !== 'on'" 
                      @click="toggleStatus(admin.id, 'on')"
                      class="action-btn activate"
                      title="Aktifkan"
                    >
                      ▶️
                    </button>
                    <button 
                      v-if="admin.level === 'kasir'"
                      @click="blockAdmin(admin.id)"
                      class="action-btn block"
                      title="Blokir"
                    >
                      🚫
                    </button>
                    <button 
                      v-if="admin.level === 'kasir'"
                      @click="deleteAdmin(admin.id)"
                      class="action-btn delete"
                      title="Hapus"
                    >
                      🗑️
                    </button>
                    <span v-if="admin.level === 'super_admin'" class="no-action-text">
                      Tidak dapat diubah
                    </span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
          
          <!-- Empty State -->
          <div v-if="activeAdmins.length === 0" class="empty-state">
            <div class="empty-icon">👥</div>
            <p>Belum ada admin yang aktif</p>
          </div>
        </div>
      </div>

      <!-- Tabel Admin yang Ditolak/Blokir -->
      <div class="table-section">
        <div class="section-header">
          <h3 class="section-title">
            <span class="section-icon">🚫</span>
            Admin Ditolak & Diblokir
            <span class="badge">{{ blockedAdmins.length }}</span>
          </h3>
          <p class="section-description">
            Akun yang ditolak pendaftaran atau diblokir karena pelanggaran
          </p>
        </div>
        
        <div class="table-container">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Foto Profil</th>
                <th>Username</th>
                <th>Email</th>
                <th>Level</th>
                <th>Status</th>
                <th>Alasan</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr 
                v-for="admin in blockedAdmins" 
                :key="admin.id"
              >
                <td>
                  <div class="profile-photo-cell">
                    <img 
                      :src="getAdminPhoto(admin.gambar)" 
                      :alt="admin.username"
                      class="profile-photo"
                      @error="handleImageError"
                    />
                  </div>
                </td>
                <td>
                  <span class="username-badge">{{ admin.username }}</span>
                </td>
                <td class="email-cell">
                  <span class="email-text">{{ admin.email }}</span>
                </td>
                <td>
                  <span :class="['level-badge', admin.level]">
                    {{ formatLevel(admin.level) }}
                  </span>
                </td>
                <td>
                  <span :class="['status-badge', admin.status]">
                    {{ formatStatus(admin.status) }}
                  </span>
                </td>
                <td>
                  <span class="reason-cell">
                    {{ getBlockReason(admin) }}
                  </span>
                </td>
                <td>
                  <div class="action-buttons">
                    <button 
                      v-if="admin.level === 'kasir'"
                      @click="unblockAdmin(admin.id)"
                      class="action-btn activate"
                      title="Aktifkan Kembali (Reset Attempts)"
                    >
                      🔄
                    </button>
                    <button 
                      v-if="admin.level === 'kasir'"
                      @click="deleteAdmin(admin.id)"
                      class="action-btn delete"
                      title="Hapus Permanen"
                    >
                      🗑️
                    </button>
                    <span v-if="admin.level === 'super_admin'" class="no-action-text">
                      Tidak dapat diubah
                    </span>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
          
          <!-- Empty State -->
          <div v-if="blockedAdmins.length === 0" class="empty-state">
            <div class="empty-icon">🚫</div>
            <p>Tidak ada admin yang ditolak atau diblokir</p>
          </div>
        </div>
      </div>

    </div>

    <!-- Edit Modal -->
    <div v-if="showEditModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Edit Kasir</h3>
          <button @click="closeEditModal" class="close-button">×</button>
        </div>
        
        <div class="modal-body">
          <div class="form-group">
            <label>Foto Profil</label>
            <div class="photo-display-section">
              <div class="current-photo">
                <img 
                  :src="getAdminPhoto(editForm.gambar)" 
                  :alt="editForm.username"
                  class="profile-photo-large"
                />
              </div>
              <button @click="openPhotoModal(editForm)" class="change-photo-btn">
                📷 Ubah Foto Profil
              </button>
            </div>
          </div>

          <div class="form-group">
            <label>Email</label>
            <input 
              type="email" 
              v-model="editForm.email"
              class="form-input"
              placeholder="Masukkan email"
            />
          </div>

          <div class="form-group">
            <label>Username</label>
            <input 
              type="text" 
              v-model="editForm.username"
              class="form-input"
              placeholder="Masukkan username"
            />
          </div>

          <div class="form-group">
            <label>Level</label>
            <select v-model="editForm.level" class="form-select" disabled>
              <option value="kasir">Kasir</option>
            </select>
            <p class="input-note">Level kasir tidak dapat diubah</p>
          </div>

          <div class="form-group">
            <label>Status</label>
            <select v-model="editForm.status" class="form-select">
              <option value="on">Aktif</option>
              <option value="off">Nonaktif</option>
              <option value="blokir">Blokir</option>
            </select>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closeEditModal" class="cancel-btn">
            Batal
          </button>
          <button @click="updateAdmin" class="save-btn" :disabled="updating">
            {{ updating ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Photo Upload Modal -->
    <div v-if="showPhotoModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Ubah Foto Profil</h3>
          <button @click="closePhotoModal" class="close-button">×</button>
        </div>
        
        <div class="modal-body">
          <div class="form-group">
            <label>Foto Profil Saat Ini</label>
            <div class="current-photo-display">
              <img 
                :src="getAdminPhoto(photoForm.gambar)" 
                :alt="photoForm.username"
                class="profile-photo-large"
              />
            </div>
          </div>

          <div class="form-group">
            <label>Unggah Foto Baru</label>
            <div class="upload-area" @click="triggerFileInput" :class="{ 'dragover': isDragging }"
                 @dragover.prevent="isDragging = true"
                 @dragleave.prevent="isDragging = false"
                 @drop.prevent="handleDrop">
              <div class="upload-content">
                <span class="upload-icon">📷</span>
                <p class="upload-text">Klik atau drag & drop file di sini</p>
                <p class="upload-subtext">Format: JPG, PNG, GIF (Maks. 2MB)</p>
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

          <div v-if="selectedFile" class="file-preview">
            <img :src="filePreview" alt="Preview" class="preview-image" />
            <div class="file-info">
              <p class="file-name">{{ selectedFile.name }}</p>
              <p class="file-size">{{ formatFileSize(selectedFile.size) }}</p>
              <button @click="removeFile" class="remove-file-btn">Hapus</button>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button @click="closePhotoModal" class="cancel-btn">
            Batal
          </button>
          <button @click="uploadPhoto" class="save-btn" :disabled="uploading || !selectedFile">
            {{ uploading ? 'Mengunggah...' : 'Unggah Foto' }}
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

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'

export default {
  name: 'AdminApproval',
  setup() {
    const router = useRouter()

    // Reactive data
    const loading = ref(true)
    const error = ref('')
    const showSuccess = ref(false)
    const successMessage = ref('')
    const showEditModal = ref(false)
    const showPhotoModal = ref(false)
    const updating = ref(false)
    const uploading = ref(false)
    const isDragging = ref(false)
    const selectedFile = ref(null)
    const filePreview = ref('')
    const currentAdminId = ref(null)
    const currentAdminLevel = ref('')
    const autoDeleteTimers = ref(new Map())

    // Admin data
    const admins = ref([])
    const editForm = ref({
      id: 0,
      email: '',
      username: '',
      level: '',
      status: '',
      gambar: ''
    })
    
    const photoForm = ref({
      id: 0,
      username: '',
      email: '',
      gambar: ''
    })

    // Helper function untuk headers
    const getHeaders = () => {
      let savedUser = null;
      if (typeof window !== 'undefined') {
        savedUser = localStorage.getItem('user') || 
                   localStorage.getItem('admin_user') || 
                   localStorage.getItem('auth_user');
      }

      let adminId = '1';
      let adminLevel = 'super_admin';

      if (savedUser) {
        try {
          const userData = JSON.parse(savedUser);
          console.log('🔍 User data from localStorage:', userData);
          
          if (userData.user) {
            adminId = userData.user.id || '1';
            adminLevel = userData.user.level || 'super_admin';
          } else if (userData.data && userData.data.user) {
            adminId = userData.data.user.id || '1';
            adminLevel = userData.data.user.level || 'super_admin';
          } else {
            adminId = userData.id || '1';
            adminLevel = userData.level || 'super_admin';
          }
        } catch (e) {
          console.error('❌ Error parsing user data:', e);
        }
      }

      currentAdminId.value = parseInt(adminId);
      currentAdminLevel.value = adminLevel;

      console.log('📋 Final headers - ID:', adminId, 'Level:', adminLevel);

      return {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Admin-ID': adminId.toString(),
        'X-Admin-Level': adminLevel
      };
    }

    // Helper function untuk foto
    const getAdminPhoto = (gambar) => {
      console.log('🖼️ getAdminPhoto called with:', gambar ? 'Has gambar' : 'No gambar');
      
      if (!gambar || gambar === 'null' || gambar === 'undefined' || gambar === '') {
        console.log('❌ No photo, returning default');
        return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxjaXJjbGUgY3g9IjEwMCIgY3k9IjgwIiByPSI0MCIgZmlsbD0iIzlDQTNBRiIvPgo8cGF0aCBkPSJNNDAgMTYwQzQwIDEzOC41MTEgNTYuNTEyMiAxMjAgODAgMTIwSDEyMEMxNDMuNDg4IDEyMCAxNjAgMTM4LjUxMSAxNjAgMTYwVjE2MEg0MFYxNjBaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPg==';
      }
      
      if (gambar.startsWith('data:image/')) {
        console.log('✅ Base64 image detected');
        return gambar;
      }
      
      if (gambar.startsWith('http')) {
        console.log('🌐 HTTP URL detected:', gambar);
        return gambar;
      }
      
      console.log('⚠️ Unknown format, trying to parse...');
      
      if (gambar.includes('/9j/') || gambar.includes('iVBORw0KGgo')) {
        const mimeType = gambar.includes('/9j/') ? 'image/jpeg' : 'image/png';
        console.log('🔧 Adding missing data URL prefix');
        return `data:${mimeType};base64,${gambar}`;
      }
      
      console.log('❌ Unknown format, using default');
      return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxjaXJjbGUgY3g9IjEwMCIgY3k9IjgwIiByPSI0MCIgZmlsbD0iIzlDQTNBRiIvPgo8cGF0aCBkPSJNNDAgMTYwQzQwIDEzOC41MTEgNTYuNTEyMiAxMjAgODAgMTIwSDEyMEMxNDMuNDg4IDEyMCAxNjAgMTM4LjUxMSAxNjAgMTYwVjE2MEg0MFYxNjBaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPg==';
    }

    // Computed properties
    const activeAdmins = computed(() => {
      return admins.value.filter(admin => 
        admin.status === 'on' && 
        admin.id !== currentAdminId.value
      )
    })

    const pendingAdmins = computed(() => {
      return admins.value.filter(admin => 
        admin.status === 'off' && 
        admin.level === 'kasir' &&
        admin.id !== currentAdminId.value
      )
    })

    const blockedAdmins = computed(() => {
      return admins.value.filter(admin => 
        admin.status === 'blokir' &&
        admin.id !== currentAdminId.value
      )
    })

    // Auto delete functionality - 24 JAM
    const setupAutoDelete = (admin) => {
      if (admin.status === 'off' && admin.level === 'kasir') {
        const createdTime = new Date(admin.created_at).getTime()
        const currentTime = new Date().getTime()
        const timePassed = currentTime - createdTime
        const timeLeft = 24 * 60 * 60 * 1000 - timePassed

        if (timeLeft > 0) {
          const timer = setTimeout(() => {
            autoDeleteAdmin(admin.id)
          }, timeLeft)
          
          autoDeleteTimers.value.set(admin.id, timer)
        } else {
          autoDeleteAdmin(admin.id)
        }
      }
    }

    const autoDeleteAdmin = async (id) => {
      try {
        console.log(`🕐 Auto deleting admin ${id}...`)
        const response = await fetch(`http://localhost:8080/api/admin/${id}`, {
          method: 'DELETE',
          headers: getHeaders()
        })
        
        const data = await response.json()
        
        if (data.success) {
          console.log(`✅ Admin ${id} auto deleted`)
          admins.value = admins.value.filter(admin => admin.id !== id)
          autoDeleteTimers.value.delete(id)
        } else {
          console.error('❌ Auto delete failed:', data.message)
        }
      } catch (err) {
        console.error('❌ Auto delete error:', err)
      }
    }

    const getRemainingTime = (createdAt) => {
      const createdTime = new Date(createdAt).getTime()
      const currentTime = new Date().getTime()
      const timePassed = currentTime - createdTime
      return Math.max(0, 24 * 60 * 60 * 1000 - timePassed)
    }

    const formatTime = (milliseconds) => {
      const hours = Math.floor(milliseconds / (1000 * 60 * 60))
      const minutes = Math.floor((milliseconds % (1000 * 60 * 60)) / (1000 * 60))
      const seconds = Math.floor((milliseconds % (1000 * 60)) / 1000)
      
      if (hours > 0) {
        return `${hours}j ${minutes}m`
      } else if (minutes > 0) {
        return `${minutes}m ${seconds}d`
      } else {
        return `${seconds}d`
      }
    }

    // Format date
    const formatDate = (dateString) => {
      if (!dateString) return '-'
      const date = new Date(dateString)
      return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      })
    }

    // Get block reason
    const getBlockReason = (admin) => {
      if (admin.status === 'blokir') {
        if (admin.login_attemps >= 3) {
          return '3x gagal login'
        }
        return 'Ditolak admin'
      }
      return '-'
    }

    // Load data on mounted
    onMounted(() => {
      loadAdminData()
    })

    // Cleanup timers on unmount
    onUnmounted(() => {
      autoDeleteTimers.value.forEach((timer, id) => {
        clearTimeout(timer)
      })
      autoDeleteTimers.value.clear()
    })

    // Load admin data from API
    const loadAdminData = async () => {
      try {
        loading.value = true
        error.value = ''
        
        console.log('📋 Loading admin data...')
        
        const response = await fetch('http://localhost:8080/api/admin', {
          method: 'GET',
          headers: getHeaders()
        })
        
        const data = await response.json()
        console.log('👥 Admin data response:', data)
        
        if (data.success) {
          admins.value = data.data || []
          currentAdminId.value = data.current_admin_id
          currentAdminLevel.value = data.current_admin_level
          
          console.log('✅ Admin data loaded successfully. Total:', admins.value.length)
          console.log('👤 Current admin ID:', currentAdminId.value)
          
          admins.value.forEach(admin => {
            console.log(`👤 Admin - ID: ${admin.id}, Username: ${admin.username}, Level: ${admin.level}, Status: ${admin.status}, Has Photo: ${admin.gambar ? 'Yes' : 'No'}, Attempts: ${admin.login_attemps}`)
          })
          
          pendingAdmins.value.forEach(admin => {
            setupAutoDelete(admin)
          })
        } else {
          throw new Error(data.message || 'Gagal memuat data admin')
        }
        
      } catch (err) {
        console.error('❌ Error loading admin data:', err)
        error.value = err.message || 'Terjadi kesalahan saat memuat data admin'
      } finally {
        loading.value = false
      }
    }

    // Format level for display
    const formatLevel = (level) => {
      if (!level) return 'Belum Ditentukan'
      return level === 'super_admin' ? 'Super Admin' : 'Kasir'
    }

    // Format status for display
    const formatStatus = (status) => {
      if (!status) return 'Menunggu'
      switch (status) {
        case 'on': return 'Aktif'
        case 'off': return 'Menunggu'
        case 'blokir': return 'Diblokir'
        default: return status
      }
    }

    // Navigation
    const goBack = () => {
      router.back()
    }

    // Show success notification
    const showNotification = (message) => {
      successMessage.value = message
      showSuccess.value = true
      setTimeout(() => {
        showSuccess.value = false
      }, 5000)
    }

    // Image error handler
    const handleImageError = (event) => {
      console.log('❌ Image load error:', event.target.src)
      event.target.src = getAdminPhoto(null)
    }

    // Edit Modal Functions
    const openEditModal = (admin) => {
      if (admin.level !== 'kasir') {
        alert('Hanya dapat mengedit data kasir')
        return
      }
      
      editForm.value = {
        id: admin.id,
        email: admin.email,
        username: admin.username,
        level: admin.level || 'kasir',
        status: admin.status || 'on',
        gambar: admin.gambar
      }
      showEditModal.value = true
    }

    const closeEditModal = () => {
      showEditModal.value = false
      editForm.value = {
        id: 0,
        email: '',
        username: '',
        level: '',
        status: '',
        gambar: ''
      }
    }

    // Photo Modal Functions
    const openPhotoModal = (admin) => {
      photoForm.value = {
        id: admin.id,
        username: admin.username,
        email: admin.email,
        gambar: admin.gambar
      }
      selectedFile.value = null
      filePreview.value = ''
      showPhotoModal.value = true
    }

    const closePhotoModal = () => {
      showPhotoModal.value = false
      photoForm.value = {
        id: 0,
        username: '',
        email: '',
        gambar: ''
      }
      selectedFile.value = null
      filePreview.value = ''
      isDragging.value = false
    }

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

    const validateAndSetFile = (file) => {
      if (!file.type.startsWith('image/')) {
        alert('Hanya file gambar yang diizinkan')
        return
      }

      if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran file maksimal 2MB')
        return
      }

      selectedFile.value = file
      
      const reader = new FileReader()
      reader.onload = (e) => {
        filePreview.value = e.target.result
      }
      reader.readAsDataURL(file)
    }

    const removeFile = () => {
      selectedFile.value = null
      filePreview.value = ''
    }

    const formatFileSize = (bytes) => {
      if (bytes === 0) return '0 Bytes'
      const k = 1024
      const sizes = ['Bytes', 'KB', 'MB', 'GB']
      const i = Math.floor(Math.log(bytes) / Math.log(k))
      return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
    }

    const fileToBase64 = (file) => {
      return new Promise((resolve, reject) => {
        const reader = new FileReader()
        reader.readAsDataURL(file)
        reader.onload = () => resolve(reader.result)
        reader.onerror = error => reject(error)
      })
    }

    // Upload Photo
    const uploadPhoto = async () => {
      if (!selectedFile.value) {
        alert('Pilih file gambar terlebih dahulu')
        return
      }

      try {
        uploading.value = true

        const base64Image = await fileToBase64(selectedFile.value)

        const updateData = {
          id: photoForm.value.id,
          username: photoForm.value.username,
          email: photoForm.value.email,
          gambar: base64Image
        }

        console.log('📤 Uploading photo for admin:', photoForm.value.id)

        const response = await fetch('http://localhost:8080/api/admin/update-profile', {
          method: 'POST',
          headers: getHeaders(),
          body: JSON.stringify(updateData)
        })

        const data = await response.json()
        console.log('📥 Upload response:', data)

        if (data.success) {
          showNotification('Foto profil berhasil diubah')
          closePhotoModal()
          loadAdminData()
        } else {
          throw new Error(data.message || 'Gagal mengunggah foto')
        }
      } catch (err) {
        console.error('❌ Upload photo error:', err)
        alert('Gagal mengunggah foto: ' + err.message)
      } finally {
        uploading.value = false
      }
    }

    // Update admin data
    const updateAdmin = async () => {
      try {
        updating.value = true
        
        console.log('🔄 Updating admin:', editForm.value)

        if (!editForm.value.username || !editForm.value.email) {
          alert('Username dan email harus diisi')
          return
        }

        if (editForm.value.level !== 'kasir') {
          alert('Hanya dapat mengupdate data kasir')
          return
        }

        const updateData = {
          id: editForm.value.id,
          username: editForm.value.username,
          email: editForm.value.email,
          status: editForm.value.status
        }

        console.log('📤 Sending update data:', updateData)
        
        const response = await fetch('http://localhost:8080/api/admin/update-profile', {
          method: 'POST',
          headers: getHeaders(),
          body: JSON.stringify(updateData)
        })
        
        const data = await response.json()
        console.log('📥 Update response:', data)
        
        if (data.success) {
          showNotification('Data kasir berhasil diperbarui')
          closeEditModal()
          loadAdminData()
        } else {
          throw new Error(data.message || 'Gagal memperbarui kasir')
        }
      } catch (err) {
        console.error('❌ Update admin error:', err)
        
        let errorMessage = 'Gagal memperbarui kasir'
        if (err.data?.message) {
          errorMessage = err.data.message
        } else if (err.message) {
          errorMessage = err.message
        }
        
        alert(errorMessage)
      } finally {
        updating.value = false
      }
    }

    // Reset password
    const resetPassword = async (id) => {
      const admin = admins.value.find(a => a.id === id)
      if (admin && admin.level !== 'kasir') {
        alert('Hanya dapat mereset password kasir')
        return
      }

      if (confirm('Apakah Anda yakin ingin mereset password admin ini? Password akan direset ke default "password123".')) {
        try {
          const response = await fetch(`http://localhost:8080/api/admin/${id}/reset-password`, {
            method: 'POST',
            headers: getHeaders()
          })
          
          const data = await response.json()
          
          if (data.success) {
            showNotification('Password berhasil direset ke "password123"')
            loadAdminData()
          } else {
            throw new Error(data.message)
          }
        } catch (err) {
          alert('Gagal mereset password: ' + err.message)
        }
      }
    }

    // API Functions
    const approveAdmin = async (id) => {
      try {
        const timer = autoDeleteTimers.value.get(id)
        if (timer) {
          clearTimeout(timer)
          autoDeleteTimers.value.delete(id)
        }

        const response = await fetch(`http://localhost:8080/api/admin/${id}/activate`, {
          method: 'PUT',
          headers: getHeaders()
        })
        
        const data = await response.json()
        
        if (data.success) {
          showNotification('Akun kasir berhasil disetujui dan diaktifkan (attempts di-reset)')
          loadAdminData()
        } else {
          throw new Error(data.message)
        }
      } catch (err) {
        alert('Gagal menyetujui akun: ' + err.message)
      }
    }

    const rejectAdmin = async (id) => {
      if (confirm('Apakah Anda yakin ingin menolak akun kasir ini? Akun akan dihapus dari sistem.')) {
        try {
          const timer = autoDeleteTimers.value.get(id)
          if (timer) {
            clearTimeout(timer)
            autoDeleteTimers.value.delete(id)
          }

          const response = await fetch(`http://localhost:8080/api/admin/${id}`, {
            method: 'DELETE',
            headers: getHeaders()
          })
          
          const data = await response.json()
          
          if (data.success) {
            showNotification('Akun kasir berhasil ditolak dan dihapus')
            loadAdminData()
          } else {
            throw new Error(data.message)
          }
        } catch (err) {
          alert('Gagal menolak akun: ' + err.message)
        }
      }
    }

    const toggleStatus = async (id, status) => {
      const admin = admins.value.find(a => a.id === id)
      if (admin && admin.level !== 'kasir') {
        alert('Hanya dapat mengubah status kasir')
        return
      }

      const action = status === 'on' ? 'mengaktifkan' : 'menonaktifkan'
      if (confirm(`Apakah Anda yakin ingin ${action} kasir ini?`)) {
        try {
          const endpoint = status === 'on' ? 'activate' : 'deactivate'
          const response = await fetch(`http://localhost:8080/api/admin/${id}/${endpoint}`, {
            method: 'PUT',
            headers: getHeaders()
          })
          
          const data = await response.json()
          
          if (data.success) {
            showNotification(`Status kasir berhasil diubah menjadi ${status === 'on' ? 'aktif' : 'nonaktif'}`)
            loadAdminData()
          } else {
            throw new Error(data.message)
          }
        } catch (err) {
          alert('Gagal mengubah status kasir: ' + err.message)
        }
      }
    }

    const blockAdmin = async (id) => {
      const admin = admins.value.find(a => a.id === id)
      if (admin && admin.level !== 'kasir') {
        alert('Hanya dapat memblokir kasir')
        return
      }

      if (confirm('Apakah Anda yakin ingin memblokir kasir ini?')) {
        try {
          const response = await fetch(`http://localhost:8080/api/admin/${id}/block`, {
            method: 'PUT',
            headers: getHeaders()
          })
          
          const data = await response.json()
          
          if (data.success) {
            showNotification('Kasir berhasil diblokir')
            loadAdminData()
          } else {
            throw new Error(data.message)
          }
        } catch (err) {
          alert('Gagal memblokir kasir: ' + err.message)
        }
      }
    }

    // UNBLOCK ADMIN - INI YANG DIPANGGIL SAAT KLIK TOMBOL 🔄
    const unblockAdmin = async (id) => {
      const admin = admins.value.find(a => a.id === id)
      if (admin && admin.level !== 'kasir') {
        alert('Hanya dapat mengaktifkan kembali kasir')
        return
      }

      try {
        console.log('🔄 Mencoba mengaktifkan admin ID:', id, 'dengan reset attempts');
        
        // Panggil endpoint /activate yang sudah diperbaiki (reset attempts ke 0)
        const response = await fetch(`http://localhost:8080/api/admin/${id}/activate`, {
          method: 'PUT',
          headers: getHeaders()
        });
        
        const data = await response.json();
        console.log('📥 Response unblock:', data);
        
        if (data.success) {
          showNotification('Kasir berhasil diaktifkan kembali (login attempts di-reset ke 0)');
          loadAdminData(); // Reload data
        } else {
          alert('Gagal mengaktifkan kasir: ' + data.message);
        }
      } catch (err) {
        console.error('❌ Error unblock:', err);
        alert('Gagal mengaktifkan kasir: ' + err.message);
      }
    }

    const deleteAdmin = async (id) => {
      const admin = admins.value.find(a => a.id === id)
      if (admin && admin.level !== 'kasir') {
        alert('Hanya dapat menghapus kasir')
        return
      }

      if (confirm('Apakah Anda yakin ingin menghapus kasir ini? Tindakan ini tidak dapat dibatalkan!')) {
        try {
          const response = await fetch(`http://localhost:8080/api/admin/${id}`, {
            method: 'DELETE',
            headers: getHeaders()
          })
          
          const data = await response.json()
          
          if (data.success) {
            showNotification('Kasir berhasil dihapus')
            loadAdminData()
          } else {
            throw new Error(data.message)
          }
        } catch (err) {
          alert('Gagal menghapus kasir: ' + err.message)
        }
      }
    }

    return {
      loading,
      error,
      showSuccess,
      successMessage,
      showEditModal,
      showPhotoModal,
      updating,
      uploading,
      isDragging,
      selectedFile,
      filePreview,
      admins,
      editForm,
      photoForm,
      activeAdmins,
      pendingAdmins,
      blockedAdmins,
      currentAdminId,
      getAdminPhoto,
      formatLevel,
      formatStatus,
      formatDate,
      getBlockReason,
      getRemainingTime,
      formatTime,
      goBack,
      showNotification,
      handleImageError,
      openEditModal,
      closeEditModal,
      openPhotoModal,
      closePhotoModal,
      triggerFileInput,
      handleFileSelect,
      handleDrop,
      removeFile,
      formatFileSize,
      uploadPhoto,
      updateAdmin,
      resetPassword,
      approveAdmin,
      rejectAdmin,
      toggleStatus,
      blockAdmin,
      unblockAdmin,
      deleteAdmin,
      loadAdminData
    }
  }
}
</script>

<style scoped>
/* CSS Styles untuk tema gelap */
.admin-approval-container {
  min-height: 100vh;
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  padding: 20px;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  color: #e2e8f0;
}

/* Header Styles */
.page-header {
  margin-bottom: 24px;
}

.back-button {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(30, 41, 59, 0.8);
  border: 1px solid rgba(100, 116, 139, 0.3);
  padding: 8px 16px;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s;
  font-weight: 600;
  color: #cbd5e1;
  margin-bottom: 12px;
}

.back-button:hover {
  background: rgba(30, 41, 59, 1);
  border-color: #475569;
}

.back-icon {
  font-size: 1.125rem;
}

.page-title {
  font-size: 1.875rem;
  font-weight: 900;
  color: #f1f5f9;
  margin: 0 0 4px 0;
}

.page-subtitle {
  color: #94a3b8;
  font-size: 1rem;
  margin: 0;
}

/* Loading State */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px;
  background: rgba(30, 41, 59, 0.9);
  border-radius: 16px;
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
  color: #fca5a5;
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

/* Auto Delete Info */
.auto-delete-info {
  display: flex;
  align-items: center;
  gap: 8px;
  background: rgba(251, 191, 36, 0.2);
  border: 1px solid rgba(251, 191, 36, 0.3);
  border-radius: 8px;
  padding: 8px 12px;
  margin-top: 8px;
  font-size: 0.875rem;
  color: #fbbf24;
}

.info-icon {
  font-size: 1rem;
}

/* Table Sections */
.admin-content {
  display: flex;
  flex-direction: column;
  gap: 32px;
}

.table-section {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.section-header {
  margin-bottom: 20px;
}

.section-title {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #f1f5f9;
  font-size: 1.25rem;
  font-weight: 700;
  margin: 0 0 8px 0;
}

.section-icon {
  font-size: 1.25rem;
}

.badge {
  background: #3b82f6;
  color: white;
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 0.75rem;
  font-weight: 600;
}

.section-description {
  color: #94a3b8;
  font-size: 0.875rem;
  margin: 0;
}

/* Table Styles */
.table-container {
  overflow-x: auto;
}

.admin-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.admin-table th {
  background: rgba(15, 23, 42, 0.5);
  padding: 12px 16px;
  text-align: left;
  font-weight: 600;
  color: #cbd5e1;
  border-bottom: 1px solid rgba(100, 116, 139, 0.3);
}

.admin-table td {
  padding: 16px;
  border-bottom: 1px solid rgba(100, 116, 139, 0.2);
  color: #e2e8f0;
}

.admin-table tr:hover {
  background: rgba(30, 41, 59, 0.5);
}

/* Profile Photo Styles */
.profile-photo-cell {
  display: flex;
  align-items: center;
  gap: 8px;
}

.profile-photo {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid rgba(100, 116, 139, 0.3);
}

.profile-photo-large {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  object-fit: cover;
  border: 3px solid rgba(100, 116, 139, 0.3);
}

/* Cell Styles */
.email-cell {
  min-width: 200px;
}

.email-text {
  font-weight: 500;
  color: #f1f5f9;
}

.username-badge {
  background: rgba(30, 64, 175, 0.2);
  color: #93c5fd;
  padding: 4px 8px;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.75rem;
}

.date-cell {
  color: #94a3b8;
  font-size: 0.75rem;
}

.reason-cell {
  color: #94a3b8;
  font-size: 0.75rem;
  font-style: italic;
}

.attempts-cell {
  font-weight: 600;
  padding: 4px 8px;
  border-radius: 4px;
}

.attempts-cell.high-attempts {
  background: rgba(220, 38, 38, 0.2);
  color: #fca5a5;
}

.countdown-timer {
  font-size: 0.75rem;
  color: #fca5a5;
  font-weight: 600;
  margin-top: 4px;
}

/* Badge Styles */
.level-badge {
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
}

.level-badge.super_admin {
  background: rgba(251, 191, 36, 0.2);
  color: #fbbf24;
}

.level-badge.kasir {
  background: rgba(30, 64, 175, 0.2);
  color: #93c5fd;
}

.status-badge {
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
}

.status-badge.on {
  background: rgba(52, 211, 153, 0.2);
  color: #34d399;
}

.status-badge.off {
  background: rgba(251, 191, 36, 0.2);
  color: #fbbf24;
}

.status-badge.pending {
  background: rgba(251, 191, 36, 0.2);
  color: #fbbf24;
}

.status-badge.blokir {
  background: rgba(220, 38, 38, 0.2);
  color: #fca5a5;
}

/* Action Buttons */
.action-buttons {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  align-items: center;
}

.action-btn {
  padding: 8px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 0.875rem;
  font-weight: 500;
}

.action-btn.edit {
  background: rgba(30, 64, 175, 0.2);
  color: #93c5fd;
}

.action-btn.edit:hover {
  background: rgba(30, 64, 175, 0.3);
}

.action-btn.photo {
  background: rgba(14, 165, 233, 0.2);
  color: #7dd3fc;
}

.action-btn.photo:hover {
  background: rgba(14, 165, 233, 0.3);
}

.action-btn.reset {
  background: rgba(251, 191, 36, 0.2);
  color: #fbbf24;
}

.action-btn.reset:hover {
  background: rgba(251, 191, 36, 0.3);
}

.action-btn.suspend {
  background: rgba(251, 191, 36, 0.2);
  color: #fbbf24;
}

.action-btn.suspend:hover {
  background: rgba(251, 191, 36, 0.3);
}

.action-btn.activate {
  background: rgba(52, 211, 153, 0.2);
  color: #34d399;
}

.action-btn.activate:hover {
  background: rgba(52, 211, 153, 0.3);
}

.action-btn.block {
  background: rgba(220, 38, 38, 0.2);
  color: #fca5a5;
}

.action-btn.block:hover {
  background: rgba(220, 38, 38, 0.3);
}

.action-btn.delete {
  background: rgba(100, 116, 139, 0.2);
  color: #cbd5e1;
}

.action-btn.delete:hover {
  background: rgba(100, 116, 139, 0.3);
  color: #fca5a5;
}

/* Approval Buttons */
.approval-buttons {
  display: flex;
  gap: 8px;
}

.approve-btn, .reject-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 8px 12px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 0.75rem;
  font-weight: 600;
}

.approve-btn {
  background: rgba(52, 211, 153, 0.2);
  color: #34d399;
}

.approve-btn:hover {
  background: rgba(52, 211, 153, 0.3);
}

.reject-btn {
  background: rgba(220, 38, 38, 0.2);
  color: #fca5a5;
}

.reject-btn:hover {
  background: rgba(220, 38, 38, 0.3);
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
  margin: 0 0 8px 0;
  font-size: 1rem;
}

.empty-description {
  font-size: 0.875rem !important;
  color: #64748b;
}

/* Modal Styles */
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
  border-radius: 16px;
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

/* Form Styles */
.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: #cbd5e1;
}

.form-input, .form-select {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid rgba(100, 116, 139, 0.3);
  border-radius: 8px;
  font-size: 0.875rem;
  transition: border-color 0.2s;
  background: rgba(15, 23, 42, 0.5);
  color: #e2e8f0;
}

.form-input:focus, .form-select:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
}

.input-note {
  color: #94a3b8;
  font-size: 0.75rem;
  margin: 8px 0 0 0;
}

/* Photo Display Section */
.photo-display-section {
  text-align: center;
}

.current-photo {
  margin-bottom: 12px;
}

.change-photo-btn {
  background: #3b82f6;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.875rem;
  transition: background-color 0.2s;
}

.change-photo-btn:hover {
  background: #2563eb;
}

/* Upload Area */
.upload-area {
  border: 2px dashed rgba(100, 116, 139, 0.3);
  border-radius: 8px;
  padding: 40px 20px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s;
  background: rgba(15, 23, 42, 0.3);
}

.upload-area:hover, .upload-area.dragover {
  border-color: #3b82f6;
  background: rgba(30, 64, 175, 0.1);
}

.upload-content {
  pointer-events: none;
}

.upload-icon {
  font-size: 2rem;
  margin-bottom: 12px;
  display: block;
  color: #94a3b8;
}

.upload-text {
  font-weight: 600;
  color: #e2e8f0;
  margin: 0 0 4px 0;
}

.upload-subtext {
  color: #94a3b8;
  font-size: 0.875rem;
  margin: 0;
}

.file-input {
  display: none;
}

/* File Preview */
.file-preview {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px;
  background: rgba(15, 23, 42, 0.3);
  border-radius: 8px;
  margin-top: 16px;
}

.preview-image {
  width: 60px;
  height: 60px;
  border-radius: 8px;
  object-fit: cover;
  border: 1px solid rgba(100, 116, 139, 0.3);
}

.file-info {
  flex: 1;
}

.file-name {
  font-weight: 600;
  color: #f1f5f9;
  margin: 0 0 4px 0;
  font-size: 0.875rem;
}

.file-size {
  color: #94a3b8;
  font-size: 0.75rem;
  margin: 0 0 8px 0;
}

.remove-file-btn {
  background: rgba(220, 38, 38, 0.2);
  color: #fca5a5;
  border: none;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 0.75rem;
  cursor: pointer;
}

.remove-file-btn:hover {
  background: rgba(220, 38, 38, 0.3);
}

/* Current Photo Display */
.current-photo-display {
  text-align: center;
  margin-bottom: 16px;
}

/* Modal Buttons */
.cancel-btn {
  background: rgba(100, 116, 139, 0.2);
  color: #cbd5e1;
  border: none;
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: background-color 0.2s;
}

.cancel-btn:hover {
  background: rgba(100, 116, 139, 0.3);
}

.save-btn {
  background: #3b82f6;
  color: white;
  border: none;
  padding: 10px 20px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: background-color 0.2s;
}

.save-btn:hover:not(:disabled) {
  background: #2563eb;
}

.save-btn:disabled {
  background: #64748b;
  cursor: not-allowed;
}

/* Success Notification */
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
  color: #86efac;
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

/* Responsive Design */
@media (max-width: 768px) {
  .admin-approval-container {
    padding: 16px;
  }
  
  .page-header {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  
  .table-section {
    padding: 16px;
  }
  
  .action-buttons {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .approval-buttons {
    flex-direction: column;
  }
  
  .modal-content {
    margin: 20px;
    width: calc(100% - 40px);
  }
  
  .modal-footer {
    flex-direction: column;
  }
  
  .section-title {
    flex-wrap: wrap;
  }
  
  .badge {
    margin-left: auto;
  }
  
  .file-preview {
    flex-direction: column;
    text-align: center;
  }
}

/* Animations tambahan */
@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}

/* Scrollbar styling untuk tema gelap */
::-webkit-scrollbar {
  width: 8px;
  height: 8px;
}

::-webkit-scrollbar-track {
  background: rgba(15, 23, 42, 0.5);
  border-radius: 4px;
}

::-webkit-scrollbar-thumb {
  background: rgba(100, 116, 139, 0.5);
  border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
  background: rgba(100, 116, 139, 0.7);
}
</style>