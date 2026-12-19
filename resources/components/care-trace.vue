<script setup lang="ts">
const trace = 'M 4 102 Q 27 106 45 102 Q 54 100 59 94 Q 64 88 71 98 L 82 97 L 89 105 L 98 58 L 108 121 L 115 92 L 129 90 C 148 87 144 64 166 72 C 201 79 246 23 212 14 C 175 6 194 74 240 81 C 267 62 299 7 263 13 C 224 20 232 119 436 53'
</script>
<template>
  <svg class="thread" viewBox="0 0 440 130" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path class="ink" pathLength="1" :d="trace" stroke-width="2.6"/>
    <path class="spark" pathLength="1" :d="trace" stroke-width="4"/>
    <path class="tip" pathLength="1" :d="trace" stroke-width="7"/>
  </svg>
</template>
<style scoped>
.thread {overflow:visible;filter:drop-shadow(0 1px 3px #111b6259)}
.spark,.tip {display:none;stroke:white;filter:drop-shadow(0 0 5px #81ffe5)}
@media(prefers-reduced-motion:no-preference) {
  .ink {stroke-dasharray:1;animation:sign 2.4s .35s cubic-bezier(.37,.08,.25,1) backwards}
  .spark,.tip {display:block;opacity:0;stroke-dasharray:.078 1.05;animation:trace 6s 2.6s ease-in-out 3}
  .tip {stroke-dasharray:.001 1.1}
  .welcome:is(.auto-paused,.paused) .spark,.welcome:is(.auto-paused,.paused) .tip {animation-play-state:paused}
}
@keyframes sign {from{stroke-dashoffset:1}}
@keyframes trace {
  0% {stroke-dashoffset:.09;opacity:0}
  8%,40% {opacity:1}
  52%,100% {stroke-dashoffset:-1;opacity:0}
}
</style>
