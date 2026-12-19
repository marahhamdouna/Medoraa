<script setup lang="ts">
import { Mail, LockKeyhole, Globe2, ArrowRight, Eye, EyeOff, ArrowLeft, UserRound, Stethoscope } from '@lucide/vue'
import { arabic, t, message, specialties, specialty } from '../../utils/site'
import { useForm, usePage } from '@inertiajs/vue3'

const props=defineProps<{register:boolean}>()
const params=new URL(usePage().url,location.origin).searchParams
const query=params.get('q')?.slice(0,160)||''
const suffix=query?'?q='+encodeURIComponent(query):''
const form=useForm({first_name:'',last_name:'',email:'',password:'',gender:'male',role:props.register && params.get('role')==='doctor'?'doctor':'patient',speciality:'cardiologist',qualification:''})
const professional=ref(false)
const visible=ref(false)
const doctor=computed(()=>props.register && form.role==='doctor')
const title=computed(()=>!props.register?t('تسجيل الدخول','Sign in'):professional.value?t('البيانات المهنية','Professional details'):t('إنشاء حساب','Create an account'))
const photo=computed(()=>doctor.value?'story3.webp':'care.webp')
const heading=ref<HTMLElement>()
watch(professional,async()=>{
  visible.value=false
  await nextTick()
  heading.value?.focus({preventScroll:true})
  window.scrollTo({top:0,behavior:'instant'})
})
function submit(){
  if(form.processing) return
  if(doctor.value&&!professional.value){
    professional.value=true
    form.clearErrors()
    return
  }
  form.transform(data=>props.register?data:{email:data.email,password:data.password})
    .post((props.register?'/register':'/login')+suffix,{
      onError(errors){
        if(errors.email||errors.password||errors.first_name||errors.last_name) professional.value=false
      }
    })
}
</script>
<template>
  <main class="account" :class="{register}">
    <header>
      <brand-mark/>
      <div class="tools">
        <router-link class="back" href="/"><ArrowLeft class="arrow" :size="17"/>{{t('الرئيسية','Home')}}</router-link>
        <button class="language" @click="arabic=!arabic"><Globe2 :size="17"/>{{t('English','العربية')}}</button>
      </div>
    </header>
    <section class="entry" aria-labelledby="account-title">
      <div class="content">
        <h1 id="account-title" tabindex="-1" ref="heading">{{title}}</h1>
        <p v-if="doctor">{{professional?t('أضف مؤهلاتك، ثم ارفع مستنداتك للمراجعة.','Add your qualifications, then upload documents for review.'):t('ابدأ ببيانات حسابك، ثم أضف معلوماتك المهنية.','Start with your account, then add professional details.')}}</p>
        <p v-else-if="query">{{t('تابع البحث عن','Continue your search for')}} <bdi>«{{specialty(query)}}»</bdi> {{register?t('بعد إنشاء الحساب.','after registration.'):t('بعد تسجيل الدخول.','after signing in.')}}</p>
        <p v-else>{{register?t('اختر نوع الحساب وأدخل بياناتك.','Choose your account type and enter your details.'):t('أهلًا بعودتك، سجّل الدخول للمتابعة.','Welcome back. Sign in to continue.')}}</p>
        <ol v-if="doctor" class="steps" :aria-label="t('خطوات التسجيل','Registration steps')">
          <li v-for="(label,i) in [t('الحساب','Account'),t('المهنة','Profession'),t('المستندات','Documents')]" :key="i" :aria-current="i===Number(professional)?'step':undefined" :class="{done:professional&&i===0}">
            <span>{{i+1}}</span>{{label}}
          </li>
        </ol>
        <form :key="String(professional)" class="fields" :aria-busy="form.processing" @submit.prevent="submit">
          <template v-if="register">
            <template v-if="!professional">
              <div class="switch" :class="{doctor}" role="group" :aria-label="t('نوع الحساب','Account type')">
                <button type="button" :aria-pressed="form.role==='patient'" @click="form.role='patient'"><UserRound :size="17"/>{{t('مريض','Patient')}}</button>
                <button type="button" :aria-pressed="form.role==='doctor'" @click="form.role='doctor'"><Stethoscope :size="17"/>{{t('طبيب','Doctor')}}</button>
              </div>
              <div class="pair">
                <label>{{t('الاسم الأول','First name')}}<input v-model="form.first_name" autocomplete="given-name" maxlength="120" required></label>
                <label>{{t('اسم العائلة','Last name')}}<input v-model="form.last_name" autocomplete="family-name" maxlength="120" required></label>
              </div>
              <label>{{t('الجنس','Gender')}}<select v-model="form.gender"><option value="male">{{t('ذكر','Male')}}</option><option value="female">{{t('أنثى','Female')}}</option></select></label>
            </template>
            <template v-else>
              <label>{{t('التخصص','Specialty')}}<select v-model="form.speciality"><option v-for="[key,ar,en] in specialties" :key="key" :value="key">{{t(ar,en)}}</option></select></label>
              <label>{{t('المؤهلات','Qualifications')}}<textarea v-model.trim="form.qualification" required maxlength="5000" rows="5"/></label>
            </template>
          </template>
          <template v-if="!professional">
            <label>{{t('البريد الإلكتروني','Email address')}}<span class="field-icon"><Mail :size="19"/><input type="email" maxlength="255" autocomplete="email" placeholder="name@example.com" dir="ltr" v-model.trim="form.email" required></span></label>
            <div class="password">
              <label for="password">{{t('كلمة المرور','Password')}}</label>
              <div class="field-icon"><LockKeyhole :size="19"/><input id="password" dir="ltr" :type="visible?'text':'password'" :autocomplete="register?'new-password':'current-password'" v-model="form.password" :minlength="register?8:undefined" :maxlength="register?72:undefined" required>
              <button type="button" aria-controls="password" :aria-label="visible?t('إخفاء كلمة المرور','Hide password'):t('إظهار كلمة المرور','Show password')" @click="visible=!visible"><EyeOff v-if="visible" :size="19"/><Eye v-else :size="19"/></button></div>
            </div>
            <small v-if="register">{{t('استخدم 8 أحرف على الأقل.','Use at least 8 characters.')}}</small>
          </template>
          <button v-else type="button" class="textlink" @click="professional=false">{{t('الرجوع لبيانات الحساب','Back to account details')}}</button>
          <p v-if="form.hasErrors" role="alert">{{message(form.errors)}}</p>
          <button class="btn" :disabled="form.processing">{{form.processing?t('يرجى الانتظار…','Please wait…'):doctor?(professional?t('إنشاء الحساب ورفع المستندات','Create account and upload documents'):t('التالي','Next')):register?t('إنشاء حساب','Register'):t('دخول','Sign in')}}<ArrowRight class="arrow" :size="18"/></button>
        </form>
        <div class="other">
          {{register?t('لديك حساب؟','Already registered?'):t('ليس لديك حساب؟','New to Medora?')}}
          <router-link class="textlink" :href="(register?'/login':'/register')+suffix">{{register?t('سجّل الدخول','Sign in'):t('أنشئ حسابًا','Create an account')}}</router-link>
        </div>
      </div>
    </section>
    <aside aria-hidden="true">
      <img :key="photo" :src="'/care/'+photo" fetchpriority="high" alt="">
      <div class="caption">
        <svg viewBox="0 0 420 130" fill="none">
          <path pathLength="1" d="M2 115 C125 146 245 41 199 15 C155 -9 156 71 221 83 C254 58 263 7 231 19 C189 38 240 123 418 50" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <h2 :key="photo" v-if="doctor">{{t('وقت أكثر','More time')}}<br><span>{{t('لمرضاك.','for your patients.')}}</span></h2>
        <h2 :key="photo" v-else-if="register">{{t('رحلة رعايتك','Your care journey')}}<br><span>{{t('تبدأ هنا.','starts here.')}}</span></h2>
        <h2 v-else>{{t('رعاية تبدأ بك،','Care that starts')}}<br><span>{{t('وتستمرّ معك.','and stays with you.')}}</span></h2>
      </div>
    </aside>
  </main>
