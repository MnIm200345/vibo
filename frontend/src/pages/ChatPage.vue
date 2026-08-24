<script setup>
import { ref, computed, onMounted } from 'vue'
import { useChatStore } from '../stores/chatStore.js'
import TopBar from '../components/TopBar.vue'
import ChatListItem from '../components/ChatListItem.vue'
import LoadingSpinner from '../components/LoadingSpinner.vue'
import EmptyState from '../components/EmptyState.vue'

const chatStore = useChatStore()
const activeTab = ref('groups')

const visibleChats = computed(() => activeTab.value === 'groups'
  ? chatStore.groupChats
  : chatStore.privateChats)

onMounted(() => {
  chatStore.loadChats()
})
</script>

<template>
  <TopBar />
  <div class="content">
    <div class="page-head">
      <h1>Chats</h1>
      <p>Deine Gruppen und Unterhaltungen.</p>
    </div>

    <div class="chat-tabs">
      <button class="tab" :class="{ on: activeTab === 'groups' }" @click="activeTab = 'groups'">
        Gruppennachrichten
      </button>
      <button class="tab" :class="{ on: activeTab === 'private' }" @click="activeTab = 'private'">
        Private Nachrichten
      </button>
    </div>
    
    <LoadingSpinner v-if="chatStore.loading && !chatStore.chats.length" text="Chats werden geladen..." />
    
    <EmptyState 
      v-else-if="!visibleChats.length"
      icon="chat"
      :title="activeTab === 'groups' ? 'Noch keine Gruppenchats' : 'Noch keine privaten Chats'"
      :text="activeTab === 'groups'
        ? 'Tritt einem Event bei, um automatisch Zugang zum Gruppenchat zu erhalten.'
        : 'Private Chats entstehen erst, wenn eine Kontaktanfrage akzeptiert wurde.'"
    />
    
    <div v-else class="chat-list">
      <ChatListItem 
        v-for="c in visibleChats" 
        :key="c.id" 
        :chat="c" 
        @open="chatStore.openChat" 
      />
    </div>
  </div>
</template>

<style scoped>
.chat-tabs {
  display: flex;
  gap: 4px;
  background: var(--sand);
  padding: 5px;
  border-radius: var(--radius);
  width: fit-content;
  margin-bottom: 22px;
}
@media (max-width: 560px) {
  .chat-tabs {
    width: 100%;
  }
  .chat-tabs .tab {
    flex: 1;
    padding-left: 8px;
    padding-right: 8px;
  }
}
</style>
