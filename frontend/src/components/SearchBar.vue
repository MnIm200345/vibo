<script setup>
import Icon from './Icon.vue'
defineProps({ modelValue: { type: String, default: '' } })
defineEmits(['update:modelValue', 'openMap'])
</script>

<template>
  <div class="search">
    <span class="ic"><Icon name="search" :size="19" /></span>
    <input
      type="text"
      placeholder="Suche nach Hobbys, Events oder Personen"
      :value="modelValue"
      @input="$emit('update:modelValue', $event.target.value)"
    >
    <span class="ic" style="cursor:pointer" @click="$emit('openMap')"><Icon name="map" :size="19" /></span>
  </div>
</template>
