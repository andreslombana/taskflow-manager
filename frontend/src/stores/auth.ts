import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import api from '@/services/api'
import type { AuthResponse, LoginCredentials, User } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  const savedUser = localStorage.getItem('taskflow_user')
  const user = ref<User | null>(savedUser ? (JSON.parse(savedUser) as User) : null)
  const token = ref<string | null>(localStorage.getItem('taskflow_token'))
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))
  const isAdmin = computed(() => user.value?.role === 'admin')

  async function login(credentials: LoginCredentials): Promise<void> {
    loading.value = true
    try {
      const { data } = await api.post<AuthResponse>('/auth/login', credentials)
      token.value = data.access_token
      user.value = data.user
      localStorage.setItem('taskflow_token', data.access_token)
      localStorage.setItem('taskflow_user', JSON.stringify(data.user))
    } finally {
      loading.value = false
    }
  }

  async function fetchMe(): Promise<void> {
    if (!token.value) return
    try {
      const { data } = await api.get<{ user: User }>('/auth/me')
      user.value = data.user
      localStorage.setItem('taskflow_user', JSON.stringify(data.user))
    } catch {
      clearSession()
    }
  }

  async function logout(): Promise<void> {
    try {
      if (token.value) {
        await api.post('/auth/logout')
      }
    } finally {
      clearSession()
    }
  }

  function clearSession(): void {
    token.value = null
    user.value = null
    localStorage.removeItem('taskflow_token')
    localStorage.removeItem('taskflow_user')
  }

  return {
    user,
    token,
    loading,
    isAuthenticated,
    isAdmin,
    login,
    fetchMe,
    logout,
    clearSession,
  }
})
