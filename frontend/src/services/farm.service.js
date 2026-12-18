import api from './api'

export function listFarms() {
  return api.get('/farms')
}

export function getFarm(id) {
  return api.get(`/farms/${id}`)
}

/**
 * @param {FormData} formData
 */
export function createFarm(formData) {
  return api.post('/farms', formData)
}

/**
 * FormData carries `_method: PUT` so multipart uploads work on PHP.
 *
 * @param {number|string} id
 * @param {FormData} formData
 */
export function updateFarm(id, formData) {
  return api.post(`/farms/${id}`, formData)
}

export function deleteFarm(id) {
  return api.delete(`/farms/${id}`)
}
