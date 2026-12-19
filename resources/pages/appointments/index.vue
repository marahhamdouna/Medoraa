<script setup lang="ts">
import { ShieldCheck, CalendarPlus, CalendarClock, MapPin, Clock3, ArrowUpRight } from '@lucide/vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { t, specialty } from '../../utils/site'

type Clinic={id:number;name:string;city:string|null;address:string|null}
type Doctor={id:number;user:{name:string};speciality:string;practices_exists:boolean;bookable_clinics:Clinic[]}
type Visit={shared_at:string|null;id:number;doctor_id:number;doctor:Doctor;clinic_id:number|null;clinic:Clinic|null;starts_at:string;finishes_at:string|null;status:'scheduled'|'completed'|'cancelled'}
const props=defineProps<{appointments:Visit[];available_doctors:Doctor[]}>()
const page=usePage()
const now=ref(Date.now())
const timer=setInterval(()=>now.value=Date.now(),15000)
onUnmounted(()=>clearInterval(timer))
const future=(v:Visit)=>v.status==='scheduled' && Date.parse(v.starts_at)>now.value
const upcoming=computed(()=>props.appointments.filter(future))
const past=computed(()=>props.appointments.filter(v=>!future(v)&&v.status!=='cancelled').reverse())
const cancelled=computed(()=>props.appointments.filter(v=>v.status==='cancelled').reverse())
const groups=computed(()=>[upcoming.value,past.value,cancelled.value])
const tab=ref(0)
const removing=ref<Visit>()
const sharing=ref<Visit>()
const consent=useForm({doctor_id:0,expected:0,share:false})
function share(){
  const v=sharing.value!
  consent.doctor_id=v.doctor_id
  consent.expected=Date.parse(v.starts_at)/1000
  consent.share=!v.shared_at
  consent.put('/appointments/'+v.id+'/consent',{preserveScroll:true,onFinish:()=>sharing.value=undefined})
}
const cancellation=useForm({expected:0})
const doctor=(v:Visit)=>props.available_doctors.find(d=>d.id===v.doctor_id)
function cancel(){
  if(!removing.value)return
  cancellation.expected=Date.parse(removing.value.starts_at)/1000
  cancellation.delete('/appointments/'+removing.value.id,{onFinish:()=>removing.value=undefined})
}
const date=(v:Visit)=>new Date(v.starts_at).toLocaleDateString(t('ar-PS-u-nu-latn','en-GB'),{weekday:'long',day:'numeric',month:'long',year:'numeric',timeZone:'Asia/Jerusalem'})
const clock=(value:string)=>new Date(value).toLocaleTimeString('en-GB',{hour:'2-digit',minute:'2-digit',timeZone:'Asia/Jerusalem'})
const place=(v:Visit)=>v.clinic?[v.clinic.name,v.clinic.city,v.clinic.address].filter(Boolean).join(' · '):t('حجز مباشر','Direct booking')
const success=computed(()=>({booked:t('تم تأكيد حجزك.','Booking confirmed.'),rescheduled:t('تم تعديل موعدك.','Appointment rescheduled.'),cancelled:t('تم إلغاء الموعد.','Appointment cancelled.')} as Record<string,string>)[page.props.flash?.success])
</script>
<template>
  <main class="wrap workspace visits">
    <div class="section-heading">
      <h1>{{t('مواعيدي','My appointments')}}</h1>
      <router-link class="btn" href="/appointments/new"><CalendarPlus :size="19"/>{{t('حجز موعد','Book appointment')}}</router-link>
    </div>
    <router-link class="textlink" href="/records">{{t('ملفي الطبي والوصفات','Health record and prescriptions')}}</router-link>
    <p v-if="consent.hasErrors" role="alert">{{t('تغيّر الموعد أو انتهت فترة المشاركة.','Appointment changed or sharing expired.')}}</p>
    <p v-else-if="consent.recentlySuccessful" role="status">{{t('تم تحديث إذن المشاركة','Sharing permission updated')}}</p>
    <p v-if="cancellation.hasErrors" role="alert">{{t('تغيّر هذا الموعد. راجع التفاصيل الحالية.','This appointment changed. Check the updated details.')}}</p>
    <p v-else-if="success" role="status">{{success}}</p>
    <div class="visit-tabs">
      <button v-for="(name,i) in [t('القادمة','Upcoming'),t('السابقة','Past'),t('الملغاة','Cancelled')]" :key="i" :aria-pressed="tab===i" @click="tab=i">{{name}} <small>{{groups[i].length}}</small></button>
    </div>
    <section class="blank" v-if="!groups[tab].length">
      <h3>{{[t('ما عندك مواعيد قادمة','No upcoming appointments'),t('لا توجد زيارات سابقة','No past visits'),t('لا توجد مواعيد ملغاة','No cancelled visits')][tab]}}</h3>
      <router-link class="textlink" href="/doctors" v-if="tab===0">{{t('تصفّح دليل الأطباء','Explore doctors')}} <ArrowUpRight :size="18"/></router-link>
    </section>
    <article v-for="(v,i) in groups[tab]" :key="v.id" :class="{next:tab===0 && i===0}">
      <div class="when">
        <div v-if="!tab&&!i" class="caption"><CalendarClock :size="19"/>{{t('موعدك التالي','Your next visit')}}</div>
        <strong dir="ltr">{{clock(v.starts_at)}}<small v-if="v.finishes_at"> – {{clock(v.finishes_at)}}</small></strong>
        <div>{{date(v)}}</div>
      </div>
      <div class="who">
        <p>{{specialty(v.doctor.speciality)}}</p>
        <h3><router-link v-if="doctor(v)" :href="'/doctors/'+v.doctor_id"><bdi>{{v.doctor.user.name}}</bdi></router-link><bdi v-else>{{v.doctor.user.name}}</bdi></h3>
        <button v-if="v.status==='scheduled' && Date.parse(v.starts_at)+86400000>now" class="textlink consent" @click="sharing=v;consent.clearErrors()"><ShieldCheck :size="17"/>{{v.shared_at?t('سحب موافقة المشاركة','Revoke sharing'):t('مشاركة الملف الطبي','Share health record')}}</button>
        <div class="location"><MapPin :size="17"/><bdi>{{place(v)}}</bdi></div>
      </div>
      <div v-if="future(v)" class="controls">
        <router-link class="btn" v-if="doctor(v)" :href="'/appointments/'+v.id+'/reschedule'">{{t('إعادة الجدولة','Reschedule')}}</router-link>
        <button @click="removing=v;cancellation.clearErrors()">{{t('إلغاء الموعد','Cancel appointment')}}</button>
      </div>
      <div v-else>{{v.status==='cancelled'?t('ملغى','Cancelled'):v.status==='completed'?t('مكتمل','Completed'):t('بانتظار تحديث الطبيب','Awaiting doctor update')}}
        <router-link v-if="v.status==='completed' && doctor(v)" class="textlink again" :href="'/appointments/new?doctor='+v.doctor_id">{{t('حجز جديد','Book again')}}</router-link>
      </div>
    </article>
    <p class="zone"><Clock3 :size="16"/>{{t('جميع الأوقات بتوقيت القدس','All times in Jerusalem time')}}</p>
    <modal-sheet v-if="sharing" :title="sharing.shared_at?t('سحب الموافقة؟','Revoke access?'):t('مشاركة الملف الكامل؟','Share full record?')" @close="sharing=undefined">
      <div class="fields">
        <strong>{{sharing.doctor.user.name}}</strong>
        <p>{{date(sharing)}} · {{clock(sharing.starts_at)}}</p>
        <p v-if="!sharing.shared_at">{{t('يشمل الإذن بياناتك الصحية وجميع التقارير والوصفات المعتمدة. يبدأ عند موعد الزيارة وينتهي بإتمامها أو بعد 24 ساعة، أيهما أقرب. يمكنك سحبه في أي وقت.','Access includes your health details and all finalized reports and prescriptions. It begins at this appointment and ends on completion or after 24 hours, whichever comes first. You can revoke it anytime.')}}</p>
        <p v-else>{{t('يُمنع فتح الملف مجددًا. يظل للطبيب حق قراءة تقاريره، وقد تبقى البيانات المفتوحة ظاهرة حتى دقيقة.','Further access is blocked. The doctor keeps their own reports. An open view may remain visible for up to one minute.')}}</p>
        <button class="btn" :disabled="consent.processing" @click="share">{{sharing.shared_at?t('تأكيد السحب','Confirm revocation'):t('أوافق لهذا الموعد فقط','Allow for this visit only')}}</button>
        <button @click="sharing=undefined">{{t('رجوع','Back')}}</button>
      </div>
    </modal-sheet>
    <modal-sheet v-if="removing" :title="t('إلغاء الموعد؟','Cancel appointment?')" @close="removing=undefined">
      <div class="fields">
        <strong>{{removing.doctor.user.name}}</strong>
        <p>{{date(removing)}} · {{clock(removing.starts_at)}}</p>
        <p>{{t('بعد الإلغاء يصبح الوقت متاحًا لحجز آخر.','Cancelling releases this time for another booking.')}}</p>
        <button class="btn" :disabled="cancellation.processing" @click="cancel">{{t('تأكيد الإلغاء','Confirm cancellation')}}</button>
        <button @click="removing=undefined">{{t('الاحتفاظ بالموعد','Keep appointment')}}</button>
      </div>
    </modal-sheet>
  </main>
