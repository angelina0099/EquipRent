import api from './axios'

export const authApi = {
  login:          (data) => api.post('/login', data),
  register:       (data) => api.post('/register', data),
  logout:         ()     => api.post('/logout'),
  me:             ()     => api.get('/me'),
  updateProfile:  (data) => api.put('/me', data),
  changePassword: (data) => api.put('/me/password', data),
}
