import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { TOKEN_STORAGE_KEY } from '@/services/api'
import * as authService from '@/services/auth.service'

const ROLE_PRIORITY = ['super_admin', 'farmer', 'buyer', 'equipment_owner']

const DASHBOARD_PATHS = {
  super_admin: '/admin',
  farmer: '/farmer',
  buyer: '/buyer',
  equipment_owner: '/equipment-owner',
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem(TOKEN_STORAGE_KEY))
  const user = ref(null)
  const initialized = ref(false)
  let initPromise = null

  const roles = computed(() => (user.value?.roles ?? []).map((role) => role.name))
  const permissions = computed(() => user.value?.permissions ?? [])
  const isAuthenticated = computed(() => Boolean(token.value && user.value))
  const primaryRole = computed(() => ROLE_PRIORITY.find((role) => roles.value.includes(role)) ?? null)
  const dashboardPath = computed(() => DASHBOARD_PATHS[primaryRole.value] ?? '/')
  const farmerProfile = computed(() => user.value?.farmer_profile ?? null)
  const buyerProfile = computed(() => user.value?.buyer_profile ?? null)
  const equipmentOwnerProfile = computed(() => user.value?.equipment_owner_profile ?? null)

  function setSession(payload) {
    token.value = payload.token
    user.value = payload.user
    initialized.value = true
    localStorage.setItem(TOKEN_STORAGE_KEY, payload.token)
  }

  function clearSession() {
    token.value = null
    user.value = null
    initialized.value = true
    localStorage.removeItem(TOKEN_STORAGE_KEY)
  }

  function setUser(nextUser) {
    user.value = nextUser
  }

  function hasRole(...names) {
    return names.some((name) => roles.value.includes(name))
  }

  function hasPermission(slug) {
    if (roles.value.includes('super_admin')) return true
    return permissions.value.includes(slug)
  }

  /**
   * Validates a stored token once per page load.
   */
  async function initialize() {
    if (initialized.value) return
    if (initPromise) return initPromise

    initPromise = (async () => {
      if (!token.value) {
        initialized.value = true
        return
      }

      try {
        const { data } = await authService.me()
        user.value = data.data
      } catch (error) {
        const status = error?.response?.status
        if (status === 401 || status === 403) {
          clearSession()
        }
      } finally {
        initialized.value = true
        initPromise = null
      }
    })()

    return initPromise
  }

  async function login(payload) {
    const { data } = await authService.login(payload)
    setSession(data.data)
    return data.data.user
  }

  async function register(payload) {
    const { data } = await authService.register(payload)
    setSession(data.data)
    return data
  }

  async function refreshUser() {
    const { data } = await authService.me()
    user.value = data.data
    return data.data
  }

  async function logout() {
    try {
      if (token.value) {
        await authService.logout()
      }
    } catch {
      // Even if the API call fails (for example the token already expired),
      // the local session must still be cleared.
    } finally {
      clearSession()
    }
  }

  return {
    token,
    user,
    initialized,
    roles,
    permissions,
    isAuthenticated,
    primaryRole,
    dashboardPath,
    farmerProfile,
    buyerProfile,
    equipmentOwnerProfile,
    setUser,
    hasRole,
    hasPermission,
    initialize,
    login,
    register,
    refreshUser,
    logout,
    clearSession,
  }
})
