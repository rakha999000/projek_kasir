<template>
  <div class="dashboard-container">
    
    <!-- Header -->
    <div class="dashboard-header">
      <div class="header-content">
        <div class="header-text">
          <div class="breadcrumb">
            <button @click="goBack" class="back-button">
              <svg class="back-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
              </svg>
              Kembali ke Dashboard
            </button>
          </div>
          <h1 class="app-title">Manajemen Profil & Admin Kasir</h1>
          <p class="app-subtitle">Kelola profil Anda dan data admin kasir</p>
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
                <p class="profile-name">{{ adminData.username || 'Admin' }}</p>
                <p class="profile-role">
                  <span class="status-dot"></span>
                  {{ formatLevel(adminData.level) || 'Administrator' }}
                </p>
              </div>
              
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

              <div class="dropdown-items">
                <button 
                  @click="goToDashboard"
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
    <div class="dashboard-content">
      <div class="profile-edit-container">
        <!-- Success Message -->
        <div v-if="showSuccess" class="success-message">
          <div class="success-content">
            <span class="success-icon">✅</span>
            <div>
              <h3 class="success-title">{{ successMessage }}</h3>
              <p class="success-text">{{ successDescription }}</p>
            </div>
          </div>
        </div>

        <!-- Error Message -->
        <div v-if="error" class="error-message">
          <div class="error-content">
            <span class="error-icon">⚠️</span>
            <span class="error-text">{{ error }}</span>
          </div>
        </div>

        <div class="profile-edit-grid">
          <!-- Profile Information Card -->
          <div class="profile-card">
            <div class="card-header">
              <h3 class="card-title">
                <span class="card-icon">👤</span>
                Informasi Profil
              </h3>
              <p class="card-subtitle">Kelola informasi dasar profil Anda</p>
            </div>

            <form @submit.prevent="updateProfile" class="profile-form">
              <div class="form-grid">
                <!-- Username -->
                <div class="input-group">
                  <label class="input-label">
                    <span class="label-text">Username</span>
                    <span class="required-star">*</span>
                  </label>
                  <div class="input-wrapper" :class="{ 'focused': usernameFocused }">
                    <span class="input-icon">
                      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 21V19C20 17.9391 19.5786 16.9217 18.8284 16.1716C18.0783 15.4214 17.0609 15 16 15H8C6.93913 15 5.92172 15.4214 5.17157 16.1716C4.42143 16.9217 4 17.9391 4 19V21" stroke="currentColor" stroke-width="2"/>
                        <path d="M12 11C14.2091 11 16 9.20914 16 7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7C8 9.20914 9.79086 11 12 11Z" stroke="currentColor" stroke-width="2"/>
                      </svg>
                    </span>
                    <input 
                      v-model="form.username"
                      type="text" 
                      class="form-input"
                      placeholder="Masukkan username"
                      required
                      minlength="3"
                      maxlength="255"
                      @focus="usernameFocused = true"
                      @blur="usernameFocused = false"
                    >
                    <div class="input-highlight"></div>
                  </div>
                  <p class="input-note">Minimal 3 karakter</p>
                </div>

                <!-- Email -->
                <div class="input-group">
                  <label class="input-label">
                    <span class="label-text">Email</span>
                    <span class="required-star">*</span>
                  </label>
                  <div class="input-wrapper" :class="{ 'focused': emailFocused }">
                    <span class="input-icon">
                      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 4H20C21.1 4 22 4.9 22 6V18C22 19.1 21.1 20 20 20H4C2.9 20 2 19.1 2 18V6C2 4.9 2.9 4 4 4Z" stroke="currentColor" stroke-width="2"/>
                        <path d="M22 6L12 13L2 6" stroke="currentColor" stroke-width="2"/>
                      </svg>
                    </span>
                    <input 
                      v-model="form.email"
                      type="email" 
                      class="form-input"
                      placeholder="contoh@email.com"
                      required
                      @focus="emailFocused = true"
                      @blur="emailFocused = false"
                    >
                    <div class="input-highlight"></div>
                  </div>
                </div>

                <!-- Level/Role -->
                <div class="input-group">
                  <label class="input-label">
                    <span class="label-text">Level Akses</span>
                  </label>
                  <div class="input-wrapper">
                    <span class="input-icon">
                      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 15V17M6 21H18C19.1046 21 20 20.1046 20 19V13C20 11.8954 19.1046 11 18 11H6C4.89543 11 4 11.8954 4 13V19C4 20.1046 4.89543 21 6 21Z" stroke="currentColor" stroke-width="2"/>
                        <path d="M16 11V7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7V11" stroke="currentColor" stroke-width="2"/>
                      </svg>
                    </span>
                    <select 
                      v-model="form.level"
                      class="form-input"
                      disabled
                    >
                      <option value="super_admin">Super Admin</option>
                      <option value="kasir">Kasir</option>
                    </select>
                    <div class="input-highlight"></div>
                  </div>
                  <p class="input-note">Level akses tidak dapat diubah</p>
                </div>

                <!-- Status -->
                <div class="input-group">
                  <label class="input-label">
                    <span class="label-text">Status</span>
                  </label>
                  <div class="status-display">
                    <span class="status-badge" :class="form.status">
                      {{ formatStatus(form.status) }}
                    </span>
                  </div>
                  <p class="input-note">Status akun saat ini</p>
                </div>
              </div>

              <!-- Action Buttons -->
              <div class="form-actions">
                <button 
                  type="button" 
                  @click="goBack"
                  class="cancel-button"
                >
                  <span>Batal</span>
                </button>
                <button 
                  type="submit" 
                  :disabled="loading || !isFormChanged"
                  class="save-button"
                  :class="{ 'loading': loading }"
                >
                  <div class="button-content">
                    <div class="button-spinner" v-if="loading">
                      <div class="spinner"></div>
                    </div>
                    <span class="button-text">
                      {{ loading ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </span>
                  </div>
                </button>
              </div>
            </form>

            <!-- Password Change Section -->
            <div class="password-section">
              <div class="section-header">
                <h4 class="section-title">
                  <span class="section-icon">🔒</span>
                  Ubah Password
                </h4>
                <p class="section-subtitle">Perbarui password akun Anda</p>
              </div>

              <form @submit.prevent="changePassword" class="password-form">
                <div class="form-grid">
                  <!-- Password Lama -->
                  <div class="input-group">
                    <label class="input-label">
                      <span class="label-text">Password Lama</span>
                      <span class="required-star">*</span>
                    </label>
                    <div class="input-wrapper" :class="{ 'focused': oldPasswordFocused }">
                      <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                          <path d="M12 15V17M6 21H18C19.1046 21 20 20.1046 20 19V13C20 11.8954 19.1046 11 18 11H6C4.89543 11 4 11.8954 4 13V19C4 20.1046 4.89543 21 6 21Z" stroke="currentColor" stroke-width="2"/>
                          <path d="M16 11V7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7V11" stroke="currentColor" stroke-width="2"/>
                        </svg>
                      </span>
                      <input 
                        v-model="passwordForm.oldPassword"
                        :type="showOldPassword ? 'text' : 'password'"
                        class="form-input"
                        placeholder="Masukkan password lama"
                        required
                        minlength="6"
                        maxlength="10"
                        @focus="oldPasswordFocused = true"
                        @blur="oldPasswordFocused = false"
                      >
                      <button 
                        type="button"
                        @click="showOldPassword = !showOldPassword"
                        class="password-toggle"
                      >
                        {{ showOldPassword ? '🙈' : '👁️' }}
                      </button>
                      <div class="input-highlight"></div>
                    </div>
                  </div>

                  <!-- Password Baru -->
                  <div class="input-group">
                    <label class="input-label">
                      <span class="label-text">Password Baru</span>
                      <span class="required-star">*</span>
                    </label>
                    <div class="input-wrapper" :class="{ 'focused': newPasswordFocused }">
                      <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                          <path d="M12 15V17M6 21H18C19.1046 21 20 20.1046 20 19V13C20 11.8954 19.1046 11 18 11H6C4.89543 11 4 11.8954 4 13V19C4 20.1046 4.89543 21 6 21Z" stroke="currentColor" stroke-width="2"/>
                          <path d="M16 11V7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7V11" stroke="currentColor" stroke-width="2"/>
                        </svg>
                      </span>
                      <input 
                        v-model="passwordForm.newPassword"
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
                        @click="showNewPassword = !showNewPassword"
                        class="password-toggle"
                      >
                        {{ showNewPassword ? '🙈' : '👁️' }}
                      </button>
                      <div class="input-highlight"></div>
                    </div>
                    <p class="input-note">Password minimal 6 karakter, maksimal 10 karakter</p>
                  </div>

                  <!-- Konfirmasi Password Baru -->
                  <div class="input-group">
                    <label class="input-label">
                      <span class="label-text">Konfirmasi Password Baru</span>
                      <span class="required-star">*</span>
                    </label>
                    <div class="input-wrapper" :class="{ 'focused': confirmPasswordFocused }">
                      <span class="input-icon">
                        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                          <path d="M12 15V17M6 21H18C19.1046 21 20 20.1046 20 19V13C20 11.8954 19.1046 11 18 11H6C4.89543 11 4 11.8954 4 13V19C4 20.1046 4.89543 21 6 21Z" stroke="currentColor" stroke-width="2"/>
                          <path d="M16 11V7C16 4.79086 14.2091 3 12 3C9.79086 3 8 4.79086 8 7V11" stroke="currentColor" stroke-width="2"/>
                        </svg>
                      </span>
                      <input 
                        v-model="passwordForm.confirmPassword"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        class="form-input"
                        placeholder="Konfirmasi password baru"
                        required
                        minlength="6"
                        maxlength="10"
                        @focus="confirmPasswordFocused = true"
                        @blur="confirmPasswordFocused = false"
                      >
                      <button 
                        type="button"
                        @click="showConfirmPassword = !showConfirmPassword"
                        class="password-toggle"
                      >
                        {{ showConfirmPassword ? '🙈' : '👁️' }}
                      </button>
                      <div class="input-highlight"></div>
                    </div>
                  </div>
                </div>

                <!-- Password Error Messages -->
                <div v-if="passwordErrors.length > 0" class="error-messages">
                  <div v-for="error in passwordErrors" :key="error" class="error-message-small">
                    <span class="error-icon-small">⚠️</span>
                    <span class="error-text-small">{{ error }}</span>
                  </div>
                </div>

                <!-- Action Buttons -->
                <div class="form-actions">
                  <button 
                    type="button" 
                    @click="resetPasswordForm"
                    class="cancel-button"
                  >
                    <span>Batal</span>
                  </button>
                  <button 
                    type="submit" 
                    :disabled="changingPassword || !isPasswordFormValid"
                    class="save-button"
                    :class="{ 'loading': changingPassword }"
                  >
                    <div class="button-content">
                      <div class="button-spinner" v-if="changingPassword">
                        <div class="spinner"></div>
                      </div>
                      <span class="button-text">
                        {{ changingPassword ? 'Mengubah...' : 'Ubah Password' }}
                      </span>
                    </div>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Sidebar Cards -->
          <div class="sidebar-cards">
            <!-- Profile Picture Card -->
            <div class="profile-picture-card">
              <div class="card-header">
                <h4 class="card-title">
                  <span class="card-icon">🖼️</span>
                  Foto Profil
                </h4>
                <p v-if="hasPendingPhoto" class="pending-photo-badge">
                  Belum disimpan
                </p>
              </div>
              
              <div class="picture-content">
                <div class="avatar-upload" @click="triggerFileInput">
                  <div class="avatar-preview">
                    <div class="profile-avatar large">
                      <img 
                        v-if="form.gambar" 
                        :src="getAdminPhoto(form.gambar)" 
                        :alt="form.username"
                        class="avatar-image-large"
                        @error="handleAvatarError"
                      />
                      <span v-else class="avatar-initials-large">
                        {{ getInitials(form.username || 'Admin') }}
                      </span>
                    </div>
                    <div class="avatar-overlay">
                      <svg class="camera-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                      </svg>
                    </div>
                  </div>
                  <p class="avatar-note">Klik untuk memilih foto</p>
                  <p class="avatar-note-small">Simpan perubahan untuk menerapkan foto baru</p>
                </div>

                <!-- Upload Controls -->
                <div class="upload-controls">
                  <input 
                    type="file" 
                    ref="fileInput"
                    @change="handleFileUpload"
                    accept="image/*"
                    class="file-input"
                    style="display: none"
                  />
                  <div class="upload-buttons">
                    <button 
                      v-if="form.gambar"
                      @click="removePhoto"
                      type="button"
                      class="remove-photo-btn"
                    >
                      Hapus Foto
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Security Card -->
            <div class="security-card">
              <div class="card-header">
                <h4 class="card-title">
                  <span class="card-icon">🔒</span>
                  Keamanan
                </h4>
              </div>
              
              <div class="security-content">
                <div class="security-item">
                  <div class="security-info">
                    <p class="security-label">Password</p>
                    <p class="security-description">Terakhir diubah {{ lastPasswordChange }}</p>
                  </div>
                </div>

                <div class="security-item">
                  <div class="security-info">
                    <p class="security-label">Login Terakhir</p>
                    <p class="security-description">{{ lastLogin }}</p>
                  </div>
                </div>

                <div class="security-item">
                  <div class="security-info">
                    <p class="security-label">Akun Dibuat</p>
                    <p class="security-description">{{ accountCreated }}</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Admin Kasir Management Section (Hanya untuk Super Admin) -->
        <div v-if="adminData.level === 'super_admin'" class="admin-management-section">
          <div class="section-header">
            <h3 class="section-title">
              <span class="section-icon">👥</span>
              Manajemen Admin Kasir
            </h3>
            <p class="section-subtitle">Kelola data admin kasir di sistem</p>
          </div>

          <!-- Loading State -->
          <div v-if="loadingKasir" class="loading-state">
            <div class="loading-spinner"></div>
            <p>Memuat data admin kasir...</p>
          </div>

          <!-- Kasir List -->
          <div v-else class="kasir-list">
            <div class="table-container">
              <table class="kasir-table">
                <thead>
                  <tr>
                    <th>Foto</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Login Attempts</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <tr 
                    v-for="kasir in kasirList" 
                    :key="kasir.id"
                    :class="{ 'current-user-row': kasir.id === user?.id }"
                  >
                    <td>
                      <div class="profile-photo-cell">
                        <img 
                          :src="getAdminPhoto(kasir.gambar)" 
                          :alt="kasir.username"
                          class="profile-photo"
                          @error="handleImageError"
                        />
                        <span v-if="kasir.id === user?.id" class="current-user-badge">Anda</span>
                      </div>
                    </td>
                    <td>
                      <span class="username-badge">{{ kasir.username }}</span>
                    </td>
                    <td class="email-cell">
                      <span class="email-text">{{ kasir.email }}</span>
                    </td>
                    <td>
                      <span :class="['status-badge', kasir.status]">
                        {{ formatStatus(kasir.status) }}
                      </span>
                    </td>
                    <td>
                      <span class="attempts-cell" :class="{ 'high-attempts': kasir.login_attemps > 2 }">
                        {{ kasir.login_attemps }}
                      </span>
                    </td>
                    <td>
                      <div class="action-buttons">
                        <!-- Edit Button -->
                        <button 
                          v-if="kasir.id !== user?.id"
                          @click="editKasir(kasir)"
                          class="action-btn edit"
                          title="Edit Kasir"
                        >
                          <svg class="action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                          </svg>
                        </button>

                        <!-- Reset Password Button -->
                        <button 
                          v-if="kasir.id !== user?.id"
                          @click="resetKasirPassword(kasir.id)"
                          class="action-btn reset"
                          title="Reset Password"
                        >
                          <svg class="action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                          </svg>
                        </button>

                        <!-- Status Toggle Buttons -->
                        <button 
                          v-if="kasir.id !== user?.id && kasir.status === 'on'" 
                          @click="toggleKasirStatus(kasir.id, 'off')"
                          class="action-btn suspend"
                          title="Nonaktifkan"
                        >
                          <svg class="action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                          </svg>
                        </button>
                        
                        <button 
                          v-if="kasir.id !== user?.id && kasir.status === 'off'" 
                          @click="toggleKasirStatus(kasir.id, 'on')"
                          class="action-btn activate"
                          title="Aktifkan"
                        >
                          <svg class="action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                          </svg>
                        </button>

                        <button 
                          v-if="kasir.id !== user?.id && kasir.status === 'blokir'" 
                          @click="toggleKasirStatus(kasir.id, 'on')"
                          class="action-btn activate"
                          title="Aktifkan"
                        >
                          <svg class="action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                          </svg>
                        </button>

                        <!-- Block Button -->
                        <button 
                          v-if="kasir.id !== user?.id"
                          @click="blockKasir(kasir.id)"
                          class="action-btn block"
                          title="Blokir"
                        >
                          <svg class="action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                          </svg>
                        </button>

                        <!-- Delete Button -->
                        <button 
                          v-if="kasir.id !== user?.id"
                          @click="deleteKasir(kasir.id)"
                          class="action-btn delete"
                          title="Hapus"
                        >
                          <svg class="action-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                          </svg>
                        </button>

                        <span v-if="kasir.id === user?.id" class="no-action-text">
                          Akun Anda
                        </span>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
              
              <!-- Empty State -->
              <div v-if="kasirList.length === 0" class="empty-state">
                <div class="empty-icon">👥</div>
                <p>Belum ada admin kasir yang terdaftar</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Edit Kasir Modal (TETAP ADA) -->
    <div v-if="showEditKasirModal" class="modal-overlay">
      <div class="modal-content">
        <div class="modal-header">
          <h3>Edit Kasir</h3>
          <button @click="closeEditKasirModal" class="close-button">×</button>
        </div>
        
        <div class="modal-body">
          <form @submit.prevent="updateKasir" class="kasir-form">
            <div class="form-group">
              <label>Username</label>
              <input 
                v-model="editKasirForm.username"
                type="text" 
                class="form-input"
                placeholder="Masukkan username"
                required
                minlength="3"
              >
            </div>

            <div class="form-group">
              <label>Email</label>
              <input 
                v-model="editKasirForm.email"
                type="email" 
                class="form-input"
                placeholder="contoh@email.com"
                required
              >
            </div>

            <div class="form-group">
              <label>Status</label>
              <select v-model="editKasirForm.status" class="form-select">
                <option value="on">Aktif</option>
                <option value="off">Nonaktif</option>
                <option value="blokir">Blokir</option>
              </select>
            </div>
          </form>
        </div>

        <div class="modal-footer">
          <button @click="closeEditKasirModal" class="cancel-btn">
            Batal
          </button>
          <button 
            @click="updateKasir" 
            class="save-btn" 
            :disabled="updatingKasir"
          >
            {{ updatingKasir ? 'Menyimpan...' : 'Simpan Perubahan' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  middleware: 'auth'
})

const { user, logout } = useAuth()
const router = useRouter()

// ✅ PERBAIKAN: Base URL untuk API
const API_BASE = 'http://localhost:8080'

// Reactive data
const currentDate = ref('')
const isDropdownOpen = ref(false)
const loading = ref(false)
const showSuccess = ref(false)
const error = ref('')
const usernameFocused = ref(false)
const emailFocused = ref(false)
const successMessage = ref('')
const successDescription = ref('')

// Password form data
const passwordForm = ref({
  oldPassword: '',
  newPassword: '',
  confirmPassword: ''
})
const showOldPassword = ref(false)
const showNewPassword = ref(false)
const showConfirmPassword = ref(false)
const oldPasswordFocused = ref(false)
const newPasswordFocused = ref(false)
const confirmPasswordFocused = ref(false)
const changingPassword = ref(false)

// Kasir Management Data
const kasirList = ref<any[]>([])
const loadingKasir = ref(false)
const showEditKasirModal = ref(false)
const updatingKasir = ref(false)

// File upload
const fileInput = ref<HTMLInputElement>()

// Form data
const form = ref({
  username: '',
  email: '',
  level: 'super_admin',
  status: 'on',
  gambar: ''
})

// Edit Kasir Form
const editKasirForm = ref({
  id: 0,
  username: '',
  email: '',
  status: 'on'
})

// Original data untuk compare changes
const originalData = ref({})

// ✅ PERBAIKAN: State untuk mengecek apakah foto pending
const hasPendingPhoto = computed(() => {
  return form.value.gambar !== originalData.value.gambar
})

// Set current date
onMounted(() => {
  currentDate.value = new Date().toLocaleDateString('id-ID', { 
    weekday: 'long', 
    year: 'numeric', 
    month: 'long', 
    day: 'numeric' 
  })

  // Load user data
  loadUserData()
  
  // Load kasir data jika super admin
  if (user.value?.level === 'super_admin') {
    loadKasirData()
  }
})

// Load user data dari useAuth()
const loadUserData = () => {
  if (user.value) {
    form.value = {
      username: user.value.username || '',
      email: user.value.email || '',
      level: user.value.level || 'super_admin',
      status: user.value.status || 'on',
      gambar: user.value.gambar || ''
    }
    originalData.value = { ...form.value }
    console.log('📥 Loaded user data:', form.value)
    console.log('👤 Current user ID:', user.value.id)
  }
}

// Load kasir data
const loadKasirData = async () => {
  try {
    loadingKasir.value = true
    console.log('📋 Loading kasir data...')
    
    const response = await $fetch(`${API_BASE}/api/admin`, {
      method: 'GET',
      headers: getHeaders()
    })
    
    console.log('👥 Kasir data response:', response)
    
    if (response.success) {
      kasirList.value = response.data.filter((admin: any) => admin.level === 'kasir')
      console.log('✅ Kasir data loaded successfully. Total:', kasirList.value.length)
    } else {
      throw new Error(response.message || 'Gagal memuat data kasir')
    }
    
  } catch (err: any) {
    console.error('❌ Error loading kasir data:', err)
    error.value = err.message || 'Terjadi kesalahan saat memuat data kasir'
    
    setTimeout(() => {
      error.value = ''
    }, 5000)
  } finally {
    loadingKasir.value = false
  }
}

// Helper function untuk headers
const getHeaders = () => {
  let currentAdminId = user.value?.id || 1
  let currentAdminLevel = user.value?.level || 'super_admin'
  
  console.log('🔍 Current user from useAuth:', {
    id: user.value?.id,
    level: user.value?.level,
    username: user.value?.username
  })

  return {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Admin-ID': currentAdminId.toString(),
    'X-Admin-Level': currentAdminLevel
  }
}

// Helper function untuk foto
const getAdminPhoto = (gambar: string | null) => {
  if (!gambar) {
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjAwIiBoZWlnaHQ9IjIwMCIgdmlld0JveD0iMCAwIDIwMCAyMDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyMDAiIGhlaWdodD0iMjAwIiBmaWxsPSIjRjNGNEY2Ii8+CjxjaXJjbGUgY3g9IjEwMCIgY3k9IjgwIiByPSI0MCIgZmlsbD0iIzlDQTNBRiIvPgo8cGF0aCBkPSJNNDAgMTYwQzQwIDEzOC41MTEgNTYuNTEyMiAxMjAgODAgMTIwSDEyMEMxNDMuNDg4IDEyMCAxNjAgMTM4LjUxMSAxNjAgMTYwVjE2MEg0MFYxNjBaIiBmaWxsPSIjOUNBM0FGIi8+Cjwvc3ZnPgo='
  }
  return gambar
}

// Handle avatar image error
const handleAvatarError = (event: Event) => {
  const img = event.target as HTMLImageElement
  img.src = getAdminPhoto(null)
}

// Handle table image error
const handleImageError = (event: Event) => {
  const img = event.target as HTMLImageElement
  img.src = getAdminPhoto(null)
}

// Admin data dari useAuth() - REACTIVE dengan data terbaru
const adminData = computed(() => {
  return {
    username: form.value.username || user.value?.username || 'Admin',
    email: form.value.email || user.value?.email || 'admin@example.com',
    level: form.value.level || user.value?.level || 'super_admin',
    status: form.value.status || user.value?.status || 'on',
    gambar: form.value.gambar || user.value?.gambar || null
  }
})

// Check if form has changes
const isFormChanged = computed(() => {
  return JSON.stringify(form.value) !== JSON.stringify(originalData.value)
})

// Check if password form is valid
const isPasswordFormValid = computed(() => {
  return (
    passwordForm.value.oldPassword &&
    passwordForm.value.newPassword &&
    passwordForm.value.confirmPassword &&
    passwordForm.value.newPassword === passwordForm.value.confirmPassword &&
    passwordForm.value.newPassword.length >= 6 &&
    passwordForm.value.newPassword.length <= 10
  )
})

// Password error messages
const passwordErrors = computed(() => {
  const errors = []
  
  if (passwordForm.value.newPassword && passwordForm.value.newPassword.length < 6) {
    errors.push('Password minimal 6 karakter')
  }
  
  if (passwordForm.value.newPassword && passwordForm.value.newPassword.length > 10) {
    errors.push('Password maksimal 10 karakter')
  }
  
  if (passwordForm.value.newPassword && passwordForm.value.confirmPassword && 
      passwordForm.value.newPassword !== passwordForm.value.confirmPassword) {
    errors.push('Konfirmasi password tidak cocok')
  }
  
  return errors
})

// Format level untuk display
const formatLevel = (level: string | undefined) => {
  if (!level) return 'Super Admin'
  return level === 'super_admin' ? 'Super Admin' : 'Kasir'
}

// Format status untuk display
const formatStatus = (status: string) => {
  const statusMap: { [key: string]: string } = {
    'on': 'Aktif',
    'off': 'Nonaktif',
    'blokir': 'Diblokir'
  }
  return statusMap[status] || 'Aktif'
}

// Last login time (dummy data)
const lastLogin = computed(() => {
  return new Date().toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
})

// Last password change (dummy data)
const lastPasswordChange = computed(() => {
  return '30 hari lalu'
})

// Account created time (dummy data)
const accountCreated = computed(() => {
  return new Date().toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  })
})

