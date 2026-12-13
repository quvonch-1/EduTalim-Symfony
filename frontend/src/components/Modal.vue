<script setup>
import { X } from 'lucide-vue-next'
import { watch, onBeforeUnmount } from 'vue'
const props = defineProps({ open: Boolean, title: String, subtitle: String, size: { type: String, default: 'md' } })
const emit = defineEmits(['close'])
const widths = { sm: 'max-w-md', md: 'max-w-xl', lg: 'max-w-3xl', xl: 'max-w-5xl' }
const onKey = (e) => e.key === 'Escape' && emit('close')
watch(() => props.open, (o) => {
  document.body.style.overflow = o ? 'hidden' : ''
  o ? addEventListener('keydown', onKey) : removeEventListener('keydown', onKey)
})
onBeforeUnmount(() => { document.body.style.overflow = ''; removeEventListener('keydown', onKey) })
</script>

<template>
  <Teleport to="body">
    <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition duration-200" leave-active-class="transition duration-150">
      <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto bg-slate-950/50 p-0 backdrop-blur-sm sm:items-center sm:p-6" @mousedown.self="emit('close')">
        <div class="card w-full animate-pop rounded-b-none sm:rounded-b-2xl" :class="widths[size]" style="box-shadow: 0 30px 80px -20px rgb(0 0 0 / .45)">
          <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
            <div>
              <h2 class="text-lg font-bold">{{ title }}</h2>
              <p v-if="subtitle" class="mt-0.5 text-sm text-ink-2">{{ subtitle }}</p>
            </div>
            <button class="btn btn-ghost btn-icon -mr-2" aria-label="Yopish" @click="emit('close')"><X class="h-5 w-5" /></button>
          </div>
          <div class="max-h-[75vh] overflow-y-auto px-6 py-5"><slot /></div>
          <div v-if="$slots.footer" class="flex flex-wrap justify-end gap-2 border-t border-line bg-surface-2/50 px-6 py-4 rounded-b-2xl"><slot name="footer" /></div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
