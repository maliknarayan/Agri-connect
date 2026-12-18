import api from './api'

export function getStates() {
  return api.get('/locations/states')
}

export function getDistricts(stateId) {
  return api.get(`/locations/states/${stateId}/districts`)
}

export function getTalukas(districtId) {
  return api.get(`/locations/districts/${districtId}/talukas`)
}

export function getVillages(talukaId) {
  return api.get(`/locations/talukas/${talukaId}/villages`)
}
