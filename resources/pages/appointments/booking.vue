<script setup lang="ts">
import { CalendarDays, ArrowLeft, Clock3, MapPin, ChevronLeft, ChevronRight, CalendarCheck } from '@lucide/vue'
import { t, message, specialty } from '../../utils/site'
type Clinic = { id: number; name: string; city: string | null; address: string | null }
type Doctor = { id:number; user:{name:string}; speciality:string; profile_photo_url?:string|null; practices_exists:boolean; bookable_clinics:Clinic[] }
const props = defineProps<{ minimum:string; doctor?: Doctor; visit?: {id:number;clinic_id:number|null;starts_at:string} }>()
const minimum=props.minimum
const params = new URL(usePage().url, location.origin).searchParams
const dateHint = !props.visit && props.doctor ? params.get('date') ?? '' : ''
const parsedDate = /^\d{4}-\d{2}-\d{2}$/.test(dateHint) ? new Date(dateHint + 'T00:00:00Z') : null
const initialDate = parsedDate && !Number.isNaN(parsedDate.getTime()) && parsedDate.toISOString().slice(0,10) === dateHint && dateHint >= minimum
  ? dateHint : minimum
const timeHint = params.get('time') ?? ''
let preselect = !!dateHint && initialDate === dateHint && /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(timeHint)
const staleSuggestion = ref(false)
const doctors = computed(() => (usePage().props.available_doctors ?? []) as Doctor[])
const form = useForm({expected:props.visit?Date.parse(props.visit.starts_at)/1000:null,doctor_id:props.doctor?.id || '',clinic_id:'' as number | '',date:initialDate,time:''})
const selected = computed(() => props.doctor ?? doctors.value.find(d=>d.id===form.doctor_id))
const clinics = computed(() => selected.value?.bookable_clinics ?? [])
const unavailable = computed(() => selected.value?.practices_exists && !clinics.value.length)
const requestedClinic=props.visit?props.visit.clinic_id:Number(params.get('clinic'))
watch(()=>selected.value?.id, () => {
  form.clinic_id = clinics.value.find(c=>c.id===requestedClinic)?.id ?? (clinics.value.length === 1 ? clinics.value[0].id : '')
  form.clearErrors()
}, { immediate:true })
const slots = ref<string[]>([])
const loading = ref(false)
const failed = ref(false)
const duration = ref(30)
const refresh = ref(0)
const ready = computed(()=>!!form.doctor_id && !!form.date && (!selected.value?.practices_exists || !!form.clinic_id))
watch(()=>[form.doctor_id,form.clinic_id,form.date,refresh.value],async (_,__,cleanup)=>{
  const suggest = preselect
  preselect = false
  staleSuggestion.value = suggest && Number(form.clinic_id) !== requestedClinic
  slots.value=[]
  form.time=''
  loading.value=failed.value=false
  if(!ready.value || form.date<minimum) return
  const controller = new AbortController()
  cleanup(()=>controller.abort())
  loading.value=true
  const query=new URLSearchParams({doctor_id:String(form.doctor_id),date:form.date})
  if(props.visit) query.set('visit_id',String(props.visit.id))
  if(form.clinic_id) query.set('clinic_id',String(form.clinic_id))
  try{
    const response=await fetch('/appointments/slots?'+query,{signal:controller.signal,headers:{Accept:'application/json'}})
    if(!response.ok) throw new Error()
    const result=await response.json()
    if(!controller.signal.aborted){
      slots.value=result.slots
      duration.value=result.duration
      if (suggest && Number(form.clinic_id) === requestedClinic) {
        if (slots.value.includes(timeHint)) form.time = timeHint
        else staleSuggestion.value = true
      }
    }
  }catch{
    if(!controller.signal.aborted) failed.value=true
  }finally{
    if(!controller.signal.aborted) loading.value=false
  }
},{immediate:true})
const dateLabel=(date:string,full=false)=>new Date(date+'T12:00:00').toLocaleDateString(t('ar-PS-u-nu-latn','en-GB'),full?{weekday:'long',day:'numeric',month:'long'}:{weekday:'short'})
function offsetDate(date:string,offset:number){
  const day=new Date(date+'T12:00:00')
  day.setDate(day.getDate()+offset)
  return day.toLocaleDateString('sv-SE')
}
const start=ref(initialDate)
watch(()=>form.date,date=>{
  if(date>=minimum && (date<start.value || date>offsetDate(start.value,6))) start.value=date
})
function moveWeek(offset:number){
  const date=offsetDate(start.value,offset)
  start.value=date<minimum?minimum:date
  form.date=start.value
}
const days=computed(()=>Array.from({length:7},(_,i)=>offsetDate(start.value,i)))
const branch=computed(()=>clinics.value.find(c=>c.id===form.clinic_id))
function submit(){
  if(!ready.value || form.processing || !slots.value.includes(form.time)) return
  const options={onError:()=>refresh.value++}
  if(props.visit) form.patch('/appointments/'+props.visit.id,options)
  else form.post('/appointments',options)
}
</script>
<template>
  <main class="wrap workspace booking">
    <router-link class="textlink" :href="doctor && !visit?'/doctors/'+doctor.id:'/appointments'"><ArrowLeft class="arrow" :size="18"/>{{doctor && !visit?t('ملف الطبيب','Doctor profile'):t('مواعيدي','My appointments')}}</router-link>
    <h1>{{visit?t('إعادة جدولة الموعد','Reschedule appointment'):t('حجز موعد','Book appointment')}}</h1>
    <form @submit.prevent="submit">
      <section class="fields">
        <h2>{{t('اختَر الموعد المناسب','Choose a time')}}</h2>
      <label v-if="!doctor">{{ t('الطبيب','Doctor') }}
        <select v-model="form.doctor_id" required>
          <option disabled value="">{{t('اختر الطبيب','Select doctor')}}</option>
          <option v-for="d in doctors" :key="d.id" :value="d.id">{{ d.user.name }} · {{ specialty(d.speciality) }}</option>
        </select>
      </label>
      <p v-if="visit">{{t('الموعد الحالي','Current appointment')}} · {{new Date(visit.starts_at).toLocaleString(t('ar-PS','en-GB'),{timeZone:'Asia/Jerusalem',dateStyle:'medium',timeStyle:'short'})}}</p>
      <p v-if="unavailable" role="alert">{{ t('لا توجد عيادة متاحة لهذا الطبيب حاليًا.', 'No clinic is currently available for this doctor.') }}</p>
      <label v-else-if="clinics.length">{{ t('العيادة','Clinic') }}
        <select v-model="form.clinic_id" required>
          <option disabled value="">{{ t('اختر العيادة','Select a clinic') }}</option>
          <option v-for="clinic in clinics" :key="clinic.id" :value="clinic.id">{{ [clinic.name,clinic.city].filter(Boolean).join(' · ') }}</option>
        </select>
      </label>
      <p class="address" v-if="branch?.address"><MapPin :size="16"/><bdi>{{branch.address}}</bdi></p>
      <div class="week">
        <button type="button" @click="moveWeek(-7)" :disabled="start===minimum" :aria-label="t('الأسبوع السابق','Previous week')"><ChevronLeft class="arrow"/></button>
        <input type="date" required :aria-label="t('التاريخ','Date')" :min="minimum" v-model="form.date">
        <button type="button" @click="moveWeek(7)" :aria-label="t('الأسبوع التالي','Next week')"><ChevronRight class="arrow"/></button>
      </div>
      <div class="days" :key="start">
        <button v-for="day in days" type="button" :key="day" :aria-label="dateLabel(day,true)" :aria-pressed="form.date===day" @click="form.date=day">
          {{dateLabel(day)}}<strong>{{Number(day.slice(-2))}}</strong>
        </button>
      </div>
      <p v-if="staleSuggestion" role="status">{{t('تغيّر توفر الموعد المقترح. اختر وقتًا آخر.','The suggested time is no longer available. Choose another time.')}}</p>
      <div v-if="ready && form.date>=minimum" aria-live="polite">
        <p v-if="loading">{{t('جارٍ تحميل الأوقات…','Loading times…')}}</p>
        <button v-else-if="failed" type="button" @click="refresh++">{{t('تعذّر التحميل. حاول مجددًا','Unable to load. Retry')}}</button>
        <p v-else-if="!slots.length">{{t('لا توجد أوقات متاحة. اختر تاريخًا آخر.','No openings. Choose another date.')}}</p>
        <fieldset v-else>
          <legend>{{t('توقيت القدس','Jerusalem time')}} · {{duration}} {{t('دقيقة','min')}}</legend>
          <div class="openings" dir="ltr">
            <button type="button" v-for="time in slots" :key="time" :aria-pressed="form.time===time" @click="form.time=time;staleSuggestion=false;form.clearErrors()">{{time}}</button>
          </div>
        </fieldset>
      </div>

      </section>
      <aside>
        <h2>{{t('ملخّص الموعد','Appointment summary')}}</h2>
        <div class="who">
          <doctor-symbol v-if="selected" :specialty="selected.speciality" :photo="selected.profile_photo_url"/>
          <div>
          <h3><bdi>{{selected?.user.name||t('لم تختر طبيبًا بعد','No doctor selected')}}</bdi></h3>
          <p v-if="selected">{{specialty(selected.speciality)}}</p></div>
        </div>
        <div class="detail" v-if="branch"><MapPin :size="19"/><bdi>{{[branch.name,branch.city,branch.address].filter(Boolean).join(' · ')}}</bdi></div>
        <div class="detail" v-if="form.date"><CalendarDays :size="19"/>{{dateLabel(form.date,true)}}</div>
        <div class="detail" :key="form.time" aria-live="polite"><Clock3 :size="19"/>{{form.time || t('اختَر وقتًا','Select a time')}} <span v-if="form.time"> · {{duration}} {{t('دقيقة','min')}}</span></div>
      <p v-if="form.hasErrors" role="alert">{{form.errors.expected?t('تغيّر الموعد. ارجع إلى مواعيدك.','Visit changed. Review your appointments.'):message(form.errors)}}</p>
      <button class="btn" :disabled="form.processing || unavailable || !form.time"><CalendarCheck :size="19"/>{{form.processing?t('جارٍ الحفظ…','Saving…'):visit?t('تأكيد التعديل','Confirm change'):t('تأكيد الحجز','Confirm appointment') }}</button>

        <p class="note">{{t('جميع الأوقات بتوقيت القدس','All times are in Jerusalem time')}}</p>
      </aside>
    </form>
  </main>
