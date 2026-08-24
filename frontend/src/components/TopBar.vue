<script setup>
import logo from '../assets/logo.png'
import Icon from './Icon.vue'

defineProps({
  actionIcon: { type: String, default: '' }
})
defineEmits(['action'])
</script>

<template>
  <div class="m-topbar">
    <img :src="logo" alt="Vibo" class="logo">
    <button v-if="actionIcon" class="act" @click="$emit('action')">
      <Icon :name="actionIcon" :size="19" />
    </button>
  </div>
</template>
