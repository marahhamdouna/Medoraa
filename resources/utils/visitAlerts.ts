import { computed } from 'vue'
import { t } from './site'
export const labels=computed<Record<string,string>>(()=>({record:t('تقرير الزيارة متاح','Visit report available'),booked:t('تم تأكيد الحجز','Booking confirmed'),rescheduled:t('تم تعديل الموعد','Appointment changed'),cancelled:t('تم إلغاء الموعد','Appointment cancelled'),completed:t('اكتملت الزيارة','Visit completed')}))
export const date=(s:string)=>new Date(s).toLocaleString(t('ar-PS-u-nu-latn','en-GB'),{timeZone:'Asia/Jerusalem',dateStyle:'medium',timeStyle:'short'})
