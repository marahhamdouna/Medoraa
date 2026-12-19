<script setup lang="ts">
import { arabic, t, message, specialties } from '../../utils/site'
import { paused, toggleMotion } from '../../utils/motion'
const page = usePage()
const user = page.props.user
const photo = computed(() => page.props.user.doctor?.profile_photo_url ?? null)
const locked = computed(()=>usePage().props.credentials_locked)
const form = useForm({
  name:user.name, email:user.email, gender:user.gender,
  speciality:user.doctor?.speciality || '', qualification:user.doctor?.qualification || '',
  medical_history:user.patient?.medical_history || '', allergies:user.patient?.allergies || '',
  current_medications:user.patient?.current_medications || '',
})
</script>
<template>
  <main class="wrap workspace profile">
    <div :class="{'section-heading':user.role==='patient'}">
    <h1>{{t('ملفي الشخصي','My profile')}}</h1>
    <p v-if="locked">{{t('لتغيير الاسم أو التخصص أو المؤهلات بعد إرسال المستندات، تواصل مع الإدارة.','Contact the administration to change your name, specialty or qualifications after submission.')}}</p>
    <router-link v-if="user.role==='patient'" href="/records" class="textlink">{{t('ملفي الطبي والوصفات','Health record and prescriptions')}}</router-link>
    </div>
    <doctor-photo-settings v-if="user.role==='doctor' && user.doctor" :photo="photo" :specialty="user.doctor.speciality"/>
    <form class="fields profile-fields" @submit.prevent="form.post('/profile')">
      <div class="account-data">
      <h2 v-if="user.role==='patient'">{{t('بيانات الحساب','Account details')}}</h2>
      <label>{{t('الاسم','Name')}}<input v-model="form.name" :disabled="locked" required></label>
      <label>{{t('البريد الإلكتروني','Email address')}}<input dir="ltr" type="email" v-model="form.email" required></label>
      <label>{{t('الجنس','Gender')}}<select v-model="form.gender"><option value="male">{{t('ذكر','Male')}}</option><option value="female">{{t('أنثى','Female')}}</option></select></label>
      <template v-if="user.role==='doctor'">
        <label>{{t('التخصص','Specialty')}}<select v-model="form.speciality" :disabled="locked" required>
          <option v-if="!specialties.some(([key])=>key===user.doctor?.speciality)" :value="user.doctor?.speciality">{{user.doctor?.speciality}}</option>
          <option v-for="[key,ar,en] in specialties" :value="key" :key="key">{{t(ar,en)}}</option>
        </select></label>
        <label>{{t('المؤهلات','Qualifications')}}<textarea v-model="form.qualification" :disabled="locked" required/></label>
      </template>
      </div>
      <section v-if="user.role==='patient'" class="medical-data">
        <h2>{{t('البيانات الصحية','Health details')}}</h2>
        <label>{{t('التاريخ الطبي','Medical history')}}<textarea v-model="form.medical_history"/></label>
        <label>{{t('الحساسية','Allergies')}}<textarea v-model="form.allergies"/></label>
        <label>{{t('الأدوية الحالية','Current medications')}}<textarea v-model="form.current_medications"/></label>
      </section>
      <p role="alert" v-if="form.hasErrors">{{ message(form.errors) }}</p>
      <p role="status" v-if="form.recentlySuccessful">{{t('تم حفظ التغييرات.','Changes saved.')}}</p>
      <button class="btn" :disabled="form.processing">{{t('حفظ التغييرات','Save changes')}}</button>
    </form>
    <section class="preferences" v-if="user.role==='patient'">
      <h2>{{t('تفضيلات العرض','Display preferences')}}</h2>
      <div><span>{{t('اللغة','Language')}}</span><button class="textlink" @click="arabic=!arabic">{{t('English','العربية')}}</button></div>
      <div><span>{{t('الحركة','Motion')}}</span><button class="textlink" @click="toggleMotion">{{paused?t('تشغيل الحركة','Enable motion'):t('إيقاف الحركة','Pause motion')}}</button></div>
    </section>
  </main>
</template>

<style scoped>
.account-data,.medical-data{display:grid;gap:18px;align-content:start;min-width:0}
</style>
