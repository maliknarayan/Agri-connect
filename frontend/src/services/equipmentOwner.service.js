import api from './api'

export function listOwnListings() {
  return api.get('/equipment-owner/equipment')
}

/**
 * @param {FormData} formData
 */
export function createListing(formData) {
  return api.post('/equipment-owner/equipment', formData)
}

/**
 * FormData carries `_method: PUT` so multipart uploads work on PHP.
 *
 * @param {number|string} id
 * @param {FormData} formData
 */
export function updateListing(id, formData) {
  return api.post(`/equipment-owner/equipment/${id}`, formData)
}

export function deleteListing(id) {
  return api.delete(`/equipment-owner/equipment/${id}`)
}

export function listOwnerBookings(status = '') {
  return api.get('/equipment-owner/bookings', { params: status ? { status } : {} })
}

export function approveBooking(id, responseNote = null) {
  return api.put(`/equipment-owner/bookings/${id}/approve`, { response_note: responseNote || null })
}

export function rejectBooking(id, responseNote) {
  return api.put(`/equipment-owner/bookings/${id}/reject`, { response_note: responseNote })
}

export function completeBooking(id) {
  return api.put(`/equipment-owner/bookings/${id}/complete`)
}
