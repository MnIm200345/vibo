<script setup>
import { useToastStore } from '../stores/toastStore.js'
const toast = useToastStore()
</script>

<template>
  <div
    id="toastEl"
    :style="{
      position: 'fixed', bottom: '90px', left: '50%',
      transform: toast.visible ? 'translateX(-50%) translateY(0)' : 'translateX(-50%) translateY(20px)',
      background: 'var(--text)', color: '#fff', padding: '10px 20px',
      borderRadius: '20px', fontSize: '13px', fontWeight: 500,
      opacity: toast.visible ? 1 : 0, transition: '.3s', zIndex: 9999,
      whiteSpace: 'nowrap', pointerEvents: 'none'
    }"
  >{{ toast.message }}</div>
</template>