</template>
<style scoped>
h1{margin:16px 0 34px}
.booking{max-width:1190px;padding-block:38px var(--section-space)}
form{display:grid;grid-template-columns:minmax(0,1fr) 35%;gap:6%;align-items:start}
h2{font-size:1.45rem}
.fields{margin:0;min-width:0;grid-template-columns:minmax(0,1fr);gap:22px}
.fields select,.fields input{border-color:#cbd3e9;border-radius:14px;min-height:50px}
aside{position:sticky;top:24px;background:#f0f4ff;border-radius:26px;padding:clamp(22px,2.2vw,38px);overflow-wrap:anywhere}
aside h2{font-size:1.3rem}
.who{display:flex;align-items:center;gap:16px;--symbol:64px;margin:20px 0;padding-block:22px;border-block:1px solid #ced8f6}
.who h3{font-size:1.22rem}
.detail{display:flex;align-items:center;gap:10px;margin-block:18px;flex-wrap:wrap}
.detail svg{flex-shrink:0;color:var(--green)}
.detail bdi{flex:1}
.address{display:flex;align-items:center;gap:8px;font-size:.94rem;margin-top:-14px;overflow-wrap:anywhere}
.week{display:flex;align-items:center;justify-content:space-between;gap:10px}
.week button{width:44px;height:44px;display:grid;place-items:center;color:var(--green);border:1px solid var(--line);border-radius:50%}
.week button:disabled{cursor:default;color:var(--muted)}
.week input{max-width:calc(100% - 112px);width:188px}
.days,.openings{display:grid;gap:8px}
.days{grid-template-columns:repeat(7,minmax(0,1fr));margin-top:-8px}
.openings{grid-template-columns:repeat(auto-fill,minmax(80px,1fr));margin-top:16px}
fieldset{min-width:0}
legend{color:var(--muted);font-size:.95rem}
.days button,.openings button{border:1px solid #d6ddf2;border-radius:13px;padding:13px 0;min-height:46px;font-variant-numeric:tabular-nums}
.days button{font-size:.88rem}
.days strong{display:block;font-size:1.3rem;margin-top:6px}
.fields button[aria-pressed]:hover,.week button:enabled:hover{background:#edf1ff;border-color:var(--green);transform:translateY(-2px)}
.fields button[aria-pressed=true],.fields button[aria-pressed=true]:hover{background:var(--green);border-color:var(--green);color:white}
.btn{width:100%;margin-top:14px;white-space:normal;min-height:54px}
.btn:disabled{cursor:not-allowed;transform:none}
.note{font-size:.9rem;margin-top:12px;text-align:center}
@keyframes slots-in{from{opacity:0;translate:0 12px}}
@media(prefers-reduced-motion:no-preference){
  .openings,.days,aside,.detail{animation:slots-in .4s ease-out}
}
@media(max-width:980px){form{gap:4%;grid-template-columns:minmax(0,1fr) 39%}.days{gap:4px}.days button{font-size:.74rem}}
@media(max-width:800px){
  form{grid-template-columns:minmax(0,1fr);gap:28px}
  aside{position:static}
  .booking{padding-block:26px 48px}
  .days strong{font-size:1.08rem}
  .days button{border-radius:10px}
  .days button:lang(ar){font-size:clamp(10px,2.7vw,14px)}
  .openings{grid-template-columns:repeat(auto-fill,minmax(65px,1fr));gap:6px}
  h1{margin-bottom:24px}
}
</style>
