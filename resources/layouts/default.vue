<script setup lang="ts">
import { usePage } from '@inertiajs/vue3'
import { paused } from '../utils/motion'
import '../css/patient.css'
import '../css/doctor.css'
import '../css/workspace.css'
import { t, studioPages, patientScreen, doctorScreen, deskScreen, accountScreen, carePages } from '../utils/site'
const page=usePage()
const workspace=computed(()=>patientScreen.value||doctorScreen.value||deskScreen.value||accountScreen.value||carePages.includes(page.component))
const standalone=computed(()=>page.component==='auth/account')
function focusMain() {
  const main = document.querySelector('main')
  if (!main) return
  main.tabIndex = -1
  main.focus()
}
watchEffect(()=>{
  const path=page.url.split(/[?#]/)[0]
  const title:Record<string,string>={
    '/':t('احجز موعدًا طبيًا','Find a doctor and book a visit'),'/dashboard':t('لوحتي','Dashboard'),'/login':t('تسجيل الدخول','Sign in'),'/register':t('إنشاء حساب','Create account'),
    '/appointments/new':t('حجز موعد','Book appointment'),'/appointments':t('المواعيد','Appointments'),
    '/doctors':t('دليل الأطباء','Doctors'),'/profile':t('ملفي الشخصي','My profile'),'/records':t('ملفي الطبي','Health record'),
    '/notifications':t('الإشعارات','Notifications'),'/verification':t('اعتماد الطبيب','Verification')
  }
  const fallback=page.component==='doctors/show'?t('ملف الطبيب','Doctor profile')
    :page.component==='appointments/booking'?t('إعادة جدولة الموعد','Reschedule appointment')
    :t('حجز المواعيد الطبية','Doctor appointments')
  const doctorTitle = page.component === 'appointments/doctor' ? t('لوحة الطبيب','Doctor dashboard')
    : page.component === 'records/visit' ? t('تقرير الزيارة','Visit report') : undefined
  const deskTitle = page.component === 'desk/booking'
    ? (page.props.visit ? t('تعديل موعد','Reschedule visit') : t('حجز موعد','Book appointment'))
    : deskScreen.value ? t('إدارة العيادة','Clinic desk') : undefined
  document.title=(deskTitle||doctorTitle||title[path]||fallback)+' | Medora'
})
</script>
<template>
  <div id="top" :class="{still:paused,'patient-area':patientScreen,'doctor-area':doctorScreen,studio:workspace||studioPages.includes(page.component),'workspace-shell':workspace}" class="relative flex min-h-screen flex-col">
    <a v-if="!standalone" class="skip-link" href="#page-content" @click.prevent="focusMain">{{t('انتقل إلى المحتوى','Skip to content')}}</a>
    <base-header v-if="!standalone"/>
    <slot/>
    <base-footer v-if="!standalone"/>
  </div>
</template>
