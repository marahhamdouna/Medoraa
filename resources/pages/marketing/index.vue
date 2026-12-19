<script setup lang="ts">
import { ArrowRight, ChevronDown, Plus, Search, Stethoscope, CalendarCheck, LockKeyhole, ClipboardList, Pause, Play } from '@lucide/vue'
import { findDoctor, specialty, specialties, t, visitor } from '../../utils/site'
import { paused, toggleMotion } from '../../utils/motion'
import './home.css'

const page = usePage()
type AvailableDoctor = {
  id:number; name:string; speciality:string; photo:string|null
  slot:{ date:string; time:string; clinic_id:number|null }
}
const available = computed(() => page.props.availableDoctors as AvailableDoctor[] || [])
function bookingLink({id,slot}:AvailableDoctor) {
  const params = new URLSearchParams({doctor:String(id),date:slot.date,time:slot.time})
  if (slot.clinic_id !== null) params.set('clinic',String(slot.clinic_id))
  return '/appointments/new?' + params
}
function dateLabel(date:string) {
  return new Date(date+'T12:00:00').toLocaleDateString(t('ar-PS-u-nu-latn','en-GB'),{weekday:'short',day:'numeric',month:'short'})
}
function tilt(event:PointerEvent) {
  if (paused.value || event.pointerType !== 'mouse') return
  const el = event.currentTarget as HTMLElement
  const box = el.getBoundingClientRect()
  el.style.setProperty('--pitch', (0.5-(event.clientY-box.top)/box.height)*20+'deg')
  el.style.setProperty('--yaw', ((event.clientX-box.left)/box.width-0.5)*24+'deg')
}

