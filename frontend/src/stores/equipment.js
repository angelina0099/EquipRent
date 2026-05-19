import { defineStore } from 'pinia'
import { ref } from 'vue'
import { equipmentApi, categoryApi } from '@/api/index'

export const useEquipmentStore = defineStore('equipment', () => {
  const items      = ref([])
  const categories = ref([])
  const current    = ref(null)
  const pagination = ref(null)
  const loading    = ref(false)

  async function fetchCategories() {
    const { data } = await categoryApi.list()
    categories.value = data
  }

  async function fetchEquipment(params = {}) {
    loading.value = true
    try {
      const { data } = await equipmentApi.list(params)
      items.value      = data.data
      pagination.value = {
        currentPage: data.current_page,
        lastPage:    data.last_page,
        total:       data.total,
        perPage:     data.per_page,
      }
    } finally {
      loading.value = false
    }
  }

  async function fetchOne(id) {
    const { data } = await equipmentApi.show(id)
    current.value = data
  }

  async function createEquipment(formData) {
    const { data } = await equipmentApi.store(formData)
    items.value.unshift(data)
    return data
  }

  async function updateEquipment(id, formData) {
    // Laravel needs _method=PUT for multipart
    formData.append('_method', 'PUT')
    const { data } = await equipmentApi.update(id, formData)
    const idx = items.value.findIndex(e => e.id === id)
    if (idx !== -1) items.value[idx] = data
    return data
  }

  async function deleteEquipment(id) {
    await equipmentApi.destroy(id)
    items.value = items.value.filter(e => e.id !== id)
  }

  // ─── Category CRUD ─────────────────────────────────────────────────────────
  async function createCategory(payload) {
    const { data } = await categoryApi.store(payload)
    categories.value.push(data)
    return data
  }

  async function updateCategory(id, payload) {
    const { data } = await categoryApi.update(id, payload)
    const idx = categories.value.findIndex(c => c.id === id)
    if (idx !== -1) categories.value[idx] = data
    return data
  }

  async function deleteCategory(id) {
    await categoryApi.destroy(id)
    categories.value = categories.value.filter(c => c.id !== id)
  }

  return {
    items, categories, current, pagination, loading,
    fetchCategories, fetchEquipment, fetchOne,
    createEquipment, updateEquipment, deleteEquipment,
    createCategory, updateCategory, deleteCategory,
  }
})