</template>

<style scoped>
.visit-tabs,.zone,.location,.caption{display:flex;align-items:center;gap:9px}
.visit-tabs{gap:clamp(12px,4vw,48px);border-bottom:1px solid var(--line);margin:20px 0 28px}
.visit-tabs button{padding-block:15px;border-bottom:3px solid transparent;color:var(--muted)}
.visit-tabs button[aria-pressed=true]{color:var(--green);border-color:currentColor}
.visit-tabs small{margin-inline-start:4px}
article{display:grid;grid-template-columns:32% 1fr auto;gap:28px;align-items:center;padding:32px 0;border-bottom:1px solid var(--line);overflow-wrap:anywhere}
.when strong{display:inline-block;font-size:1.65rem;letter-spacing:-.04em;font-weight:500}
.when small{font-size:1rem;letter-spacing:0}
.who h3{font-size:1.4rem;margin:5px 0 12px}
.zone,.location,.who p{font-size:.93rem;color:var(--muted)}
.location svg{flex-shrink:0}
.consent{margin-bottom:10px;font-size:.9rem}
.zone{margin-top:24px}
.controls{display:grid;gap:10px}
.controls button{min-height:42px;padding:8px 16px;color:#913e2e}
.controls button:first-child:not(:only-child){border:1px solid #84ab98;color:var(--ink);border-radius:7px}
.controls button:hover{background:#e1ede5}
.next{background:#edf4eb;padding:0;padding-inline-end:28px;border:0;border-radius:12px;overflow:hidden;margin-bottom:10px;grid-template-columns:35% 1fr auto}

.next .when{background:var(--ink);color:white;padding:34px 26px;align-self:stretch}
.next strong{font-size:clamp(36px,4vw,56px);margin:14px 0 3px}
.caption,.next small{color:#c4e4d1}
.blank{padding:42px 28px;background:var(--cream);border-inline-start:3px solid #b39b70}
.blank h3{font-size:1.3rem;margin-bottom:12px}
@media(max-width:800px){
.visits article,.visits article.next{grid-template-columns:minmax(0,1fr);padding:0 0 22px;gap:18px;margin-bottom:22px}
.next .who,.next .controls{padding-inline:20px}
.next .when{padding:22px}
.controls{display:flex;align-items:center;flex-wrap:wrap}
.controls button{padding:8px;font-size:.9rem}
.visit-tabs{font-size:.9rem}
}
</style>
