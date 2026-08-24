<script setup>
import Icon from './Icon.vue'
defineProps({
  icon: { type: String, default: 'calendar' },
  title: { type: String, default: 'Keine Einträge' },
  text: { type: String, default: '' },
  actionLabel: { type: String, default: '' },
})
defineEmits(['action'])
</script>

<template>
  <div class="empty">
    <div class="empty-ic"><Icon :name="icon" :size="36" /></div>
    <div class="empty-ttl">{{ title }}</div>
    <div v-if="text" class="empty-txt">{{ text }}</div>
    <button v-if="actionLabel" class="btn btn-primary btn-sm" style="margin-top:12px" @click="$emit('action')">
      <Icon name="plus" :size="16" /> {{ actionLabel }}
    </button>
  </div>
</template>

<style scoped>
.empty { text-align: center; padding: 48px 20px; }
.empty-ic {
  width: 72px; height: 72px; border-radius: 50%; margin: 0 auto 16px;
  background: var(--green-tint); color: var(--green-600);
  display: flex; align-items: center; justify-content: center;
}
.empty-ttl { font-size: 17px; font-weight: 600; color: var(--ink); margin-bottom: 6px; }
.empty-txt { font-size: 14px; color: var(--muted); max-width: 320px; margin: 0 auto; line-height: 1.5; }
</style>
