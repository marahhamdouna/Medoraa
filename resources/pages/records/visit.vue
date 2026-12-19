<script setup lang="ts">
import { t } from '../../utils/site'
import { useForm } from '@inertiajs/vue3'
import { ArrowLeft, ClipboardList, FileText, LockKeyhole, Plus, ShieldCheck, X } from '@lucide/vue'

type Medicine = { name: string; dose: string; duration: string; frequency: string; instructions: string }
type Report = {
  id: number
  revision: number
  published: string | null
  content: { diagnosis: string; notes?: string; medicines: Medicine[] }
}
type SharedRecord = { profile: Record<string, string>; records: Report[]; expires: number }
const props = defineProps<{
  visit: { id: number; patient: string; date: string; clinic: string | null; patient_id: number }
  record: Report | null
  prior: Report[]
}>()
const url = '/doctor/records/' + props.visit.id
const returnUrl = '/appointments?date=' + new Date(props.visit.date).toLocaleDateString('sv-SE', { timeZone: 'Asia/Jerusalem' })
const form = useForm({
  diagnosis: props.record?.content.diagnosis ?? '',
  notes: props.record?.content.notes ?? '',
  medicines: props.record?.content.medicines?.map(medicine => ({ ...medicine })) ?? [],
  publish: false,
  expected: Date.parse(props.visit.date) / 1000,
  patient_id: props.visit.patient_id,
  revision: props.record?.revision ?? 0,
})
const confirm = ref(false)
const shared = ref<SharedRecord>()
const denied = ref(false)
const loading = ref(false)
let request: AbortController | undefined
let timeout: number | undefined

function closeShared() {
  shared.value = undefined
  request?.abort()
  clearTimeout(timeout)
}

async function loadShared() {
  if (loading.value || document.hidden) return
  const controller = new AbortController()
  request = controller
  denied.value = false
  loading.value = true
  try {
    const response = await fetch(url + '/shared?patient_id=' + props.visit.patient_id, {
      headers: { Accept: 'application/json' },
      cache: 'no-store',
      signal: controller.signal,
    })
    if (!response.ok) throw new Error('Record unavailable')
    const data: SharedRecord = await response.json()
    const remaining = data.expires * 1000 - Date.now()
    if (!controller.signal.aborted && !document.hidden && remaining > 0) {
      shared.value = data
      timeout = window.setTimeout(closeShared, Math.min(60000, remaining))
    } else if (!controller.signal.aborted && remaining <= 0) {
      denied.value = true
    }
  } catch {
    if (!controller.signal.aborted) denied.value = true
  } finally {
    request = undefined
    loading.value = false
  }
}

function hideWhenHidden() {
  if (document.hidden) closeShared()
}

document.addEventListener('visibilitychange', hideWhenHidden)
onUnmounted(() => {
  closeShared()
  document.removeEventListener('visibilitychange', hideWhenHidden)
})

function save(publish: boolean) {
  if (form.processing) return
  form.publish = publish
  confirm.value = false
  closeShared()
  form.put(url, {
    preserveScroll: true,
    onSuccess: page => { form.revision = (page.props.record as Report).revision },
  })
}
</script>

