<script setup lang="ts">
import { t } from '../utils/site'
defineProps<{profile:Record<string,string>}>()
</script>
<template>
  <dl>
    <div v-for="(label,key) in {allergies:t('الحساسية','Allergies'),current_medications:t('الأدوية الحالية','Current medications'),medical_history:t('التاريخ الطبي','Medical history')}" :key="key">
      <dt>{{label}}</dt>
      <dd dir="auto">{{profile[key]||t('غير مذكور','Not recorded')}}</dd>
    </div>
  </dl>
</template>
<style scoped>
dl{background:#edf4eb;padding:20px 24px;display:grid;gap:20px;border-inline-start:3px solid var(--green)}
dt{color:var(--green);font-size:.9rem;margin-bottom:5px}
dd{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.8}
</style>
