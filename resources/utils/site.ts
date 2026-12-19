import { computed, ref, watchEffect } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const language = document.cookie.match(/(?:^|; )dw_language=(ar|en)(?:;|$)/)?.[1]
export const arabic = ref((language ?? localStorage.getItem('language')) !== 'en')
export const t = (ar: string, en: string) => arabic.value ? ar : en
watchEffect(() => {
  const root = document.documentElement
  root.dir = t('rtl', 'ltr')
  root.lang = t('ar','en')
  document.cookie = `dw_language=${root.lang};path=/;max-age=31536000;SameSite=Lax`
  localStorage.setItem('language', root.lang)
})

export const carePages = ['doctors/index','doctors/show','appointments/booking']
export const patientPages = ['patients/index','appointments/index','records/index','profile/show','notifications/index']
export const patientScreen = computed(()=>visitor.value?.role==='patient' && patientPages.includes(usePage().component))
export const accountScreen = computed(() => usePage().component === 'profile/show')
const doctorPages = ['appointments/doctor', 'records/visit', 'verification/index', 'profile/show', 'notifications/index']
export const doctorScreen = computed(() => visitor.value?.role === 'doctor' && doctorPages.includes(usePage().component))
export const deskScreen = computed(() => usePage().component.startsWith('desk/'))
export const studioPages = ['marketing/index','auth/account','error',...carePages]

export const visitor = computed(() => usePage().props.auth?.user)
export function findDoctor(query = '') {
  router.get(visitor.value ? '/doctors' : '/login', query ? { q: query } : {})
}

export const specialties = [
  ['cardiologist','القلب','Cardiology'],
  ['dermatologist','الجلدية','Dermatology'],
  ['pediatrician','الأطفال','Pediatrics'],
  ['orthopedic','العظام','Orthopedics'],
  ['neurologist','الأعصاب','Neurology'],
  ['ophthalmologist','العيون','Ophthalmology'],
  ['gynecologist','النسائية','Gynecology'],
  ['psychiatrist','الطب النفسي','Psychiatry'],
  ['oncologist','الأورام','Oncology'],
  ['anesthesiologist','التخدير','Anesthesiology'],
]
export function specialty(value: string) {
  const entry = specialties.find(([key]) => value?.toLowerCase().startsWith(key))
  return entry ? t(entry[1],entry[2]) : value
}

export function message(errors: Record<string, string>) {
  const key = Object.keys(errors)[0]
  if (!key) return ''
  const original = errors[key]
  if (!arabic.value) return original
  if (original.includes('already booked')) return 'هذا الموعد محجوز، اختر وقتًا آخر.'
  if (original.includes('credentials')) return 'البريد الإلكتروني أو كلمة المرور غير صحيحة.'
  if (original.includes('taken')) return 'البريد الإلكتروني مستخدم بالفعل.'
  return ({ email:'تحقق من عنوان البريد الإلكتروني.', password:'استخدم كلمة مرور من 8 إلى 72 حرفًا.', date:'اختر موعدًا بعد اليوم.', time:'تحقق من وقت الموعد.', clinic_id:'اختر عيادة متاحة لهذا الطبيب.', doctor_id:'اختر الطبيب.' } as Record<string,string>)[key] || 'تحقق من البيانات المدخلة وحاول مرة أخرى.'
}
