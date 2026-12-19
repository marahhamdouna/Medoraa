<script setup lang="ts">
import { CalendarDays, Clock3, CalendarOff, Plus, X, ArrowRight, Check, MapPin, Search } from '@lucide/vue'
import { useForm } from '@inertiajs/vue3'
import { paused } from '../../utils/motion'
import { t, visitor } from '../../utils/site'

type Shift = {iso_weekday:number;opens_at:string;closes_at:string}
type Schedule = {clinic_id:number|null;name:string|null;duration:number;hours:Shift[];active:boolean;default:boolean}
type Visit = {arrived:boolean;documented:boolean;id:number;patient:string;clinic:string|null;date:string;time:string;end:string;start:number;status:'scheduled'|'completed'|'cancelled'}
const props=defineProps<{today:string;schedules:Schedule[];visits:Visit[];leaves:{id:number;from:string;until:string}[]}>()
const tab=ref(0)
const tabs=computed(()=>[t('المواعيد','Visits'),t('الدوام الأسبوعي','Weekly hours'),t('الإجازات','Leave')])
const returnDate = new URL(usePage().url, location.origin).searchParams.get('date')
const filter = ref(returnDate && /^\d{4}-\d{2}-\d{2}$/.test(returnDate) ? 'date' : 'today')
const day = ref(filter.value === 'date' ? returnDate! : props.today)
const query = ref('')
const clinic = ref('')
const clinics = computed(() => [...new Set(props.visits.flatMap(visit => visit.clinic ? [visit.clinic] : []))])
const schedulePanel = ref<HTMLElement>()

function selectDate(event: Event) {
  const value = (event.target as HTMLInputElement).value
  day.value = value || props.today
  filter.value = value ? 'date' : 'today'
}

