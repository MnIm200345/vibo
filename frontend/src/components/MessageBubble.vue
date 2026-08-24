<script setup>
import { computed } from 'vue'
import { useUserStore } from '../stores/userStore.js'

const props = defineProps({ 
  message: { type: Object, required: true } 
})

const user = useUserStore()

const colors = [
  { bg: '#eaf3e6', tc: '#5c8a4e' },
  { bg: '#fdf6e3', tc: '#c8922a' },
  { bg: '#eeeeff', tc: '#4a7fd4' },
  { bg: '#f3e8ff', tc: '#8a4ad4' },
  { bg: '#ffe8e8', tc: '#d44a4a' }
]

const avatarStyle = computed(() => {
  const name = props.message.name || ''
  const code = name.charCodeAt(0) || 0
  return colors[code % colors.length]
})
</script>

<template>
  <div v-if="message.type === 'sys'" class="msg-sys">
    {{ message.text }}
  </div>
  
  <div v-else-if="message.type === 'me'" class="msg me">
    <div class="msg-av" style="background: var(--green); color: #fff; overflow: hidden;">
      <img v-if="user.avatarUrl" :src="user.avatarUrl" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
      <span v-else>{{ user.initials }}</span>
    </div>
    <div class="bubble">
      {{ message.text }}
    </div>
  </div>
  
  <div v-else class="msg">
    <div class="msg-av" :style="{ background: avatarStyle.bg, color: avatarStyle.tc, overflow: 'hidden' }">
      <img v-if="message.avatar_url" :src="message.avatar_url" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
      <span v-else>{{ message.av || '?' }}</span>
    </div>
    <div>
      <div class="nm">{{ message.name }}</div>
      <div class="bubble">{{ message.text }}</div>
    </div>
  </div>
</template>
