<script setup>
import Icon from './Icon.vue'
defineProps({ chat: { type: Object, required: true } })
defineEmits(['open'])
</script>
<template>
  <div class="ci" :class="chat.kind" @click="$emit('open', chat)">
    <div class="ci-av" :style="{ background: chat.bg, overflow: 'hidden' }">
      <img v-if="chat.kind === 'private' && chat.avatar_url" :src="chat.avatar_url" alt="" style="width:100%;height:100%;border-radius:16px;object-fit:cover">
      <span v-else-if="chat.kind === 'private'" style="font-size:12.5px;font-weight:700;color:#c8922a">{{ chat.initials }}</span>
      <Icon v-else :name="chat.iconName || chat.icon_name || 'chat'" :size="22" />
    </div>
    <div class="ci-main">
      <div class="ci-nm">
        {{ chat.name }}
        <span class="ci-type">{{ chat.kind === 'private' ? 'Privat' : 'Gruppe' }}</span>
      </div>
      <div class="ci-last">{{ chat.last }}</div>
    </div>
    <div class="ci-meta">
      <div class="ci-time">{{ chat.time }}</div>
      <span v-if="chat.badge" class="ci-badge">{{ chat.badge }}</span>
    </div>
  </div>
</template>
