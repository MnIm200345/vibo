<script setup>
import { computed, ref, nextTick, watch } from 'vue'
import { useChatStore } from '../stores/chatStore.js'
import { useToastStore } from '../stores/toastStore.js'
import { profileApi } from '../api/profileApi.js'
import MessageBubble from './MessageBubble.vue'
import Icon from './Icon.vue'
import LoadingSpinner from './LoadingSpinner.vue'
import UserDetailsModal from './UserDetailsModal.vue'

const chatStore = useChatStore()
const toastStore = useToastStore()
const draft = ref('')
const body = ref(null)
const menuOpen = ref(false)
const busy = ref(false)
const selectedUserId = ref(null)

const isPrivate = computed(() => chatStore.active?.kind === 'private')
const canMessage = computed(() => !isPrivate.value || chatStore.active?.can_message !== false)
const showRequestButton = computed(() => {
  return isPrivate.value
    && !canMessage.value
    && !chatStore.active?.is_blocked
    && chatStore.active?.contact_status !== 'pending'
})

const blockedText = computed(() => {
  if (!isPrivate.value || canMessage.value) return ''
  if (chatStore.active?.is_blocked) return 'Dieser Chat ist blockiert. Der Verlauf bleibt sichtbar.'
  if (chatStore.active?.contact_status === 'pending') return 'Kontaktanfrage ausstehend. Ihr könnt wieder schreiben, sobald sie akzeptiert wurde.'
  return 'Ihr seid aktuell nicht verbunden. Sende erneut eine Kontaktanfrage, um wieder schreiben zu können.'
})

async function scrollToBottom() {
  await nextTick()
  if (body.value) {
    body.value.scrollTop = body.value.scrollHeight
  }
}

async function handleSend() {
  const t = draft.value.trim()
  if (!t || !canMessage.value) return
  try {
    await chatStore.send(t)
    draft.value = ''
    scrollToBottom()
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Nachricht konnte nicht gesendet werden.')
  }
}

function openDetails() {
  if (!chatStore.active?.other_user_id) return
  selectedUserId.value = chatStore.active.other_user_id
  menuOpen.value = false
}

async function blockUser() {
  const otherName = chatStore.active?.name || 'diesen Nutzer'
  if (!confirm(`Möchtest du ${otherName} wirklich blockieren? Der Chatverlauf bleibt erhalten.`)) return
  busy.value = true
  try {
    const res = await profileApi.blockUser(chatStore.active.other_user_id)
    toastStore.show(res.message)
    chatStore.patchActive({
      can_message: false,
      is_blocked: true,
      is_disconnected: false,
      contact_status: null,
      sub: 'Blockiert'
    })
    await chatStore.loadChats()
    await chatStore.refreshMessages()
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Blockieren fehlgeschlagen.')
  } finally {
    busy.value = false
    menuOpen.value = false
  }
}

async function removeConnection() {
  const otherName = chatStore.active?.name || 'dieser Person'
  if (!confirm(`Möchtest du die Verbindung mit ${otherName} aufheben? Der Chatverlauf bleibt erhalten.`)) return
  busy.value = true
  try {
    const res = await profileApi.removeContact(chatStore.active.other_user_id)
    toastStore.show(res.message)
    chatStore.patchActive({
      can_message: false,
      is_blocked: false,
      is_disconnected: true,
      contact_status: null,
      contact_direction: null,
      contact_request_id: null,
      sub: 'Aktuell nicht verbunden'
    })
    await chatStore.loadChats()
    await chatStore.refreshMessages()
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Verbindung aufheben fehlgeschlagen.')
  } finally {
    busy.value = false
    menuOpen.value = false
  }
}

async function requestNewContact() {
  if (!chatStore.active?.other_user_id || busy.value) return
  busy.value = true
  try {
    const res = await profileApi.requestContact(chatStore.active.other_user_id)
    toastStore.show(res.message)
    chatStore.patchActive({
      contact_status: res.contact_status || 'pending',
      contact_direction: res.contact_direction || 'outgoing',
      contact_request_id: res.contact_request_id || null,
      can_message: false,
      is_disconnected: true,
      sub: 'Kontaktanfrage ausstehend'
    })
    await chatStore.loadChats()
  } catch (err) {
    toastStore.show(err.response?.data?.message || 'Kontaktanfrage fehlgeschlagen.')
  } finally {
    busy.value = false
  }
}

