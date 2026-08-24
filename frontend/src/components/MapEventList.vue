<script setup>
import Icon from './Icon.vue'
defineProps({ events: { type: Array, required: true } })
const emit = defineEmits(['fly', 'join', 'leave', 'request', 'delete', 'show-user'])

function handleDelete(id) {
  if (confirm('Möchtest du dieses Event wirklich löschen?')) {
    emit('delete', id)
  }
}

function showCreator(event) {
  if (event.creator?.id) {
    emit('show-user', event.creator.id)
  }
}
</script>

<template>
  <div class="map-list">
    <div 
      v-for="ev in events" 
      :key="ev.id" 
      class="mli" 
      @click="$emit('fly', ev.latitude, ev.longitude)"
    >
      <div 
        class="mli-ic" 
        :style="{ background: ev.category?.color_bg || '#eaf3e6', color: ev.category?.color_text || '#5c8a4e' }"
      >
        <Icon :name="ev.category?.icon_name || 'calendar'" :size="20" />
      </div>
      <div style="flex:1">
        <div class="mli-nm">{{ ev.title }}</div>
        <div class="mli-d">{{ ev.address || ev.city }}</div>
        <button v-if="ev.creator" class="mli-creator" type="button" @click.stop="showCreator(ev)">
          von {{ ev.creator.name }}
        </button>
      </div>
      
      <div style="display: flex; gap: 8px;">
        <button 
          v-if="ev.is_creator"
          class="btn btn-sm btn-ghost" 
          style="color: var(--danger); border-color: rgba(192, 88, 79, 0.2);"
          @click.stop="handleDelete(ev.id)"
        >
          Löschen
        </button>
        <button 
          class="btn btn-sm" 
          :class="{
            'btn-ghost': ev.is_participant || ev.request_status === 'pending' || ev.is_creator || ev.is_full,
            'btn-primary': !ev.is_participant && ev.request_status !== 'pending' && !ev.is_creator && !ev.is_full
          }"
          :disabled="ev.is_creator || ev.request_status === 'pending' || (ev.is_full && !ev.is_participant)"
          @click.stop="ev.is_participant ? $emit('leave', ev.id) : (ev.visibility === 'private' ? $emit('request', ev.id) : $emit('join', ev.id))"
        >
          <Icon v-if="ev.is_participant" name="check" :size="15" />
          <span v-if="ev.is_creator">Ersteller</span>
          <span v-else-if="ev.is_participant">Verlassen</span>
          <span v-else-if="ev.request_status === 'pending'">Angefragt</span>
          <span v-else-if="ev.is_full">Voll</span>
          <span v-else-if="ev.visibility === 'private'">Anfrage</span>
          <span v-else>Beitreten</span>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.mli-creator {
  border: none;
  background: transparent;
  color: var(--green-600);
  cursor: pointer;
  padding: 3px 0 0;
  font-size: 12px;
  font-weight: 700;
  max-width: 180px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.mli-creator:hover {
  color: var(--green);
}
</style>