// ================================
// PHOTO UPLOAD FUNCTIONS - PERBAIKAN
// ================================

// Trigger file input
const triggerFileInput = () => {
  fileInput.value?.click()
}

// ✅ PERBAIKAN: Handle file upload - HANYA update form, TIDAK langsung simpan
const handleFileUpload = async (event: Event) => {
  const input = event.target as HTMLInputElement
  if (input.files && input.files[0]) {
    const file = input.files[0]
    
    // Validate file type
    if (!file.type.startsWith('image/')) {
      error.value = 'Harap pilih file gambar yang valid'
      setTimeout(() => { error.value = '' }, 5000)
      return
    }
    
    // Validate file size (max 2MB)
    if (file.size > 2 * 1024 * 1024) {
      error.value = 'Ukuran file maksimal 2MB'
      setTimeout(() => { error.value = '' }, 5000)
      return
    }
    
    try {
      // Convert to base64
      const reader = new FileReader()
      reader.onload = (e) => {
        const base64Image = e.target?.result as string
        
        // ✅ PERBAIKAN: Hanya update form, TIDAK langsung simpan ke server
        form.value.gambar = base64Image
        console.log('📸 Photo selected, click "Simpan Perubahan" to apply')
        
        // Show notification bahwa foto belum disimpan
        successMessage.value = 'Foto Dipilih'
        successDescription.value = 'Klik "Simpan Perubahan" untuk menerapkan foto baru'
        showSuccess.value = true
        
        setTimeout(() => {
          showSuccess.value = false
        }, 3000)
      }
      reader.readAsDataURL(file)
      
    } catch (err: any) {
      console.error('❌ Error loading photo:', err)
      error.value = 'Gagal memuat foto: ' + err.message
      setTimeout(() => { error.value = '' }, 5000)
    }
  }
}

