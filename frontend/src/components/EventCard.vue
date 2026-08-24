<script setup>
import { computed } from 'vue'
import Icon from './Icon.vue'

const props = defineProps({ 
  event: { type: Object, required: true } 
})

const emit = defineEmits(['join', 'leave', 'request', 'show-user'])

const colors = [
  { bg: '#eaf3e6', tc: '#5c8a4e' },
  { bg: '#fdf6e3', tc: '#c8922a' },
  { bg: '#eeeeff', tc: '#4a7fd4' },
  { bg: '#f3e8ff', tc: '#8a4ad4' },
  { bg: '#ffe8e8', tc: '#d44a4a' }
]

function getAvatarStyle(name) {
  const code = (name && name.charCodeAt(0)) || 0
  return colors[code % colors.length]
}

const displayBg = computed(() => {
  return props.event.category?.color_bg || '#eaf3e6'
})

const displayIcon = computed(() => {
  return props.event.category?.icon_name || 'calendar'
})

const displayCategory = computed(() => {
  return props.event.category?.name || 'Allgemein'
})

const distanceText = computed(() => {
  if (typeof props.event.distance === 'number') {
    return `${props.event.distance.toFixed(1)} km`
  }
  return props.event.city || 'Lokal'
})

const timeText = computed(() => {
  // e.g. "Sa, 18:00" or date + time
  if (props.event.date) {
    const d = new Date(props.event.date)
    const days = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa']
    return `${days[d.getDay()]}, ${props.event.time}`
  }
  return props.event.time || ''
})

function handleClick() {
  if (props.event.is_creator) return
  
  if (props.event.is_participant) {
    emit('leave', props.event.id)
  } else if (props.event.visibility === 'private') {
    if (props.event.request_status !== 'pending') {
      emit('request', props.event.id)
    }
  } else {
    emit('join', props.event.id)
  }
}

function showCreator() {
  if (props.event.creator?.id) {
    emit('show-user', props.event.creator.id)
  }
}
</script>

<template>
  <div class="ev">
    <div class="ev-tile" :style="{ background: displayBg }">
      <Icon :name="displayIcon" :size="26" />
    </div>
    <div class="ev-main">
      <div class="cat">{{ displayCategory }} <span v-if="event.visibility === 'private'" class="lock-tag"><Icon name="lock" :size="10" /> Privat</span></div>
      <div class="ttl">{{ event.title }}</div>
      <button v-if="event.creator" class="creator-link" type="button" @click.stop="showCreator">
        <span class="creator-dot" :style="{ background: getAvatarStyle(event.creator.name).bg, color: getAvatarStyle(event.creator.name).tc }">
          <img v-if="event.creator.avatar_url" :src="event.creator.avatar_url" alt="">
          <span v-else>{{ event.creator.initials }}</span>
        </span>
        <span>{{ event.creator.name }}</span>
      </button>
      <div class="ev-meta">
        <span><Icon name="pin" :size="14" /> {{ distanceText }}</span>
        <span><Icon name="clock" :size="14" /> {{ timeText }}</span>
      </div>
    </div>
    <div class="ev-side">
      <div class="av-stack">
        <div 
          v-for="a in event.participants_preview" 
          :key="a.id" 
          class="a" 
          :style="{ background: getAvatarStyle(a.name).bg, color: getAvatarStyle(a.name).tc, overflow: 'hidden' }"
          :title="a.name"
        >
          <img v-if="a.avatar_url" :src="a.avatar_url" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
          <span v-else>{{ a.initials }}</span>
        </div>
        <span v-if="event.participant_count > 3" class="more-participants">
          +{{ event.participant_count - 3 }}
        </span>
      </div>
      
      <button
        class="btn btn-sm" 
        :class="{
          'btn-ghost': event.is_participant || event.request_status === 'pending' || event.is_creator || event.is_full,
          'btn-primary': !event.is_participant && event.request_status !== 'pending' && !event.is_creator && !event.is_full
        }"
        :disabled="event.is_creator || event.request_status === 'pending' || (event.is_full && !event.is_participant)"
        @click.stop="handleClick"
      >
        <Icon v-if="event.is_participant" name="check" :size="15" />
        <span v-if="event.is_creator">Ersteller</span>
        <span v-else-if="event.is_participant">Verlassen</span>
        <span v-else-if="event.request_status === 'pending'">Angefragt</span>
        <span v-else-if="event.is_full">Voll</span>
        <span v-else-if="event.visibility === 'private'">Anfrage senden</span>
        <span v-else>Beitreten</span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.lock-tag {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  background: var(--sand);
  color: var(--muted);
  padding: 1px 6px;
  border-radius: 4px;
  font-size: 9px;
  font-weight: 700;
  text-transform: uppercase;
  margin-left: 6px;
  vertical-align: middle;
}
.more-participants {
  font-size: 11px;
  color: var(--muted);
  margin-left: 5px;
  align-self: center;
  font-weight: 600;
}
.creator-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: none;
  background: transparent;
  color: var(--green-600);
  cursor: pointer;
  padding: 4px 0 0;
  max-width: 100%;
  font-size: 12.5px;
  font-weight: 700;
}
.creator-link:hover {
  color: var(--green);
}
.creator-link > span:last-child {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.creator-dot {
  width: 20px;
  height: 20px;
  border-radius: 50%;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  font-size: 8px;
  font-weight: 800;
}
.creator-dot img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
