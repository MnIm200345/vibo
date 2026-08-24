<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useToastStore } from '../stores/toastStore.js'
import { useEventStore } from '../stores/eventStore.js'
import { useLocationStore } from '../stores/locationStore.js'
import { useUserStore } from '../stores/userStore.js'
import { eventApi } from '../api/eventApi.js'

import TopBar from '../components/TopBar.vue'
import FullEventCard from '../components/FullEventCard.vue'
import CreateEventModal from '../components/CreateEventModal.vue'
import UserDetailsModal from '../components/UserDetailsModal.vue'
import LoadingSpinner from '../components/LoadingSpinner.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'

const router = useRouter()
const toastStore = useToastStore()
const eventStore = useEventStore()
const locationStore = useLocationStore()
const userStore = useUserStore()

const tab = ref('Entdecken')
const showCreateModal = ref(false)
const eventRequests = ref({})
const selectedUserId = ref(null)

const shownEvents = computed(() => {
  if (tab.value === 'Meine Events') {
    return eventStore.events.filter(e => e.is_participant)
  }
  return eventStore.events
})

async function fetchEvents() {
  await eventStore.loadEvents(locationStore.eventQueryParams())
  
  // Load requests for created private events if in "Meine Events"
  if (userStore.loggedIn && tab.value === 'Meine Events') {
    loadRequestsForAllMyEvents()
  }
}

async function loadRequests(eventId) {
  try {
    const data = await eventApi.getRequests(eventId)
    eventRequests.value[eventId] = data.requests || []
  } catch (err) {
    console.warn('Anfragen konnten nicht geladen werden', err)
  }
}

function loadRequestsForAllMyEvents() {
  if (!userStore.loggedIn) return
  shownEvents.value.forEach(ev => {
    if (ev.is_creator && ev.visibility === 'private') {
      loadRequests(ev.id)
    }
  })
}

function requireLogin(message = 'Bitte melde dich an, um Events zu erstellen oder beizutreten.') {
  if (userStore.loggedIn) return false
  toastStore.show(message)
  router.push({ name: 'auth' })
  return true
}

function openCreateModal() {
  if (requireLogin('Bitte melde dich an, um ein Event zu erstellen.')) return
  showCreateModal.value = true
}

function showUserDetails(userId) {
  selectedUserId.value = userId
}

async function acceptReq(eventId, requestId) {
  try {
    await eventApi.acceptRequest(requestId)
    toastStore.show('Anfrage akzeptiert! 🎉')
    await loadRequests(eventId)
    await fetchEvents()
  } catch (err) {
    toastStore.show('Fehler beim Akzeptieren der Anfrage.')
  }
}

async function rejectReq(eventId, requestId) {
  try {
    await eventApi.rejectRequest(requestId)
    toastStore.show('Anfrage abgelehnt.')
    await loadRequests(eventId)
  } catch (err) {
    toastStore.show('Fehler beim Ablehnen der Anfrage.')
  }
}

async function handleJoin(id) {
  if (requireLogin()) return
  try {
    await eventStore.joinEvent(id)
    toastStore.show('Erfolgreich beigetreten! 🎉')
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Beitritt fehlgeschlagen.')
  }
}

async function handleLeave(id) {
  if (requireLogin('Bitte melde dich an, um Events zu verwalten.')) return
  try {
    await eventStore.leaveEvent(id)
    toastStore.show('Event verlassen.')
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Verlassen fehlgeschlagen.')
  }
}

async function handleRequest(id) {
  if (requireLogin('Bitte melde dich an, um private Event-Anfragen zu senden.')) return
  try {
    await eventStore.requestJoinEvent(id)
    toastStore.show('Anfrage gesendet! Bitte warte auf Bestätigung.')
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Anfrage fehlgeschlagen.')
  }
}

async function handleDeleteEvent(id) {
  if (requireLogin('Bitte melde dich an, um Events zu verwalten.')) return
  try {
    await eventStore.deleteEvent(id)
    toastStore.show('Event gelöscht.')
    await fetchEvents()
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Event konnte nicht gelöscht werden.')
  }
}

onMounted(() => {
  fetchEvents()
})

watch(tab, (newTab) => {
  if (!userStore.loggedIn && newTab === 'Meine Events') {
    tab.value = 'Entdecken'
    return
  }
  if (newTab === 'Meine Events') {
    loadRequestsForAllMyEvents()
  }
})
</script>

