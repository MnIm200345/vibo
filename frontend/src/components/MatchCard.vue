<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { hobbyIcon } from '../data/constants.js'
import { profileApi } from '../api/profileApi.js'
import { useToastStore } from '../stores/toastStore.js'
import Icon from './Icon.vue'

const props = defineProps({
  person: { type: Object, required: true }
})

const router = useRouter()
const toast = useToastStore()
const emit = defineEmits(['changed'])
const busy = ref(false)

const ringColor = computed(() => {
  const s = props.person.score
  if (s >= 85) return 'var(--green)'
  if (s >= 70) return 'var(--accent)'
  return '#5b87c4'
})

const contactLabel = computed(() => {
  if (props.person.contact_status === 'accepted') return 'Schreiben'
  if (props.person.contact_status === 'pending' && props.person.contact_direction === 'outgoing') return 'Angefragt'
  if (props.person.contact_status === 'pending' && props.person.contact_direction === 'incoming') return 'Anfrage offen'
  return 'Verbinden'
})

async function toggleFollow() {
  if (busy.value) return
  busy.value = true
  try {
    const res = props.person.is_following
      ? await profileApi.unfollowUser(props.person.id)
      : await profileApi.followUser(props.person.id)
    toast.show(res.message)
    emit('changed')
  } catch (e) {
    toast.show(e.response?.data?.message || 'Aktion fehlgeschlagen.')
  } finally {
    busy.value = false
  }
}

async function contact() {
  if (props.person.contact_status === 'accepted') {
    router.push({ name: 'chat' })
    return
  }
  if (props.person.contact_status === 'pending') {
    toast.show(props.person.contact_direction === 'incoming'
      ? 'Diese Person hat dir bereits eine Anfrage gesendet.'
      : 'Kontaktanfrage wurde bereits gesendet.')
    return
  }

  if (busy.value) return
  busy.value = true
  try {
    const res = await profileApi.requestContact(props.person.id)
    toast.show(res.message)
    emit('changed')
  } catch (e) {
    toast.show(e.response?.data?.message || 'Kontaktanfrage fehlgeschlagen.')
  } finally {
    busy.value = false
  }
}

async function block() {
  if (!confirm(`Möchtest du ${props.person.name} wirklich blockieren? Ihr werdet entfolgt und getrennt. Der Chatverlauf bleibt erhalten.`)) return
  if (busy.value) return
  busy.value = true
  try {
    const res = await profileApi.blockUser(props.person.id)
    toast.show(res.message)
    emit('changed')
  } catch (e) {
    toast.show('Blockieren fehlgeschlagen.')
  } finally {
    busy.value = false
  }
}

async function unblock() {
  if (busy.value) return
  busy.value = true
  try {
    const res = await profileApi.unblockUser(props.person.id)
    toast.show(res.message)
    emit('changed')
  } catch (e) {
    toast.show('Aufheben der Blockierung fehlgeschlagen.')
  } finally {
    busy.value = false
  }
}

async function disconnect() {
  if (!confirm(`Möchtest du die Verbindung mit ${props.person.name} wirklich trennen? Der Chatverlauf bleibt erhalten.`)) return
  if (busy.value) return
  busy.value = true
  try {
    const res = await profileApi.removeContact(props.person.id)
    toast.show(res.message)
    emit('changed')
  } catch (e) {
    toast.show('Verbindung trennen fehlgeschlagen.')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="mc">
    <div class="mc-top">
      <div class="mc-av" :style="{ background: person.bg, color: person.tc }">
        <img v-if="person.avatar_url" :src="person.avatar_url" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
        <span v-else>{{ person.init }}</span>
      </div>
      <div style="flex:1;min-width:0">
        <div class="mc-nm">{{ person.name }}</div>
        <div v-if="person.city || person.dist !== null" class="mc-loc">
          <Icon name="pin" :size="13" /> {{ person.city }} 
          <span v-if="person.dist !== null" class="b">{{ person.dist }} km</span>
        </div>
        <div v-else class="mc-loc">
          <Icon name="heart" :size="13" />
          {{ person.shared_interests || 0 }} gemeinsame Hobbys
        </div>
      </div>
      <div class="mc-score">
        <div class="ring" :style="{ borderColor: ringColor, color: ringColor }">
          {{ person.score }}%
        </div>
        <div class="lb">Match</div>
      </div>
    </div>

    <div v-if="person.bio" class="mc-bio">
      {{ person.bio }}
    </div>

    <div class="mc-tags" v-if="person.interests && person.interests.length">
      <span v-for="h in person.interests" :key="h" class="chip">
        <Icon :name="hobbyIcon(h)" :size="12" /> {{ h }}
      </span>
    </div>
    
    <div class="mc-foot" style="display: flex; gap: 8px;">
      <template v-if="person.is_blocked">
        <button class="btn btn-ghost" style="flex: 1; color: var(--green);" :disabled="busy" @click="unblock">
          <Icon name="check" :size="16" />
          <span>Blockierung aufheben</span>
        </button>
      </template>
      <template v-else>
        <!-- Connected -->
        <template v-if="person.contact_status === 'accepted'">
          <button class="btn btn-primary" style="flex: 2" :disabled="busy" @click="contact">
            <Icon name="chat" :size="16" />
            <span>Schreiben</span>
          </button>
          <button class="btn btn-ghost" style="flex: 1; color: var(--danger); border-color: rgba(192, 88, 79, 0.2);" :disabled="busy" @click="disconnect">
            Trennen
          </button>
        </template>
        <!-- Not connected -->
        <template v-else>
          <button class="btn btn-primary" style="flex: 2" :disabled="busy" @click="contact">
            <Icon :name="person.contact_status === 'accepted' ? 'chat' : 'users'" :size="16" />
            <span>{{ contactLabel }}</span>
          </button>
          <button class="btn btn-ghost" style="flex: 1" :disabled="busy" @click="toggleFollow">
            <Icon :name="person.is_following ? 'check' : 'plus'" :size="16" />
            <span>{{ person.is_following ? 'Folge ich' : 'Folgen' }}</span>
          </button>
        </template>
        
        <!-- Block Option if not blocked -->
        <button class="btn btn-ghost" style="padding: 0 10px; color: var(--muted); border-color: transparent;" title="Nutzer blockieren" :disabled="busy" @click="block">
          <Icon name="lock" :size="15" />
        </button>
      </template>
    </div>
  </div>
</template>

<style scoped>
.mc-bio {
  font-size: 13.5px;
  color: var(--ink-2);
  margin-top: 12px;
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}
.mc-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
  margin: 12px 0;
}
.mc-msg {
  width: auto;
  min-width: 104px;
  padding: 0 14px;
}
@media (max-width: 520px) {
  .mc-foot {
    flex-wrap: wrap;
  }
  .mc-foot .btn {
    flex: 1 1 100%;
  }
}
</style>
