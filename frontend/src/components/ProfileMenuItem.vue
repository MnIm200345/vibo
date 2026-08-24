<script setup>
import Icon from './Icon.vue'
defineProps({ icon:{type:String,required:true}, title:{type:String,required:true}, sub:{type:String,default:''} })
defineEmits(['action'])
</script>
<template>
  <div class="pmi" @click="$emit('action')">
    <div class="pmi-ic"><Icon :name="icon" :size="19" /></div>
    <div><div class="pmi-tx">{{ title }}</div><div class="pmi-sb">{{ sub }}</div></div>
    <span class="pmi-ar"><Icon name="chevron" :size="18" /></span>
  </div>
</template>
