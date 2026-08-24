import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { authApi } from '../api/authApi.js'
import { useLocationStore } from './locationStore.js'
import client from '../api/client.js'

export const useUserStore = defineStore('user', () => {
  const loggedIn = ref(false)
  const token = ref(null)
  const user = ref(null)
  const loading = ref(false)
  const pendingRequestsCount = ref(0)

  const name = computed(() => user.value?.name || '')
  const firstName = computed(() => name.value.split(' ')[0] || '')
  const email = computed(() => user.value?.email || '')

  const initials = computed(() => {
    if (!name.value) return '?'
    const parts = name.value.split(' ')
    return (parts[0][0] + (parts[1] ? parts[1][0] : '')).toUpperCase()
  })

  const fullName = computed(() => name.value)

  const greeting = computed(() => {
    const h = new Date().getHours()
    const gr = h < 12 ? 'Guten Morgen' : h < 18 ? 'Guten Tag' : 'Guten Abend'
    return `${gr}, ${firstName.value}! 👋`
  })

  const interests = computed(() => user.value?.profile?.interests || [])
  const bio = computed(() => user.value?.profile?.bio || '')
  const stats = computed(() => user.value?.stats || { events_joined: 0, events_created: 0 })
  const createdAt = computed(() => user.value?.created_at || null)
  const avatarUrl = computed(() => user.value?.profile?.avatar_url || '')
  
  // Lazy evaluation to avoid circular dependencies
  const city = computed(() => {
    try {
      const locationStore = useLocationStore()
      return locationStore.city
    } catch (e) {
      return 'Standort wählen'
    }
  })

  // Initialize from localStorage token
  async function init() {
    const savedToken = localStorage.getItem('vibo_token')
    if (!savedToken) return

    token.value = savedToken
    loading.value = true
    try {
      const data = await authApi.me()
      user.value = data.user
      loggedIn.value = true
      await refreshPendingRequests()
    } catch (e) {
      // Token invalid
      localStorage.removeItem('vibo_token')
      token.value = null
    } finally {
      loading.value = false
    }
  }

  async function register(registerName, registerEmail, password) {
    const data = await authApi.register(registerName, registerEmail, password)
    return data
  }

  async function verifyCode(verifyEmail, code) {
    const data = await authApi.verifyEmailCode(verifyEmail, code)
    token.value = data.token
    localStorage.setItem('vibo_token', data.token)
    user.value = data.user
    loggedIn.value = true
    await refreshPendingRequests()
    return data
  }

  async function login(loginEmail, password) {
    const data = await authApi.login(loginEmail, password)
    if (data.needs_verification) {
      return data // Needs verification, don't login
    }
    token.value = data.token
    localStorage.setItem('vibo_token', data.token)
    user.value = data.user
    loggedIn.value = true
    await refreshPendingRequests()
    return data
  }

  async function logout() {
    try {
      await authApi.logout()
    } catch (e) {
      // ignore errors on logout
    }
    token.value = null
    user.value = null
    loggedIn.value = false
    pendingRequestsCount.value = 0
    localStorage.removeItem('vibo_token')
  }

  async function forgotPassword(fpEmail) {
    return await authApi.forgotPassword(fpEmail)
  }

  async function verifyPasswordCode(vpEmail, code) {
    return await authApi.verifyPasswordCode(vpEmail, code)
  }

  async function resetPassword(rpEmail, code, password, passwordConfirmation) {
    const data = await authApi.resetPassword(rpEmail, code, password, passwordConfirmation)
    // Backend now returns a token after successful reset — auto-login if present
    if (data.token) {
      token.value = data.token
      localStorage.setItem('vibo_token', data.token)
      user.value = data.user
      loggedIn.value = true
      await refreshPendingRequests()
    }
    return data
  }

  async function refreshUser() {
    try {
      const data = await authApi.me()
      user.value = data.user
    } catch (e) {
      // ignore
    }
  }

  async function refreshPendingRequests() {
    if (!loggedIn.value) {
      pendingRequestsCount.value = 0
      return
    }
    try {
      const { data } = await client.get('/contact-requests')
      pendingRequestsCount.value = data.requests?.length || 0
    } catch (e) {
      // ignore
    }
  }

  return {
    loggedIn, token, user, loading, pendingRequestsCount,
    name, firstName, email, initials, fullName, greeting,
    interests, bio, stats, createdAt, city, avatarUrl,
    init, register, verifyCode, login, logout,
    forgotPassword, verifyPasswordCode, resetPassword,
    refreshUser, refreshPendingRequests,
  }
})