const query = ref('')
const expanded = ref(false)
const searching = computed(() => !visitor.value || visitor.value.role === 'patient')
const destination = computed(() => {
  if (visitor.value?.role === 'staff') return ['/desk', t('إدارة العيادة','Clinic desk')]
  if (visitor.value?.role === 'doctor' && !page.props.doctor_approved) return ['/verification',t('متابعة طلب الاعتماد','Check verification')]
  return ['/appointments',t('عرض جدول المواعيد','View schedule')]
})
const slide = ref(0)
const slides = ['/care/care.webp','/care/story0.webp','/care/story3.webp']
const seen = reactive(new Set([0]))
const slideRun = ref(0)
const hovering = ref(false)
const galleryFocused = ref(false)
const pageHidden = ref(false)
const inView = ref(true)
const autoPaused = computed(() => paused.value || slidePaused.value || hovering.value || galleryFocused.value || pageHidden.value || !inView.value)
function onGalleryFocusOut(event: FocusEvent) {
  if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null)) galleryFocused.value = false
}
let pendingSlide = 0
async function showSlide(index: number) {
  const request = ++pendingSlide
  if (!seen.has(index)) {
    const image = new Image()
    image.src = slides[index]
    try { await image.decode() } catch { return }
    if (request !== pendingSlide) return
    seen.add(index)
  }
  slide.value = index
  slideRun.value++
}
function chooseSlide(index: number) {
  void showSlide(index)
  slidePaused.value = true
}
function advanceSlide() {
  if (autoPaused.value) return
  void showSlide((slide.value + 1) % slides.length)
}
function syncVisibility() {
  pageHidden.value = document.hidden
}
const slidePaused = ref(false)
function playPause() {
  if (paused.value) toggleMotion()
  else slidePaused.value = !slidePaused.value
  if (!slidePaused.value) {
    galleryFocused.value = false
    hovering.value = false
    slideRun.value++
  }
}
watch(paused,()=>{slidePaused.value=false})
const step = ref(0)
const guide = ref<HTMLElement>()
let guideFrame = 0
function followGuide() {
  if (guideFrame || paused.value || innerWidth <= 740) return
  guideFrame = requestAnimationFrame(() => {
    guideFrame = 0
    if (!guide.value || paused.value || guide.value.contains(document.activeElement)) return
    const {top,height} = guide.value.getBoundingClientRect()
    if (top >= innerHeight || top + height <= 0) return
    const progress = (innerHeight * .60 - top) / height
    step.value = Math.min(steps.length - 1, Math.max(0, Math.floor(progress * steps.length)))
  })
}
function chooseStep(index:number) {
  stopGuide()
  step.value = index
}
function stopGuide() {
  window.removeEventListener('scroll',followGuide)
  cancelAnimationFrame(guideFrame)
  guideFrame = 0
}
const journeyPhotos = ['/care/story0.webp','/care/story1.webp','/care/story2.webp','/care/story3.webp']
const root = ref<HTMLElement>()
const featured = ['cardiologist','pediatrician','ophthalmologist','dermatologist','orthopedic']
const ordered = [...featured.map(key=>specialties.find(item=>item[0]===key)!), ...specialties.filter(([key])=>!featured.includes(key))]
const steps = [
  [Stethoscope,'اختر الطبيب','Choose your doctor','ابحث بالاسم أو التخصص. بعد تسجيل الدخول، راجع مؤهلات الطبيب والفروع التي يستقبل فيها المرضى.','Search by name or specialty. Sign in to see qualifications and clinic locations.'],
  [CalendarCheck,'حدّد الموعد','Pick a time','اختر الفرع واليوم، ثم حدّد وقتًا متاحًا وأكّد الحجز. ستجد التفاصيل في «مواعيدي».','Select a clinic, date and available time. Confirm the booking and find it in Appointments.'],
  [LockKeyhole,'شارك ما تختاره','Manage access','من «مواعيدي» يمكنك السماح للطبيب بالاطّلاع على سجلك الكامل لهذا الموعد وسحب الإذن متى شئت.','In Appointments, you can share your full record for this visit and revoke access at any time.'],
  [ClipboardList,'تابع بعد الزيارة','Follow up','افتح «ملفي الطبي» لمراجعة تقرير الزيارة والوصفة بعد أن يوثّقهما الطبيب.','Open your health record to review the visit report and prescription once your doctor has saved them.']
] as const
let observer: IntersectionObserver | undefined
let galleryObserver: IntersectionObserver | undefined
onMounted(()=>{
  syncVisibility()
  window.addEventListener('scroll',followGuide,{passive:true})
  document.addEventListener('visibilitychange',syncVisibility)
  if (!('IntersectionObserver' in window)) return
  const gallery = root.value?.querySelector('.hero-gallery')
  if (gallery) {
    galleryObserver = new IntersectionObserver(([entry]) => { inView.value = entry.isIntersecting })
    galleryObserver.observe(gallery)
  }
  observer = new IntersectionObserver(entries=>{
    for(const entry of entries){
      if(!entry.isIntersecting) continue
      entry.target.classList.add('arrived')
      observer?.unobserve(entry.target)
    }
  }, {rootMargin:"0px 0px -5%"})
  root.value?.querySelectorAll('[data-reveal], .stage, .story, #doctors .clinic-photo, #doctors .clinic-copy, #faq details, #specialty-list button').forEach(el=>observer?.observe(el))
})
onUnmounted(() => {
  stopGuide()
  pendingSlide++
  observer?.disconnect()
  galleryObserver?.disconnect()
  document.removeEventListener('visibilitychange',syncVisibility)
})
const questions = [
  ['هل أحتاج إلى حساب لتصفّح التخصصات؟','Can I browse specialties without an account?','يمكنك تصفّح التخصصات هنا. سجّل الدخول لعرض الأطباء ومواعيدهم المتاحة.','Browse specialties here, then sign in to see doctors and their available times.'],
  ['أين أجد تقرير الزيارة والوصفة؟','Where can I find my report and prescription?','من «ملفي الطبي» افتح الزيارة المطلوبة لعرض التقرير والوصفة بعد توثيقهما.','Open the visit in your health record to view the report and prescription once documented.'],
  ['هل أحتاج إلى حساب للحجز؟','Do I need an account to book?','نعم. ابدأ البحث هنا، ثم سجّل الدخول أو أنشئ حساب مريض لعرض الأطباء وحجز موعد.','Yes. Start your search here, then sign in or create a patient account to view doctors and book.'],
  ['هل أستطيع تغيير موعدي أو إلغاءه؟','Can I reschedule or cancel?','قبل بدء الموعد، افتح «مواعيدي» واختر إعادة الجدولة أو الإلغاء. يبقى موعدك الأصلي محفوظًا إذا تعذّر التعديل.','Before the visit starts, open Appointments to reschedule or cancel. If the change fails, your original booking is kept.'],
  ['مَن يمكنه رؤية ملفي الطبي؟','Who can see my health record?','يرى الطبيب تقاريره السابقة لك. فتح الملف الكامل يحتاج موافقتك لكل موعد، ويمكنك سحبها من «مواعيدي». ينتهي الإذن بإتمام الزيارة أو بعد 24 ساعة من موعدها، أيهما أقرب.','Doctors can see their own previous reports for you. Access to your full record requires permission for each visit. Revoke it in Appointments. Access ends at completion or 24 hours after the scheduled start, whichever comes first.'],
  ['كيف أنضم إلى المنصة كطبيب؟','How do I join as a doctor?','اختر «طبيب» عند إنشاء الحساب، وأدخل مؤهلاتك ثم ارفع ترخيص المزاولة وشهادة أو شهادتين. يظهر ملفك في الدليل بعد موافقة الإدارة.','Choose Doctor at registration, enter your qualifications and upload your license and one or two certificates. Your profile appears after approval.']
]
</script>