function showUpcoming() {
  tab.value = 0
  filter.value = 'upcoming'
  query.value = clinic.value = ''
  schedulePanel.value?.scrollIntoView({ block: 'start', behavior: paused.value ? 'instant' : 'smooth' })
}
const now=ref(Date.now()/1000)
const timer=setInterval(()=>now.value=Date.now()/1000,15000)
onUnmounted(()=>clearInterval(timer))
const next=computed(()=>props.visits.find(v=>v.start>=now.value && v.status==='scheduled'))
const todayVisits=computed(()=>props.visits.filter(v=>v.date===props.today))
const upcoming=computed(()=>props.visits.filter(v=>v.status==='scheduled' && v.start>=now.value))
const range=computed(()=>filter.value==='today'?todayVisits.value:filter.value==='date'?props.visits.filter(v=>v.date===day.value):filter.value==='upcoming'?upcoming.value:[...props.visits].reverse())
const visible = computed(() => range.value.filter(visit =>
  (!clinic.value || visit.clinic === clinic.value)
  && visit.patient.toLocaleLowerCase().includes(query.value.trim().toLocaleLowerCase())
))
const lang=()=>t('ar-PS-u-nu-latn','en-GB')
const dateLabel=(date:string)=>new Date(date+'T12:00:00').toLocaleDateString(lang(),{day:'numeric',month:'long',year:'numeric'})
const weekday=(n:number)=>new Date(2024,0,n).toLocaleDateString(lang(),{weekday:'long'})
const label=(v:Visit)=>({scheduled:t('محجوز','Scheduled'),completed:t('مكتمل','Completed'),cancelled:t('ملغى','Cancelled')})[v.status]
const index=ref(0)
const selected=computed(()=>props.schedules[index.value])
const copy=()=>({clinic_id:selected.value.clinic_id,duration:selected.value.duration,hours:selected.value.hours.map(h=>({...h}))})
const hours=useForm(copy())
const leave=useForm({from:'',until:''})
const action=useForm({status:''})
const notice=ref('')
const error=ref('')
const pending=ref<{title:string;detail:string;confirm:()=>void}|null>(null)
function switchClinic(e:Event){
  const field=e.target as HTMLSelectElement
  if(hours.isDirty && !confirm(t('تجاهل تغييرات الدوام غير المحفوظة؟','Discard unsaved changes?'))){
    field.value=String(index.value)
    return
  }
  index.value=Number(field.value)
  hours.defaults(copy()).reset()
  notice.value=error.value=''
}
function add(n:number){
  const prior=hours.hours.filter(h=>h.iso_weekday===n).at(-1)
  hours.hours.push({iso_weekday:n,opens_at:prior?.closes_at??'09:00',closes_at:prior?'20:00':'17:00'})
}
function save(){
  notice.value=error.value=''
  hours.put('/doctor/hours',{preserveScroll:true,onSuccess:()=>notice.value=t('تم حفظ الدوام','Hours saved'),onError:()=>error.value=t('تحقق أن الفترات لا تتداخل وأن كل فترة تتسع لكشف واحد على الأقل.','Check that shifts do not overlap and each fits at least one visit.')})
}
function requestLeave(){
  notice.value=error.value=''
  leave.post('/doctor/leaves',{preserveScroll:true,onSuccess:()=>{leave.reset();notice.value=t('تم تسجيل الإجازة','Leave added')},onError:errors=>{
    error.value=errors.from==='booked'?t('عندك حجوزات خلال الإجازة. راجع المواعيد أولًا.','Review existing appointments during this leave first.'):errors.from==='overlap'?t('هذه الفترة تتداخل مع إجازة أخرى.','Leave periods overlap.'):t('تحقق من التواريخ','Check the dates')
  }})
}
function changeVisit(v:Visit,status:string){
  pending.value={title:status==='cancelled'?t('إلغاء الموعد؟','Cancel appointment?'):t('تأكيد إتمام الزيارة؟','Mark visit complete?'),detail:[v.patient,dateLabel(v.date),v.time].join(' · '),confirm:()=>{
    action.status=status
    action.patch('/doctor/visits/'+v.id,options())
  }}
}
function options(){
  return {preserveScroll:true,onSuccess:()=>{notice.value=t('تم التحديث','Updated');error.value=''},onError:()=>error.value=t('تعذر التحديث. راجع حالة الموعد.','Could not update. Check visit status.'),onFinish:()=>pending.value=null}
}
function remove(id:number,detail:string){
  pending.value={title:t('إلغاء الإجازة وإتاحة الحجز؟','Remove leave and reopen booking?'),detail,confirm:()=>action.delete('/doctor/leaves/'+id,options())}
}
watch(tab,()=>notice.value=error.value='')
</script>

