<script setup lang="ts">
import { t, message, specialty } from '../utils/site'
type Clinic = { id: number; name: string; city: string | null; address: string | null }
type Doctor = { id:number; user:{name:string}; speciality:string; practices_exists:boolean; bookable_clinics:Clinic[] }
const props = defineProps<{ doctor?: Doctor; visit?: {id:number;clinic_id:number|null;starts_at:string} }>()
const emit = defineEmits(['close'])
const doctors = computed(() => (usePage().props.available_doctors ?? []) as Doctor[])
const form = useForm({expected:props.visit?Date.parse(props.visit.starts_at)/1000:null,doctor_id:props.doctor?.id || '',clinic_id:'' as number | '',date:'',time:''})
const selected = computed(() => props.doctor ?? doctors.value.find(d=>d.id===form.doctor_id))
const clinics = computed(() => selected.value?.bookable_clinics ?? [])
const unavailable = computed(() => selected.value?.practices_exists && !clinics.value.length)
watch(selected, () => {
  form.clinic_id = clinics.value.find(c=>c.id===props.visit?.clinic_id)?.id ?? (clinics.value.length === 1 ? clinics.value[0].id : '')
  form.clearErrors()
}, { immediate:true })
const slots = ref<string[]>([])
const loading = ref(false)
const failed = ref(false)
const duration = ref(30)
const refresh = ref(0)
const ready = computed(()=>!!form.doctor_id && !!form.date && (!selected.value?.practices_exists || !!form.clinic_id))
watch(()=>[form.doctor_id,form.clinic_id,form.date,refresh.value],async (_,__,cleanup)=>{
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
    }
  }catch{
    if(!controller.signal.aborted) failed.value=true
  }finally{
    if(!controller.signal.aborted) loading.value=false
  }
})
const tomorrow = new Date(new Date().toLocaleDateString('sv-SE',{timeZone:'Asia/Jerusalem'})+'T12:00:00')
tomorrow.setDate(tomorrow.getDate()+1)
const minimum = tomorrow.toLocaleDateString('sv-SE')
function submit(){
  const options={onSuccess:()=>emit('close'),onError:()=>refresh.value++}
  if(props.visit) form.patch('/appointments/'+props.visit.id,options)
  else form.post('/appointments',options)
}
</script>
<template>
  <modal-sheet :title="visit?t('إعادة جدولة الموعد','Reschedule appointment'):t('حجز موعد','Book appointment')" @close="emit('close')">
    <form class="fields" @submit.prevent="submit">
      <strong v-if="doctor"><bdi>{{doctor.user.name}}</bdi></strong>
      <label v-else>{{ t('الطبيب','Doctor') }}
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
          <option v-for="clinic in clinics" :key="clinic.id" :value="clinic.id">{{ [clinic.name,clinic.city,clinic.address].filter(Boolean).join(' · ') }}</option>
        </select>
      </label>
      <label>{{t('التاريخ','Date')}}<input type="date" required :min="minimum" v-model="form.date"></label>
      <div v-if="ready && form.date>=minimum" aria-live="polite">
        <p v-if="loading">{{t('جارٍ تحميل الأوقات…','Loading times…')}}</p>
        <button v-else-if="failed" type="button" @click="refresh++">{{t('تعذّر التحميل. حاول مجددًا','Unable to load. Retry')}}</button>
        <p v-else-if="!slots.length">{{t('لا توجد أوقات متاحة. اختر تاريخًا آخر.','No openings. Choose another date.')}}</p>
        <fieldset v-else>
          <legend>{{t('توقيت القدس','Jerusalem time')}} · {{duration}} {{t('دقيقة','min')}}</legend>
          <div class="openings" dir="ltr">
            <button type="button" v-for="time in slots" :key="time" :aria-pressed="form.time===time" @click="form.time=time;form.clearErrors()">{{time}}</button>
          </div>
        </fieldset>
      </div>
      <p v-if="form.hasErrors" role="alert">{{form.errors.expected?t('تغيّر الموعد. أغلق النافذة وراجع مواعيدك.','Visit changed. Close and review your appointments.'):message(form.errors)}}</p>
      <button class="btn" :disabled="form.processing || unavailable || !form.time">{{ visit?t('تأكيد التعديل','Confirm change'):t('تأكيد الحجز','Confirm appointment') }}</button>
    </form>
  </modal-sheet>
</template>

<style scoped>
.openings{display:grid;grid-template-columns:repeat(auto-fit,minmax(64px,1fr));gap:7px;margin-top:12px;max-height:205px;overflow:auto;padding:4px}
.openings button{border:1px solid #bfd4c8;border-radius:5px;padding:9px 0;font-variant-numeric:tabular-nums}
.openings button:hover,.openings button[aria-pressed=true]{background:var(--ink);color:white}
</style>
