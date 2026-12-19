<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3'
import { Building2, CalendarDays, CalendarPlus, Check, ChevronLeft, ChevronRight, ClipboardList, Clock3, MapPin, RefreshCw, Search, Settings2, UserPlus, Users } from '@lucide/vue'
import { t } from '../../utils/site'
import './desk.css'

type Visit = {
  id: number; time: string; expected: number; doctor: string; doctor_id: number
  patient: string; status: 'scheduled' | 'completed' | 'cancelled'; arrived: boolean
}
type Staff = { id: number; name: string; role: 'manager' | 'reception'; email: string; active: boolean }
type Branch = { id: number; name: string; city: string | null; address: string | null; phone: string | null; is_active: boolean }
type DeskEvent = { id: number; action: string; name: string | null; target: string | null; appointment_id: number | null; created_at: string }
const props = defineProps<{
  branches: { id: number; name: string }[]; branch: Branch | null; manager: boolean
  date: string; today: string; doctors: { id: number; name: string }[]; visits: Visit[]; team: Staff[]; events: DeskEvent[]
}>()

const page = usePage()
const url = computed(() => '/desk/' + props.branch?.id)
const tab = ref(0)
const query = ref('')
const doctor = ref(0)
const status = ref('')
const refreshing = ref(false)
const pending = ref<{ title: string; detail: string; run: () => void }>()
const notice = ref('')
const error = ref('')
const now = ref(Date.now() / 1000)
const timer = window.setInterval(() => { now.value = Date.now() / 1000 }, 15000)
onUnmounted(() => clearInterval(timer))

const branchDetails = () => ({
  name: props.branch?.name ?? '',
  phone: props.branch?.phone ?? '',
  city: props.branch?.city ?? '',
  address: props.branch?.address ?? '',
})
const details = useForm(branchDetails())
const assign = useForm({ email: '' })
const action = useForm({ action: '', expected: 0 })

const tabs = computed(() => [
  { name: t('الاستقبال','Reception'), icon: CalendarDays },
  { name: t('الفريق','Team'), icon: Users },
  { name: t('بيانات الفرع','Branch details'), icon: Settings2 },
  { name: t('سجل الإجراءات','Activity log'), icon: ClipboardList },
])
const stateLabels = computed(() => ({
  waiting: t('بانتظار الوصول','Expected'), arrived: t('وصل','Checked in'),
  completed: t('مكتمل','Completed'), cancelled: t('ملغى','Cancelled'),
}))
const eventNames = computed<Record<string,string>>(() => ({
  arrive: t('تسجيل وصول','Check-in'), book: t('حجز','Booking'), cancel: t('إلغاء','Cancellation'),
  move: t('تعديل موعد','Reschedule'), assign: t('ربط موظف','Assign staff'),
  suspend: t('إيقاف موظف','Suspend staff'), settings: t('تحديث الفرع','Branch update'),
}))

