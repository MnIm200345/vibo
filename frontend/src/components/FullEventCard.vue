<script setup>
import { computed } from 'vue'
import Icon from './Icon.vue'

const props = defineProps({ 
  event: { type: Object, required: true } 
})

const emit = defineEmits(['join', 'leave', 'request', 'delete', 'show-user'])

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

const placeText = computed(() => {
  return props.event.address || props.event.city || 'Ort noch offen'
})

const timeLongText = computed(() => {
  if (props.event.date) {
    const options = { weekday: 'long', day: '2-digit', month: 'long' }
    const d = new Date(props.event.date)
    const dateStr = d.toLocaleDateString('de-DE', options)
    return `${dateStr} · ${props.event.time} Uhr`
  }
  return props.event.time || ''
})

const participantsText = computed(() => {
  const count = props.event.participant_count
  const max = props.event.max_participants
  if (max) {
    const left = Math.max(0, max - count)
    return `${count} Teilnehmer · noch ${left} Plätze`
  }
  return `${count} Teilnehmer · offen`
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

function handleDelete() {
  if (confirm('Möchtest du dieses Event wirklich löschen?')) {
    emit('delete', props.event.id)
  }
}

function showCreator() {
  if (props.event.creator?.id) {
    emit('show-user', props.event.creator.id)
  }
}
</script>

<template>
  <div class="efull">
    <div class="efull-top" :style="{ background: displayBg }">
      <Icon :name="displayIcon" :size="40" />
      <div class="efull-cat">
        {{ displayCategory }}
        <span v-if="event.visibility === 'private'" class="lock-tag">
          <Icon name="lock" :size="10" /> Privat
        </span>
      </div>
    </div>
    <div class="efull-body">
      <div class="efull-ttl">{{ event.title }}</div>
      <p v-if="event.description" class="efull-desc">{{ event.description }}</p>
      <div class="efull-meta">
        <span><Icon name="pin" :size="15" /> {{ placeText }}</span>
        <span><Icon name="clock" :size="15" /> {{ timeLongText }}</span>
        <span><Icon name="users" :size="15" /> {{ participantsText }}</span>
      </div>
      <div class="efull-foot">
        <div class="event-people">
          <button v-if="event.creator" class="creator-pill" type="button" @click="showCreator">
            <span class="creator-av" :style="{ background: getAvatarStyle(event.creator.name).bg, color: getAvatarStyle(event.creator.name).tc }">
              <img v-if="event.creator.avatar_url" :src="event.creator.avatar_url" alt="">
              <span v-else>{{ event.creator.initials }}</span>
            </span>
            <span>{{ event.creator.name }}</span>
          </button>

          <div class="av-stack">
            <div 
              v-for="a in event.participants_preview" 
              :key="a.id" 
              class="a" 
              :style="{ background: getAvatarStyle(a.name).bg, color: getAvatarStyle(a.name).tc }"
              :title="a.name"
            >
              <img v-if="a.avatar_url" :src="a.avatar_url" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
              <span v-else>{{ a.initials }}</span>
            </div>
            <span v-if="event.participant_count > 3" class="more-text">
              +{{ event.participant_count - 3 }}
            </span>
          </div>
        </div>
        
        <div style="display: flex; gap: 8px;">
          <button 
            v-if="event.is_creator"
            class="btn btn-sm btn-ghost" 
            style="color: var(--danger); border-color: rgba(192, 88, 79, 0.2);"
            @click="handleDelete"
          >
            <Icon name="close" :size="14" />
            Löschen
          </button>
          
          <button 
            class="btn btn-sm" 
            :class="{
              'btn-ghost': event.is_participant || event.request_status === 'pending' || event.is_creator || event.is_full,
              'btn-primary': !event.is_participant && event.request_status !== 'pending' && !event.is_creator && !event.is_full
            }"
            :disabled="event.is_creator || event.request_status === 'pending' || (event.is_full && !event.is_participant)"
            @click="handleClick"
          >
            <Icon v-if="event.is_participant" name="check" :size="15" />
            <span v-if="event.is_creator">Ersteller</span>
            <span v-else-if="event.is_participant">Verlassen</span>
            <span v-else-if="event.request_status === 'pending'">Angefragt</span>
            <span v-else-if="event.is_full">Event voll</span>
            <span v-else-if="event.visibility === 'private'">Anfrage senden</span>
            <span v-else>Beitreten</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.lock-tag {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  background: rgba(255, 255, 255, 0.9);
  color: var(--muted);
  padding: 2px 8px;
  border-radius: var(--radius-pill);
  font-size: 10px;
  font-weight: 700;
  text-transform: uppercase;
  margin-left: 8px;
  vertical-align: middle;
}
.efull-desc {
  font-size: 14.5px;
  color: var(--ink-2);
  margin-top: 8px;
  line-height: 1.5;
}
.more-text {
  font-size: 12.5px;
  color: var(--muted);
  margin-left: 8px;
  align-self: center;
  font-weight: 600;
}
.event-people {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  flex-wrap: wrap;
}
.creator-pill {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  border: 1px solid var(--line);
  background: var(--card);
  color: var(--ink-2);
  border-radius: var(--radius-pill);
  padding: 4px 10px 4px 5px;
  cursor: pointer;
  font-size: 12.5px;
  font-weight: 700;
  max-width: 190px;
}
.creator-pill:hover {
  background: var(--green-tint);
  border-color: var(--green-tint2);
}
.creator-pill > span:last-child {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.creator-av {
  width: 26px;
  height: 26px;
  border-radius: 50%;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  font-size: 9px;
  font-weight: 800;
}
.creator-av img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
