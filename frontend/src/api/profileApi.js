import client from './client.js'

export const profileApi = {
  async getProfile() {
    const { data } = await client.get('/profile')
    return data
  },

  async getPublicProfile(userId) {
    const { data } = await client.get(`/users/${userId}/public-profile`)
    return data
  },

  async updateProfile(payload) {
    const { data } = await client.put('/profile', payload)
    return data
  },

  async deleteAccount() {
    const { data } = await client.delete('/profile')
    return data
  },

  async uploadAvatar(file) {
    const formData = new FormData()
    formData.append('avatar', file)
    const { data } = await client.post('/profile/avatar', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    return data
  },

  async deleteAvatar() {
    const { data } = await client.delete('/profile/avatar')
    return data
  },

  async getMatching(params = {}) {
    const { data } = await client.get('/users/matching', { params })
    return data
  },

  async followUser(userId) {
    const { data } = await client.post(`/users/${userId}/follow`)
    return data
  },

  async unfollowUser(userId) {
    const { data } = await client.delete(`/users/${userId}/follow`)
    return data
  },

  async requestContact(userId) {
    const { data } = await client.post(`/users/${userId}/contact-request`)
    return data
  },

  async removeContact(userId) {
    const { data } = await client.delete(`/users/${userId}/contact`)
    return data
  },

  async blockUser(userId) {
    const { data } = await client.post(`/users/${userId}/block`)
    return data
  },

  async unblockUser(userId) {
    const { data } = await client.delete(`/users/${userId}/block`)
    return data
  },

  async getContactRequests() {
    const { data } = await client.get('/contact-requests')
    return data
  },

  async acceptContactRequest(requestId) {
    const { data } = await client.post(`/contact-requests/${requestId}/accept`)
    return data
  },

  async rejectContactRequest(requestId) {
    const { data } = await client.post(`/contact-requests/${requestId}/reject`)
    return data
  }
}
