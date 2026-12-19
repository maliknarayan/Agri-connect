import api from './api'

export function listMyRentals() {
  return api.get('/farmer/rentals')
}

export function createRental(payload) {
  return api.post('/farmer/rentals', payload)
}

export function cancelRental(id) {
  return api.put(`/farmer/rentals/${id}/cancel`)
}