// ✅ PERBAIKAN: Remove photo - HANYA update form, TIDAK langsung simpan
const removePhoto = () => {
  if (confirm('Apakah Anda yakin ingin menghapus foto profil?')) {
    // ✅ PERBAIKAN: Hanya update form, TIDAK langsung simpan ke server
    form.value.gambar = ''
    console.log('🗑️ Photo removed from form, click "Simpan Perubahan" to apply')
    
    // Show notification bahwa foto dihapus
    successMessage.value = 'Foto Dihapus'
    successDescription.value = 'Klik "Simpan Perubahan" untuk menerapkan perubahan'
    showSuccess.value = true
    
    setTimeout(() => {
      showSuccess.value = false
    }, 3000)
  }
}

// ✅ PERBAIKAN: Update profile function - menyimpan SEMUA perubahan termasuk foto
const updateProfile = async () => {
  if (!isFormChanged.value) {
    console.log('🔍 No changes detected')
    return
  }

  try {
    loading.value = true
    error.value = ''

    console.log('🔄 Starting profile update...')
    console.log('📤 Form data:', {
      ...form.value,
      gambar: form.value.gambar ? '(base64 image present)' : '(no image)'
    })
    console.log('👤 User ID:', user.value?.id)

    const response = await $fetch(`${API_BASE}/api/admin/update-profile`, {
      method: 'POST',
      body: {
        id: user.value?.id,
        username: form.value.username,
        email: form.value.email,
        level: form.value.level,
        status: form.value.status,
        gambar: form.value.gambar
      },
      headers: getHeaders()
    }).catch((err) => {
      console.error('❌ API Error:', err)
      throw new Error(err.data?.message || 'Gagal menghubungi server Laravel')
    })

    console.log('📩 API Response:', response)

    if (response.success) {
      // ✅ PERBAIKAN: Update foto dengan response dari server jika ada
      if (response.data?.gambar) {
        form.value.gambar = response.data.gambar
        console.log('✅ Photo updated from server response')
      }
      
      await updateLocalUserData()
      
      originalData.value = { ...form.value }
      
      successMessage.value = 'Profil Berhasil Diperbarui!'
      successDescription.value = 'Perubahan termasuk foto profil telah disimpan dengan sukses.'
      showSuccess.value = true
      console.log('✅ Profile updated successfully')

      setTimeout(() => {
        showSuccess.value = false
      }, 3000)

    } else {
      throw new Error(response.message || 'Gagal memperbarui profil')
    }

  } catch (err: any) {
    console.error('❌ Update profile error:', err)
    error.value = err.message || 'Terjadi kesalahan saat memperbarui profil'
    
    setTimeout(() => {
      error.value = ''
    }, 5000)
  } finally {
    loading.value = false
  }
}

