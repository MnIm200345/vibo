<script setup>
import { ref, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '../stores/userStore.js'
import { useToastStore } from '../stores/toastStore.js'
import { useEventStore } from '../stores/eventStore.js'
import { useLocationStore } from '../stores/locationStore.js'
import { profileApi } from '../api/profileApi.js'
import { FILTERS } from '../data/constants.js'

import TopBar from '../components/TopBar.vue'
import SearchBar from '../components/SearchBar.vue'
import FilterChips from '../components/FilterChips.vue'
import EventCard from '../components/EventCard.vue'
import PersonCard from '../components/PersonCard.vue'
import LocationPicker from '../components/LocationPicker.vue'
import UserDetailsModal from '../components/UserDetailsModal.vue'
import LoadingSpinner from '../components/LoadingSpinner.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'

const router = useRouter()
const userStore = useUserStore()
const toastStore = useToastStore()
const eventStore = useEventStore()
const locationStore = useLocationStore()

const filter = ref('Alle')
const query = ref('')
const people = ref([])
const loadingPeople = ref(false)
const selectedUserId = ref(null)

async function fetchData() {
  const params = locationStore.eventQueryParams()
  if (query.value.trim()) {
    params.search = query.value.trim()
  }
  if (filter.value !== 'Alle') {
    params.category = filter.value
  }

  // Load events
  await eventStore.loadEvents(params)

  if (!userStore.loggedIn) {
    people.value = []
    loadingPeople.value = false
    return
  }

  // Load matches
  loadingPeople.value = true
  try {
    const data = await profileApi.getMatching({ search: query.value.trim() })
    people.value = data.people?.slice(0, 5) || []
  } catch (err) {
    console.warn('Matching konnte nicht geladen werden:', err)
  } finally {
    loadingPeople.value = false
  }
}

function requireLogin(message = 'Bitte melde dich an, um Events zu erstellen oder beizutreten.') {
  if (userStore.loggedIn) return false
  toastStore.show(message)
  router.push({ name: 'auth' })
  return true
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

function handleTopAction() {
  if (requireLogin('Bitte melde dich an, um Benachrichtigungen zu sehen.')) return
  toastStore.show('Keine neuen Benachrichtigungen')
}

function showUserDetails(userId) {
  selectedUserId.value = userId
}

onMounted(() => {
  fetchData()
})

// Refetch on search or category filter change
watch(filter, () => {
  fetchData()
})

let debounceTimer = null
watch(query, () => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    fetchData()
  }, 400)
})
</script>

<template>
  <TopBar action-icon="bell" @action="handleTopAction" />
  <div class="content">
    <div class="hero">
      <h2 v-if="userStore.loggedIn">Guten Tag, {{ userStore.firstName }}! 👋</h2>
      <h2 v-else>Events entdecken</h2>
      <p>Schau, was heute in deiner Nähe passiert.</p>
      <div style="margin-top:18px">
        <LocationPicker @change="fetchData" />
      </div>
    </div>

    <div style="margin-bottom:22px">
      <SearchBar v-model="query" @open-map="router.push({ name: 'karte' })" />
    </div>
    <div style="margin-bottom:30px">
      <FilterChips :categories="FILTERS" v-model="filter" />
    </div>

    <div class="section-head">
      <h2>Events in der Nähe</h2>
      <a @click="router.push({ name: 'events' })">Alle ansehen <Icon name="arrowRight" :size="15" /></a>
    </div>

    <LoadingSpinner v-if="eventStore.loading" text="Events werden gesucht..." />
    <EmptyState 
      v-else-if="!eventStore.events.length" 
      icon="calendar"
      title="Noch keine Events in deiner Nähe"
      text="Passe deinen Standort oder Radius an, um weitere Treffen zu finden."
      :action-label="userStore.loggedIn ? 'Event erstellen' : 'Anmelden zum Erstellen'"
      @action="userStore.loggedIn ? router.push({ name: 'events' }) : router.push({ name: 'auth' })"
    />
    <div v-else class="ev-grid">
      <EventCard 
        v-for="ev in eventStore.events.slice(0, 3)" 
        :key="ev.id" 
        :event="ev" 
        @join="handleJoin" 
        @leave="handleLeave"
        @request="handleRequest"
        @show-user="showUserDetails"
      />
    </div>

    <template v-if="userStore.loggedIn">
    <div class="section-head" style="margin-top:38px">
      <h2>Personen für dich</h2>
      <a @click="router.push({ name: 'matching' })">Alle ansehen <Icon name="arrowRight" :size="15" /></a>
    </div>

    <LoadingSpinner v-if="loadingPeople" text="Matches werden berechnet..." />
    <EmptyState 
      v-else-if="!people.length" 
      icon="users"
      title="Keine Personen gefunden"
      text="Füge Hobbys in deinem Profil hinzu, um passende Leute in deiner Nähe zu finden!"
      action-label="Profil bearbeiten"
      @action="router.push({ name: 'profil' })"
    />
    <div v-else class="people-row">
      <PersonCard v-for="p in people" :key="p.name" :person="p" />
    </div>
    </template>
  </div>

  <UserDetailsModal
    v-if="selectedUserId"
    :user-id="selectedUserId"
    @close="selectedUserId = null"
  />
</template>

<style scoped>
.hero h2 {
  font-family: 'Plus Jakarta Sans', sans-serif;
  font-size: 28px;
  font-weight: 800;
  letter-spacing: -.02em;
  line-height: 1.1;
  margin-bottom: 8px;
}
</style>
