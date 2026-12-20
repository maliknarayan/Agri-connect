import api from './api'

// Buyer checkout and orders

export function placeOrder(payload) {
  return api.post('/buyer/orders', payload)
}

export function listMyOrders(params = {}) {
  return api.get('/buyer/orders', { params })
}

export function getMyOrder(id) {
  return api.get(`/buyer/orders/${id}`)
}

export function cancelMyOrder(id) {
  return api.put(`/buyer/orders/${id}/cancel`)
}

// Farmer incoming orders

export function listIncomingOrders(params = {}) {
  return api.get('/farmer/orders', { params })
}

export function getIncomingOrder(id) {
  return api.get(`/farmer/orders/${id}`)
}

export function confirmIncomingOrder(id) {
  return api.put(`/farmer/orders/${id}/confirm`)
}

export function rejectIncomingOrder(id, reason) {
  return api.put(`/farmer/orders/${id}/reject`, { reason })
}

export function deliverIncomingOrder(id) {
  return api.put(`/farmer/orders/${id}/deliver`)
}
