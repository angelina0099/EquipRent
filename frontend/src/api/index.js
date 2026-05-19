import api from './axios'

// ─── Equipment ────────────────────────────────────────────────────────────────
export const equipmentApi = {
  list:    (params) => api.get('/equipment', { params }),
  show:    (id)     => api.get(`/equipment/${id}`),
  store:   (data)   => api.post('/admin/equipment', data, {
    headers: { 'Content-Type': 'multipart/form-data' },
  }),
  update:  (id, data) => api.post(`/admin/equipment/${id}`, data, {
    headers: { 'Content-Type': 'multipart/form-data' },
  }),
  destroy: (id)     => api.delete(`/admin/equipment/${id}`),
}

// ─── Categories ───────────────────────────────────────────────────────────────
export const categoryApi = {
  list:    ()       => api.get('/categories'),
  show:    (id)     => api.get(`/categories/${id}`),
  store:   (data)   => api.post('/admin/categories', data),
  update:  (id, d)  => api.put(`/admin/categories/${id}`, d),
  destroy: (id)     => api.delete(`/admin/categories/${id}`),
}

// ─── Reservations ─────────────────────────────────────────────────────────────
export const reservationApi = {
  // Client
  list:   (params) => api.get('/reservations', { params }),
  show:   (id)     => api.get(`/reservations/${id}`),
  store:  (data)   => api.post('/reservations', data),
  cancel: (id)     => api.put(`/reservations/${id}/cancel`),

  // Admin
  adminList:     (params)    => api.get('/admin/reservations', { params }),
  updateStatus:  (id, data)  => api.put(`/admin/reservations/${id}/status`, data),
}

// ─── Admin ────────────────────────────────────────────────────────────────────
export const adminApi = {
  stats:       ()         => api.get('/admin/stats'),
  listUsers:   (params)   => api.get('/admin/users', { params }),
  showUser:    (id)       => api.get(`/admin/users/${id}`),
  storeUser:   (data)     => api.post('/admin/users', data),
  updateUser:  (id, data) => api.put(`/admin/users/${id}`, data),
  destroyUser: (id)       => api.delete(`/admin/users/${id}`),
}