watch(() => chatStore.open, (isOpen) => {
  if (isOpen) {
    scrollToBottom()
  } else {
    menuOpen.value = false
  }
})

watch(() => chatStore.messages.length, () => {
  scrollToBottom()
})
</script>

<template>
  <div class="croom" :class="{ open: chatStore.open }">
    <template v-if="chatStore.active">
      <div class="croom-head">
        <button class="croom-back" @click="chatStore.close()">
          <Icon name="back" :size="20" />
        </button>
        <div class="croom-ic" :style="{ background: chatStore.active.bg, overflow: 'hidden' }">
          <img v-if="chatStore.active.kind === 'private' && chatStore.active.avatar_url" :src="chatStore.active.avatar_url" alt="" style="width:100%;height:100%;border-radius:13px;object-fit:cover">
          <span v-else-if="chatStore.active.kind === 'private'" style="font-size:12.5px;font-weight:700;color:#c8922a">{{ chatStore.active.initials }}</span>
          <Icon v-else :name="chatStore.active.iconName || chatStore.active.icon_name || 'calendar'" :size="22" />
        </div>
        <div class="croom-title">
          <div class="croom-nm">{{ chatStore.active.name }}</div>
          <div class="croom-sb">{{ chatStore.active.sub }}</div>
        </div>
        <div v-if="isPrivate" class="chat-actions">
          <button class="chat-menu-btn" type="button" :disabled="busy" @click="menuOpen = !menuOpen">
            <Icon name="moreVertical" :size="20" />
          </button>
          <div v-if="menuOpen" class="chat-menu card">
            <button type="button" @click="openDetails">Details einsehen</button>
            <button type="button" :disabled="busy" @click="blockUser">Blockieren</button>
            <button type="button" :disabled="busy" @click="removeConnection">Verbindung aufheben</button>
          </div>
        </div>
      </div>
      
      <div class="croom-body" ref="body">
        <LoadingSpinner v-if="chatStore.loading && !chatStore.messages.length" text="Nachrichten werden geladen..." />
        
        <div v-else-if="!chatStore.messages.length" class="empty-chat-state">
          {{ canMessage ? 'Noch keine Nachrichten. Schreib die erste!' : blockedText }}
        </div>
        
        <template v-else>
          <MessageBubble v-for="(m, i) in chatStore.messages" :key="m.id || i" :message="m" />
        </template>
      </div>
      
      <div v-if="canMessage" class="croom-input">
        <input 
          v-model="draft" 
          placeholder="Nachricht schreiben …" 
          @keydown.enter="handleSend"
        >
        <button class="croom-send" @click="handleSend">
          <Icon name="send" :size="18" />
        </button>
      </div>
      <div v-else class="croom-blocked">
        <span>{{ blockedText }}</span>
        <button
          v-if="showRequestButton"
          class="btn btn-sm btn-primary"
          :disabled="busy"
          @click="requestNewContact"
        >
          Neue Kontaktanfrage senden
        </button>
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
.empty-chat-state {
  text-align: center;
  color: var(--muted);
  font-size: 14.5px;
  padding: 40px 20px;
}
.croom-title {
  min-width: 0;
  flex: 1;
}
.chat-actions {
  position: relative;
  margin-left: auto;
}
.chat-menu-btn {
  width: 38px;
  height: 38px;
  border-radius: 11px;
  border: 1px solid var(--line);
  background: var(--card);
  color: var(--ink-2);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}
.chat-menu-btn:hover {
  background: var(--green-tint);
}
.chat-menu {
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  z-index: 20;
  min-width: 210px;
  padding: 6px;
  background: var(--card);
  border: 1px solid var(--line);
  box-shadow: var(--shadow-md);
}
.chat-menu button {
  width: 100%;
  border: none;
  background: transparent;
  border-radius: 10px;
  cursor: pointer;
  padding: 10px 12px;
  text-align: left;
  font-size: 13.5px;
  font-weight: 700;
  color: var(--ink-2);
}
.chat-menu button:hover {
  background: var(--green-tint);
}
.chat-menu button:nth-child(n+2) {
  color: var(--danger);
}
.croom-blocked {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  flex-wrap: wrap;
  padding: 14px 20px;
  background: var(--card);
  border-top: 1px solid var(--line);
  max-width: 760px;
  width: 100%;
  margin: 0 auto;
  color: var(--muted);
  font-size: 13.5px;
  font-weight: 700;
  text-align: center;
}
</style>