// Function untuk update data di localStorage
const updateLocalUserData = async () => {
  if (process.client) {
    try {
      const savedUser = localStorage.getItem('admin_user')
      
      if (savedUser) {
        const userData = JSON.parse(savedUser)
        
        const updatedUserData = {
          ...userData,
          username: form.value.username,
          email: form.value.email,
          level: form.value.level,
          status: form.value.status,
          gambar: form.value.gambar
        }
        
        localStorage.setItem('admin_user', JSON.stringify(updatedUserData))
        console.log('💾 Updated localStorage with new data:', {
          ...updatedUserData,
          gambar: updatedUserData.gambar ? '(image present)' : '(no image)'
        })
        
        window.dispatchEvent(new CustomEvent('userDataUpdated', {
          detail: updatedUserData
        }))
      }
      
      setTimeout(() => {
        if (window.$nuxt) {
          window.$nuxt.$auth.checkAuth()
        }
      }, 100)
      
    } catch (error) {
      console.error('❌ Error updating local user data:', error)
    }
  }
}

// ================================
// PASSWORD CHANGE FUNCTIONS
// ================================

// Reset password form
const resetPasswordForm = () => {
  passwordForm.value = {
    oldPassword: '',
    newPassword: '',
    confirmPassword: ''
  }
  showOldPassword.value = false
  showNewPassword.value = false
  showConfirmPassword.value = false
}

