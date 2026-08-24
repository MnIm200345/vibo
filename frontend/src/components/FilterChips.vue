<script setup>
import Icon from './Icon.vue'
defineProps({
  categories: { type: Array, required: true },
  modelValue: { type: String, default: 'Alle' }
})
defineEmits(['update:modelValue'])
</script>

<template>
  <div class="filter-row">
    <div
      v-for="cat in categories" :key="cat.label"
      class="pill" :class="{ on: modelValue === cat.label }"
      @click="$emit('update:modelValue', cat.label)"
    >
      <Icon v-if="cat.icon" :name="cat.icon" :size="15" />
      {{ cat.label }}
    </div>
  </div>
</template>
