<script setup lang="ts">
import { t } from '../utils/site'
import { Printer, FileText, Pill } from '@lucide/vue'
defineProps<{records:any[];printable?:boolean;selected?:number}>()
const date=(v:string)=>new Date(v).toLocaleString(t('ar-PS-u-nu-latn','en-GB'),{timeZone:'Asia/Jerusalem',dateStyle:'long',timeStyle:'short'})
const rx=ref<any>()
async function print(r:any){
  rx.value=r
  await nextTick()
  window.print()
  rx.value=null
}
</script>
<template>
  <details v-for="r in records" :key="r.id" class="report" :open="records.length===1 || selected===r.id">
    <summary><FileText :size="18"/><bdi>{{r.content.doctor}}</bdi><Pill v-if="printable && r.content.medicines.length" :size="17" :aria-label="t('وصفة','Prescription')"/><time>{{date(r.content.date)}}</time></summary>
    <div class="body">
      <p>{{r.content.clinic}}</p>
      <h4>{{t('التشخيص','Diagnosis')}}</h4><p dir="auto">{{r.content.diagnosis}}</p>
      <template v-if="r.content.notes"><h4>{{t('ملاحظات الزيارة','Visit notes')}}</h4><p dir="auto">{{r.content.notes}}</p></template>
      <template v-if="r.content.medicines.length">
        <h4>{{t('الوصفة الطبية','Prescription')}}</h4>
        <medicine-lines :items="r.content.medicines"/>
        <button v-if="printable" class="textlink" @click="print(r)"><Printer :size="17"/>{{t('طباعة الوصفة','Print prescription')}}</button>
      </template>
      <small>{{t('اعتمدها الطبيب في','Finalized by doctor on')}} {{date(r.published)}}</small>
    </div>
  </details>
  <Teleport to="body">
    <div v-if="rx" class="rx-paper">
      <h1>Medora · {{t('وصفة طبية','Prescription')}} #{{rx.id}}</h1>
      <p>{{t('الطبيب','Doctor')}} · {{rx.content.doctor}} {{rx.content.clinic}}</p>
      <p>{{t('المريض','Patient')}} · {{rx.content.patient}}</p>
      <p>{{date(rx.published)}}</p>
      <medicine-lines :items="rx.content.medicines"/>
      <p>{{t('نسخة من سجل الزيارة، بدون توقيع إلكتروني.','Visit record copy without a digital signature.')}}</p>
    </div>
  </Teleport>
</template>
<style scoped>
.report{border-block-end:1px solid var(--line);overflow-wrap:anywhere}
summary{display:flex;align-items:center;flex-wrap:wrap;gap:10px;padding:19px 0;cursor:pointer;font-weight:500}
summary:after{content:'+';font-size:1.3rem}
details[open] summary:after{content:'−'}
time{margin-inline-start:auto;color:var(--muted);font-weight:400}
.body{background:var(--cream);padding:12px 22px 22px;border-inline-start:3px solid var(--green)}
h4,small{display:block;margin-top:14px;color:var(--green)}
p{white-space:pre-wrap;line-height:1.9}
.rx-paper{display:none}
@media print{
:global(body:has(.rx-paper) > :not(.rx-paper)){display:none!important}
.rx-paper{display:block;color:black;font-size:12pt}
.rx-paper h1{font-size:20pt;margin-bottom:22px}
}
</style>
