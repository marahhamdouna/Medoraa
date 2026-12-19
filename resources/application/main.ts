import { createInertiaApp, Link, router } from '@inertiajs/vue3'
import { createApp, h } from 'vue'
import Layout from '../layouts/default.vue'
import '../css/tailwind.css'

const loader = document.getElementById('page-loader')
let loadingTimer: number | undefined
let pending = 0

function hideLoader() {
  window.clearTimeout(loadingTimer)
  loader?.removeAttribute('data-busy')
}

router.on('start', ({ detail: { visit } }) => {
  if (!visit.showProgress || visit.prefetch) return
  pending += 1
  if (pending > 1) return
  loadingTimer = window.setTimeout(() => {
    loader?.toggleAttribute('data-still', !!document.querySelector('.studio.still'))
    loader?.setAttribute('aria-label', document.documentElement.lang === 'en' ? 'Loading' : 'جارٍ التحميل')
    loader?.setAttribute('data-busy', '')
  }, 180)
})
router.on('finish', ({ detail: { visit } }) => {
  if (!visit.showProgress || visit.prefetch) return
  pending = Math.max(0, pending - 1)
  if (!pending) hideLoader()
})

const pages = import.meta.glob('../pages/**/*.vue')
createInertiaApp({
  resolve: async name => {
    const page = await pages[`../pages/${name}.vue`]() as { default: { layout?: typeof Layout } }
    page.default.layout ??= Layout
    return page.default
  },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) }).use(plugin).component('RouterLink', Link).mount(el)
    document.dispatchEvent(new Event('app:mounted'))
  },
  progress: false,
})
