<script setup lang="ts">
import { t } from '../utils/site'
defineProps<{items:{name:string;dose:string;frequency:string;duration:string;instructions:string}[]}>()
</script>
<template>
  <ol>
    <li v-for="(m,i) in items" :key="i">
      <strong>{{i+1}}. <bdi>{{m.name}}</bdi></strong>
      <div>{{t('الجرعة','Dose')}} · <bdi>{{m.dose}}</bdi> / {{t('التكرار','Frequency')}} · <bdi>{{m.frequency}}</bdi> / {{t('المدة','Duration')}} · <bdi>{{m.duration}}</bdi></div>
      <p dir="auto">{{m.instructions}}</p>
    </li>
  </ol>
</template>
<style scoped>
li{break-inside:avoid;padding:14px 0;border-top:1px solid var(--line);line-height:1.9;overflow-wrap:anywhere}
ol{margin-block:14px}
</style>
