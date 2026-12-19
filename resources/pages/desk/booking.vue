<script setup lang="ts">
import { ArrowLeft, CalendarCheck, CalendarDays, Clock3, MapPin, RefreshCw, Stethoscope } from '@lucide/vue'
import { useForm } from '@inertiajs/vue3'
import { specialty, t } from '../../utils/site'
import './desk.css'

type Doctor = { id: number; name: string; speciality: string }
const props = defineProps<{
  branch: { id: number; name: string }; date: string; today: string; doctors: Doctor[]; selected: number
  visit: { id: number; doctor_id: number; date: string; time: string; patient: string; expected: number } | null
}>()

const url = '/desk/' + props.branch.id
const schedule = url + '?date=' + encodeURIComponent(props.date)
const preferredDoctor = props.doctors.find(doctor => doctor.id === props.selected)
const requestedDate = props.visit?.date ?? props.date
const form = useForm({
  doctor_id: props.visit?.doctor_id ?? preferredDoctor?.id ?? props.doctors[0]?.id,
  email: '',
  expected: props.visit?.expected,
  date: requestedDate < props.today ? props.today : requestedDate,
  time: '',
})

const selectedDoctor = computed(() => props.doctors.find(doctor => doctor.id === form.doctor_id))
const slots = ref<string[]>([])
const duration = ref(0)
const loading = ref(false)
const failed = ref(false)
const retry = ref(0)

function dateLabel(date: string) {
  if (!date) return t('اختر التاريخ','Choose a date')
  return new Date(date + 'T12:00:00').toLocaleDateString(t('ar-PS-u-nu-latn','en-GB'), {
    weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
  })
}

watch(() => [form.doctor_id, form.date, retry.value], async (_, __, cleanup) => {
  slots.value = []
  form.time = ''
  loading.value = failed.value = false
  if (!form.doctor_id || !form.date || form.date < props.today) return

  const controller = new AbortController()
  cleanup(() => controller.abort())
  loading.value = true
  const query = new URLSearchParams({ doctor_id: String(form.doctor_id), date: form.date })
  if (props.visit) query.set('visit_id', String(props.visit.id))

  try {
    const response = await fetch(url + '/slots?' + query, {
      signal: controller.signal,
      headers: { Accept: 'application/json' },
    })
    if (!response.ok) throw new Error('Times unavailable')
    const result = await response.json()
    if (!controller.signal.aborted) {
      slots.value = result.slots
      duration.value = result.duration
    }
  } catch {
    if (!controller.signal.aborted) failed.value = true
  } finally {
    if (!controller.signal.aborted) loading.value = false
  }
}, { immediate: true })

function save() {
  if (form.processing || loading.value || !slots.value.includes(form.time)) return
  const options = {
    preserveScroll: true,
    onError: (errors: Record<string, string>) => {
      if (errors.time) retry.value++
    },
  }
  if (props.visit) form.put(url + '/book/' + props.visit.id, options)
  else form.post(url + '/book', options)
}
</script>

<template>
  <main class="wrap desk-booking-page">
    <router-link :href="schedule" class="textlink"><ArrowLeft class="arrow" :size="17"/>{{t('العودة إلى جدول الفرع','Back to branch schedule')}}</router-link>
    <header class="booking-heading">
      <h1>{{visit?t('تعديل موعد','Reschedule visit'):t('حجز موعد','Book appointment')}}</h1>
      <p><MapPin :size="17"/><bdi>{{branch.name}}</bdi></p>
    </header>
    <p v-if="!doctors.length">{{t('الحجز غير متاح لهذا الفرع حاليًا.','Booking is currently unavailable at this branch.')}}</p>
    <form v-else class="booking-grid" @submit.prevent="save">
      <section class="booking-form">
        <h2>{{t('بيانات الموعد','Appointment details')}}</h2>
        <div class="fields">
          <label v-if="!visit">{{t('بريد المريض المسجّل','Registered patient email')}}<input type="email" dir="ltr" v-model.trim="form.email" required maxlength="255" autocomplete="off" placeholder="name@example.com" @input="form.clearErrors('email')"></label>
          <p v-if="form.errors.email" role="alert">{{t('تحقق من البريد المسجّل للمريض.','Check the registered patient email.')}}</p>
          <div class="pair">
            <label>{{t('الطبيب','Doctor')}}
              <select v-model="form.doctor_id" :disabled="!!visit" required>
                <option v-for="item in doctors" :value="item.id" :key="item.id">{{item.name}} · {{specialty(item.speciality)}}</option>
              </select>
            </label>
            <label>{{t('التاريخ','Date')}}<input type="date" :min="today" v-model="form.date" required></label>
          </div>
          <div aria-live="polite">
            <p v-if="loading">{{t('جارٍ تحميل الأوقات…','Loading available times…')}}</p>
            <button v-else-if="failed" class="textlink" type="button" @click="retry++"><RefreshCw :size="16"/>{{t('تعذّر تحميل الأوقات. حاول مجددًا.','Unable to load times. Try again.')}}</button>
            <p v-else-if="!slots.length">{{t('لا يوجد وقت متاح. جرّب يومًا آخر.','No openings. Try another day.')}}</p>
            <fieldset v-else>
              <legend>{{t('الأوقات المتاحة','Available times')}} <small>{{t('توقيت القدس','Jerusalem time')}}</small></legend>
              <div dir="ltr" class="booking-times">
                <button v-for="time in slots" :key="time" type="button" :aria-pressed="form.time===time" @click="form.time=time;form.clearErrors('time')">{{time}}</button>
              </div>
            </fieldset>
          </div>
        </div>
      </section>

      <aside class="booking-summary">
        <h2>{{t('ملخّص الموعد','Appointment summary')}}</h2>
        <div v-if="visit" class="booking-current">
          <strong><bdi>{{visit.patient}}</bdi></strong>
          <p>{{t('الموعد الحالي','Current appointment')}} · {{dateLabel(visit.date)}} · <bdi>{{visit.time}}</bdi></p>
        </div>
        <div class="booking-meta" aria-live="polite">
          <div><Stethoscope :size="18"/><bdi>{{selectedDoctor?.name}}</bdi></div>
          <div><CalendarDays :size="18"/>{{dateLabel(form.date)}}</div>
          <div><Clock3 :size="18"/><bdi>{{form.time || t('اختَر وقتًا','Choose a time')}}</bdi><span v-if="form.time">· {{duration}} {{t('دقيقة','minutes')}}</span></div>
        </div>
        <p v-if="form.hasErrors && !form.errors.email" role="alert">{{t('تغيّر الموعد أو لم يعد الوقت متاحًا. راجع الجدول.','Appointment changed or time unavailable. Review the schedule.')}}</p>
        <button class="btn" :disabled="!form.time || form.processing"><CalendarCheck :size="18"/>{{form.processing?t('جارٍ الحفظ…','Saving…'):visit?t('حفظ التعديل','Save change'):t('تأكيد الحجز','Confirm booking')}}</button>
      </aside>
    </form>
  </main>
</template>
