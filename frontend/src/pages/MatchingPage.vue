<script setup>
import { ref, onMounted, computed } from 'vue'
import { useLocationStore } from '../stores/locationStore.js'
import { useToastStore } from '../stores/toastStore.js'
import { useUserStore } from '../stores/userStore.js'
import { profileApi } from '../api/profileApi.js'

import TopBar from '../components/TopBar.vue'
import MatchCard from '../components/MatchCard.vue'
import LoadingSpinner from '../components/LoadingSpinner.vue'
import EmptyState from '../components/EmptyState.vue'
import Icon from '../components/Icon.vue'

const locationStore = useLocationStore()
const toastStore = useToastStore()
const userStore = useUserStore()

const people = ref([])
const contactRequests = ref([])
const loading = ref(false)

async function fetchMatches() {
  loading.value = true
  try {
    const data = await profileApi.getMatching()
    people.value = data.people || []
    const requestsData = await profileApi.getContactRequests()
    contactRequests.value = requestsData.requests || []
    userStore.pendingRequestsCount = contactRequests.value.length
  } catch (err) {
    console.warn('Matches laden fehlgeschlagen:', err)
  } finally {
    loading.value = false
  }
}

const filteredPeople = computed(() => people.value)

async function respondToContact(requestId, action) {
  try {
    const res = action === 'accept'
      ? await profileApi.acceptContactRequest(requestId)
      : await profileApi.rejectContactRequest(requestId)
    toastStore.show(res.message)
    userStore.refreshPendingRequests()
    fetchMatches()
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Kontaktanfrage konnte nicht bearbeitet werden.')
  }
}

onMounted(() => {
  fetchMatches()
})
</script>

<template>
  <TopBar action-icon="filter" @action="toastStore.show('Es sind keine weiteren Filter aktiv.')" />
  
  <div class="content">
    <div class="page-head">
      <h1>Matching</h1>
      <p>Menschen mit passenden Interessen auf Vibo.</p>
    </div>

    <div class="match-bar">
      <span class="loc-pill"><Icon name="heart" :size="14" /> Interessen-Matching</span>
      <input type="range" min="5" max="250" step="5" :value="locationStore.radius" @input="locationStore.setRadius($event.target.value)">
      <span class="km">Radius gilt für Events: {{ locationStore.radius }} km</span>
    </div>

    <section v-if="contactRequests.length" class="contact-requests card">
      <div class="section-head compact">
        <h2>Kontaktanfragen</h2>
        <span>{{ contactRequests.length }} offen</span>
      </div>
      <div class="request-list">
        <div v-for="req in contactRequests" :key="req.id" class="request-row" style="display: flex; align-items: center; gap: 12px;">
          <div class="prof-av" style="margin: 0; width: 40px; height: 40px; font-size: 14px; flex-shrink: 0;">
            <img v-if="req.avatar_url" :src="req.avatar_url" alt="" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
            <span v-else>{{ req.initials }}</span>
          </div>
          <div class="request-main" style="flex: 1; min-width: 0;">
            <strong>{{ req.name }}</strong>
            <span>{{ req.bio || 'möchte dich kontaktieren.' }}</span>
          </div>
          <div class="request-actions">
            <button class="btn btn-sm btn-primary" @click="respondToContact(req.id, 'accept')">Akzeptieren</button>
            <button class="btn btn-sm btn-ghost" @click="respondToContact(req.id, 'reject')">Ablehnen</button>
          </div>
        </div>
      </div>
    </section>

    <LoadingSpinner v-if="loading" text="Matches werden berechnet..." />
    
    <EmptyState 
      v-else-if="!filteredPeople.length"
      icon="users"
      title="Noch keine passenden Personen"
      text="Sobald weitere echte Nutzer Profile und Hobbys hinzufügen, erscheinen sie hier."
    />
    
    <div v-else class="match-grid">
      <MatchCard v-for="p in filteredPeople" :key="p.id" :person="p" @changed="fetchMatches" />
    </div>
  </div>
</template>

<style scoped>
.contact-requests {
  padding: 18px;
  margin-bottom: 22px;
}
.section-head.compact {
  margin: 0 0 12px;
}
.section-head.compact span {
  font-size: 13px;
  font-weight: 700;
  color: var(--green-600);
}
.request-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.request-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 12px;
  border-radius: var(--radius);
  background: var(--paper);
  border: 1px solid var(--line);
}
.request-main {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
.request-main strong {
  font-size: 14.5px;
}
.request-main span {
  color: var(--muted);
  font-size: 13px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.request-actions {
  display: flex;
  gap: 8px;
  flex-shrink: 0;
}
@media (max-width: 620px) {
  .request-row {
    align-items: stretch;
    flex-direction: column;
  }
  .request-actions .btn {
    flex: 1;
  }
}
</style>
