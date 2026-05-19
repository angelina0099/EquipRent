import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authApi } from '@/api/auth'

export const useAuthStore = defineStore('auth', () => {
  const user  = ref(null)
  const token = ref(localStorage.getItem('token') || null)

  const isAuthenticated = computed(() => !!token.value)
  const isAdmin         = computed(() => user.value?.role === 'admin')

  async function fetchMe() {
    try {
      const { data } = await authApi.me()
      user.value = data
    } catch {
      logout()
    }
  }

  async function login(credentials) {
    const { data } = await authApi.login(credentials)
    token.value = data.token
    user.value  = data.user
    localStorage.setItem('token', data.token)
  }

  async function register(payload) {
    const { data } = await authApi.register(payload)
    token.value = data.token
    user.value  = data.user
    localStorage.setItem('token', data.token)
  }

  async function logout() {
    try {
      await authApi.logout()
    } catch {}
    token.value = null
    user.value  = null
    localStorage.removeItem('token')
  }

  async function updateProfile(payload) {
    const { data } = await authApi.updateProfile(payload)
    user.value = data
  }

  async function changePassword(payload) {
    await authApi.changePassword(payload)
  }

  return {
    user, token, isAuthenticated, isAdmin,
    fetchMe, login, register, logout, updateProfile, changePassword,
  }
})
