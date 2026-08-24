import client from './client.js'

export const chatApi = {
  async getMessages(chat) {
    const path = chat.kind === 'private'
      ? `/private-conversations/${chat.resource_id}/messages`
      : `/events/${chat.resource_id || chat.id}/messages`
    const { data } = await client.get(path)
    return data
  },

  async sendMessage(chat, body) {
    const path = chat.kind === 'private'
      ? `/private-conversations/${chat.resource_id}/messages`
      : `/events/${chat.resource_id || chat.id}/messages`
    const { data } = await client.post(path, { body })
    return data
  },

  async getMyChats() {
    const { data } = await client.get('/my-chats')
    return data
  }
}
