<script setup lang="ts">
import { t } from '../../utils/site'
import { ShieldCheck } from '@lucide/vue'
const props=defineProps<{records:any[];profile:Record<string,string>;accesses:any[]}>()
const prescriptions=ref(false)
const target=Number(new URL(usePage().url,location.origin).searchParams.get('report'))
const visible=computed(()=>prescriptions.value?props.records.filter(r=>r.content.medicines.length):props.records)
</script>
<template>
  <main class="workspace wrap history">
    <div class="section-heading"><h1>{{t('ملفي الطبي','My health record')}}</h1>
      <router-link href="/appointments" class="textlink">{{t('إدارة مشاركة الملف من مواعيدي','Manage sharing in appointments')}}</router-link>
    </div>
    <div class="columns">
      <section>
        <h2>{{t('الزيارات والوصفات','Visits and prescriptions')}}</h2>
        <p v-if="!records.length">{{t('ستظهر تقارير زياراتك هنا بعد اعتمادها من الطبيب.','Reports appear here once your doctor finalizes them.')}}</p>
        <div class="filters" v-if="records.length">
          <button :aria-pressed="!prescriptions" @click="prescriptions=false">{{t('كل الزيارات','All visits')}} ({{records.length}})</button>
          <button :aria-pressed="prescriptions" @click="prescriptions=true">{{t('بوصفة طبية','With prescription')}}</button>
        </div>
        <p v-if="prescriptions&&!visible.length">{{t('لا توجد وصفات منشورة بعد.','No published prescriptions yet.')}}</p>
        <record-list :records="visible" :selected="target" printable/>
      </section>
      <aside>
        <h2>{{t('بياناتي الصحية','My health details')}}</h2>
        <health-summary :profile="profile"/>
        <router-link class="textlink" href="/profile">{{t('تعديل البيانات','Edit health details')}}</router-link>
      </aside>
    </div>
    <details>
      <summary><ShieldCheck :size="20"/>{{t('آخر مرات فتح الملف الكامل بموافقتي','Recent full record access with my permission')}}</summary>
      <p v-if="!accesses.length">{{t('لا يوجد وصول مسجّل.','No access recorded.')}}</p>
      <p v-for="a in accesses" :key="a.id">{{a.name}} · #{{a.appointment_id}} · {{new Date(a.created_at.replace(' ','T')).toLocaleString(t('ar-PS','en-GB'))}}</p>
    </details>
  </main>
</template>
<style scoped>
.columns{display:grid;grid-template-columns:minmax(0,1fr) 33%;gap:6%;margin-top:42px}
h2{font-size:1.38rem;margin-bottom:18px}
aside a{margin-top:12px}
details{border-top:1px solid var(--line);margin-top:42px;padding-top:22px}
summary{display:flex;gap:10px;cursor:pointer}
p{margin-block:12px;color:var(--muted)}
@media(max-width:760px){.columns{grid-template-columns:1fr;gap:36px}}
</style>
