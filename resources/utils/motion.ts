import { ref } from 'vue'

const preference = window.matchMedia('(prefers-reduced-motion: reduce)')
export const paused = ref(preference.matches || localStorage.getItem('dw_motion') === 'off')
preference.addEventListener('change', () => {
  paused.value = preference.matches || localStorage.getItem('dw_motion') === 'off'
})

export function toggleMotion() {
  paused.value = !paused.value
  localStorage.setItem('dw_motion', paused.value ? 'off' : 'on')
}

