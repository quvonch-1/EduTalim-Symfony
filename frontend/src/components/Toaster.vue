<script setup>
import { CheckCircle2, XCircle, Info, X } from 'lucide-vue-next'
import { useUi } from '@/stores/ui'
const ui = useUi()
const icons = { success: CheckCircle2, error: XCircle, info: Info }
const colors = { success: 'text-emerald-500', error: 'text-rose-500', info: 'text-brand-500' }
</script>

<template>
  <div class="pointer-events-none fixed inset-x-0 bottom-0 z-[60] flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6">
    <TransitionGroup enter-from-class="opacity-0 translate-y-3 scale-95" leave-to-class="opacity-0 translate-x-6" enter-active-class="transition duration-300" leave-active-class="transition duration-200">
      <div v-for="t in ui.toasts" :key="t.id" class="card pointer-events-auto flex w-full max-w-sm items-start gap-3 px-4 py-3.5" style="box-shadow: 0 16px 40px -12px rgb(0 0 0 / .25)">
        <component :is="icons[t.type]" class="mt-0.5 h-5 w-5 shrink-0" :class="colors[t.type]" />
        <p class="flex-1 text-sm font-medium">{{ t.message }}</p>
        <button class="text-ink-3 hover:text-ink" @click="ui.dismiss(t.id)"><X class="h-4 w-4" /></button>
      </div>
    </TransitionGroup>
  </div>
</template>
