<script setup>
import { AlertTriangle, HelpCircle } from 'lucide-vue-next'
import Modal from './Modal.vue'
import { useUi } from '@/stores/ui'
const ui = useUi()
</script>

<template>
  <Modal :open="!!ui.confirmState" size="sm" :title="ui.confirmState?.title" @close="ui.closeConfirm(false)">
    <div class="flex gap-4">
      <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full" :class="ui.confirmState?.danger ? 'bg-rose-500/10 text-rose-500' : 'bg-brand-500/10 text-brand-500'">
        <component :is="ui.confirmState?.danger ? AlertTriangle : HelpCircle" class="h-5 w-5" />
      </span>
      <p class="pt-2 text-sm text-ink-2">{{ ui.confirmState?.message }}</p>
    </div>
    <template #footer>
      <button class="btn btn-secondary" @click="ui.closeConfirm(false)">Bekor qilish</button>
      <button class="btn" :class="ui.confirmState?.danger ? 'btn-danger' : 'btn-primary'" @click="ui.closeConfirm(true)">{{ ui.confirmState?.confirmText }}</button>
    </template>
  </Modal>
</template>
