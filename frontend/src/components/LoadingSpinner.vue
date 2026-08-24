<template>
  <div class="spinner-wrap" :style="{ padding: pad }">
    <div class="spinner" :style="{ width: size + 'px', height: size + 'px' }"></div>
    <div v-if="text" class="spinner-text">{{ text }}</div>
  </div>
</template>

<script setup>
defineProps({
  size: { type: Number, default: 32 },
  text: { type: String, default: '' },
  pad: { type: String, default: '40px 0' },
})
</script>

<style scoped>
.spinner-wrap { display: flex; flex-direction: column; align-items: center; gap: 14px; }
.spinner {
  border: 3px solid var(--line);
  border-top-color: var(--green);
  border-radius: 50%;
  animation: spin .7s linear infinite;
}
.spinner-text { font-size: 14px; color: var(--muted); font-weight: 500; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
