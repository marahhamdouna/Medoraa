<script setup lang="ts">
import { ArrowRight, CalendarDays, CalendarPlus, MapPin, FileText, Bell, Clock3 } from '@lucide/vue'
import { router } from '@inertiajs/vue3'
import { specialty, visitor, t } from '../../utils/site'
import { labels, date } from '../../utils/visitAlerts'

const props=defineProps<{
  nextVisit:{doctor:string;speciality:string;starts_at:string;clinic:{name:string;city?:string;address?:string}|null}|null
  lastReport:{id:number;doctor:string;date:string}|null
  updates:{id:number;counterpart:string;event:string;starts_at:string;read_at:string|null}[]
}>()
const when=computed(()=>props.nextVisit?new Date(props.nextVisit.starts_at):null)
const zone='Asia/Jerusalem'
let timer:ReturnType<typeof setTimeout>
watch(when,start=>{
  clearTimeout(timer)
  if(start){
    const delay=start.getTime()-Date.now()
    if(delay>0 && delay<2147483000) timer=setTimeout(()=>router.reload(),delay+500)
  }
},{immediate:true})
onUnmounted(()=>clearTimeout(timer))
</script>
<template>
  <main class="wrap workspace overview">
    <div class="section-heading">
      <h1>{{t('أهلًا،','Welcome,')}} <bdi>{{visitor.name.trim().split(' ')[0]}}</bdi></h1>
      <router-link class="btn" href="/appointments/new"><CalendarPlus :size="19"/>{{t('حجز موعد','Book appointment')}}</router-link>
    </div>
    <section class="focus-visit">
      <div class="visit-copy" v-if="nextVisit && when">
        <h2><CalendarDays :size="21"/>{{t('موعدك القادم','Your next visit')}}</h2>
        <h3><bdi>{{nextVisit.doctor}}</bdi></h3>
        <p>{{specialty(nextVisit.speciality)}}</p>

        <p><CalendarDays :size="18"/>{{when.toLocaleDateString(t('ar-PS-u-nu-latn','en-GB'),{weekday:'long',day:'numeric',month:'long',timeZone:zone})}}</p>
        <p class="visit-clock"><Clock3 :size="18"/><bdi>{{when.toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit',timeZone:zone})}}</bdi> <span>{{t('بتوقيت القدس','Jerusalem time')}}</span></p>
        <p><MapPin :size="18"/><bdi>{{nextVisit.clinic?[nextVisit.clinic.name,nextVisit.clinic.city,nextVisit.clinic.address].filter(Boolean).join(' · '):t('حجز مباشر','Direct booking')}}</bdi></p>
        <router-link class="btn" href="/appointments">{{t('إدارة مواعيدي','Manage appointments')}}<ArrowRight class="arrow" :size="18"/></router-link>
      </div>
      <div class="visit-copy" v-else>
        <h2><CalendarDays/>{{t('مواعيدي','My appointments')}}</h2>
        <h3>{{t('لا توجد مواعيد قادمة','No upcoming visits')}}</h3>
        <router-link href="/doctors" class="btn">{{t('استكشف الأطباء','Explore doctors')}}<ArrowRight class="arrow" :size="18"/></router-link>
      </div>
    </section>
    <div class="panes">
      <section>
        <h2><FileText/>{{t('آخر تقرير زيارة','Latest visit report')}}</h2>
        <template v-if="lastReport">
          <h3><bdi>{{lastReport.doctor}}</bdi></h3>
          <p>{{date(lastReport.date)}}</p>
          <router-link class="textlink" :href="'/records?report='+lastReport.id">{{t('افتح التقرير','Open report')}}<ArrowRight class="arrow" :size="18"/></router-link>
        </template>
        <p v-else>{{t('سيظهر تقريرك هنا بعد اعتماده من الطبيب.','Your report will appear once finalized by your doctor.')}}</p>
        <router-link class="record-link" href="/records">{{t('كل الزيارات والوصفات','All visits and prescriptions')}}</router-link>
      </section>
      <section>
        <h2><Bell/>{{t('آخر الإشعارات','Recent notifications')}}</h2>
        <p v-if="!updates.length">{{t('لا توجد إشعارات بعد.','No notifications yet.')}}</p>
        <article v-for="item in updates" :key="item.id" :class="{unread:!item.read_at}">
          <span>{{labels[item.event]}} · <bdi>{{item.counterpart}}</bdi></span>
          <time>{{date(item.starts_at)}}</time>
        </article>
        <router-link class="textlink" href="/notifications">{{t('كل الإشعارات','All notifications')}}<ArrowRight class="arrow" :size="18"/></router-link>
      </section>
    </div>
  </main>
</template>
<style scoped>
.overview {overflow-wrap:anywhere}
.focus-visit {position:relative;isolation:isolate;overflow:hidden;background:linear-gradient(125deg,#1a329c,#394cdd);color:white;border-radius:26px}
.visit-copy {padding:clamp(20px,4vw,40px);max-width:58%}
.overview h2,.focus-visit p:has(svg) {display:flex;align-items:center;gap:9px}
.overview svg {flex-shrink:0}
.visit-clock {flex-wrap:wrap;font-variant-numeric:tabular-nums}
.focus-visit h2 {color:var(--seafoam);font-size:1.13rem}
.focus-visit h3 {font-size:clamp(28px,3.2vw,48px);margin-top:18px}
.focus-visit p {color:white;margin-top:8px;line-height:1.65}
.focus-visit h3+p {margin:0;color:#e4eaff;font-size:1.1rem}
.focus-visit .btn {background:white;color:var(--ink);margin-top:24px}
.panes {display:grid;grid-template-columns:2fr 3fr;gap:18px;margin:22px 0 0}
.panes section {background:white;border:1px solid var(--line);border-radius:16px;padding:clamp(18px,3vw,28px);min-width:0}
.panes h2 {font-size:1.38rem;margin-bottom:24px}
.panes svg {color:var(--green)}
.panes article {display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;border-bottom:1px solid var(--line);padding:14px 0}
.panes article:first-of-type {padding-top:0}
.unread span {font-weight:600;color:var(--green)}
time {font-size:.91rem;color:var(--muted)}
.panes .textlink {margin-top:22px}
.record-link {display:block;border-top:1px solid var(--line);padding-top:18px;margin-top:22px}
.record-link:hover {color:var(--green)}
@media(max-width:740px){
  .panes {grid-template-columns:minmax(0,1fr);gap:14px;margin-top:18px}
  .focus-visit .visit-copy {max-width:100%}
  .focus-visit .btn {margin-top:15px}
}
</style>
