<script setup>
import { computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useUserStore } from './stores/userStore.js'
import { useChatStore } from './stores/chatStore.js'
import Icon from './components/Icon.vue'
import Toast from './components/Toast.vue'
import ChatRoom from './components/ChatRoom.vue'
import logo from './assets/logo.png'

const route = useRoute()
const router = useRouter()
const user = useUserStore()
const chat = useChatStore()

const showShell = computed(() => user.loggedIn && !['auth','intro'].includes(route.name))

const unread = computed(() => chat.unreadCount())
const pendingRequests = computed(() => user.pendingRequestsCount)

const nav = computed(() => [
  { name: 'entdecken', ico: 'search', lbl: 'Entdecken' },
  { name: 'matching', ico: 'heart', lbl: 'Matching', badge: pendingRequests.value > 0, badgeCount: pendingRequests.value },
  { name: 'events', ico: 'calendar', lbl: 'Events' },
  { name: 'karte', ico: 'map', lbl: 'Karte' },
  { name: 'chat', ico: 'chat', lbl: 'Chat', badge: unread.value > 0, badgeCount: unread.value },
  { name: 'profil', ico: 'user', lbl: 'Profil' }
])

let intervalId = null

function refreshAppBadges() {
  if (user.loggedIn) {
    user.refreshPendingRequests()
    chat.loadChats()
  }
}

function startAppPolling() {
  if (intervalId) return
  refreshAppBadges()
  intervalId = setInterval(() => {
    refreshAppBadges()
  }, 15000)
}

function stopAppPolling() {
  clearInterval(intervalId)
  intervalId = null
}

onMounted(() => {
  if (user.loggedIn) startAppPolling()
})

onUnmounted(stopAppPolling)

watch(() => user.loggedIn, (val) => {
  if (val) {
    startAppPolling()
  } else {
    stopAppPolling()
    chat.reset()
  }
})
</script>

<template>
  <!-- Auth: ohne Shell -->
  <RouterView v-if="!showShell" />

  <!-- App mit Shell -->
  <div v-else class="shell">
    <!-- Sidebar (Desktop) -->
    <aside class="sidebar">
      <img :src="logo" alt="Vibo" class="sidebar-logo">
      <nav class="side-nav">
        <a
          v-for="it in nav" :key="it.name"
          class="side-link" :class="{ on: route.name === it.name }"
          @click="router.push({ name: it.name })"
        >
          <Icon :name="it.ico" :size="19" />
          <span>{{ it.lbl }}</span>
          <span v-if="it.badge" class="badge">{{ it.badgeCount }}</span>
        </a>
      </nav>
      <div class="side-foot">
        <div class="side-user" @click="router.push({ name: 'profil' })">
          <div class="av">
            <img v-if="user.avatarUrl" :src="user.avatarUrl" alt="Avatar" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
            <span v-else>{{ user.initials }}</span>
          </div>
          <div class="meta">
            <div class="nm">{{ user.fullName }}</div>
            <div class="sb">{{ user.city }}</div>
          </div>
        </div>
      </div>
    </aside>

    <!-- Main -->
    <div class="main">
      <RouterView />
    </div>

    <!-- Bottom-Nav (Mobile) -->
    <nav class="bottom-nav">
      <div class="bn-inner">
        <a
          v-for="it in nav" :key="it.name"
          class="bn-link" :class="{ on: route.name === it.name }"
          @click="router.push({ name: it.name })"
        >
          <span style="position:relative;display:flex">
            <Icon :name="it.ico" :size="22" :stroke-width="route.name === it.name ? 2.4 : 2" />
            <span v-if="it.badge" class="badge">{{ it.badgeCount }}</span>
          </span>
          <span class="lb">{{ it.lbl }}</span>
        </a>
      </div>
    </nav>
  </div>

  <ChatRoom />
  <Toast />
</template>
