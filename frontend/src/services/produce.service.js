import api from './api'

export function listCategories() {
  return api.get('/categories')
}

export function listProduce(params = {}) {
  return api.get('/produce', { params })
}

export function getProduce(id) {
  return api.get(`/produce/${id}`)
}

export function listFarmerProduce() {
  return api.get('/farmer/produce')
}

/**
 * @param {FormData} formData
 */
export function createProduce(formData) {
  return api.post('/farmer/produce', formData)
}

/**
 * FormData carries `_method: PUT` so multipart uploads work on PHP.
 *
 * @param {number|string} id
 * @param {FormData} formData
 */
export function updateProduce(id, formData) {
  return api.post(`/farmer/produce/${id}`, formData)
}

export function deleteProduce(id) {
  return api.delete(`/farmer/produce/${id}`)
}