// Change password function
const changePassword = async () => {
  if (!isPasswordFormValid.value) {
    error.value = 'Harap isi semua field password dengan benar'
    setTimeout(() => { error.value = '' }, 5000)
    return
  }

  try {
    changingPassword.value = true
    error.value = ''

    console.log('🔄 Changing password...')

    const response = await $fetch(`${API_BASE}/api/admin/change-password`, {
      method: 'POST',
      body: {
        id: user.value?.id,
        oldPassword: passwordForm.value.oldPassword,
        newPassword: passwordForm.value.newPassword,
        confirmPassword: passwordForm.value.confirmPassword
      },
      headers: getHeaders()
    }).catch((err) => {
      console.error('❌ API Error:', err)
      throw new Error(err.data?.message || 'Gagal menghubungi server')
    })

    console.log('📩 Change password response:', response)

    if (response.success) {
      successMessage.value = 'Password Berhasil Diubah!'
      successDescription.value = 'Password Anda telah diperbarui dengan sukses.'
      showSuccess.value = true
      
      resetPasswordForm()
      
      console.log('✅ Password changed successfully')

      setTimeout(() => {
        showSuccess.value = false
      }, 3000)

    } else {
      throw new Error(response.message || 'Gagal mengubah password')
    }

  } catch (err: any) {
    console.error('❌ Change password error:', err)
    error.value = err.message || 'Terjadi kesalahan saat mengubah password'
    
    setTimeout(() => {
      error.value = ''
    }, 5000)
  } finally {
    changingPassword.value = false
  }
}