function state(visit: Visit) {
  if (visit.status !== 'scheduled') return visit.status
  return visit.arrived ? 'arrived' : 'waiting'
}
const counts = computed(() => {
  const totals = { waiting: 0, arrived: 0, completed: 0 }
  for (const visit of props.visits) {
    const key = state(visit)
    if (key !== 'cancelled') totals[key]++
  }
  return totals
})
const filtered = computed(() => props.visits.filter(visit =>
  (!doctor.value || visit.doctor_id === doctor.value)
  && (!status.value || state(visit) === status.value)
  && [visit.patient, visit.doctor, '#' + visit.id].join(' ').toLocaleLowerCase().includes(query.value.trim().toLocaleLowerCase())
))
const doctorOptions = computed(() => new Map([
  ...props.visits.map(visit => [visit.doctor_id, visit.doctor] as const),
  ...props.doctors.map(doctor => [doctor.id, doctor.name] as const),
]))
const canBook = computed(() => props.branch?.is_active && props.doctors.length > 0)
const bookingNotice = computed(() => {
  if (page.props.flash?.success === 'desk-booked') return t('تم الحجز وإضافته إلى جدول الفرع.','Appointment booked and added to the branch schedule.')
  if (page.props.flash?.success === 'desk-rescheduled') return t('تم حفظ الموعد الجديد.','Appointment rescheduled.')
  return ''
})
function dateLabel(value: string) {
  return new Date(value + 'T12:00:00').toLocaleDateString(t('ar-PS-u-nu-latn','en-GB'), { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
}
function navigate(path: string, date: string) {
  if (details.isDirty && !window.confirm(t('مغادرة الصفحة بدون حفظ بيانات الفرع؟','Leave without saving changes to branch details?'))) return
  router.get(path, { date })
}
function moveDay(offset: number) {
  const date = new Date(props.date + 'T12:00:00')
  date.setDate(date.getDate() + offset)
  navigate(url.value, date.toLocaleDateString('sv-SE'))
}
function changeBranch(event: Event) {
  const field = event.target as HTMLSelectElement
  const branch = field.value
  field.value = String(props.branch?.id)
  navigate('/desk/' + branch, props.date)
}
function refresh() {
  router.reload({ onStart: () => { refreshing.value = true }, onFinish: () => { refreshing.value = false } })
}
function bookingUrl(id?: number) {
  const search = new URLSearchParams({ date: props.date })
  if (!id && props.doctors.some(item => item.id === doctor.value)) search.set('doctor', String(doctor.value))
  return url.value + '/book' + (id ? '/' + id : '') + '?' + search
}
function resetFeedback() {
  notice.value = error.value = ''
}
function actionOptions(onSuccess: () => void) {
  return {
    preserveScroll: true,
    onStart: resetFeedback,
    onSuccess,
    onError: () => { error.value = t('تغيّرت البيانات أو تعذّر الحفظ. حدّث الجدول وحاول مجددًا.','The details changed or could not be saved. Refresh and try again.') },
    onFinish: () => { pending.value = undefined },
  }
}
function changeVisit(visit: Visit, command: 'arrive' | 'cancel') {
  const arrival = command === 'arrive'
  pending.value = {
    title: arrival ? t('تأكيد وصول المريض؟','Confirm patient check-in?') : t('إلغاء الموعد؟','Cancel appointment?'),
    detail: [visit.patient, visit.doctor, visit.time].join(' · '),
    run: () => {
      action.expected = visit.expected
      action.action = command
      action.patch(url.value + '/visits/' + visit.id, actionOptions(() => {
        notice.value = arrival ? t('تم تسجيل وصول المريض.','Patient checked in.') : t('تم إلغاء الموعد.','Appointment cancelled.')
      }))
    },
  }
}
function suspend(member: Staff) {
  pending.value = {
    title: t('إيقاف الوصول لهذا الفرع؟','Suspend access to this branch?'),
    detail: member.name,
    run: () => action.patch(url.value + '/team/' + member.id, actionOptions(() => {
      notice.value = t('تم إيقاف وصول الموظف إلى هذا الفرع.','Staff access to this branch was suspended.')
    })),
  }
}
function addStaff() {
  resetFeedback()
  assign.post(url.value + '/team', {
    preserveScroll: true,
    onSuccess: () => {
      assign.reset()
      notice.value = t('تم ربط موظف الاستقبال.','Receptionist assigned.')
    },
  })
}
function saveDetails() {
  details.put(url.value + '/settings', actionOptions(() => {
    details.defaults(branchDetails()).reset()
    notice.value = t('تم حفظ بيانات الفرع.','Branch details saved.')
  }))
}
watch(tab, resetFeedback)
</script>

<template>
  <main class="wrap clinic-desk">
    <section v-if="!branch" class="desk-empty">
      <Building2 :size="34"/>
      <h1>{{t('إدارة العيادة','Clinic desk')}}</h1>
      <p>{{t('ليس لديك فرع مفعّل. تواصل مع إدارة المنصة لربط حسابك.','No active assignment. Contact the platform administrator.')}}</p>
    </section>
    <template v-else>
      <section class="branch-hero">
        <div>
          <div class="desk-role"><Building2 :size="18"/>{{manager?t('مدير الفرع','Branch manager'):t('موظف استقبال','Receptionist')}}</div>
          <h1><bdi>{{branch.name}}</bdi></h1>
          <p v-if="branch.city"><MapPin :size="17"/><bdi>{{branch.city}}</bdi></p>
        </div>
        <label v-if="branches.length>1" class="branch-control">
          {{t('الفرع','Branch')}}
          <select :value="branch.id" @change="changeBranch">
            <option v-for="item in branches" :key="item.id" :value="item.id">{{item.name}}</option>
          </select>
        </label>
      </section>

      <div v-if="manager" class="desk-tabs" role="group" :aria-label="t('أقسام إدارة الفرع','Branch desk sections')">
        <button v-for="(item,i) in tabs" :key="item.name" :aria-pressed="tab===i" @click="tab=i"><component :is="item.icon" :size="17"/>{{item.name}}</button>
      </div>
      <p v-if="error" class="desk-feedback" role="alert">{{error}}</p>
      <p v-else-if="notice || (!tab && bookingNotice)" class="desk-feedback" role="status">{{notice || bookingNotice}}</p>

      <section v-if="!tab" class="desk-schedule" aria-labelledby="desk-schedule-title">
        <div class="desk-heading">
          <div>
            <h2 id="desk-schedule-title">{{t('جدول الزيارات','Visit schedule')}}</h2>
            <p>{{dateLabel(date)}}</p>
          </div>
          <router-link v-if="canBook" class="btn" :href="bookingUrl()"><CalendarPlus :size="18"/>{{t('حجز موعد','Book appointment')}}</router-link>
        </div>

        <div class="desk-overview">
          <div class="day-tools">
            <button type="button" :aria-label="t('اليوم السابق','Previous day')" @click="moveDay(-1)"><ChevronLeft class="arrow" :size="19"/></button>
            <input type="date" :value="date" :aria-label="t('تاريخ الجدول','Schedule date')" @change="($event.target as HTMLInputElement).value && navigate(url,($event.target as HTMLInputElement).value)">
            <button type="button" :aria-label="t('اليوم التالي','Next day')" @click="moveDay(1)"><ChevronRight class="arrow" :size="19"/></button>
            <button v-if="date!==today" class="desk-today" @click="navigate(url,today)">{{t('اليوم','Today')}}</button>
          </div>
          <div class="desk-counts" role="group" :aria-label="t('تصفية حسب حالة الموعد','Filter by appointment status')">
            <button v-for="(count,key) in counts" :key="key" :aria-pressed="status===key" @click="status=status===key?'':key"><strong>{{count}}</strong>{{stateLabels[key]}}</button>
          </div>
        </div>

        <p v-if="!canBook" class="desk-feedback" role="status">{{t('الحجز غير متاح. تحقق من تفعيل الفرع وربط أطباء معتمدين.','Booking unavailable. Check branch activation and approved doctors.')}}</p>
        <div class="desk-filters">
          <label class="desk-search"><Search :size="18"/><input type="search" v-model="query" :placeholder="t('اسم المريض أو رقم الموعد','Patient name or visit number')" :aria-label="t('بحث في جدول الزيارات','Search visit schedule')"></label>
          <select v-model="doctor" :aria-label="t('الطبيب','Doctor')"><option :value="0">{{t('كل الأطباء','All doctors')}}</option><option v-for="[id,name] in doctorOptions" :key="id" :value="id">{{name}}</option></select>
          <select v-model="status" :aria-label="t('حالة الموعد','Visit status')"><option value="">{{t('كل الحالات','All statuses')}}</option><option v-for="(label,key) in stateLabels" :key="key" :value="key">{{label}}</option></select>
          <button class="textlink" :disabled="refreshing" @click="refresh"><RefreshCw :size="16" :class="{refreshing}"/>{{refreshing?t('جارٍ التحديث…','Refreshing…'):t('تحديث','Refresh')}}</button>
        </div>

        <div v-if="!filtered.length" class="desk-empty">
          <CalendarDays :size="28"/>
          <p>{{query || doctor || status?t('لا توجد مواعيد تطابق البحث.','No matching appointments.'):t('لا توجد مواعيد لهذا اليوم.','No appointments for this date.')}}</p>
          <button v-if="query || doctor || status" class="textlink" @click="query='';doctor=0;status=''">{{t('مسح التصفية','Clear filters')}}</button>
        </div>
        <article v-for="visit in filtered" :key="visit.id" class="desk-visit">
          <div class="visit-time"><strong dir="ltr">{{visit.time}}</strong><small dir="ltr">#{{visit.id}}</small></div>
          <div><strong><bdi>{{visit.patient}}</bdi></strong><small>{{t('الطبيب','Doctor')}} · <bdi>{{visit.doctor}}</bdi></small></div>
          <span class="desk-state" :class="state(visit)">{{stateLabels[state(visit)]}}</span>
          <div class="desk-actions" v-if="visit.status==='scheduled' && !visit.arrived">
            <button v-if="date===today" class="desk-arrival" @click="changeVisit(visit,'arrive')"><Check :size="16"/>{{t('تسجيل وصول','Check in')}}</button>
            <template v-if="visit.expected>now">
              <router-link v-if="canBook && doctors.some(item=>item.id===visit.doctor_id)" :href="bookingUrl(visit.id)" class="textlink">{{t('تعديل','Reschedule')}}</router-link>
              <button class="desk-danger" @click="changeVisit(visit,'cancel')">{{t('إلغاء','Cancel')}}</button>
            </template>
          </div>
        </article>
        <small class="desk-zone"><Clock3 :size="16"/>{{t('الأوقات بتوقيت القدس. الحجز متاح للمريض المسجّل فقط.','Jerusalem time. Booking requires a registered patient.')}}</small>
      </section>

      <section v-else-if="manager && tab===1" class="desk-section">
        <h2>{{t('فريق الفرع','Branch team')}}</h2>
        <form class="fields desk-invite" @submit.prevent="addStaff">
          <p>{{t('اربط حساب موظف أنشأته إدارة المنصة ليتمكن من العمل في استقبال هذا الفرع.','Assign an existing staff account to reception at this branch.')}}</p>
          <label>{{t('بريد الموظف','Staff email')}}<input type="email" dir="ltr" required maxlength="255" placeholder="name@example.com" v-model.trim="assign.email"></label>
          <button class="btn" :disabled="assign.processing"><UserPlus :size="18"/>{{t('ربط موظف استقبال','Assign receptionist')}}</button>
          <p role="alert" v-if="assign.hasErrors">{{t('الحساب غير متاح أو مرتبط مسبقًا. لتفعيل حساب موقوف تواصل مع إدارة المنصة.','Unavailable or already assigned. Contact the administrator to restore suspended access.')}}</p>
        </form>
        <article class="desk-member" v-for="member in team" :key="member.id">
          <div><strong><bdi>{{member.name}}</bdi></strong><small><bdi>{{member.email}}</bdi></small></div>
          <span>{{member.role==='manager'?t('مدير الفرع','Branch manager'):t('استقبال','Reception')}}</span>
          <span v-if="!member.active" class="desk-state cancelled">{{t('موقوف','Suspended')}}</span>
          <button v-else-if="member.role==='reception'" class="desk-danger" @click="suspend(member)">{{t('إيقاف الوصول','Suspend access')}}</button>
        </article>
      </section>

      <section v-else-if="manager && tab===2" class="desk-section">
        <h2>{{t('بيانات الفرع','Branch details')}}</h2>
        <form class="fields desk-settings" @submit.prevent="saveDetails">
          <label>{{t('اسم الفرع','Branch name')}}<input v-model="details.name" required maxlength="255"></label>
          <label>{{t('المدينة','City')}}<input v-model="details.city" maxlength="255"></label>
          <label>{{t('العنوان','Address')}}<input v-model="details.address" maxlength="255"></label>
          <label>{{t('الهاتف','Phone')}}<input type="tel" dir="ltr" v-model="details.phone" maxlength="32"></label>
          <button class="btn" :disabled="details.processing">{{t('حفظ البيانات','Save details')}}</button>
        </form>
      </section>

      <section v-else-if="manager" class="desk-section">
        <h2>{{t('آخر 30 إجراء في لوحة الفرع','Last 30 branch desk actions')}}</h2>
        <p v-if="!events.length">{{t('لا توجد إجراءات مسجلة.','No activity yet.')}}</p>
        <article class="desk-member" v-for="event in events" :key="event.id">
          <div><strong><bdi>{{event.name || '—'}}</bdi></strong><small dir="ltr">{{event.created_at}}</small></div>
          <span>{{eventNames[event.action] || event.action}}</span>
          <bdi>{{event.appointment_id?'#'+event.appointment_id:event.target || ''}}</bdi>
        </article>
      </section>
      <modal-sheet v-if="pending" :title="pending.title" @close="pending=undefined">
        <div class="fields"><p dir="auto">{{pending.detail}}</p><button class="btn" :disabled="action.processing" @click="pending.run()">{{t('تأكيد','Confirm')}}</button><button @click="pending=undefined">{{t('رجوع','Back')}}</button></div>
      </modal-sheet>
    </template>
  </main>
</template>
