import api from './api'

export function getDashboard() {
  return api.get('/admin/dashboard')
}

export function getRoles() {
  return api.get('/admin/roles')
}

export function listUsers(params = {}) {
  return api.get('/admin/users', { params })
}

export function updateUserStatus(userId, isActive) {
  return api.put(`/admin/users/${userId}/status`, { is_active: isActive })
}

export function listFarmers(params = {}) {
  return api.get('/admin/farmers', { params })
}

export function approveFarmer(farmerId) {
  return api.put(`/admin/farmers/${farmerId}/approve`)
}

export function rejectFarmer(farmerId, reason) {
  return api.put(`/admin/farmers/${farmerId}/reject`, { reason })
}

export function listActivityLogs(params = {}) {
  return api.get('/admin/activity-logs', { params })
}
