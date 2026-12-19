<script setup lang="ts">
import { studioPages, patientScreen, doctorScreen, deskScreen, accountScreen } from "../utils/site"
const page = usePage()
</script>
<template>
  <router-link href="/" class="brand" dir="ltr" aria-label="Medora">
    <svg v-if="patientScreen||doctorScreen||deskScreen||accountScreen||studioPages.includes(page.component)" viewBox="0 0 44 44" aria-hidden="true" fill="currentColor">
      <path v-for="n in 4" :key="n" :transform="'rotate('+90*n+' 22 22)'" d="M21 17Q21 21 17 21H12A10 10 0 1 1 21 11Z" :fill="n%2?'var(--petal, #8295ff)':'currentColor'"/>
    </svg>
    <svg v-else viewBox="0 0 44 44" fill="currentColor" aria-hidden="true">
      <path v-for="n in 4" :key="n" :transform="'rotate('+90*n+' 22 22)'" d="M16 2h6a6 6 0 0 1 6 6v8l-6 6-6-6z" :opacity="n===3?.65:1"/>
    </svg>
    <span>Medora</span>
  </router-link>
</template>
