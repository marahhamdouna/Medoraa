<template>
  <svg viewBox="0 0 480 300" fill="none" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
    <defs>
      <linearGradient id="tube" x1="0" x2="1" y1="0" y2="1">
        <stop stop-color="#5162ee"/><stop offset="1" stop-color="#132ea1"/>
      </linearGradient>
      <linearGradient id="metal" x1="0" x2="1" y1="0" y2=".5">
        <stop stop-color="#849acb"/><stop offset=".43" stop-color="#fff"/><stop offset="1" stop-color="#839ada"/>
      </linearGradient>
    </defs>
    <g transform="rotate(-12 200 140)">
      <path d="M117 34H106Q76 34 86 82L94 112M176 34H187Q217 34 207 82L199 112" stroke="url(#metal)" stroke-width="9"/>
      <path d="M115 34H124M169 34H178" stroke="#182d84" stroke-width="16"/>
      <path d="M91 99C108 188 186 188 202 99M146 166V181C146 284 331 287 331 188V166" stroke="url(#tube)" stroke-width="17"/>
      <path d="M146 167V181C146 284 331 287 331 188V166" stroke="#a3ffea" stroke-width="3" class="tube-flow" pathLength="1"/>
      <path d="M146 161V179" stroke="#1b329c" stroke-width="22"/>
      <path d="M331 158V177" stroke="url(#metal)" stroke-width="21"/>
      <g class="drum">
        <circle cx="331" cy="106" r="60" fill="#183095"/>
        <circle cx="331" cy="103" r="57" fill="url(#metal)"/>
        <circle cx="331" cy="103" r="48" fill="#fff" stroke="#3654cd" stroke-width="3"/>
        <path d="M331 128C320 117 301 106 301 91A16 16 0 0 1 331 84A16 16 0 0 1 361 91C361 106 342 117 331 128Z" fill="#3752db"/>
        <path d="M294 101H319L324 93L331 111L337 98L341 101H367" stroke="#61e8c9" stroke-width="3"/>
      </g>
    </g>
  </svg>
</template>
<style scoped>
svg{width:100%;filter:drop-shadow(0 12px 9px #1d2d871a)}
.tube-flow{opacity:0}
@media(prefers-reduced-motion:no-preference){
  .arrived .tube-flow{stroke-dasharray:.24 1;animation:listen 5s ease-in-out 2}
  .arrived .drum{transform-origin:331px 103px;animation:beat 5s ease-in-out 2}
}
@keyframes listen{0%{stroke-dashoffset:.25;opacity:0}10%,30%{opacity:1}40%,100%{stroke-dashoffset:-1;opacity:0}}
@keyframes beat{0%,32%,42%,52%,100%{scale:1}37%{scale:1.09}46%{scale:1.045}}
</style>
