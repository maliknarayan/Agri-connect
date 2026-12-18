import api from './api'

export function listFarmers(params = {}) {
  return api.get('/farmers', { params })
}

export function getFarmer(id) {
  return api.get(`/farmers/${id}`)
}
