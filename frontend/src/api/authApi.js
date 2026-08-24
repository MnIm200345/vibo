import client from './client.js'

export const authApi = {
  async register(name, email, password) {
    const { data } = await client.post('/register', { name, email, password })
    return data
  },

  async verifyEmailCode(email, code) {
    const { data } = await client.post('/verify-email-code', { email, code })
    return data
  },

  async login(email, password) {
    const { data } = await client.post('/login', { email, password })
    return data
  },

  async logout() {
    const { data } = await client.post('/logout')
    return data
  },

  async me() {
    const { data } = await client.get('/me')
    return data
  },

  async forgotPassword(email) {
    const { data } = await client.post('/password/forgot', { email })
    return data
  },

  async verifyPasswordCode(email, code) {
    const { data } = await client.post('/password/verify-code', { email, code })
    return data
  },

  async resetPassword(email, code, password, password_confirmation) {
    const { data } = await client.post('/password/reset', { email, code, password, password_confirmation })
    return data
  }
}