</template>
<style scoped>
.account {
  --inset:clamp(20px,3vw,54px);
  width:min(100%,1660px);margin:auto;min-height:100svh;display:grid;
  grid-template-columns:1fr 49%;grid-template-rows:auto 1fr;
  padding:0 var(--inset) var(--inset)
}
header,.tools,.back,.switch button,.other,.steps,.steps li {display:flex;align-items:center;gap:9px}
header {grid-column:1/-1;justify-content:space-between;min-height:clamp(78px,6.5vw,104px)}
.tools {gap:24px;font-weight:500}
.tools .language {padding-inline-start:24px;border-inline-start:1px solid var(--line)}
.tools>*:hover,.back:hover {color:var(--green)}
.entry {display:grid;align-items:center;min-width:0;padding-block:36px;padding-inline:7% 9%}
.content {width:min(100%,460px);margin:auto;min-width:0}
h1 {font-size:clamp(34px,3vw,49px);margin-bottom:9px;line-height:1.3}
h1:lang(en) {letter-spacing:-.035em}
h1:focus {outline:none}
.content>p {font-size:1.06rem;overflow-wrap:anywhere}
.content bdi {color:var(--green)}
.fields {gap:21px;margin-top:32px;grid-template-columns:minmax(0,1fr)}
.fields :is(input,select,textarea) {border-radius:14px;border-color:#cfd7ea;padding:13px 16px;min-height:54px;color:var(--ink);transition:border-color .2s,box-shadow .2s}
.fields :is(input,select,textarea):hover {border-color:#93a1c0}
.fields :is(input,select,textarea):focus {border-color:var(--green);outline:none;box-shadow:0 0 0 4px #3549df13}
.fields input::placeholder {color:#77819a}
.fields label,.password label {font-weight:500;font-size:.98rem}
.fields .password,.field-icon {position:relative}
.field-icon > svg {position:absolute;inset-inline-start:16px;top:50%;transform:translateY(-50%);color:var(--muted);pointer-events:none}
.field-icon:focus-within svg {color:var(--green)}
.field-icon input {padding-inline:46px 14px}
.field-icon:dir(rtl) input {padding-inline:14px 46px}
.password .field-icon {margin-top:8px}
.fields .password .field-icon input {padding-inline:46px}
.password button {display:grid;place-items:center;position:absolute;inset-inline-end:0;bottom:0;height:54px;padding:0 15px;color:var(--muted)}
.password button:hover {color:var(--green)}
small {color:var(--muted);margin-top:-10px}
.btn {min-height:55px;margin-top:4px;font-size:1.08rem;white-space:normal}
.btn:disabled svg {display:none}
.other {margin-top:28px;justify-content:center;flex-wrap:wrap;color:var(--muted)}
.register .entry {padding-block:18px}
.register h1 {font-size:clamp(30px,2.5vw,42px)}
.register .fields {gap:14px;margin-top:18px}
.register .other {margin-top:18px}
.switch {background:#eef2ff;border-radius:16px;gap:4px;position:relative;isolation:isolate}
.switch::before {content:"";position:absolute;inset-block:5px;inset-inline-start:5px;width:calc(50% - 7px);border-radius:12px;background:white;box-shadow:0 2px 9px #182fa015;z-index:-1;transition:translate .35s cubic-bezier(.2,.8,.2,1)}
.switch.doctor::before {translate:calc(100% + 4px)}
.switch.doctor:dir(rtl)::before {translate:calc(-100% - 4px)}
.switch button {justify-content:center;background:none;font-weight:500;min-height:44px}
.steps {margin-top:18px;gap:10px;font-size:.87rem;color:var(--muted)}
.steps li {gap:6px;white-space:nowrap}
.steps li+li {flex:1}
.steps li+li::before {content:"";height:1px;flex:1;background:var(--line)}
.steps span {font:600 14px Europa;display:grid;place-items:center;width:24px;height:24px;border-radius:50%;background:#eef2ff}
.steps [aria-current] {color:var(--green);font-weight:600}
.steps [aria-current] span {background:var(--green);color:white}
.steps .done span {background:var(--seafoam)}
aside {position:sticky;top:20px;height:calc(100svh - clamp(78px,6.5vw,104px) - var(--inset));min-height:480px;overflow:hidden;background:#2337b0;border-radius:34px;isolation:isolate}
aside img {position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:45% 40%;z-index:-2}
aside::after {content:"";position:absolute;inset:0;background:linear-gradient(0deg,#182988 0%,#2035b3d9 18%,#223eb31a 62%,transparent);z-index:-1}
.caption {position:absolute;inset:auto 0 0;padding:0 9% 9%;color:white}
.caption svg {width:43%;color:var(--seafoam);margin-bottom:20px}
.caption h2 {font-size:clamp(36px,3.85vw,64px);line-height:1.28}
.caption h2:lang(en) {line-height:1.06}
.caption span {color:var(--seafoam)}
@keyframes enter {from{opacity:0;translate:0 18px}}
@keyframes trace {from{stroke-dashoffset:1}}
@keyframes portrait {from{opacity:.4;transform:scale(1.045)}}
@media(prefers-reduced-motion:no-preference){
  .content, .caption h2 {animation:enter .55s ease-out backwards}
  .fields {animation:enter .55s .1s ease-out backwards}
  aside img {animation:portrait 1.1s ease-out}
  .caption path {stroke-dasharray:1;animation:trace 1.6s .15s ease-in-out backwards}
}
@media(max-width:980px){
  .account {grid-template-columns:55% 45%}
  .account .entry {padding-inline:1% 7%}
  .caption h2 {font-size:32px}
}
@media(max-width:790px){
  .account {grid-template-columns:minmax(0,1fr);grid-template-rows:auto auto 1fr;max-width:580px}
  header {min-height:72px}
  .tools {gap:12px;font-size:.9rem}
  .tools .language {padding-inline-start:12px;font-size:14px}
  .account .entry {padding:28px 0;align-items:start}
  .content {width:100%;margin:0 auto}
  .account :deep(.brand svg) {width:29px}
  aside {position:relative;top:auto;grid-row:2;min-height:0;height:clamp(120px,35vw,182px);border-radius:22px}
  aside img {width:64%;inset-inline-start:auto;object-position:50% 32%}
  aside::after {background:linear-gradient(to right,transparent 24%,#2337b0 60%)}
  aside:dir(ltr)::after {transform:scaleX(-1)}
  .caption {inset:0;display:flex;align-items:center;padding-inline:5%;padding-bottom:0}
  .caption h2 {font-size:clamp(18px,4.65vw,26px);max-width:55%}
  .caption svg {position:absolute;bottom:4%;inset-inline-end:26%;width:25%;margin:0}
  .fields {margin-top:22px;gap:16px}
  .other {font-size:.94rem;gap:6px}
  .steps {font-size:.78rem;gap:6px}
  .steps li {gap:4px}
  .steps span {width:20px;height:20px}
}
@media(max-width:440px){
  .tools svg {display:none}
  .tools .language {font-size:13px}
  .fields .btn {font-size:1rem;padding-inline:12px}
  .pair {gap:8px}
  .fields .pair input {padding-inline:10px}
}
@media(max-width:355px){
  .account {--inset:14px}
  .tools {gap:8px}
  .tools .language {padding-inline-start:8px}
  .steps {font-size:.72rem}
  .steps span {width:17px;height:17px}
}
</style>
