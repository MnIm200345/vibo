import { defineStore } from 'pinia'
import { ref } from 'vue'
import { chatApi } from '../api/chatApi.js'

export const useChatStore = defineStore('chat', () => {
  const chats = ref([])
  const groupChats = ref([])
  const privateChats = ref([])
  const open = ref(false)
  const active = ref(null)
  const messages = ref([])
  const loading = ref(false)
  let pollTimer = null

  function unreadCount() {
    return chats.value.reduce((sum, c) => sum + (c.badge || 0), 0)
  }

  async function loadChats() {
    try {
      const data = await chatApi.getMyChats()
      chats.value = data.chats || []
      groupChats.value = data.group_chats || chats.value.filter(c => c.kind === 'group')
      privateChats.value = data.private_chats || chats.value.filter(c => c.kind === 'private')
    } catch (e) {
      console.warn('Chats laden fehlgeschlagen:', e)
    }
  }

  async function openChat(chat) {
    active.value = chat
    open.value = true
    loading.value = true
    try {
      const data = await chatApi.getMessages(chat)
      messages.value = data.messages || []
      if (data.meta) {
        active.value = { ...active.value, ...data.meta }
      }
    } catch (e) {
      console.warn('Nachrichten laden fehlgeschlagen:', e)
      messages.value = []
    } finally {
      loading.value = false
    }
    // Start polling for new messages
    startPolling()
  }

  function close() {
    open.value = false
    stopPolling()
  }

  async function send(text) {
    const t = text.trim()
    if (!t || !active.value) return
    try {
      const data = await chatApi.sendMessage(active.value, t)
      messages.value.push(data.message)
      return data
    } catch (e) {
      console.warn('Nachricht senden fehlgeschlagen:', e)
      throw e
    }
  }

  async function refreshMessages() {
    if (!active.value || !open.value) return
    try {
      const data = await chatApi.getMessages(active.value)
      messages.value = data.messages || []
      if (data.meta) {
        active.value = { ...active.value, ...data.meta }
      }
    } catch (e) {
      // silently ignore polling errors
    }
  }

  function patchActive(patch) {
    if (!active.value) return
    active.value = { ...active.value, ...patch }
  }

  function startPolling() {
    stopPolling()
    pollTimer = setInterval(refreshMessages, 5000)
  }

  function stopPolling() {
    if (pollTimer) {
      clearInterval(pollTimer)
      pollTimer = null
    }
  }

  function reset() {
    stopPolling()
    chats.value = []
    groupChats.value = []
    privateChats.value = []
    open.value = false
    active.value = null
    messages.value = []
    loading.value = false
  }

  return {
    chats, groupChats, privateChats, open, active, messages, loading,
    unreadCount, loadChats, openChat, close, send, refreshMessages, patchActive, reset
  }
})
