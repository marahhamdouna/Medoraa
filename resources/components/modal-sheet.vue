<script setup lang="ts">
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/vue'
import { X } from '@lucide/vue'
import { paused } from '../utils/motion'
import { t, patientScreen, doctorScreen, deskScreen } from '../utils/site'
defineProps<{title:string}>()
const emit = defineEmits(['close'])
</script>
<template>
  <Dialog :open="true" class="sheet" :class="{studio:patientScreen||doctorScreen||deskScreen,still:paused}" @close="emit('close')">
    <div class="screen">
      <DialogPanel class="panel">
        <button class="close" :aria-label="t('إغلاق','Close')" @click="emit('close')"><X/></button>
        <DialogTitle as="h2">{{ title }}</DialogTitle>
        <slot/>
      </DialogPanel>
    </div>
  </Dialog>
</template>
