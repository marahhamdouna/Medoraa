<script setup lang="ts">
import { router,usePage } from '@inertiajs/vue3'
import { CheckCheck, CalendarCheck, CalendarClock, CalendarX } from '@lucide/vue'
import { t } from '../../utils/site'
type Alert={id:number;event:string;counterpart:string;clinic:string|null;starts_at:string;previous_at:string|null;read_at:string|null;created_at:string}
defineProps<{alerts:{data:Alert[];next_page_url:string|null;prev_page_url:string|null}}>()
const page=usePage()
function read(id?:number){
  router.patch('/notifications/read'+(id?'/'+id:''),{},{preserveScroll:true})
}
import { labels, date } from '../../utils/visitAlerts'
</script>
<template>
  <main class="wrap workspace inbox">
    <div class="section-heading">
      <h1>{{t('الإشعارات','Notifications')}} <small v-if="page.props.unread_count">{{page.props.unread_count}} {{t('غير مقروءة','unread')}}</small></h1>
      <button v-if="page.props.unread_count" class="textlink" @click="read()"><CheckCheck :size="18"/>{{t('تحديد الكل كمقروء','Mark all as read')}}</button>
    </div>
    <p v-if="!alerts.data.length">{{t('ستظهر هنا تحديثات حجوزاتك.','Booking updates will appear here.')}}</p>
    <article v-for="a in alerts.data" :key="a.id" :class="{fresh:!a.read_at}">
      <component :is="a.event==='cancelled'?CalendarX:a.event==='rescheduled'?CalendarClock:CalendarCheck" :size="22"/>
      <div>
        <h3>{{labels[a.event]}} · <bdi>{{a.counterpart}}</bdi></h3>
        <p v-if="a.previous_at && a.previous_at!==a.starts_at">{{t('سابقًا','Previously')}} <s>{{date(a.previous_at)}}</s></p>
        <p>{{date(a.starts_at)}} <bdi v-if="a.clinic">· {{a.clinic}}</bdi></p>
      </div>
      <div class="meta">
        <time :datetime="a.created_at">{{t('وصل في','Received')}} {{date(a.created_at)}}</time>
        <button v-if="!a.read_at" @click="read(a.id)">{{t('تحديد كمقروء','Mark as read')}}</button>
      </div>
    </article>
    <div class="links">
      <router-link v-if="alerts.prev_page_url" :href="alerts.prev_page_url">{{t('الأحدث','Newer')}}</router-link>
      <router-link v-if="page.props.auth.user.role==='patient'" href="/records">{{t('ملفي الطبي','Health record')}}</router-link>
      <router-link href="/appointments">{{t('عرض المواعيد','View appointments')}}</router-link>
      <router-link v-if="alerts.next_page_url" :href="alerts.next_page_url">{{t('الأقدم','Older')}}</router-link>
    </div>
  </main>
</template>
<style scoped>
.inbox{max-width:1000px}
h1 small{display:inline-block;font-size:1rem;color:var(--green)}
.links{flex-wrap:wrap;gap:18px}
article{border-bottom:1px solid var(--line);display:grid;grid-template-columns:auto 1fr auto;align-items:start;gap:18px;padding:24px 20px;overflow-wrap:anywhere}
.fresh{background:#eef5ec;border-inline-start:3px solid var(--green)}
h3{font-size:1.12rem;margin-bottom:8px}
p,time{font-size:.92rem;color:var(--muted)}
.meta{display:grid;gap:12px;justify-items:end}
button,.links{color:var(--green)}
.links{display:flex;justify-content:space-between;margin-top:28px}
@media(max-width:680px){
article{grid-template-columns:auto 1fr;padding:18px 12px;gap:12px}
.meta{grid-column:2;justify-items:start}
}
</style>