// ================================
// KASIR MANAGEMENT FUNCTIONS
// ================================

// Edit kasir
const editKasir = (kasir: any) => {
  editKasirForm.value = {
    id: kasir.id,
    username: kasir.username,
    email: kasir.email,
    status: kasir.status
  }
  showEditKasirModal.value = true
}

// Update kasir
const updateKasir = async () => {
  try {
    updatingKasir.value = true

    console.log('✏️ Updating kasir:', editKasirForm.value)

    const response = await $fetch(`${API_BASE}/api/admin/${editKasirForm.value.id}`, {
      method: 'PUT',
      body: {
        username: editKasirForm.value.username,
        email: editKasirForm.value.email,
        level: 'kasir',
        status: editKasirForm.value.status
      },
      headers: getHeaders()
    })

    console.log('📩 Update kasir response:', response)

    if (response.success) {
      successMessage.value = 'Kasir Berhasil Diperbarui!'
      successDescription.value = 'Data kasir telah berhasil diperbarui.'
      showSuccess.value = true
      
      closeEditKasirModal()
      loadKasirData()

      setTimeout(() => {
        showSuccess.value = false
      }, 3000)

    } else {
      throw new Error(response.message || 'Gagal memperbarui kasir')
    }

  } catch (err: any) {
    console.error('❌ Update kasir error:', err)
    error.value = err.message || 'Terjadi kesalahan saat memperbarui kasir'
    
    setTimeout(() => {
      error.value = ''
    }, 5000)
  } finally {
    updatingKasir.value = false
  }
}

// Reset kasir password
const resetKasirPassword = async (kasirId: number) => {
  if (confirm('Apakah Anda yakin ingin mereset password kasir ini? Password akan direset ke default "password123".')) {
    try {
      const response = await $fetch(`${API_BASE}/api/admin/${kasirId}/reset-password`, {
        method: 'POST',
        headers: getHeaders()
      })

      if (response.success) {
        successMessage.value = 'Password Berhasil Direset!'
        successDescription.value = 'Password kasir telah direset ke "password123".'
        showSuccess.value = true
        loadKasirData()

        setTimeout(() => {
          showSuccess.value = false
        }, 3000)
      } else {
        throw new Error(response.message)
      }
    } catch (err: any) {
      console.error('❌ Reset password error:', err)
      error.value = 'Gagal mereset password: ' + err.message
      
      setTimeout(() => {
        error.value = ''
      }, 5000)
    }
  }
}

// Toggle kasir status
const toggleKasirStatus = async (kasirId: number, status: string) => {
  const action = status === 'on' ? 'mengaktifkan' : 'menonaktifkan'
  if (confirm(`Apakah Anda yakin ingin ${action} kasir ini?`)) {
    try {
      const endpoint = status === 'on' ? 'activate' : 'deactivate'
      const response = await $fetch(`${API_BASE}/api/admin/${kasirId}/${endpoint}`, {
        method: 'PUT',
        headers: getHeaders()
      })

      if (response.success) {
        successMessage.value = `Status Berhasil Diubah!`
        successDescription.value = `Kasir berhasil di${status === 'on' ? 'aktifkan' : 'nonaktifkan'}.`
        showSuccess.value = true
        loadKasirData()

        setTimeout(() => {
          showSuccess.value = false
        }, 3000)
      } else {
        throw new Error(response.message)
      }
    } catch (err: any) {
      console.error('❌ Toggle status error:', err)
      error.value = 'Gagal mengubah status: ' + err.message
      
      setTimeout(() => {
        error.value = ''
      }, 5000)
    }
  }
}

// Block kasir
const blockKasir = async (kasirId: number) => {
  if (confirm('Apakah Anda yakin ingin memblokir kasir ini?')) {
    try {
      const response = await $fetch(`${API_BASE}/api/admin/${kasirId}/block`, {
        method: 'PUT',
        headers: getHeaders()
      })

      if (response.success) {
        successMessage.value = 'Kasir Berhasil Diblokir!'
        successDescription.value = 'Kasir telah berhasil diblokir.'
        showSuccess.value = true
        loadKasirData()

        setTimeout(() => {
          showSuccess.value = false
        }, 3000)
      } else {
        throw new Error(response.message)
      }
    } catch (err: any) {
      console.error('❌ Block kasir error:', err)
      error.value = 'Gagal memblokir kasir: ' + err.message
      
      setTimeout(() => {
        error.value = ''
      }, 5000)
    }
  }
}

// Delete kasir
const deleteKasir = async (kasirId: number) => {
  if (confirm('Apakah Anda yakin ingin menghapus kasir ini? Tindakan ini tidak dapat dibatalkan!')) {
    try {
      const response = await $fetch(`${API_BASE}/api/admin/${kasirId}`, {
        method: 'DELETE',
        headers: getHeaders()
      })

      if (response.success) {
        successMessage.value = 'Kasir Berhasil Dihapus!'
        successDescription.value = 'Kasir telah berhasil dihapus dari sistem.'
        showSuccess.value = true
        loadKasirData()

        setTimeout(() => {
          showSuccess.value = false
        }, 3000)
      } else {
        throw new Error(response.message)
      }
    } catch (err: any) {
      console.error('❌ Delete kasir error:', err)
      error.value = 'Gagal menghapus kasir: ' + err.message
      
      setTimeout(() => {
        error.value = ''
      }, 5000)
    }
  }
}

// Modal functions
const closeEditKasirModal = () => {
  showEditKasirModal.value = false
  editKasirForm.value = {
    id: 0,
    username: '',
    email: '',
    status: 'on'
  }
}

// Navigation functions
const goBack = () => {
  router.back()
}

const goToDashboard = () => {
  navigateTo('/dashboard/admin')
}

// Dropdown functions
const toggleDropdown = () => {
  isDropdownOpen.value = !isDropdownOpen.value
}

const getInitials = (name: string) => {
  if (!name || name === 'Loading...') return 'A'
  return name
    .split(' ')
    .map(word => word[0])
    .join('')
    .toUpperCase()
    .substring(0, 2)
}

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

// Listen untuk user data updates dari komponen lain
onMounted(() => {
  document.addEventListener('click', handleClickOutside)
  
  if (process.client) {
    window.addEventListener('userDataUpdated', (event: any) => {
      console.log('🔄 Received user data update:', event.detail)
      loadUserData()
    })
  }
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
  
  if (process.client) {
    window.removeEventListener('userDataUpdated', () => {})
  }
})
</script>

