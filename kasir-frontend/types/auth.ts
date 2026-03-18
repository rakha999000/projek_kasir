// types/auth.ts
export interface User {
  id: number
  username: string
  email: string
  level: 'super_admin' | 'kasir'
  gambar: string
  status: string
}

export interface LoginCredentials {
  email: string
  password: string
}

export interface LoginResponse {
  success: boolean
  message: string
  data: {
    user: User
    token: string
  }
}

export interface ApiResponse<T = any> {
  success: boolean
  message: string
  data?: T
  errors?: any
}