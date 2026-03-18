// middleware/auth.ts
export default defineNuxtRouteMiddleware((to, from) => {
  const { isAuthenticated, checkAuth, user } = useAuth()
  
  // Check auth status dari localStorage
  if (process.client) {
    checkAuth()
  }
  
  console.log('🛡️ Auth middleware:', {
    to: to.path,
    from: from.path,
    isAuthenticated: isAuthenticated.value,
    userLevel: user.value?.level
  })
  
  // Jika mencoba akses halaman protected tapi belum login
  const protectedRoutes = ['/dashboard', '/dashboard/admin', '/dashboard/kasir', '/admin', '/produk', '/transaksi', '/kategori']
  const isProtectedRoute = protectedRoutes.some(route => to.path.startsWith(route))
  
  if (isProtectedRoute && !isAuthenticated.value) {
    console.log('🚫 Access denied, redirecting to login')
    return navigateTo('/login')
  }
  
  // Jika sudah login tapi mencoba akses login page
  if (to.path === '/login' && isAuthenticated.value) {
    console.log('✅ Already authenticated, redirecting to appropriate dashboard')
    
    // Redirect ke dashboard yang sesuai berdasarkan level
    const userLevel = user.value?.level
    if (userLevel === 'super_admin') {
      return navigateTo('/dashboard/admin')
    } else if (userLevel === 'kasir') {
      return navigateTo('/kasir/kategori')
    } else {
      return navigateTo('/dashboard')
    }
  }
  
  // PERBAIKAN: Protect routes berdasarkan level
  if (isAuthenticated.value && user.value) {
    const userLevel = user.value.level
    const targetPath = to.path
    
    // Super Admin hanya bisa akses dashboard admin
    if (userLevel === 'super_admin' && targetPath.startsWith('/dashboard/kasir')) {
      console.log('🚫 Super admin cannot access kasir dashboard')
      return navigateTo('/dashboard/admin')
    }
    
    // Kasir hanya bisa akses dashboard kasir
    if (userLevel === 'kasir' && targetPath.startsWith('/dashboard/admin')) {
      console.log('🚫 Kasir cannot access admin dashboard')
      return navigateTo('/dashboard/kasir')
    }
  }
})