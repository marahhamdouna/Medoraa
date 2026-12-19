<script setup lang="ts">
import { FileCheck2, UploadCloud, Clock3, CircleAlert, BadgeCheck } from '@lucide/vue'
import { t, specialty } from '../../utils/site'
import { router, useForm, usePage } from '@inertiajs/vue3'

type Application = {
  name:string; speciality:string; qualification:string; submitted:string|null
  status:'draft'|'pending'|'approved'|'rejected'; legacy:boolean; reason:string|null
}
const application = computed(() => usePage().props.application as Application)
const editable = computed(() => ['draft','rejected'].includes(application.value.status))
const form = useForm({ license:null as File|null, certificates:[] as File[] })
const error = ref('')
const accept = 'application/pdf,image/jpeg,image/png'
function selectFiles(event: Event, license: boolean) {
  const files = Array.from((event.target as HTMLInputElement).files ?? [])
  error.value = ''
  form.clearErrors()
  if (license) form.license = files[0] ?? null
  else form.certificates = files
}
function submit() {
  const files = [form.license,...form.certificates]
  if (files.length > 3 || files.some(file=>!file || file.size > 2097152 || !accept.split(',').includes(file.type))) {
    error.value = t('اختر ترخيصًا وشهادة أو شهادتين، بصيغة PDF أو JPG أو PNG وبحجم لا يتجاوز 2 ميغابايت لكل ملف.','Select a license and one or two certificates in PDF, JPG or PNG format, up to 2 MB each.')
    return
  }
  form.post('/verification', {
    forceFormData:true,
    onSuccess:()=>form.reset(),
    onError:errors=>{
      error.value = errors.status ? t('يوجد طلب سابق. حدّث الصفحة لعرض حالته.','Refresh to see your current application.')
        : errors.profile ? t('أكمل بياناتك المهنية من ملفك الشخصي.','Complete your professional profile first.')
        : t('تعذّر قبول الملفات. تحقق من نوعها وحجمها ثم أعد المحاولة.','Check the file formats and sizes and try again.')
    },
  })
}
</script>

<template>
  <main class="wrap workspace verification">
    <div class="eyebrow"><span/>{{t('حساب الطبيب','Doctor account')}}</div>
    <h1>{{t('اعتماد الطبيب','Doctor verification')}}</h1>
    <div class="verification-grid">
      <aside>
        <doctor-symbol :specialty="application.speciality"/>
        <h3><bdi>{{application.name}}</bdi></h3>
        <p>{{specialty(application.speciality)}}</p>
        <p dir="auto" class="credentials-copy">{{application.qualification}}</p>
        <router-link class="textlink" href="/profile">{{editable?t('تعديل البيانات','Edit profile'):t('ملفي الشخصي','My profile')}}</router-link>
      </aside>
      <section>
        <template v-if="editable">
          <div v-if="application.status==='rejected'" class="decision-note">
            <h3><CircleAlert/>{{t('لم تتم الموافقة على طلبك','Application not approved')}}</h3>
            <p dir="auto">{{application.reason}}</p>
          </div>
          <h2><UploadCloud/>{{application.status==='draft'?t('٣ من ٣ · المستندات','3 of 3 · Documents'):t('إعادة تقديم الطلب','Submit a new application')}}</h2>
          <p>{{t('أرفق ترخيص مزاولة المهنة وشهادة أو شهادتين. سيظهر ملفك للمرضى بعد موافقة الإدارة.', 'Upload your medical license and one or two certificates. Patients can find you once the administration approves your application.')}}</p>
          <p>{{t('الملفات المقبولة PDF وJPG وPNG، بحد أقصى 2 ميغابايت لكل ملف.','PDF, JPG or PNG, up to 2 MB per file.')}}</p>
          <form class="fields" @submit.prevent="submit">
            <label>{{t('ترخيص مزاولة المهنة','Medical license')}}<input type="file" required name="license" :accept="accept" @change="selectFiles($event,true)"></label>
            <label>{{t('الشهادات العلمية','Qualifications and certificates')}}<input type="file" required name="certificates" multiple :accept="accept" @change="selectFiles($event,false)"></label>
            <p role="alert" v-if="error">{{error}}</p>
            <button class="btn" :disabled="form.processing"><FileCheck2 :size="20"/>{{form.processing?t('جارٍ الإرسال…','Submitting…'):t('إرسال للمراجعة','Submit for review')}}</button>
          </form>
        </template>
        <template v-else-if="application.status==='pending'">
          <h2><Clock3/>{{t('طلبك قيد المراجعة','Under review')}}</h2>
          <p>{{ t('استلمنا مستنداتك بتاريخ','Documents received on') }} <bdi>{{application.submitted}}</bdi></p>
          <p>{{t('يمكنك متابعة القرار هنا. لن تستقبل حجوزات حتى يُعتمد طلبك.','Check this page for a decision. Bookings will open after approval.')}}</p>
          <button class="btn" @click="router.reload()">{{t('تحديث الحالة','Refresh status')}}</button>
        </template>
        <template v-else>
          <h2><BadgeCheck/>{{t('تم اعتماد حسابك','Account approved')}}</h2>
          <p>{{t('يمكن للمرضى الآن العثور عليك في دليل الأطباء.','Patients can now find you in the directory.')}}</p>
          <router-link class="btn" href="/appointments">{{t('عرض المواعيد','View schedule')}}</router-link>
        </template>
      </section>
    </div>
  </main>
</template>

<style scoped>
.verification h1{margin:16px 0 38px}
.verification-grid{display:grid;grid-template-columns:1fr 1.75fr;align-items:start;gap:clamp(24px,6vw,80px)}
aside{background:var(--brand-surface);border:1px solid var(--line);padding:28px;border-radius:14px;overflow-wrap:anywhere}
aside .symbol{margin-block-end:14px}
.credentials-copy,.decision-note p{white-space:pre-wrap;overflow-wrap:anywhere;margin:12px 0 20px}
h2,h3{display:flex;align-items:center;gap:12px;margin-bottom:14px}
h2{font-size:1.75rem}
.decision-note{border-inline-start:3px solid #a13222;padding-inline-start:18px;margin-bottom:32px}
.decision-note h3{color:#963522}
input::file-selector-button{color:var(--green);margin-inline-end:12px;cursor:pointer;font-weight:600}
section>.btn{margin-top:28px}
section,.fields input{min-width:0}
@media(max-width:740px){.verification-grid{grid-template-columns:minmax(0,1fr)}aside{padding:18px}.verification h1{margin-bottom:20px}}
</style>