<template>
  <main class="wrap doctor-dashboard">
    <section class="overview" aria-labelledby="doctor-heading">
      <div class="overview-copy">
        <h1 id="doctor-heading">{{t('لوحة الطبيب','Doctor dashboard')}}</h1>
        <p><bdi>{{visitor?.name}}</bdi></p>
        <div class="stamp"><CalendarDays :size="18"/> {{dateLabel(today)}} <span>· {{t('توقيت القدس','Jerusalem time')}}</span></div>
      </div>
    </section>
    <div class="spread">
      <aside class="overview-rail">
        <section class="next">
          <h2><Clock3 :size="19"/>{{t('الزيارة التالية','Next visit')}}</h2>
          <template v-if="next">
            <div class="hour"><bdi>{{next.time}}</bdi></div>
            <p class="next-date">{{next.date===today?t('اليوم','Today'):dateLabel(next.date)}}</p>
            <hr>
            <h3><bdi>{{next.patient}}</bdi></h3>
            <p class="next-clinic"><MapPin :size="16"/><bdi>{{next.clinic||t('حجز مباشر','Direct booking')}}</bdi></p>
            <button class="textlink" @click="showUpcoming">{{t('المواعيد القادمة','Upcoming visits')}} <ArrowRight class="arrow" :size="18"/></button>
          </template>
          <p v-else>{{t('لا توجد زيارات قادمة','No upcoming visits')}}</p>
        </section>
        <section class="summary" aria-labelledby="today-heading">
          <h2 id="today-heading">{{t('اليوم في العيادة','Today at a glance')}}</h2>
          <dl>
            <div><dt>{{t('مواعيد محجوزة','Scheduled')}}</dt><dd>{{todayVisits.filter(v=>v.status==='scheduled').length}}</dd></div>
            <div><dt>{{t('وصلوا للعيادة','Checked in')}}</dt><dd>{{todayVisits.filter(v=>v.arrived && v.status==='scheduled').length}}</dd></div>
            <div><dt>{{t('زيارات مكتملة','Completed')}}</dt><dd>{{todayVisits.filter(v=>v.status==='completed').length}}</dd></div>
          </dl>
        </section>
      </aside>
      <section class="schedule" ref="schedulePanel">
        <div class="sections" role="group" :aria-label="t('أقسام لوحة الطبيب','Dashboard sections')">
          <button v-for="(name,i) in tabs" :key="i" :aria-pressed="tab===i" @click="tab=i"><component :is="[CalendarDays,Clock3,CalendarOff][i]" :size="19"/>{{name}}</button>
        </div>
        <p class="feedback" role="alert" v-if="error">{{error}}</p>
        <p class="feedback" role="status" v-else-if="notice">{{notice}}</p>
        <template v-if="tab===0">
          <div class="filters">
            <div class="range" role="group" :aria-label="t('فترة المواعيد','Visit range')">
              <button v-for="(name,key) in {today:t('اليوم','Today'),upcoming:t('القادمة','Upcoming'),all:t('الكل','All')}" :key="key" :aria-pressed="filter===key" @click="filter=key">{{name}}</button>
            </div>
            <label class="date-input">{{t('تاريخ محدّد','Specific date')}}
              <input type="date" :value="day" :class="{chosen:filter==='date'}" @change="selectDate">
            </label>
          </div>
          <div class="lookup">
            <label class="search"><Search :size="18"/><input type="search" v-model="query" :aria-label="t('اسم المريض','Patient name')" :placeholder="t('ابحث باسم المريض','Search by patient name')"></label>
            <select v-if="clinics.length>1" v-model="clinic" :aria-label="t('تصفية حسب العيادة','Filter by clinic')">
              <option value="">{{t('كل العيادات','All clinics')}}</option>
              <option v-for="name in clinics" :key="name" :value="name">{{name}}</option>
            </select>
          </div>
          <div v-if="!visible.length" class="empty">
            <CalendarDays :size="26"/>
            <h3>{{query || clinic?t('لا توجد مواعيد تطابق البحث','No matching visits'):t('لا توجد مواعيد في هذه الفترة','No visits in this period')}}</h3>
            <button v-if="query || clinic" class="textlink" @click="query='';clinic=''">{{t('مسح التصفية','Clear filters')}}</button>
            <button v-else-if="upcoming.length && filter!=='upcoming'" class="textlink" @click="filter='upcoming'">{{t('عرض المواعيد القادمة','See upcoming visits')}}</button>
          </div>
          <template v-for="(visit,i) in visible" :key="visit.id">
            <h3 class="date" v-if="!i || visible[i-1].date!==visit.date">{{dateLabel(visit.date)}}</h3>
            <article class="visit">
              <div class="visit-time"><strong><bdi>{{visit.time}}</bdi></strong><small><bdi>{{visit.end}}</bdi></small></div>
              <div class="patient"><strong><bdi>{{visit.patient}}</bdi></strong><small><bdi>{{visit.clinic||t('حجز مباشر','Direct booking')}}</bdi></small></div>
              <div class="tools">
                <span class="state" :class="{arrived:visit.arrived && visit.status==='scheduled',cancelled:visit.status==='cancelled',completed:visit.status==='completed'}">{{visit.arrived && visit.status==='scheduled'?t('وصل المريض','Checked in'):label(visit)}}</span>
                <router-link class="textlink" v-if="visit.status!=='cancelled' && visit.start<=now" :href="'/doctor/records/'+visit.id">{{visit.documented?t('تقرير الزيارة','Visit report'):t('توثيق الزيارة','Document visit')}}<ArrowRight class="arrow" :size="15"/></router-link>
                <button v-if="!visit.documented && visit.status==='scheduled' && visit.start<=now" @click="changeVisit(visit,'completed')">{{t('إتمام','Complete')}}</button>
                <button class="danger" v-if="!visit.documented && visit.status==='scheduled'" @click="changeVisit(visit,'cancelled')">{{t('إلغاء','Cancel')}}</button>
              </div>
            </article>
          </template>
        </template>
        <form v-else-if="tab===1" class="fields hours-form" @submit.prevent="save" @input="notice=''">
          <div class="pair">
            <label v-if="selected.clinic_id">{{t('العيادة','Clinic')}}<select :value="index" @change="switchClinic"><option v-for="(s,i) in schedules" :key="i" :value="i">{{s.name}}</option></select></label>
            <label>{{t('مدة الكشف بالدقائق','Visit length in minutes')}}<input type="number" v-model.number="hours.duration" min="1" max="1440" required></label>
          </div>
          <p v-if="!selected.active">{{t('الحجز معطّل من الإدارة لهذا الفرع.','Booking disabled by the administrator.')}}</p>
          <p>{{selected.default?t('الدوام الافتراضي. ','Default hours. '):''}}{{t('احذف كل فترات اليوم لإغلاقه. الحجوزات السابقة تبقى محفوظة.','Remove all shifts to close a day. Existing bookings are kept.')}}</p>
          <div>
            <div class="shift" v-for="n in [6,7,1,2,3,4,5]" :key="n">
              <strong>{{weekday(n)}}</strong>
              <div>
                <div v-for="h in hours.hours.filter(h=>h.iso_weekday===n)" :key="hours.hours.indexOf(h)" class="times">
                  <input type="time" v-model="h.opens_at" :aria-label="weekday(n)+t(' من',' from')" required>
                  <span>–</span>
                  <input type="time" v-model="h.closes_at" :aria-label="weekday(n)+t(' إلى',' to')" required>
                  <button type="button" :aria-label="t('حذف فترة ','Remove shift ')+weekday(n)" @click="hours.hours.splice(hours.hours.indexOf(h),1);notice=''"><X :size="17"/></button>
                </div>
                <small v-if="!hours.hours.some(h=>h.iso_weekday===n)">{{t('مغلق','Closed')}}</small>
              </div>
              <button type="button" :aria-label="t('إضافة فترة ','Add shift ')+weekday(n)" @click="add(n);notice=''"><Plus :size="19"/></button>
            </div>
          </div>
          <div class="save"><button class="btn" :disabled="hours.processing"><Check :size="18"/>{{t('حفظ الدوام','Save hours')}}</button></div>
        </form>
        <template v-else>
          <form class="fields leave-form" @submit.prevent="requestLeave">
            <p>{{t('توقف الإجازة الحجز في جميع العيادات، وتشمل يومي البداية والنهاية.','Leave blocks all clinics, including the first and last days.')}}</p>
            <div class="pair">
              <label>{{t('من تاريخ','From')}}<input type="date" required v-model="leave.from" :min="today"></label>
              <label>{{t('حتى تاريخ','Through')}}<input type="date" required v-model="leave.until" :min="leave.from||today"></label>
            </div>
            <button class="btn" :disabled="leave.processing"><Plus :size="17"/>{{t('إضافة إجازة','Add leave')}}</button>
          </form>
          <h3 class="date">{{t('الإجازات الحالية والقادمة','Current and upcoming leave')}}</h3>
          <p v-if="!leaves.length">{{t('لا توجد إجازات مسجّلة.','No leave scheduled.')}}</p>
          <div class="period" v-for="l in leaves" :key="l.id">
            <span>{{dateLabel(l.from)}} – {{dateLabel(l.until)}}</span>
            <button class="danger" @click="remove(l.id,dateLabel(l.from)+' – '+dateLabel(l.until))">{{t('إلغاء الإجازة','Remove leave')}}</button>
          </div>
        </template>
      </section>
    </div>
    <modal-sheet v-if="pending" :title="pending.title" @close="pending=null">
      <div class="fields"><p>{{pending.detail}}</p><button class="btn" :disabled="action.processing" @click="pending.confirm()">{{t('تأكيد','Confirm')}}</button></div>
    </modal-sheet>
  </main>
</template>