<template>
  <TopBar action-icon="plus" @action="openCreateModal" />
  
  <div class="content">
    <div class="page-head" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 24px;">
      <div>
        <h1>Events</h1>
        <p>Entdecke Treffen in deiner Nähe oder verwalte deine eigenen.</p>
      </div>
      <button class="btn btn-primary btn-create-event-desktop" @click="openCreateModal">
        <Icon name="plus" :size="15" /> {{ userStore.loggedIn ? 'Event erstellen' : 'Anmelden zum Erstellen' }}
      </button>
    </div>

    <div class="tabs">
      <button class="tab" :class="{ on: tab === 'Entdecken' }" @click="tab = 'Entdecken'">Entdecken</button>
      <button v-if="userStore.loggedIn" class="tab" :class="{ on: tab === 'Meine Events' }" @click="tab = 'Meine Events'">Meine Events</button>
      <button class="tab" @click="router.push({ name: 'karte' })"><Icon name="map" :size="15" /> Karte</button>
    </div>

    <div class="col-2">
      <div>
        <LoadingSpinner v-if="eventStore.loading" text="Events werden geladen..." />
        
        <EmptyState 
          v-else-if="!shownEvents.length && tab === 'Meine Events'"
          icon="calendar"
          title="Du bist noch keinem Event beigetreten"
          text="Entdecke Events in deiner Nähe und vibet gemeinsam!"
          action-label="Jetzt entdecken"
          @action="tab = 'Entdecken'"
        />

        <EmptyState 
          v-else-if="!shownEvents.length"
          icon="calendar"
          title="Keine Events in deiner Nähe gefunden"
          text="Erstelle dein eigenes Event und lade andere ein!"
          :action-label="userStore.loggedIn ? 'Event erstellen' : 'Anmelden zum Erstellen'"
          @action="openCreateModal"
        />

        <div v-else class="events-list-wrapper">
          <div v-for="ev in shownEvents" :key="ev.id" class="event-item-card">
            <FullEventCard 
              :event="ev" 
              @join="handleJoin" 
              @leave="handleLeave"
              @request="handleRequest"
              @delete="handleDeleteEvent"
              @show-user="showUserDetails"
            />
            
            <!-- Requests Panel for private events created by the user -->
            <div v-if="ev.is_creator && ev.visibility === 'private' && tab === 'Meine Events'" class="creator-requests-panel card">
              <div class="panel-title">
                <Icon name="lock" :size="14" />
                <span>Beitrittsanfragen ({{ eventRequests[ev.id]?.length || 0 }})</span>
              </div>
              
              <div v-if="!eventRequests[ev.id] || !eventRequests[ev.id].length" class="no-requests">
                Keine ausstehenden Anfragen
              </div>
              
              <div v-else class="requests-list">
                <div v-for="r in eventRequests[ev.id]" :key="r.id" class="request-item" style="display: flex; align-items: center; gap: 10px;">
                  <div class="prof-av" style="margin: 0; width: 32px; height: 32px; font-size: 12px; flex-shrink: 0;">
                    <img v-if="r.user.avatar_url" :src="r.user.avatar_url" alt="" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                    <span v-else>{{ r.user.initials }}</span>
                  </div>
                  <span class="requester-name" style="flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                    {{ r.user.name }}
                  </span>
                  <div class="request-actions">
                    <button class="btn btn-sm btn-primary" @click="acceptReq(ev.id, r.id)">Annehmen</button>
                    <button class="btn btn-sm btn-ghost" @click="rejectReq(ev.id, r.id)">Ablehnen</button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Create Event Modal -->
  <CreateEventModal 
    v-if="showCreateModal && userStore.loggedIn" 
    @close="showCreateModal = false"
    @created="fetchEvents"
  />

  <UserDetailsModal
    v-if="selectedUserId"
    :user-id="selectedUserId"
    @close="selectedUserId = null"
  />
</template>

<style scoped>
.events-list-wrapper {
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.event-item-card {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.creator-requests-panel {
  background: var(--paper);
  border: 1px solid var(--line);
  padding: 16px;
  border-radius: var(--radius);
  margin-top: -8px;
}
.panel-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 700;
  color: var(--green);
  margin-bottom: 12px;
  text-transform: uppercase;
  letter-spacing: 0.02em;
}
.no-requests {
  font-size: 13px;
  color: var(--muted);
  font-style: italic;
}
.requests-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.request-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: var(--card);
  padding: 8px 12px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--line-2);
}
.requester-name {
  font-size: 14px;
  font-weight: 600;
  color: var(--ink);
}
.request-actions {
  display: flex;
  gap: 8px;
}
@media (max-width: 860px) {
  .btn-create-event-desktop {
    display: none;
  }
}
</style>
