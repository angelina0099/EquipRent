import { defineStore } from 'pinia'
import { ref } from 'vue'
import { adminApi } from '@/api/index'

export const useAdminStore = defineStore('admin', () => {
  const stats      = ref(null)
  const users      = ref([])
  const pagination = ref(null)
  const loading    = ref(false)

  async function fetchStats() {
    const { data } = await adminApi.stats()
    stats.value = data
  }

  async function fetchUsers(params = {}) {
    loading.value = true
    try {
      const { data } = await adminApi.listUsers(params)
      users.value = data.data
      pagination.value = {
        currentPage: data.current_page,
        lastPage:    data.last_page,
        total:       data.total,
      }
    } finally {
      loading.value = false
    }
  }

  async function createUser(payload) {
    const { data } = await adminApi.storeUser(payload)
    users.value.unshift(data)
    return data
  }

  async function updateUser(id, payload) {
    const { data } = await adminApi.updateUser(id, payload)
    const idx = users.value.findIndex(u => u.id === id)
    if (idx !== -1) users.value[idx] = data
    return data
  }

  async function deleteUser(id) {
    await adminApi.destroyUser(id)
    users.value = users.value.filter(u => u.id !== id)
  }

  return {
    stats, users, pagination, loading,
    fetchStats, fetchUsers, createUser, updateUser, deleteUser,
  }
})
