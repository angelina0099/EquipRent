import { defineStore } from 'pinia'
import { ref } from 'vue'
import { reservationApi } from '@/api/index'

export const useReservationStore = defineStore('reservation', () => {
  const myReservations   = ref([])
  const adminReservations = ref([])
  const pagination        = ref(null)
  const loading           = ref(false)

  // ─── Client ─────────────────────────────────────────────────────────────────
  async function fetchMine(params = {}) {
    loading.value = true
    try {
      const { data } = await reservationApi.list(params)
      myReservations.value = data.data
      pagination.value = {
        currentPage: data.current_page,
        lastPage:    data.last_page,
        total:       data.total,
      }
    } finally {
      loading.value = false
    }
  }

  async function create(payload) {
    const { data } = await reservationApi.store(payload)
    myReservations.value.unshift(data)
    return data
  }

  async function cancel(id) {
    await reservationApi.cancel(id)
    const r = myReservations.value.find(r => r.id === id)
    if (r) r.status = 'cancelled'
  }

  // ─── Admin ───────────────────────────────────────────────────────────────────
  async function fetchAll(params = {}) {
    loading.value = true
    try {
      const { data } = await reservationApi.adminList(params)
      adminReservations.value = data.data
      pagination.value = {
        currentPage: data.current_page,
        lastPage:    data.last_page,
        total:       data.total,
      }
    } finally {
      loading.value = false
    }
  }

  async function updateStatus(id, payload) {
    const { data } = await reservationApi.updateStatus(id, payload)
    const idx = adminReservations.value.findIndex(r => r.id === id)
    if (idx !== -1) adminReservations.value[idx] = data
    return data
  }

  return {
    myReservations, adminReservations, pagination, loading,
    fetchMine, create, cancel, fetchAll, updateStatus,
  }
})
