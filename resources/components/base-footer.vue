<script setup lang="ts">
import { paused, toggleMotion } from '../utils/motion'
import { ArrowUp } from '@lucide/vue'
import { t, visitor, carePages, patientScreen, doctorScreen, deskScreen, accountScreen } from '../utils/site'
const page = usePage()
const carePage=computed(()=>patientScreen.value||doctorScreen.value||deskScreen.value||accountScreen.value||carePages.includes(page.component))
const landing = computed(()=>page.component==='marketing/index')
function openPrivacy(){
  const panel = document.querySelector<HTMLDetailsElement>('#record-access')
  if(!panel) return
  panel.open = true
  panel.querySelector('summary')?.focus({preventScroll:true})
  panel.scrollIntoView({block:'center',behavior:paused.value?'instant':'smooth'})
}
</script>
<template>
  <footer :class="{care:landing||carePage}">
    <div class="wrap">
      <div v-if="landing" class="closing">
        <h2>{{t('رعاية تبدأ بك،','Care that starts')}} <span>{{t('وتستمرّ معك.','and stays with you.')}}</span></h2>
        <care-trace/>
        <a class="top" href="#top" :aria-label="t('العودة للأعلى','Back to top')"><ArrowUp :size="20"/></a>
      </div>
      <div class="end">
        <brand-mark/>
        <div class="links" v-if="landing || !visitor">
          <a v-if="landing" href="#top">{{t('الرئيسية','Home')}}</a>
          <a v-else href="/#search">{{t('ابحث عن طبيب','Find a doctor')}}</a>
          <a href="/#specialties">{{t('التخصصات','Specialties')}}</a>
          <a href="/#how">{{t('كيف نعمل؟','How it works')}}</a>
          <a v-if="landing" href="#why">{{t('لماذا Medora؟','Why Medora?')}}</a>
          <a href="/#doctors">{{t('للأطباء','For doctors')}}</a>
          <a href="/#faq">{{t('الأسئلة الشائعة','FAQ')}}</a>
        </div>
        <div v-else-if="carePage" class="links">
          <template v-if="visitor.role==='doctor'">
            <router-link v-if="page.props.doctor_approved" href="/appointments">{{t('لوحة الطبيب','Doctor dashboard')}}</router-link>
            <router-link href="/verification">{{t('الاعتماد','Verification')}}</router-link>
            <router-link href="/notifications">{{t('الإشعارات','Notifications')}}</router-link>
          </template>
          <router-link v-else-if="visitor.role==='staff'" href="/desk">{{t('إدارة العيادة','Clinic desk')}}</router-link>
          <a v-else-if="visitor.role==='admin'" href="/admin">{{t('لوحة الإدارة','Admin panel')}}</a>
          <router-link v-else href="/doctors">{{t('دليل الأطباء','Doctors')}}</router-link>
          <template v-if="visitor.role==='patient'">
            <router-link href="/dashboard">{{t('لوحتي','Dashboard')}}</router-link>
            <router-link href="/appointments">{{t('مواعيدي','Appointments')}}</router-link>
            <router-link href="/records">{{t('ملفي الطبي','Health record')}}</router-link>
          </template>
          <router-link href="/profile">{{t('ملفي الشخصي','My profile')}}</router-link>
        </div>
        <router-link v-else href="/profile">{{t('ملفي الشخصي','My profile')}}</router-link>
        <a v-if="!landing && !carePage" class="top" href="#top" :aria-label="t('العودة للأعلى','Back to top')"><ArrowUp :size="20"/></a>
      </div>
      <div class="fine">
        <small dir="ltr">© {{ new Date().getFullYear() }} Medora</small>
        <template v-if="landing">
          <button @click="openPrivacy" aria-controls="record-access">{{t('خصوصية الملف الطبي','Medical record privacy')}}</button>
          <button class="motion" @click="toggleMotion">{{paused?t('تشغيل الحركة','Enable motion'):t('إيقاف الحركة','Pause motion')}}</button>
        </template>
        <small v-else>{{t('تُعرض المواعيد بتوقيت القدس','All appointments use Jerusalem time')}}</small>
        <button v-if="carePage" @click="toggleMotion">{{paused?t('تشغيل الحركة','Enable motion'):t('إيقاف الحركة','Pause motion')}}</button>
      </div>
    </div>
  </footer>
</template>
<style scoped>
.end,.links,.fine{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:var(--space-6)}
.end{padding-block:42px}
.fine{border-top:1px solid #ffffff35;padding-block:22px;color:#d2e4d8}
a:hover{color:var(--seafoam)}
.top{border:1px solid #ffffff50;padding:12px;border-radius:var(--radius)}
@media(max-width:820px){.links{order:3;width:100%;justify-content:start;font-size:.92rem}.fine{gap:8px}.end{padding-block:28px}}
.care{background:var(--brand-navy);border-radius:26px 26px 0 0;border-top:3px solid #6678ed;--petal:#879aff}
.care .end{padding-block:42px 28px}
.care .fine{padding-block:14px 26px;color:#e0e6ff;font-size:.95rem}
.care small{font-size:inherit}
.care button,.care .links a{display:inline-flex;align-items:center;min-height:44px;position:relative}
.care button:hover{color:var(--seafoam)}
.care :is(button,.links a)::after{content:"";position:absolute;bottom:5px;inset-inline:0;height:1px;background:currentColor;transform:scaleX(0);transition:transform .32s}
.care :is(button,.links a):hover::after{transform:scaleX(1)}
@media(max-width:820px){
  .care{border-radius:24px 24px 0 0}
  .care .end,.care .links{justify-content:center}
  .care .end{padding:38px 0 20px;gap:15px}
  .care .links{gap:0 20px}
  .care .fine{flex-direction:column;gap:0;padding:20px 0}
  .care small{margin-bottom:6px}
}
.closing{display:flex;align-items:center;gap:4%;padding-block:38px 25px;border-bottom:1px solid #ffffff30}
.closing h2{font-size:clamp(22px,3vw,44px);line-height:1.35;text-wrap:balance}
.closing span,.closing .thread{color:var(--seafoam)}
.closing .thread{width:24%;margin-inline-start:auto}
.closing .top{border-radius:50%;margin-inline-start:auto}
@media(max-width:660px){.closing .thread{display:none}.closing h2 span{display:block}}
</style>