<style scoped>
/* ====================================
   FULL SCREEN LAYOUT - TANPA PUTIH DI PINGGIR
   ==================================== */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

html, body {
  width: 100%;
  height: 100%;
  margin: 0;
  padding: 0;
  overflow-x: hidden;
}

.dashboard-container {
  min-height: 100vh;
  width: 100vw;
  max-width: 100%;
  background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  color: #e2e8f0;
  margin: 0;
  padding: 20px;
  box-sizing: border-box;
  overflow-x: hidden;
}

/* Full width content */
.dashboard-content {
  width: 100%;
  max-width: 1400px;
  margin: 0 auto;
  padding: 0;
}

.profile-edit-container {
  width: 100%;
  max-width: 1200px;
  margin: 0 auto;
}

/* Dashboard Header */
.dashboard-header {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  margin-bottom: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
  backdrop-filter: blur(10px);
  width: 100%;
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

.breadcrumb {
  margin-bottom: 12px;
}

.back-button {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: rgba(30, 41, 59, 0.8);
  border: 1px solid rgba(100, 116, 139, 0.3);
  padding: 8px 16px;
  border-radius: 12px;
  color: #cbd5e1;
  font-weight: 600;
  font-size: 0.875rem;
  cursor: pointer;
  transition: all 0.3s;
}

.back-button:hover {
  background: rgba(30, 41, 59, 1);
  color: #e2e8f0;
}

.back-icon {
  width: 16px;
  height: 16px;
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

.profile-avatar.large {
  width: 120px;
  height: 120px;
  font-size: 2rem;
}

.avatar-image-large {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}

.avatar-initials-large {
  font-weight: 700;
  font-size: 2rem;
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

/* ✅ PERBAIKAN: Badge untuk foto pending */
.pending-photo-badge {
  display: inline-flex;
  align-items: center;
  padding: 4px 12px;
  background: rgba(251, 191, 36, 0.2);
  color: #fbbf24;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  margin-left: 12px;
}

.avatar-note-small {
  color: #94a3b8;
  font-size: 0.7rem;
  margin: 4px 0 0 0;
  font-style: italic;
}

.profile-edit-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 24px;
}

@media (min-width: 1024px) {
  .profile-edit-grid {
    grid-template-columns: 2fr 1fr;
  }
}

.profile-card {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 32px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.card-header {
  margin-bottom: 32px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.card-title {
  display: flex;
  align-items: center;
  gap: 12px;
  color: #f1f5f9;
  font-size: 1.5rem;
  font-weight: 700;
  margin: 0;
}

.card-icon {
  font-size: 1.5rem;
}

.card-subtitle {
  color: #94a3b8;
  font-size: 1rem;
  margin: 8px 0 0 0;
}

.profile-form {
  width: 100%;
}

.form-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 24px;
  margin-bottom: 32px;
}

@media (min-width: 768px) {
  .form-grid {
    grid-template-columns: repeat(2, 1fr);
  }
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
  color: #cbd5e1;
  font-size: 14px;
}

.label-text {
  font-weight: 600;
}

.required-star {
  color: #f87171;
  font-size: 12px;
}

.input-wrapper {
  position: relative;
  border-radius: 12px;
  transition: all 0.3s ease;
  background: rgba(15, 23, 42, 0.5);
  border: 2px solid rgba(100, 116, 139, 0.3);
}

.input-wrapper.focused {
  border-color: #60a5fa;
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(59, 130, 246, 0.25);
}

.input-icon {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: #94a3b8;
  width: 20px;
  height: 20px;
  transition: color 0.3s ease;
  z-index: 2;
}

.input-wrapper.focused .input-icon {
  color: #60a5fa;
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
  color: #e2e8f0;
  position: relative;
  z-index: 2;
}

.form-input::placeholder {
  color: #94a3b8;
}

.form-input:disabled {
  background: rgba(30, 41, 59, 0.5);
  color: #94a3b8;
  cursor: not-allowed;
}

.input-highlight {
  position: absolute;
  bottom: -2px;
  left: -2px;
  right: -2px;
  height: 2px;
  background: linear-gradient(135deg, #60a5fa, #a78bfa);
  border-radius: 0 0 12px 12px;
  transform: scaleX(0);
  transition: transform 0.3s ease;
}

.input-wrapper.focused .input-highlight {
  transform: scaleX(1);
}

.input-note {
  color: #94a3b8;
  font-size: 0.75rem;
  margin: 8px 0 0 0;
}

.status-display {
  margin-top: 8px;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 6px 12px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.status-badge.on {
  background: rgba(52, 211, 153, 0.2);
  color: #34d399;
}

.status-badge.off {
  background: rgba(100, 116, 139, 0.2);
  color: #cbd5e1;
}

.status-badge.blokir {
  background: rgba(220, 38, 38, 0.2);
  color: #fca5a5;
}

.form-actions {
  display: flex;
  gap: 16px;
  justify-content: flex-end;
  padding-top: 24px;
  border-top: 1px solid rgba(100, 116, 139, 0.3);
}

.cancel-button {
  padding: 14px 28px;
  background: rgba(100, 116, 139, 0.2);
  color: #cbd5e1;
  border: none;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
}

.cancel-button:hover {
  background: rgba(100, 116, 139, 0.3);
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

.save-button.loading {
  pointer-events: none;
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

.sidebar-cards {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.profile-picture-card,
.security-card {
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 24px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.picture-content {
  text-align: center;
}

.avatar-upload {
  cursor: pointer;
  margin-bottom: 16px;
}

.avatar-preview {
  position: relative;
  display: inline-block;
  margin-bottom: 16px;
}

.avatar-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.6);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s;
}

.avatar-preview:hover .avatar-overlay {
  opacity: 1;
}

.camera-icon {
  width: 24px;
  height: 24px;
  color: white;
}

.avatar-note {
  color: #94a3b8;
  font-size: 0.875rem;
  margin: 0;
}

.upload-controls {
  display: flex;
  flex-direction: column;
  gap: 8px;
  align-items: center;
}

.upload-buttons {
  display: flex;
  gap: 8px;
}

.remove-photo-btn {
  padding: 8px 16px;
  background: rgba(220, 38, 38, 0.2);
  color: #fca5a5;
  border: none;
  border-radius: 8px;
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.3s;
}

.remove-photo-btn:hover {
  background: rgba(220, 38, 38, 0.3);
}

.security-content {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.security-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 0;
  border-bottom: 1px solid rgba(100, 116, 139, 0.3);
}

.security-item:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.security-info {
  flex: 1;
}

.security-label {
  font-weight: 600;
  color: #f1f5f9;
  margin: 0 0 4px 0;
  font-size: 0.875rem;
}

.security-description {
  color: #94a3b8;
  margin: 0;
  font-size: 0.75rem;
}

/* Password Section Styles */
.password-section {
  margin-top: 32px;
  padding-top: 24px;
  border-top: 1px solid rgba(100, 116, 139, 0.3);
}

.password-form {
  margin-top: 20px;
}

.password-form .form-grid {
  margin-bottom: 16px;
}

.password-toggle {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  font-size: 1rem;
  padding: 4px;
  border-radius: 4px;
  transition: background-color 0.2s;
  z-index: 3;
  color: #94a3b8;
}

.password-toggle:hover {
  background: rgba(255, 255, 255, 0.1);
}

.error-messages {
  margin-bottom: 16px;
}

.error-message-small {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 12px;
  background: rgba(220, 38, 38, 0.15);
  border: 1px solid rgba(248, 113, 113, 0.3);
  border-radius: 6px;
  margin-bottom: 8px;
}

.error-icon-small {
  font-size: 0.875rem;
  color: #fca5a5;
}

.error-text-small {
  color: #fca5a5;
  font-size: 0.75rem;
  font-weight: 500;
}

/* Admin Management Section */
.admin-management-section {
  margin-top: 32px;
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
  padding: 32px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.25);
  border: 1px solid rgba(100, 116, 139, 0.2);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  flex-wrap: wrap;
  gap: 16px;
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

.section-subtitle {
  color: #94a3b8;
  font-size: 1rem;
  margin: 8px 0 0 0;
  width: 100%;
}

/* Table Styles */
.table-container {
  overflow-x: auto;
  width: 100%;
}

.kasir-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.kasir-table th {
  background: rgba(15, 23, 42, 0.5);
  padding: 12px 16px;
  text-align: left;
  font-weight: 600;
  color: #cbd5e1;
  border-bottom: 1px solid rgba(100, 116, 139, 0.3);
}

.kasir-table td {
  padding: 16px;
  border-bottom: 1px solid rgba(100, 116, 139, 0.2);
  color: #e2e8f0;
}

.kasir-table tr:hover:not(.current-user-row) {
  background: rgba(30, 41, 59, 0.5);
}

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

.username-badge {
  background: rgba(30, 64, 175, 0.2);
  color: #93c5fd;
  padding: 4px 8px;
  border-radius: 6px;
  font-weight: 600;
  font-size: 0.75rem;
}

.email-cell {
  min-width: 200px;
}

.email-text {
  font-weight: 500;
  color: #f1f5f9;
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

.action-buttons {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.action-btn {
  padding: 8px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 0.875rem;
  display: flex;
  align-items: center;
  justify-content: center;
}

.action-btn.edit {
  background: rgba(30, 64, 175, 0.2);
  color: #93c5fd;
}

.action-btn.edit:hover {
  background: rgba(30, 64, 175, 0.3);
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

.action-icon {
  width: 16px;
  height: 16px;
}

.current-user-row {
  background: linear-gradient(135deg, rgba(30, 64, 175, 0.3) 0%, rgba(59, 130, 246, 0.2) 100%) !important;
  border-left: 4px solid #60a5fa;
}

.current-user-row:hover {
  background: linear-gradient(135deg, rgba(30, 64, 175, 0.4) 0%, rgba(59, 130, 246, 0.3) 100%) !important;
}

.current-user-badge {
  position: absolute;
  top: -5px;
  right: -5px;
  background: #3b82f6;
  color: white;
  padding: 2px 6px;
  border-radius: 8px;
  font-size: 0.625rem;
  font-weight: 600;
  border: 2px solid rgba(30, 41, 59, 0.95);
}

.no-action-text {
  color: #94a3b8;
  font-size: 0.75rem;
  font-style: italic;
}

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
  font-size: 1rem;
}

.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px;
  text-align: center;
  background: rgba(30, 41, 59, 0.9);
  border-radius: 20px;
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

.kasir-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-group {
  margin-bottom: 0;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  font-weight: 600;
  color: #cbd5e1;
}

.form-select {
  width: 100%;
  padding: 12px 16px;
  border: 1px solid rgba(100, 116, 139, 0.3);
  border-radius: 8px;
  font-size: 0.875rem;
  transition: border-color 0.2s;
  background: rgba(15, 23, 42, 0.5);
  color: #e2e8f0;
}

.form-select:focus {
  outline: none;
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
}

.modal-footer {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  padding: 24px;
  border-top: 1px solid rgba(100, 116, 139, 0.3);
  margin-top: 20px;
}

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

/* Success and Error Messages */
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
  color: #86efac;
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

.error-message {
  padding: 16px;
  background: rgba(220, 38, 38, 0.15);
  color: #fca5a5;
  border-radius: 12px;
  margin-bottom: 24px;
  border: 1px solid rgba(248, 113, 113, 0.3);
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
  color: #fca5a5;
  flex-shrink: 0;
  margin-top: 1px;
}

.error-text {
  font-weight: 500;
  font-size: 14px;
  line-height: 1.4;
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

@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

/* Responsive Design */
@media (max-width: 768px) {
  .dashboard-container {
    padding: 12px;
  }
  
  .dashboard-header,
  .profile-card,
  .profile-picture-card,
  .security-card,
  .admin-management-section {
    padding: 16px;
  }
  
  .app-title {
    font-size: 1.5rem;
  }
  
  .app-subtitle {
    font-size: 1rem;
  }
  
  .form-grid {
    grid-template-columns: 1fr;
  }
  
  .form-actions {
    flex-direction: column;
  }
  
  .cancel-button,
  .save-button {
    width: 100%;
  }
  
  .profile-section {
    flex-direction: column;
    gap: 12px;
  }
  
  .date-display {
    width: 100%;
    justify-content: center;
  }
  
  .profile-edit-grid {
    grid-template-columns: 1fr;
  }
  
  .section-header {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .action-buttons {
    flex-direction: column;
  }
  
  .modal-content {
    margin: 20px;
    width: calc(100% - 40px);
  }
  
  .modal-footer {
    flex-direction: column;
  }
  
  .password-form .form-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .card-title {
    font-size: 1.25rem;
  }
  
  .form-input {
    padding: 12px 44px 12px 44px;
    font-size: 14px;
  }
  
  .input-icon {
    width: 16px;
    height: 16px;
    left: 12px;
  }
  
  .profile-avatar.large {
    width: 80px;
    height: 80px;
    font-size: 1.5rem;
  }
  
  .avatar-initials-large {
    font-size: 1.5rem;
  }
  
  .kasir-table {
    font-size: 0.75rem;
  }
  
  .kasir-table th,
  .kasir-table td {
    padding: 8px;
  }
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