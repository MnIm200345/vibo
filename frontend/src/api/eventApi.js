import client from './client.js'

export const eventApi = {
  async getEvents(params = {}) {
    const { data } = await client.get('/events', { params })
    return data
  },

  async getEvent(id) {
    const { data } = await client.get(`/events/${id}`)
    return data
  },

  async createEvent(payload) {
    const { data } = await client.post('/events', payload)
    return data
  },

  async updateEvent(id, payload) {
    const { data } = await client.put(`/events/${id}`, payload)
    return data
  },

  async deleteEvent(id) {
    const { data } = await client.delete(`/events/${id}`)
    return data
  },

  async join(id) {
    const { data } = await client.post(`/events/${id}/join`)
    return data
  },

  async leave(id) {
    const { data } = await client.post(`/events/${id}/leave`)
    return data
  },

  async getParticipants(id) {
    const { data } = await client.get(`/events/${id}/participants`)
    return data
  },

  async requestJoin(id) {
    const { data } = await client.post(`/events/${id}/request`)
    return data
  },

  async getRequests(id) {
    const { data } = await client.get(`/events/${id}/requests`)
    return data
  },

  async acceptRequest(requestId) {
    const { data } = await client.post(`/event-requests/${requestId}/accept`)
    return data
  },

  async rejectRequest(requestId) {
    const { data } = await client.post(`/event-requests/${requestId}/reject`)
    return data
  }
}
