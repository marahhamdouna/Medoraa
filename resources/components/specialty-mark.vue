<script setup lang="ts">
defineProps<{name:string}>()
</script>
<template>
  <svg viewBox="0 0 64 64" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.15" stroke-linecap="round" stroke-linejoin="round">
    <g v-if="name==='cardiologist'">
      <path class="tint" d="M32 54S7 39 7 24C7 10 24 6 32 19C40 6 57 10 57 24C57 39 32 54 32 54Z"/>
      <path d="M4 32H21L26 24L32 41L38 29L41 32H60"/>
    </g>
    <g v-else-if="name==='dermatologist'">
      <path class="tint" d="M9 25Q15 20 23 25T38 25T55 25V48Q48 53 40 48T25 48T9 48Z"/>
      <path d="M9 34Q15 29 23 34T38 34T55 34M23 26Q22 13 13 9M40 26Q41 15 48 11M32 21V12"/>
      <path d="M16 40h1m10 2h1m8-2h1m10 1h1"/>
    </g>
    <g v-else-if="name==='pediatrician'">
      <path class="tint" d="M12 29C13 6 51 6 52 29C61 28 60 42 52 41C47 58 17 58 12 41C4 42 3 28 12 29Z"/>
      <path d="M33 12C24 6 23 22 32 21C40 20 40 12 35 8M22 32v2m20-2v2m-16 7q6 6 12 0"/>
    </g>
    <g v-else-if="name==='orthopedic'">
      <path class="tint" d="M15 39L39 15C35 5 49 1 50 14C63 15 59 29 49 25L25 49C29 59 15 63 14 50C1 49 5 35 15 39Z"/>
      <path d="M25 37L38 24"/>
    </g>
    <g v-else-if="name==='neurologist'">
      <g v-for="n in 2" :key="n" :transform="n===2?'translate(64 0) scale(-1 1)':undefined">
        <path class="tint" d="M32 15C32 6 20 5 18 15C12 15 9 21 11 27C4 30 5 41 12 42C11 49 17 52 21 50C23 59 32 56 32 49Z"/>
        <path d="M18 15q-1 7 6 8M11 27q7 0 7 7m14-5q-7 1-7 8M12 42q5-4 9 0m0 8q-1-6 5-5"/>
      </g>
    </g>
    <g v-else-if="name==='ophthalmologist'">
      <path d="M5 33Q32 0 59 33Q32 66 5 33Z"/>
      <circle class="tint" cx="32" cy="33" r="12"/><circle cx="32" cy="33" r="5"/>
      <path d="M32 11V6m-13 9-3-5m29 5 3-5"/>
    </g>
    <g v-else-if="name==='gynecologist'">
      <circle class="tint" cx="32" cy="25" r="17"/><path d="M32 42v15m-9-8h18"/>
    </g>
    <g v-else-if="name==='psychiatrist'">
      <path class="tint" d="M19 56V43C6 30 14 8 34 8C46 8 52 17 52 26L58 37H50V47H39V56"/>
      <path d="M32 36S17 26 24 21Q28 18 32 23Q36 18 40 21C47 26 32 36 32 36Z"/>
    </g>
    <g v-else-if="name==='oncologist'">
      <path class="tint" d="M16 51L42 15C40 5 24 5 22 15L48 51L40 56L17 23L22 15Q32 23 42 15L47 23L24 56Z"/>
    </g>
    <g v-else>
      <path class="tint" d="M15 31C15 25 24 9 32 9S49 25 49 31C49 46 15 46 15 31Z"/>
      <circle cx="32" cy="29" r="6"/><path d="M32 35v12q0 9 10 9h9M16 27l-9-5m41 5 9-5"/>
    </g>
  </svg>
</template>
<style scoped>
.tint{fill:var(--mint);transition:fill var(--motion)}
button:hover .tint{fill:var(--seafoam)}
</style>
