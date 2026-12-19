<script setup lang="ts">
import { Bell } from '@lucide/vue'
import { usePage } from '@inertiajs/vue3'
import { t } from '../utils/site'

const page=usePage()
const count=ref(Number(page.props.unread_count))
let pending:AbortController|undefined
watch(()=>page.props,()=>{pending?.abort();count.value=Number(page.props.unread_count)})
async function refresh(){
  if(document.hidden) return
  pending?.abort()
  pending=new AbortController()
  try{
    const response=await fetch('/notifications/unread',{headers:{Accept:'application/json'},signal:pending.signal})
    if(response.ok) count.value=(await response.json()).count
  }catch{ /* Keep the last count when offline. */ }
}
const timer=setInterval(refresh,30000)
document.addEventListener('visibilitychange',refresh)
onUnmounted(()=>{
  clearInterval(timer)
  pending?.abort()
  document.removeEventListener('visibilitychange',refresh)
})
</script>
<template>
  <router-link href="/notifications" class="bell" :aria-label="t('الإشعارات','Notifications')+' ('+count+')'">
    <Bell :size="21"/><span v-if="count">{{count>99?'99+':count}}</span>
  </router-link>
</template>
<style scoped>
.bell{position:relative;display:grid;place-items:center;width:32px;height:40px}
.bell span{position:absolute;top:0;inset-inline-end:-4px;background:#9a442b;color:white;font-size:11px;line-height:18px;min-width:18px;padding-inline:3px;text-align:center;border-radius:12px}
</style>
