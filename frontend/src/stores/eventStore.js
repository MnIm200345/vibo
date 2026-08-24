import { defineStore } from 'pinia'
import { ref } from 'vue'
import { eventApi } from '../api/eventApi.js'

export const useEventStore = defineStore('events', () => {
  const events = ref([])
  const loading = ref(false)
  const error = ref(null)

  async function loadEvents(params = {}) {
    loading.value = true
    error.value = null
    try {
      const data = await eventApi.getEvents(params)
      events.value = data.events || []
    } catch (e) {
      error.value = 'Events konnten nicht geladen werden.'
      console.warn('Events laden fehlgeschlagen:', e)
    } finally {
      loading.value = false
    }
  }

  async function createEvent(payload) {
    const data = await eventApi.createEvent(payload)
    events.value.unshift(data.event)
    return data
  }

  async function joinEvent(id) {
    const data = await eventApi.join(id)
    const ev = events.value.find(e => e.id === id)
    if (ev) {
      ev.is_participant = true
      ev.participant_count = data.participant_count
      ev.spots_left = ev.max_participants ? ev.max_participants - data.participant_count : null
      ev.is_full = ev.max_participants ? data.participant_count >= ev.max_participants : false
    }
    return data
  }

  async function leaveEvent(id) {
    const data = await eventApi.leave(id)
    const ev = events.value.find(e => e.id === id)
    if (ev) {
      ev.is_participant = false
      ev.participant_count = data.participant_count
      ev.spots_left = ev.max_participants ? ev.max_participants - data.participant_count : null
      ev.is_full = ev.max_participants ? data.participant_count >= ev.max_participants : false
    }
    return data
  }

  async function requestJoinEvent(id) {
    const data = await eventApi.requestJoin(id)
    const ev = events.value.find(e => e.id === id)
    if (ev) {
      ev.request_status = 'pending'
    }
    return data
  }

  async function deleteEvent(id) {
    await eventApi.deleteEvent(id)
    events.value = events.value.filter(e => e.id !== id)
  }

  return {
    events, loading, error,
    loadEvents, createEvent, joinEvent, leaveEvent, requestJoinEvent, deleteEvent
  }
})