<template>
  <main class="wrap workspace visit-workspace">
    <router-link :href="returnUrl" class="textlink"><ArrowLeft class="arrow" :size="17"/>{{t('العودة إلى جدول الزيارات','Back to visit schedule')}}</router-link>
    <header class="visit-heading">
    <h1><bdi>{{visit.patient}}</bdi></h1>
    <p>{{new Date(visit.date).toLocaleString(t('ar-PS','en-GB'),{timeZone:'Asia/Jerusalem'})}} <bdi v-if="visit.clinic">· {{visit.clinic}}</bdi></p>
    </header>
    <div class="columns">
      <section>
        <template v-if="record?.published">
          <h2><FileText :size="22"/>{{t('تقرير الزيارة المعتمد','Final visit report')}}</h2>
          <record-list :records="[record]" printable/>
        </template>
        <form v-else class="fields" @submit.prevent="confirm=true" autocomplete="off">
          <h2><ClipboardList :size="22"/>{{t('توثيق الزيارة','Document visit')}}</h2>
          <p>{{t('المسودة خاصة بك. بعد الاعتماد يرى المريض جميع الحقول، ولا يمكن تعديل التقرير.','Drafts are private. Finalizing shares all fields with the patient and locks this report.')}}</p>
          <label>{{t('التشخيص','Diagnosis')}}<textarea required maxlength="3000" v-model="form.diagnosis" dir="auto"/></label>
          <label>{{t('ملاحظات الزيارة والمتابعة','Visit notes and follow-up')}}<textarea maxlength="6000" v-model="form.notes" dir="auto"/></label>
          <h2 class="rx-heading">{{t('الوصفة الطبية','Prescription')}}</h2>
          <fieldset v-for="(m,i) in form.medicines" :key="i">
            <legend>{{t('دواء','Medicine')}} {{i+1}}</legend>
            <label>{{t('اسم الدواء وتركيزه','Medicine and strength')}}<input required v-model="m.name" maxlength="180"></label>
            <div class="pair">
              <label>{{t('الجرعة','Dose')}}<input required v-model="m.dose" maxlength="160"></label>
              <label>{{t('التكرار','Frequency')}}<input required v-model="m.frequency" maxlength="160"></label>
            </div>
            <label>{{t('المدة','Duration')}}<input required v-model="m.duration" maxlength="160"></label>
            <label>{{t('تعليمات إضافية','Additional instructions')}}<input v-model="m.instructions" maxlength="500"></label>
            <button type="button" class="textlink" @click="form.medicines.splice(i,1)"><X :size="16"/>{{t('حذف الدواء','Remove medicine')}}</button>
          </fieldset>
          <button type="button" class="textlink" v-if="form.medicines.length<20" @click="form.medicines.push({name:'',dose:'',frequency:'',duration:'',instructions:''})"><Plus :size="17"/>{{t('إضافة دواء','Add medicine')}}</button>
          <p v-if="form.hasErrors" role="alert">{{form.errors.revision?t('تغيّرت الزيارة. أعد تحميل الصفحة قبل المتابعة.','Visit changed. Reload to continue.'):t('تحقق من التشخيص وبيانات كل دواء.','Check diagnosis and medication fields.')}}</p>
          <p v-else-if="form.recentlySuccessful" role="status">{{t('تم حفظ المسودة','Draft saved')}}</p>
          <div class="buttons">
            <button class="btn" :disabled="form.processing">{{t('مراجعة واعتماد','Review and finalize')}}</button>
            <button class="draft" type="button" :disabled="form.processing" @click="save(false)">{{t('حفظ مسودة','Save draft')}}</button>
          </div>
        </form>
      </section>
      <aside class="history">
        <h2><LockKeyhole :size="20"/>{{t('سجل المريض','Patient record')}}</h2>
        <template v-if="shared">
          <button class="textlink" @click="closeShared">{{t('إخفاء الملف الكامل','Hide full record')}}</button>
          <p>{{t('تُخفى البيانات تلقائيًا خلال دقيقة.','This view closes automatically within one minute.')}}</p>
          <health-summary :profile="shared.profile"/>
          <record-list :records="shared.records"/>
        </template>
        <template v-else>
          <button class="textlink" :disabled="loading" @click="loadShared"><ShieldCheck :size="19"/>{{loading?t('جارٍ فتح الملف…','Opening record…'):t('فتح الملف بموافقة المريض','Open with patient consent')}}</button>
          <p v-if="denied" role="status">{{t('تعذّر الفتح. تأكد من موافقة المريض وأن الزيارة ما زالت جارية.','Unable to open. Check consent and whether the visit is active.')}}</p>
          <h3>{{t('زيارات سابقة وثّقتها','My prior reports')}}</h3>
          <p v-if="!prior.length">{{t('لا توجد تقارير سابقة.','No previous reports.')}}</p>
          <record-list :records="prior"/>
        </template>
      </aside>
    </div>
    <modal-sheet v-if="confirm" :title="t('اعتماد التقرير؟','Finalize report?')" @close="confirm=false">
      <div class="fields">
        <strong>{{visit.patient}}</strong>
        <div class="review">{{form.diagnosis}}</div><div class="review">{{form.notes}}</div>
        <medicine-lines :items="form.medicines"/>
        <p>{{t('سيتم إتمام الزيارة وإتاحة التقرير للمريض. لا يمكن التراجع.','This completes the visit and releases the report to the patient. This cannot be undone.')}}</p>
        <button class="btn" :disabled="form.processing" @click="save(true)">{{t('تأكيد الاعتماد','Confirm finalization')}}</button>
        <button @click="confirm=false">{{t('العودة للتعديل','Back to editing')}}</button>
      </div>
    </modal-sheet>
  </main>
</template>

<style scoped>
.visit-heading {
  margin-top: 19px;
  padding: clamp(21px, 4vw, 40px);
  color: white;
  background: linear-gradient(120deg, #192a67, #293bbd);
  border-radius: 22px;
  overflow-wrap: anywhere;
}
h1 { font-size: clamp(30px, 3.7vw, 50px); }
.visit-heading p { color: #e2ebff; margin-top: 7px; }
.columns { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 34%); gap: 5%; margin-top: 32px; }
.fields { margin-top: 0; }
h2 { display: flex; align-items: center; gap: 10px; font-size: 1.45rem; }
h2 svg { color: var(--green); }
.rx-heading { margin-top: 8px; padding-top: 21px; border-top: 1px solid var(--line); }
.history { align-self: start; padding: 24px; background: var(--doctor-surface); border-radius: 19px; overflow-wrap: anywhere; }
.history :deep(dl) { border: 0; border-radius: 9px; background: white; }
.history :deep(.body) { background: white; }
.history :is(p, button) { margin-block: 13px; }
.history h3 { margin-top: 18px; padding-top: 17px; border-top: 1px solid var(--line); font-size: 1.15rem; }
.history .textlink { justify-content: flex-start; text-align: start; }
fieldset { padding: 20px; border: 1px solid var(--line); border-radius: 15px; background: var(--doctor-surface); display: grid; gap: 14px; min-width: 0; }
legend { padding-inline: 8px; font-size: .97rem; font-weight: 600; }
fieldset button { justify-self: start; }
.pair { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.buttons { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
.draft { min-height: 48px; padding: 8px 15px; border: 1px solid var(--line); border-radius: 12px; }
.draft:hover { border-color: var(--green); color: var(--green); }
.review { white-space: pre-wrap; overflow-wrap: anywhere; }
@media (max-width: 760px) {
  .columns { grid-template-columns: minmax(0, 1fr); gap: 28px; }
  .history { padding: 19px; }
  .buttons { gap: 9px; }
}
@media (max-width: 420px) {
  .pair { grid-template-columns: minmax(0, 1fr); }
  .buttons .btn { padding-inline: 14px; }
}
</style>
