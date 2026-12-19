<script setup lang="ts">
import { ArrowLeft, BadgeCheck, CalendarDays, GraduationCap, MapPin, ArrowRight } from '@lucide/vue'
import { specialty,t,visitor } from '../../utils/site'
import './directory.css'
const page=usePage()
const doctor=computed(()=>page.props.doctor)
const directory=computed(()=>'/doctors'+new URL(page.url,location.origin).search)
const booking=computed(()=>'/appointments/new?doctor='+doctor.value.id)
</script>
<template>
  <main class="directory wrap physician">
    <router-link :href="directory" class="textlink"><ArrowLeft class="arrow" :size="18"/>{{t('دليل الأطباء','All doctors')}}</router-link>
    <section class="banner">
      <doctor-symbol :specialty="doctor.speciality" :photo="doctor.profile_photo_url"/>
      <div>
        <p class="verified"><BadgeCheck :size="19"/>{{t('طبيب معتمد','Verified doctor')}}</p>
        <h1><bdi>{{doctor.user.name}}</bdi></h1>
        <p>{{specialty(doctor.speciality)}}</p>
      </div>
      <router-link v-if="visitor.role==='patient' && (!doctor.practices_exists||doctor.bookable_clinics.length)" :href="booking" class="btn"><CalendarDays :size="19"/>{{t('حجز موعد','Book appointment')}}</router-link>
    </section>
    <div class="about">
      <section>
        <h2><GraduationCap/>{{t('المؤهلات','Qualifications')}}</h2>
        <p dir="auto">{{doctor.qualification||t('لم تُضف مؤهلات بعد.','No qualifications listed yet.')}}</p>
      </section>
      <section>
        <h2><MapPin/>{{t('العيادات والحجز','Clinics and booking')}}</h2>
        <article v-for="clinic in doctor.bookable_clinics" :key="clinic.id">
          <div><h3><bdi>{{clinic.name}}</bdi></h3><p><bdi>{{[clinic.city,clinic.address].filter(Boolean).join(' · ')}}</bdi></p></div>
          <router-link v-if="visitor.role==='patient'" :href="booking+'&clinic='+clinic.id" class="textlink">{{t('عرض المواعيد','View times')}}<ArrowRight class="arrow" :size="17"/></router-link>
        </article>
        <p v-if="!doctor.bookable_clinics.length">{{doctor.practices_exists?t('لا توجد عيادة متاحة حاليًا.','No clinics available right now.'):t('يمكنك الحجز مباشرة مع الطبيب دون اختيار عيادة.','Book directly with this doctor without selecting a clinic.')}}</p>
      </section>
    </div>
  </main>
</template>
