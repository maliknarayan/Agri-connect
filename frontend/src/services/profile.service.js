import api from './api'

export function getProfile() {
  return api.get('/profile')
}

/**
 * Updates account details. Accepts a FormData instance so an optional avatar
 * can be uploaded together with the text fields (method spoofed to PUT).
 */
export function updateAccount(formData) {
  return api.post('/profile', formData)
}

export function updatePassword(payload) {
  return api.put('/profile/password', payload)
}

export function updateFarmerProfile(payload) {
  return api.put('/farmer/profile', payload)
}

export function updateBuyerProfile(payload) {
  return api.put('/buyer/profile', payload)
}

export function updateEquipmentOwnerProfile(payload) {
  return api.put('/equipment-owner/profile', payload)
}
