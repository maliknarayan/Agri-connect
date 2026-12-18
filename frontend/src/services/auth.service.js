import api from './api'

export function register(payload) {
  return api.post('/register', payload)
}

export function login(payload) {
  return api.post('/login', payload)
}

export function me() {
  return api.get('/user')
}

export function logout() {
  return api.post('/logout')
}

export function forgotPassword(email) {
  return api.post('/forgot-password', { email })
}

export function resetPassword(payload) {
  return api.post('/reset-password', payload)
}
