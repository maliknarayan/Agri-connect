import axios from 'axios'

export const TOKEN_STORAGE_KEY = 'agriconnect.token'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
  },
  timeout: 30000,
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem(TOKEN_STORAGE_KEY)

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

const PUBLIC_AUTH_PATHS = ['/login', '/register', '/forgot-password', '/reset-password']

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error?.response?.status
    const message = error?.response?.data?.message ?? ''
    const url = error?.config?.url ?? ''
    const isPublicAuthRequest = PUBLIC_AUTH_PATHS.some((path) => url.endsWith(path))

    // An expired/revoked token or an account deactivated mid-session should
    // drop the local session so the user is taken back to sign in.
    if (!isPublicAuthRequest && (status === 401 || (status === 403 && /deactivated/i.test(message)))) {
      window.dispatchEvent(
        new CustomEvent('agriconnect:unauthorized', {
          detail: { message: message || 'Your session has expired. Please sign in again.' },
        }),
      )
    }

    return Promise.reject(error)
  },
)

export default api
