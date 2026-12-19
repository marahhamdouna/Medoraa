<script setup lang="ts">
import { Camera, ImagePlus, Trash2 } from '@lucide/vue'
import { useForm } from '@inertiajs/vue3'
import { t } from '../utils/site'

const props = defineProps<{ photo: string | null; specialty: string }>()
const upload = useForm<{ photo: File | null }>({ photo: null })
const removal = useForm({})
const preview = ref('')
const preparing = ref(false)
const confirmRemoval = ref(false)
const notice = ref<'saved' | 'removed'>()
const inputError = ref('')
let selection = 0

function clearPreview() {
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = ''
  upload.reset()
}

async function selectPhoto(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return

  const current = ++selection
  clearPreview()
  notice.value = undefined
  inputError.value = ''
  upload.clearErrors()
  removal.clearErrors()
  if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 12 * 1024 * 1024) {
    inputError.value = 'format'
    return
  }

  preparing.value = true
  let bitmap: ImageBitmap | undefined
  try {
    bitmap = await createImageBitmap(file)
    const side = Math.min(bitmap.width, bitmap.height)
    if (side < 128) throw new Error('Image too small')

    const canvas = document.createElement('canvas')
    canvas.width = canvas.height = Math.min(side, 640)
    const context = canvas.getContext('2d')
    if (!context) throw new Error('Image processing unavailable')
    context.drawImage(bitmap, (bitmap.width - side) / 2, (bitmap.height - side) / 2, side, side, 0, 0, canvas.width, canvas.height)
    const image = await new Promise<Blob | null>(resolve => canvas.toBlob(resolve, 'image/webp', .88))
    if (!image) throw new Error('Image encoding failed')
    if (current !== selection) return

    upload.photo = new File([image], image.type === 'image/webp' ? 'portrait.webp' : 'portrait.png', { type: image.type })
    preview.value = URL.createObjectURL(upload.photo)
  } catch {
    if (current === selection) inputError.value = 'decode'
  } finally {
    bitmap?.close()
    if (current === selection) preparing.value = false
  }
}

function save() {
  if (!upload.photo || upload.processing) return
  upload.post('/profile/photo', {
    preserveScroll: true,
    onSuccess: () => {
      clearPreview()
      notice.value = 'saved'
    },
  })
}

function remove() {
  removal.delete('/profile/photo', {
    preserveScroll: true,
    onSuccess: () => {
      clearPreview()
      inputError.value = ''
      upload.clearErrors()
      notice.value = 'removed'
    },
    onFinish: () => { confirmRemoval.value = false },
  })
}

onUnmounted(() => {
  selection++
  if (preview.value) URL.revokeObjectURL(preview.value)
})
</script>

<template>
  <section class="portrait-settings" aria-labelledby="portrait-heading">
    <doctor-symbol :photo="preview || props.photo" :specialty="specialty"/>
    <div>
      <h2 id="portrait-heading"><Camera :size="19"/>{{t('الصورة الشخصية','Profile photo')}}</h2>
      <p>{{t('تظهر صورتك في دليل الأطباء وصفحة الحجز بعد اعتماد حسابك.','Your photo appears in the directory and on the booking page once your account is approved.')}}</p>
      <p id="portrait-formats" class="formats">{{t('JPG أو PNG أو WebP، حتى 12 ميغابايت.','JPG, PNG or WebP, up to 12 MB.')}}</p>
      <div class="portrait-actions">
        <label class="photo-button textlink">
          <ImagePlus :size="17"/>
          {{preparing?t('جارٍ تجهيز الصورة…','Preparing photo…'):t('اختر صورة','Choose photo')}}
          <input class="sr-only" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="portrait-formats" :disabled="preparing || upload.processing || removal.processing" @change="selectPhoto">
        </label>
        <button v-if="preview" class="btn" type="button" :disabled="upload.processing" @click="save">{{t('حفظ الصورة','Save photo')}}</button>
        <button v-if="preview" class="textlink" type="button" :disabled="upload.processing" @click="clearPreview">{{t('تجاهل المعاينة','Discard preview')}}</button>
        <button v-else-if="props.photo" class="textlink remove-photo" type="button" :disabled="preparing || removal.processing" @click="confirmRemoval=true"><Trash2 :size="16"/>{{t('حذف الصورة','Remove photo')}}</button>
      </div>
      <p v-if="inputError === 'format'" role="alert">{{t('اختر صورة بإحدى الصيغ والأحجام المذكورة.','Choose an image in one of the listed formats and within the size limit.')}}</p>
      <p v-else-if="inputError" role="alert">{{t('تعذّر تجهيز الصورة. جرّب صورة واضحة بحجم 128 × 128 بكسل على الأقل.','Unable to prepare this photo. Try a clear image at least 128 × 128 pixels.')}}</p>
      <p v-else-if="upload.hasErrors || removal.hasErrors" role="alert">{{t('تعذّر تحديث الصورة. حاول مجددًا.','The photo could not be updated. Try again.')}}</p>
      <p v-else-if="notice" role="status">{{notice==='saved'?t('تم حفظ الصورة.','Photo saved.'):t('تم حذف الصورة.','Photo removed.')}}</p>
    </div>
    <modal-sheet v-if="confirmRemoval" :title="t('حذف الصورة الشخصية؟','Remove profile photo?')" @close="confirmRemoval=false">
      <div class="fields">
        <p>{{t('بعد الحذف يظهر رمز تخصصك مكان الصورة.','Your specialty icon will take its place.')}}</p>
        <button class="btn" type="button" :disabled="removal.processing" @click="remove">{{t('حذف الصورة','Remove photo')}}</button>
        <button type="button" @click="confirmRemoval=false">{{t('رجوع','Back')}}</button>
      </div>
    </modal-sheet>
  </section>
</template>

<style scoped>
.portrait-settings {
  display: grid;
  grid-template-columns: auto minmax(0, 1fr);
  align-items: start;
  gap: clamp(12px, 3vw, 25px);
  margin-block: 22px;
  padding: clamp(14px, 3vw, 23px);
  background: var(--doctor-surface, #eff3ff);
  border-radius: 17px;
  --symbol: 80px;
}
h2 { display: flex; align-items: center; gap: 8px; font-size: 1.15rem; }
h2 svg { color: var(--green); flex-shrink: 0; }
p { margin-top: 5px; font-size: .92rem; }
.formats { font-size: .84rem; }
.portrait-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 4px 14px; margin-top: 9px; }
.portrait-actions :is(button, label) { min-height: 44px; }
.photo-button { cursor: pointer; }
.photo-button:focus-within { outline: 2px solid var(--green); outline-offset: 3px; border-radius: 6px; }
.remove-photo { color: var(--danger); }
@media (max-width: 430px) { .portrait-settings { --symbol: 58px; } .portrait-actions { column-gap: 10px; } }
</style>
