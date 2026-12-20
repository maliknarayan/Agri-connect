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

export function listProduceListings(params = {}) {
  return api.get('/admin/produce', { params })
}

export function approveProduceListing(listingId) {
  return api.put(`/admin/produce/${listingId}/approve`)
}

export function rejectProduceListing(listingId, reason) {
  return api.put(`/admin/produce/${listingId}/reject`, { reason })
}

export function listEquipmentListings(params = {}) {
  return api.get('/admin/equipment', { params })
}

export function listOrders(params = {}) {
  return api.get('/admin/orders', { params })
}

export function getOrder(orderId) {
  return api.get(`/admin/orders/${orderId}`)
}

export function approveEquipmentListing(listingId) {
  return api.put(`/admin/equipment/${listingId}/approve`)
}

export function rejectEquipmentListing(listingId, reason) {
  return api.put(`/admin/equipment/${listingId}/reject`, { reason })
}

export function listActivityLogs(params = {}) {
  return api.get('/admin/activity-logs', { params })
}
