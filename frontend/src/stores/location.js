import { reactive, ref } from 'vue'
import { defineStore } from 'pinia'
import * as locationService from '@/services/location.service'

function unwrap(response) {
  return response?.data?.data ?? []
}

/**
 * Caches the State → District → Taluka → Village master data so cascading
 * selects stay snappy while browsing the app.
 */
export const useLocationStore = defineStore('locations', () => {
  const states = ref([])
  const districts = reactive({})
  const talukas = reactive({})
  const villages = reactive({})
  const districtsLoading = reactive({})
  const talukasLoading = reactive({})
  const villagesLoading = reactive({})
  const statesLoading = ref(false)

  const pending = new Map()

  function dedupe(key, loader) {
    if (pending.has(key)) return pending.get(key)
    const promise = loader().finally(() => pending.delete(key))
    pending.set(key, promise)
    return promise
  }

  async function fetchStates() {
    if (states.value.length > 0) return states.value
    statesLoading.value = true
    try {
      return await dedupe('states', async () => {
        const response = await locationService.getStates()
        states.value = unwrap(response)
        return states.value
      })
    } finally {
      statesLoading.value = false
    }
  }

  async function fetchDistricts(stateId, { force = false } = {}) {
    if (!stateId) return []
    if (districts[stateId] && !force) return districts[stateId]
    districtsLoading[stateId] = true
    try {
      return await dedupe(`districts:${stateId}`, async () => {
        const response = await locationService.getDistricts(stateId)
        districts[stateId] = unwrap(response)
        return districts[stateId]
      })
    } finally {
      districtsLoading[stateId] = false
    }
  }

  async function fetchTalukas(districtId, { force = false } = {}) {
    if (!districtId) return []
    if (talukas[districtId] && !force) return talukas[districtId]
    talukasLoading[districtId] = true
    try {
      return await dedupe(`talukas:${districtId}`, async () => {
        const response = await locationService.getTalukas(districtId)
        talukas[districtId] = unwrap(response)
        return talukas[districtId]
      })
    } finally {
      talukasLoading[districtId] = false
    }
  }

  async function fetchVillages(talukaId, { force = false } = {}) {
    if (!talukaId) return []
    if (villages[talukaId] && !force) return villages[talukaId]
    villagesLoading[talukaId] = true
    try {
      return await dedupe(`villages:${talukaId}`, async () => {
        const response = await locationService.getVillages(talukaId)
        villages[talukaId] = unwrap(response)
        return villages[talukaId]
      })
    } finally {
      villagesLoading[talukaId] = false
    }
  }

  return {
    states,
    districts,
    talukas,
    villages,
    statesLoading,
    districtsLoading,
    talukasLoading,
    villagesLoading,
    fetchStates,
    fetchDistricts,
    fetchTalukas,
    fetchVillages,
  }
})
