<script setup lang="ts">
import { dialog, pendingSearch, t, specialties, visitor, message } from '../utils/site'
const register = computed(() => dialog.value === 'register')
const form = useForm({ first_name:'', last_name:'', email:'', password:'', gender:'male', role:'patient', speciality:'cardiologist', qualification:'' })
const professional = ref(false)
const registeringDoctor = computed(() => register.value && form.role==='doctor')
watch(register, () => professional.value = false)
function close(){
  dialog.value = null
  pendingSearch.value = null
}
function submit(){
  if(registeringDoctor.value && !professional.value){
    professional.value = true
    return
  }
  form.transform(data => register.value ? data : {email:data.email,password:data.password})
    .post(register.value ? '/register' : '/login', {
      onError(errors){
        if(errors.email || errors.password || errors.first_name || errors.last_name) professional.value = false
      },
      onSuccess(){
        const query = pendingSearch.value
        close()
        if (query && visitor.value?.role === 'patient') router.get('/doctors',{q:query},{replace:true})
      }
    })
}
</script>
<template>
  <modal-sheet :title="register?t('إنشاء حساب','Create account'):t('تسجيل الدخول','Sign in')" @close="close">
    <p v-if="pendingSearch!==null">{{t('للاطّلاع على الأطباء، سجّل الدخول أو أنشئ حسابًا.','Sign in or register to see the doctor directory.')}}</p>
    <form class="fields" @submit.prevent="submit">
      <template v-if="register">
        <p v-if="registeringDoctor">{{ professional ? t('٢ من ٣ · البيانات المهنية','2 of 3 · Professional details') : t('١ من ٣ · بيانات الحساب','1 of 3 · Account details') }}</p>
        <template v-if="!professional">
        <div class="switch">
          <button type="button" :aria-pressed="form.role==='patient'" @click="form.role='patient'">{{t('مريض','Patient')}}</button>
          <button type="button" :aria-pressed="form.role==='doctor'" @click="form.role='doctor'">{{t('طبيب','Doctor')}}</button>
        </div>
        <div class="pair">
          <label>{{ t('الاسم الأول','First name') }}<input v-model="form.first_name" required maxlength="120" autocomplete="given-name"></label>
          <label>{{ t('اسم العائلة','Last name') }}<input v-model="form.last_name" required maxlength="120" autocomplete="family-name"></label>
        </div>
        <label>{{ t('الجنس','Gender') }}<select v-model="form.gender"><option value="male">{{t('ذكر','Male')}}</option><option value="female">{{t('أنثى','Female')}}</option></select></label>
        </template>
        <template v-else>
          <label>{{ t('التخصص','Specialty') }}<select v-model="form.speciality"><option v-for="[key,ar,en] in specialties" :value="key" :key="key">{{t(ar,en)}}</option></select></label>
          <label>{{ t('المؤهلات','Qualifications') }}<textarea v-model="form.qualification" required/></label>
        </template>
      </template>
      <template v-if="!professional">
      <label>{{ t('البريد الإلكتروني','Email address') }}<input type="email" dir="ltr" v-model="form.email" required autocomplete="email"></label>
      <label>{{ t('كلمة المرور','Password') }}<input type="password" dir="ltr" v-model="form.password" required :autocomplete="register?'new-password':'current-password'" :minlength="register?8:undefined"></label>
      </template>
      <button v-else type="button" class="textlink" @click="professional=false">{{t('الرجوع لبيانات الحساب','Back to account details')}}</button>
      <p v-if="form.hasErrors" role="alert">{{message(form.errors)}}</p>
      <button class="btn" :disabled="form.processing">{{registeringDoctor?(professional?t('إنشاء الحساب ورفع المستندات','Create account and upload documents'):t('التالي','Next')):register?t('إنشاء حساب','Register'):t('دخول','Sign in')}}</button>
      <button type="button" class="textlink" @click="form.clearErrors();dialog=register?'login':'register'">{{register?t('لديك حساب؟ سجّل الدخول','Already registered? Sign in'):t('ليس لديك حساب؟ أنشئ حسابًا','New here? Create an account')}}</button>
    </form>
  </modal-sheet>
</template>
