<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from '../stores/userStore.js'
import { useToastStore } from '../stores/toastStore.js'
import { HOBBIES, hobbyIcon } from '../data/constants.js'
import { profileApi } from '../api/profileApi.js'

import TopBar from '../components/TopBar.vue'
import ProfileMenuItem from '../components/ProfileMenuItem.vue'
import Icon from '../components/Icon.vue'
import LoadingSpinner from '../components/LoadingSpinner.vue'

const router = useRouter()
const userStore = useUserStore()
const toastStore = useToastStore()

const isEditing = ref(false)
const loading = ref(false)

// Form fields
const editName = ref('')
const editBio = ref('')
const editInterests = ref([])

const matchesCount = ref(0)
const topMatchScore = ref(0)

onMounted(async () => {
  loading.value = true
  await userStore.refreshUser()
  try {
    const data = await profileApi.getMatching()
    const people = data.people || []
    matchesCount.value = people.length
    if (people.length > 0) {
      topMatchScore.value = Math.max(...people.map(p => p.score || 0))
    }
  } catch (e) {
    console.warn('Matching stats error:', e)
  }
  loading.value = false
})

function startEdit() {
  editName.value = userStore.name
  editBio.value = userStore.bio
  editInterests.value = [...userStore.interests]
  isEditing.value = true
}

function toggleInterest(hobbyLabel) {
  const index = editInterests.value.indexOf(hobbyLabel)
  if (index === -1) {
    editInterests.value.push(hobbyLabel)
  } else {
    editInterests.value.splice(index, 1)
  }
}

async function saveProfile() {
  if (!editName.value.trim()) {
    toastStore.show('Bitte gib einen Namen ein.')
    return
  }
  
  loading.value = true
  try {
    await profileApi.updateProfile({
      name: editName.value,
      bio: editBio.value,
      interests: editInterests.value
    })
    await userStore.refreshUser()
    toastStore.show('Profil erfolgreich aktualisiert! 🎉')
    isEditing.value = false
  } catch (err) {
    toastStore.show('Profil konnte nicht gespeichert werden.')
  } finally {
    loading.value = false
  }
}

function logout() {
  userStore.logout()
  router.push({ name: 'auth' })
}

async function deleteAccount() {
  const confirmed = confirm('Möchtest du dein Konto wirklich unwiderruflich löschen? Alle deine Daten (Profil, Events, Nachrichten) werden dabei vollständig entfernt.')
  if (!confirmed) return

  loading.value = true
  try {
    await profileApi.deleteAccount()
    toastStore.show('Konto erfolgreich gelöscht! 👋')
    userStore.logout()
    router.push({ name: 'auth' })
  } catch (err) {
    toastStore.show('Konto konnte nicht gelöscht werden.')
  } finally {
    loading.value = false
  }
}

const formattedJoinDate = computed(() => {
  if (userStore.createdAt) {
    const d = new Date(userStore.createdAt)
    const options = { month: 'long', year: 'numeric' }
    return d.toLocaleDateString('de-DE', options)
  }
  return 'Mai 2026'
})

const fileInput = ref(null)

async function onFileSelected(event) {
  const file = event.target.files[0]
  if (!file) return

  if (file.size > 2 * 1024 * 1024) {
    toastStore.show('Das Bild darf maximal 2 MB groß sein.')
    return
  }

  loading.value = true
  try {
    const res = await profileApi.uploadAvatar(file)
    toastStore.show(res.message)
    await userStore.refreshUser()
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Bild konnte nicht hochgeladen werden.')
  } finally {
    loading.value = false
  }
}

