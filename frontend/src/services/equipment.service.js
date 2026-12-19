import api from './api'

export function listEquipmentCategories() {
  return api.get('/equipment/categories')
}

export function listEquipment(params = {}) {
  return api.get('/equipment', { params })
}

export function getEquipment(id) {
  return api.get(`/equipment/${id}`)
}
