<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useEventStore } from '../stores/eventStore.js'
import { useLocationStore } from '../stores/locationStore.js'
import { useToastStore } from '../stores/toastStore.js'
import { useUserStore } from '../stores/userStore.js'

import TopBar from '../components/TopBar.vue'
import LeafletMap from '../components/LeafletMap.vue'
import MapEventList from '../components/MapEventList.vue'
import LocationPicker from '../components/LocationPicker.vue'
import UserDetailsModal from '../components/UserDetailsModal.vue'
import LoadingSpinner from '../components/LoadingSpinner.vue'
import EmptyState from '../components/EmptyState.vue'

const eventStore = useEventStore()
const locationStore = useLocationStore()
const toastStore = useToastStore()
const userStore = useUserStore()
const router = useRouter()

const mapRef = ref(null)
const selectedUserId = ref(null)

async function fetchEvents() {
  await eventStore.loadEvents(locationStore.eventQueryParams())
}

function fly(lat, lng) { 
  mapRef.value?.fly(lat, lng) 
}

function requireLogin(message = 'Bitte melde dich an, um Events zu erstellen oder beizutreten.') {
  if (userStore.loggedIn) return false
  toastStore.show(message)
  router.push({ name: 'auth' })
  return true
}

function showUserDetails(userId) {
  selectedUserId.value = userId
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
</script>

<template>
  <TopBar action-icon="pin" @action="mapRef?.locate()" />
  
  <div class="content">
    <div class="map-header-row">
      <div class="page-head" style="margin-bottom:0">
        <h1>Karte</h1>
        <p>Events rund um dich herum.</p>
      </div>
      <div class="picker-container">
        <LocationPicker @change="fetchEvents" />
      </div>
    </div>
    
    <div style="margin-top: 20px;">
      <LeafletMap 
        ref="mapRef" 
        :events="eventStore.events" 
        :user-lat="locationStore.lat"
        :user-lng="locationStore.lng"
        @located="fetchEvents"
      />
    </div>
    
    <div class="map-near">
      <div class="section-head">
        <h2>In der Nähe</h2>
      </div>
      
      <LoadingSpinner v-if="eventStore.loading" text="Karte aktualisiert..." />
      <EmptyState 
        v-else-if="!eventStore.events.length"
        icon="map"
        title="Keine Events in diesem Ausschnitt"
        text="Passe deinen Radius oder deinen Standort an, um Treffen zu finden."
      />
      <MapEventList 
        v-else 
        :events="eventStore.events" 
        @fly="fly" 
        @join="handleJoin" 
        @leave="handleLeave"
        @request="handleRequest"
        @delete="handleDeleteEvent"
        @show-user="showUserDetails"
      />
    </div>
  </div>

  <UserDetailsModal
    v-if="selectedUserId"
    :user-id="selectedUserId"
    @close="selectedUserId = null"
  />
</template>

<style scoped>
.map-header-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  flex-wrap: wrap;
  gap: 16px;
}
.picker-container {
  margin-bottom: 6px;
}
</style>
