import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { api, getToken, setToken } from '../api'

const STORAGE_KEY = 'agrisuroy.user'

function loadUser() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    return raw ? JSON.parse(raw) : null
  } catch {
    return null
  }
}

function persist(record) {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(record))
  } catch {
    /* storage may be unavailable in private browsing */
  }
}

export const useAuthStore = defineStore('auth', () => {
  const user = ref(loadUser())
  const isRegistered = computed(() => !!user.value)

  if (getToken()) {
    api.me()
      .then((response) => {
        user.value = { ...response.user, accountType: response.user.account_type }
        persist(user.value)
      })
      .catch(() => {
        user.value = null
        setToken('')
        try { localStorage.removeItem(STORAGE_KEY) } catch { /* ignore */ }
      })
  }

  async function register(data) {
    try {
      const response = await api.register(data)
      setToken(response.user.token)
      user.value = { ...response.user, accountType: response.user.account_type }
      persist(user.value)
      return { ok: true, user: user.value }
    } catch (error) {
      return { ok: false, message: error.message }
    }
  }

  async function login(data) {
    try {
      const response = await api.login(data)
      setToken(response.user.token)
      user.value = { ...response.user, accountType: response.user.account_type }
      persist(user.value)
      return { ok: true, user: user.value }
    } catch (error) {
      return { ok: false, message: error.message }
    }
  }

  async function updateProfile(data) {
    try {
      const response = await api.updateProfile(data)
      user.value = { ...response.user, accountType: response.user.account_type }
      persist(user.value)
      return { ok: true, user: user.value }
    } catch (error) {
      return { ok: false, message: error.message }
    }
  }

  async function logout() {
    try { await api.logout() } catch { /* local logout remains available */ }
    user.value = null
    setToken('')
    try { localStorage.removeItem(STORAGE_KEY) } catch { /* ignore */ }
  }

  async function deleteAccount() {
    try { await api.deleteAccount() } catch { /* local cleanup remains available */ }
    user.value = null
    setToken('')
    try { localStorage.removeItem(STORAGE_KEY) } catch { /* ignore */ }
  }

  function refreshFromStorage() {
    const storedUser = loadUser()
    const token = getToken()

    if (!storedUser || !token) {
      user.value = null
      return
    }

    user.value = storedUser
  }

  return { user, isRegistered, register, login, updateProfile, logout, deleteAccount, refreshFromStorage }
})
