<script setup>
import { computed, ref, watch } from 'vue'
import { profileApi } from '../api/profileApi.js'
import Icon from './Icon.vue'
import LoadingSpinner from './LoadingSpinner.vue'

const props = defineProps({
  userId: { type: [Number, String], required: true }
})

const emit = defineEmits(['close'])

const loading = ref(false)
const error = ref('')
const user = ref(null)

const profile = computed(() => user.value?.profile || {})
const interests = computed(() => profile.value.interests || [])

async function loadUser() {
  if (!props.userId) return
  loading.value = true
  error.value = ''
  try {
    const data = await profileApi.getPublicProfile(props.userId)
    user.value = data.user
  } catch (err) {
    error.value = err.response?.data?.message || 'Nutzerdetails konnten nicht geladen werden.'
  } finally {
    loading.value = false
  }
}

watch(() => props.userId, loadUser, { immediate: true })
</script>

<template>
  <div class="user-modal-overlay" @click.self="$emit('close')">
    <div class="user-modal card">
      <div class="user-modal-head">
        <h2>Details</h2>
        <button class="modal-close" @click="$emit('close')">
          <Icon name="close" :size="20" />
        </button>
      </div>

      <LoadingSpinner v-if="loading" text="Profil wird geladen..." />

      <div v-else-if="error" class="modal-error">
        {{ error }}
      </div>

      <div v-else-if="user" class="user-details">
        <div class="user-hero">
          <div class="user-avatar">
            <img v-if="profile.avatar_url" :src="profile.avatar_url" alt="">
            <span v-else>{{ user.initials }}</span>
          </div>
          <div class="user-main">
            <h3>{{ user.name }}</h3>
            <p v-if="profile.bio">{{ profile.bio }}</p>
            <p v-else class="muted">Noch keine Bio hinterlegt.</p>
          </div>
        </div>

        <div v-if="interests.length" class="detail-section">
          <h4>Interessen</h4>
          <div class="interest-row">
            <span v-for="item in interests" :key="item" class="chip">{{ item }}</span>
          </div>
        </div>

        <div class="detail-section stats-row">
          <div>
            <strong>{{ user.stats?.events_created || 0 }}</strong>
            <span>Events erstellt</span>
          </div>
          <div>
            <strong>{{ user.stats?.events_joined || 0 }}</strong>
            <span>Events besucht</span>
          </div>
        </div>

        <div v-if="user.contact_status" class="contact-note">
          <Icon name="users" :size="14" />
          <span v-if="user.contact_status === 'accepted'">Ihr seid verbunden.</span>
          <span v-else-if="user.contact_status === 'pending'">Kontaktanfrage ausstehend.</span>
          <span v-else>Aktuell nicht verbunden.</span>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.user-modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 320;
  background: rgba(0, 0, 0, .42);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
.user-modal {
  width: 100%;
  max-width: 460px;
  background: var(--card);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-lg);
  padding: 22px;
}
.user-modal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 18px;
}
.user-modal-head h2 {
  font-size: 20px;
  font-weight: 800;
}
.modal-close {
  width: 38px;
  height: 38px;
  border-radius: 11px;
  border: 1px solid var(--line);
  background: var(--card);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: var(--muted);
}
.modal-close:hover {
  background: var(--sand);
}
.user-hero {
  display: flex;
  gap: 14px;
  align-items: flex-start;
}
.user-avatar {
  width: 68px;
  height: 68px;
  border-radius: 50%;
  flex-shrink: 0;
  background: var(--green);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 22px;
  font-weight: 800;
  overflow: hidden;
}
.user-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
.user-main {
  min-width: 0;
}
.user-main h3 {
  font-size: 18px;
  font-weight: 800;
  margin-bottom: 4px;
}
.user-main p {
  color: var(--ink-2);
  font-size: 14px;
  line-height: 1.45;
}
.detail-section {
  margin-top: 20px;
}
.detail-section h4 {
  color: var(--muted);
  font-size: 12px;
  font-weight: 800;
  letter-spacing: .06em;
  text-transform: uppercase;
  margin-bottom: 10px;
}
.interest-row {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
}
.stats-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}
.stats-row div {
  border: 1px solid var(--line);
  border-radius: var(--radius);
  padding: 12px;
  background: var(--paper);
}
.stats-row strong {
  display: block;
  font-size: 20px;
  color: var(--green);
}
.stats-row span {
  color: var(--muted);
  font-size: 12.5px;
}
.contact-note {
  display: flex;
  align-items: center;
  gap: 7px;
  margin-top: 18px;
  color: var(--green-600);
  font-size: 13px;
  font-weight: 700;
}
.modal-error {
  color: var(--danger);
  background: #fff5f5;
  border: 1px solid #f3d1ce;
  border-radius: var(--radius);
  padding: 12px;
  font-size: 14px;
}
@media (max-width: 520px) {
  .user-modal {
    padding: 18px;
  }
  .user-hero {
    flex-direction: column;
  }
}
</style>
