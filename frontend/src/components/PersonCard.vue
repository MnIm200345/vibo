<script setup>
import { useRouter } from 'vue-router'
defineProps({ person: { type: Object, required: true } })
const router = useRouter()
</script>

<template>
  <div class="person" @click="router.push({ name: 'matching' })">
    <div class="pav" :style="{ background: person.bg, color: person.tc }">
      <img v-if="person.avatar_url" :src="person.avatar_url" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover">
      <span v-else>{{ person.init }}</span>
    </div>
    <div class="pn">{{ person.name }}</div>
    <div class="pd">{{ person.dist }}</div>
  </div>
</template>
