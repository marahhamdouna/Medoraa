<script setup lang="ts">
import { specialties } from '../utils/site'
const props=defineProps<{ specialty:string; photo?:string|null }>()
const keyName=computed(()=>specialties.find(([key])=>props.specialty?.toLowerCase().startsWith(key))?.[0] || '')
const failed=ref('')
</script>
<template>
  <span class="symbol" aria-hidden="true" :class="keyName">
    <img v-if="photo && failed!==photo" :key="photo" class="portrait" :src="photo" alt="" width="640" height="640" loading="lazy" @error="failed=photo || ''">
    <img v-else-if="keyName" class="specialty-art" :src="'/care/'+keyName+'.webp'" alt="" width="360" height="360">
    <specialty-mark v-else :name="keyName"/>
  </span>
</template>
<style scoped>
.symbol{display:grid;place-items:center;flex:none;width:var(--symbol,80px);aspect-ratio:1;border-radius:30% 30% 30% 9%;background:#eef1ff;color:var(--green);--mint:#d5defe}
.symbol:dir(rtl){border-radius:30% 30% 9% 30%}
.symbol {background:var(--tone,#eef1ff)}
img,svg{width:76%;mix-blend-mode:multiply;transition:transform .4s}
article:hover .symbol .specialty-art{transform:rotate(-5deg) scale(1.07)}
.portrait{width:100%;height:100%;object-fit:cover;border-radius:inherit;mix-blend-mode:normal}
</style>