async function removeAvatar() {
  if (!confirm('Möchtest du dein Profilbild wirklich entfernen?')) return
  loading.value = true
  try {
    const res = await profileApi.deleteAvatar()
    toastStore.show(res.message)
    await userStore.refreshUser()
  } catch (err) {
    toastStore.show('Bild konnte nicht entfernt werden.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <TopBar />
  
  <div class="content">
    <LoadingSpinner v-if="loading && !isEditing" text="Profil wird geladen..." />
    
    <div v-else-if="isEditing" class="prof-edit card">
      <div class="edit-head">
        <h2>Profil bearbeiten</h2>
      </div>
      
      <div class="edit-body">
        <div class="form-group">
          <label class="label">Profilbild</label>
          <div style="display:flex;align-items:center;gap:16px;margin-bottom:12px">
            <div class="prof-av" style="margin:0;width:56px;height:56px;font-size:20px">
              <img v-if="userStore.avatarUrl" :src="userStore.avatarUrl" alt="Avatar" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
              <span v-else>{{ userStore.initials }}</span>
            </div>
            <div style="display:flex;flex-direction:column;gap:6px">
              <input type="file" ref="fileInput" style="display:none" accept="image/*" @change="onFileSelected">
              <div style="display:flex;gap:8px">
                <button type="button" class="btn btn-sm btn-ghost" @click="fileInput.click()">
                  <Icon name="camera" :size="14" /> Bild ändern
                </button>
                <button v-if="userStore.avatarUrl" type="button" class="btn btn-sm btn-ghost" style="color:var(--danger)" @click="removeAvatar">
                  Bild entfernen
                </button>
              </div>
              <span style="font-size:11px;color:var(--muted)">JPEG, PNG oder JPG (Max. 2MB)</span>
            </div>
          </div>
        </div>
        <div class="form-group">
          <label class="label">Name</label>
          <div class="field">
            <Icon name="user" :size="17" class="ic" />
            <input v-model="editName" type="text" placeholder="Dein Name">
          </div>
        </div>

        <div class="form-group">
          <label class="label">Über mich (Bio)</label>
          <textarea 
            v-model="editBio" 
            class="textarea" 
            placeholder="Erzähle etwas über dich..." 
            rows="3"
          ></textarea>
        </div>

        <div class="form-group">
          <label class="label">Deine Hobbys & Interessen (Wähle deine Vibes)</label>
          <div class="hobbies-grid">
            <span 
              v-for="h in HOBBIES" 
              :key="h.label" 
              class="chip clickable" 
              :class="{ active: editInterests.includes(h.label) }"
              @click="toggleInterest(h.label)"
            >
              <Icon :name="h.icon" :size="13" /> {{ h.label }}
            </span>
          </div>
        </div>
        <div style="margin-top: 28px; border-top: 1px solid var(--line); padding-top: 20px; text-align: center;">
          <button 
            type="button" 
            style="color: #dc3545; background: none; border: none; font-size: 14.5px; font-weight: 500; cursor: pointer;"
            :disabled="loading" 
            @click="deleteAccount"
          >
            Konto löschen
          </button>
        </div>
      </div>
      
      <div class="edit-foot">
        <button class="btn btn-ghost" @click="isEditing = false">Abbrechen</button>
        <button class="btn btn-primary" :disabled="loading" @click="saveProfile">
          Speichern
        </button>
      </div>
    </div>

    <div v-else>
      <div class="prof-hero">
        <div class="prof-hero-top">
          <div class="prof-av">
            <img v-if="userStore.avatarUrl" :src="userStore.avatarUrl" alt="Avatar" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
            <span v-else>{{ userStore.initials }}</span>
          </div>
          <div style="flex:1">
            <div class="prof-nm">{{ userStore.fullName }}</div>
            <div class="prof-loc">
              <Icon name="pin" :size="14" /> {{ userStore.email }} · Mitglied seit {{ formattedJoinDate }}
            </div>
          </div>
          <button class="btn btn-sm btn-edit" @click="startEdit">Bearbeiten</button>
        </div>
        
        <div class="prof-stats">
          <div class="prof-stat"><b>{{ userStore.stats.events_created }}</b><span>Events</span></div>
          <div class="prof-stat"><b>{{ matchesCount }}</b><span>Matches</span></div>
          <div class="prof-stat"><b>{{ userStore.stats.events_joined }}</b><span>Gruppen</span></div>
          <div class="prof-stat"><b>{{ topMatchScore > 0 ? topMatchScore + '%' : '0%' }}</b><span>Top Match</span></div>
        </div>
      </div>

      <div class="prof-section" v-if="userStore.bio">
        <h3>Über mich</h3>
        <p class="prof-bio">{{ userStore.bio }}</p>
      </div>

      <div class="prof-section" v-if="userStore.interests.length">
        <h3>Meine Hobbys</h3>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
          <span v-for="h in userStore.interests" :key="h" class="chip">
            <Icon :name="hobbyIcon(h)" :size="13" /> {{ h }}
          </span>
        </div>
      </div>

      <div class="prof-section">
        <h3>Konto</h3>
        <div class="prof-menu">
          <ProfileMenuItem icon="calendar" title="Meine Events" :sub="`${userStore.stats.events_joined} beigetreten`" @action="router.push({ name: 'events' })" />
          <ProfileMenuItem icon="users" title="Verbindungen" :sub="`${matchesCount} Kontakte`" @action="router.push({ name: 'matching' })" />
          <ProfileMenuItem icon="pin" title="Standort & Karte" :sub="userStore.city" @action="router.push({ name: 'karte' })" />
          <ProfileMenuItem icon="bell" title="Benachrichtigungen" sub="Alle aktiv" @action="toastStore.show('Benachrichtigungen sind bereits aktiviert.')" />
          <ProfileMenuItem icon="lock" title="Datenschutz" sub="Profil öffentlich" @action="toastStore.show('Dein Profil ist standardmäßig für alle sichtbar.')" />
        </div>
      </div>

      <button class="btn btn-block logout" style="max-width:560px; margin-top: 16px;" @click="logout">Abmelden</button>
    </div>
  </div>
</template>

<style scoped>
.btn-edit {
  background: rgba(255, 255, 255, 0.18);
  color: #fff;
  border: none;
}
.btn-edit:hover {
  background: rgba(255, 255, 255, 0.3);
}

.prof-bio {
  font-size: 15px;
  line-height: 1.5;
  color: var(--ink-2);
  background: var(--card);
  padding: 16px;
  border-radius: var(--radius);
  border: 1px solid var(--line);
}

.prof-edit {
  padding: 24px;
  max-width: 560px;
  margin: 0 auto;
}
.edit-head h2 {
  font-size: 20px;
  font-weight: 700;
  margin-bottom: 20px;
}
.edit-body {
  display: flex;
  flex-direction: column;
  gap: 16px;
}
.edit-foot {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  margin-top: 24px;
  border-top: 1px solid var(--line);
  padding-top: 16px;
}

.textarea {
  width: 100%;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  padding: 14px 16px;
  font-size: 15px;
  background: var(--card);
  resize: vertical;
  outline: none;
  transition: .18s var(--ease);
}
.textarea:focus {
  border-color: var(--green-500);
}

.hobbies-grid {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.chip.clickable {
  cursor: pointer;
  background: var(--card);
  border: 1px solid var(--line);
  color: var(--muted);
  transition: all 0.2s;
}
.chip.clickable:hover {
  border-color: var(--green-tint2);
  color: var(--ink);
}
.chip.clickable.active {
  background: var(--green-tint);
  border-color: var(--green-500);
  color: var(--green);
}
</style>