<template>
  <main class="home" ref="root">
    <section class="wrap welcome" :class="{paused:paused||slidePaused,'auto-paused':autoPaused}" aria-labelledby="welcome-title">
      <div class="copy">
        <h1 id="welcome-title">{{t('رعاية تبدأ بك،','Care that starts')}}<br><span>{{t('وتستمرّ معك.','and stays with you.')}}</span></h1>
        <p>{{t('اختر طبيبك، احجز موعدك، وتابع تقاريرك ووصفاتك بعد الزيارة. كلّ ذلك في مكان واحد.','Choose your doctor, book a visit and keep track of your reports and prescriptions in one place.')}}</p>
        <div class="choices">
          <a v-if="searching" href="#specialties" class="btn">{{t('استكشف التخصصات','Explore specialties')}}<ArrowRight class="arrow" :size="17"/></a>
          <a v-else-if="visitor?.role==='admin'" href="/admin" class="btn">{{t('لوحة الإدارة','Admin panel')}}</a>
          <router-link v-else :href="destination[0]" class="btn">{{destination[1]}}<ArrowRight class="arrow" :size="18"/></router-link>
          <a href="#how" class="textlink"><Play :size="16" fill="currentColor"/>{{t('شاهد كيف نعمل','How it works')}}</a>
        </div>
      </div>
      <div class="hero-gallery" @pointerenter="hovering=$event.pointerType==='mouse'" @pointerleave="hovering=false" @focusin="galleryFocused=true" @focusout="onGalleryFocusOut">
        <div class="photos" aria-hidden="true">
          <img v-for="(src,i) in slides" v-show="i===0 || seen.has(i)" :key="src" :class="{active:i===slide}"
            :src="i===0 || seen.has(i) ? src : undefined" width="1254" height="1254" :fetchpriority="i===0?'high':'low'" alt="">
        </div>
        <svg class="silk" viewBox="0 0 1000 480" preserveAspectRatio="none" fill="none" aria-hidden="true">
          <path v-for="n in 12" :key="n" :d="'M 1000 '+(130+n*13)+' Q 860 '+(515-n*4)+' 405 480'" stroke="currentColor" stroke-width=".85"/>
        </svg>
        <care-trace/>
        <div class="controls" dir="ltr">
          <button type="button" @click="playPause" :aria-label="paused||slidePaused?t('تشغيل الصور','Play slides'):t('إيقاف الصور','Pause slides')">
            <component :is="paused||slidePaused?Play:Pause" :size="16" fill="currentColor"/>
          </button>
          <button type="button" v-for="(src,i) in slides" :key="src" :aria-label="t('صورة ','Slide ')+(i+1)"
            :aria-pressed="slide===i" @click="chooseSlide(i)">
            <span><i v-if="i===slide" :key="slideRun" @animationend="advanceSlide"/></span>
          </button>
        </div>
      </div>
    </section>



    <section class="wrap departments" id="specialties" aria-labelledby="specialty-title" data-reveal>
      <div class="department-heading">
        <div>
          <h2 id="specialty-title">{{t('تصفّح التخصصات الطبية','Browse medical specialties')}}</h2>
          <p>{{t('اختر تخصصًا أو ابحث باسم الطبيب للعثور على موعد مناسب.','Choose a specialty or search by name to find a time that suits you.')}}</p>
        </div>
      </div>
      <div id="specialty-list">
        <button v-for="([key,ar,en],i) in ordered.slice(0,expanded?ordered.length:5)" :key="key"
          @pointermove="tilt" :class="key" :style="{'--i':i%5}" @click="findDoctor(key)">
          <img :src="'/care/'+key+'.webp'" alt="" width="360" height="360" loading="lazy">
          <span>{{t(ar,en)}}</span>
        </button>
      </div>
      <button class="textlink" aria-controls="specialty-list" :aria-expanded="expanded" @click="expanded=!expanded">
        {{expanded?t('عرض أقل','Show less'):t('كل التخصصات','All specialties')}}<ChevronDown :size="18"/>
      </button>
      <form v-if="searching" class="searchbox" role="search" @submit.prevent="findDoctor(query.trim())">
        <Search :size="21" aria-hidden="true"/>
        <input id="search" v-model="query" type="search" maxlength="160"
          :placeholder="t('اسم الطبيب أو التخصص','Doctor name or specialty')"
          :aria-label="t('اسم الطبيب أو التخصص','Doctor name or specialty')">
        <button class="btn">{{t('ابحث الآن','Search now')}} <ArrowRight class="arrow" :size="17"/></button>
      </form>
    </section>
    <section v-if="available.length" class="wrap openings" aria-labelledby="available-title" data-reveal>
      <h2 id="available-title">{{t('أقرب المواعيد المتاحة','Next available visits')}}</h2>
      <p>{{t('بتوقيت القدس','Jerusalem time')}}</p>
      <article v-for="doctor in available" :key="doctor.id">
        <router-link :href="'/doctors/'+doctor.id" class="doctor-id">
          <doctor-symbol :specialty="doctor.speciality" :photo="doctor.photo"/>
          <span><bdi>{{doctor.name}}</bdi><small>{{specialty(doctor.speciality)}}</small></span>
        </router-link>
        <time><CalendarCheck :size="18"/>{{dateLabel(doctor.slot.date)}} · <bdi>{{doctor.slot.time}}</bdi></time>
        <router-link class="textlink" :href="bookingLink(doctor)">{{t('احجز الموعد','Book visit')}}<ArrowRight class="arrow" :size="17"/></router-link>
      </article>
      <router-link class="textlink" href="/doctors">{{t('كل الأطباء','All doctors')}}<ArrowRight class="arrow" :size="17"/></router-link>
    </section>
    <section ref="guide" id="how" aria-labelledby="how-title">
      <div class="wrap split" data-reveal>
        <div>
          <h2 id="how-title">{{t('من اختيار الطبيب إلى متابعة العلاج','From finding a doctor to follow-up care')}}</h2>
          <div class="stage" :class="{current:step===i}" :style="{'--i':i}" v-for="([icon,ar,en,description,copy],i) in steps" :key="en">
            <button :aria-expanded="step===i" :aria-disabled="step===i" :aria-controls="'step-'+i" @click="chooseStep(i)">
              <span>0{{i+1}}</span>{{t(ar,en)}}<Plus :size="21"/>
            </button>
            <div :id="'step-'+i" :aria-hidden="step!==i"><p>{{t(description,copy)}}</p></div>
          </div>
          <a v-if="searching" href="#search" class="btn"><CalendarCheck :size="18"/>{{t('ابدأ الحجز','Start booking')}}</a>
        </div>
        <div class="story" :style="{'--progress':(step+1)/steps.length}" aria-hidden="true">
          <img v-for="(src,i) in journeyPhotos" :key="src" :class="{active:i===step}" loading="lazy" :src="src" alt="">
          <span><svg class="step-ring" viewBox="0 0 100 100" fill="none"><circle cx="50" cy="50" r="47" stroke="currentColor" stroke-width="1.5" pathLength="1"/></svg><component :is="steps[step][0]" :key="step" :stroke-width="1.5"/></span>
        </div>
      </div>
    </section>

    <section class="wrap reasons" data-reveal aria-labelledby="why-title" id="why">
      <care-instrument/>
      <div>
        <h2 id="why-title">{{t('لماذا تختار','Why choose')}} <bdi>Medora</bdi>{{t('؟','?')}}</h2>
        <p>{{t('قبل الزيارة، قارن المواعيد بين الأطباء والفروع. وبعدها، ارجع لتقرير الطبيب والوصفة من ملفك الطبي، من غير ما تدور بين الأوراق.','Compare appointment times across doctors and clinics. After your visit, find your report and prescription together in your health record.')}}</p>
        <a class="textlink" href="#privacy">{{t('كيف أتحكّم بمشاركة ملفي؟','How do I control access to my record?')}}<ArrowRight class="arrow" :size="17"/></a>
      </div>
    </section>

    <section id="doctors" class="wrap clinic-feature" data-reveal aria-labelledby="clinic-title">
      <img class="clinic-photo" :src="'/care/story3.webp'" alt="" width="619" height="619" loading="lazy">
      <div class="clinic-copy">
        <h2 id="clinic-title">{{t('للأطباء والعيادات،','For doctors and clinics,')}}<br><span>{{t('وقت أكثر للمريض.','more time for patients.')}}</span></h2>
        <p>{{t('نظّم دوامك بين الفروع، وتابع وصول المرضى مع فريق الاستقبال، ووثّق الزيارات والوصفات في مكان واحد.','Manage your hours across clinics, coordinate check-ins with reception and document visits and prescriptions in one place.')}}</p>
        <router-link v-if="!visitor" href="/register?role=doctor" class="btn">{{t('انضم كطبيب','Join as a doctor')}} <ArrowRight class="arrow" :size="18"/></router-link>
        <div class="privacy" id="privacy">
          <LockKeyhole :size="21"/>
          <div><h3>{{t('مشاركة الملف بإذن المريض','Patient-controlled access')}}</h3>
          <p>{{t('يتطلّب فتح الملف الطبي الكامل إذنًا منفصلًا لكل موعد.','Access to the full medical record requires permission for each appointment.')}}</p></div>
        </div>
      </div>
    </section>
    <section data-reveal id="faq" class="wrap split" aria-labelledby="faq-title">
      <div>
        <h2 id="faq-title">{{t('الأسئلة الشائعة','Common questions')}}</h2>
        <router-link v-if="!visitor" class="textlink" href="/register">{{t('أنشئ حسابًا','Create an account')}}<ArrowRight class="arrow" :size="18"/></router-link>
      </div>
      <div>
        <details v-for="([ar,en,answer,translation],i) in questions" :id="en==='Who can see my health record?'?'record-access':undefined" :style="{'--i':i}" :key="en" name="faq">
          <summary>{{t(ar,en)}}<Plus :size="21" aria-hidden="true"/></summary>
          <p>{{t(answer,translation)}}</p>
        </details>
      </div>
    </section>
  </main>
</template>
