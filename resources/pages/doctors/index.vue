<script setup lang="ts">
import { Search, MapPin, CalendarCheck, ArrowRight, SearchX, Clock3 } from '@lucide/vue'
import { t, specialty, visitor, specialties } from '../../utils/site'
import './directory.css'

const page=usePage()
type EarliestSlot = { date: string; time: string; clinic_id: number | null }
type DirectoryDoctor = { id: number; bookable_clinics: { id: number; name: string }[] }
const earliestSlots = computed(() => page.props.earliestSlots as Record<number, EarliestSlot | null>)
function slotDate(slot: EarliestSlot) {
  return new Date(slot.date + 'T12:00:00').toLocaleDateString(t('ar-PS-u-nu-latn','en-GB'), {
    weekday: 'short', day: 'numeric', month: 'short', year: 'numeric',
  })
}
function slotClinic(doctor: DirectoryDoctor, slot: EarliestSlot) {
  return doctor.bookable_clinics.find(clinic => clinic.id === slot.clinic_id)?.name
}
function bookingUrl(doctor: DirectoryDoctor) {
  const query = new URLSearchParams({ doctor: String(doctor.id) })
  const slot = earliestSlots.value[doctor.id]
  if (slot) {
    query.set('date', slot.date)
    query.set('time', slot.time)
    if (slot.clinic_id !== null) query.set('clinic', String(slot.clinic_id))
  }
  return '/appointments/new?' + query
}
const search=ref('')
watch(()=>page.url,url=>{
  search.value=new URL(url,location.origin).searchParams.get('q')?.slice(0,160)||''
},{immediate:true})
const term=computed({
  get:()=>specialties.some(([key])=>key===search.value)?specialty(search.value):search.value,
  set:(value:string)=>{search.value=value}
})
function clinicLabel(doctor){
  const query=search.value.trim().toLowerCase()
  const clinic=doctor.bookable_clinics.find(c=>[c.name,c.city].join(' ').toLowerCase().includes(query))||doctor.bookable_clinics[0]
  return [clinic.name,clinic.city].filter(Boolean).join(' · ')
}
const filtered=computed(()=>{
  const query=search.value.trim().toLowerCase()
  return page.props.doctors.filter(d=>{
    const entry=specialties.find(([key])=>d.speciality?.toLowerCase().startsWith(key))
    const fields=[d.user.name,d.speciality,...(entry||[]),...d.bookable_clinics.flatMap(c=>[c.name,c.city])]
    return fields.join(' ').toLowerCase().includes(query)
  })
})
const suffix=computed(()=>search.value.trim()?'?q='+encodeURIComponent(search.value.trim()):'')
</script>
<template>
  <main class="directory wrap">
    <section class="banner">
      <img :src="'/care/story0.webp'" alt="" fetchpriority="high">
      <div>
        <h1>{{t('دليل الأطباء','Find a doctor')}}</h1>
        <p>{{t('ابحث عن طبيبك واختر العيادة التي تناسبك.','Find your doctor and choose a clinic near you.')}}</p>
        <label class="lookup">
          <Search :size="21"/>
          <input type="search" v-model="term" maxlength="160" :aria-label="t('بحث في الدليل','Search directory')" :placeholder="t('اسم الطبيب، التخصص، العيادة أو المدينة','Name, specialty, clinic or city')">
        </label>
      </div>
    </section>
    <section class="results">
      <div class="result-title">
        <h2 aria-live="polite">{{t('نتائج البحث','Results')}} <span>{{filtered.length}}</span></h2>
        <button v-if="search" class="textlink" @click="search=''">{{t('عرض الكل','Show all')}}</button>
      </div>
      <article class="result" v-for="(doctor,i) in filtered" :key="doctor.id" :style="{'--order':Math.min(i,5)}">
        <router-link class="person" :href="'/doctors/'+doctor.id+suffix">
          <doctor-symbol :specialty="doctor.speciality" :photo="doctor.profile_photo_url"/>
          <div><h3><bdi>{{doctor.user.name}}</bdi></h3><p>{{specialty(doctor.speciality)}}</p></div>
        </router-link>
        <div class="visit-info">
          <div class="location">
            <template v-if="doctor.bookable_clinics.length">
              <MapPin :size="18"/><bdi>{{clinicLabel(doctor)}}</bdi>
              <span v-if="doctor.bookable_clinics.length>1" dir="ltr">+{{doctor.bookable_clinics.length-1}}</span>
            </template>
            <template v-else>{{doctor.practices_exists?t('لا توجد عيادة متاحة','No clinics available'):t('حجز مباشر مع الطبيب','Direct booking')}}</template>
          </div>
          <div class="availability" :class="{open:earliestSlots[doctor.id]}">
            <Clock3 :size="17" aria-hidden="true"/>
            <div v-if="earliestSlots[doctor.id]" class="available-slot">
              <span>{{t('أقرب موعد','Next available')}}</span>
              <time :datetime="earliestSlots[doctor.id].date+'T'+earliestSlots[doctor.id].time">
                {{slotDate(earliestSlots[doctor.id])}} · <bdi>{{earliestSlots[doctor.id].time}}</bdi>
              </time>
              <small v-if="slotClinic(doctor,earliestSlots[doctor.id])"><bdi>{{slotClinic(doctor,earliestSlots[doctor.id])}}</bdi></small>
            </div>
            <span v-else>{{t('لا توجد مواعيد متاحة','No appointments available')}}</span>
          </div>
        </div>
        <div class="links">
          <router-link class="textlink" :href="'/doctors/'+doctor.id+suffix">{{t('عرض الملف','View profile')}}<ArrowRight class="arrow" :size="17"/></router-link>
          <router-link v-if="visitor.role==='patient' && (!doctor.practices_exists||doctor.bookable_clinics.length)" class="btn" :href="bookingUrl(doctor)"><CalendarCheck :size="18"/>{{t('حجز موعد','Book visit')}}</router-link>
        </div>
      </article>
      <div class="empty" v-if="!filtered.length"><SearchX :size="36"/><p>{{search?t('لم نجد طبيبًا يطابق بحثك. جرّب اسمًا أو تخصصًا آخر.','No matches. Try another name or specialty.'):t('لا يوجد أطباء في الدليل حاليًا.','No doctors are listed yet.')}}</p></div>
    </section>
  </main>
</template>
