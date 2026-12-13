<script setup>
// Dars matnini ko'rinishli tahrirlash (Word'ga o'xshash). HTML kodi foydalanuvchiga ko'rsatilmaydi:
// matn talaba ko'radigan ko'rinishda tahrirlanadi, saqlashda brauzer uni HTML qilib beradi.
import { ref, watch, nextTick, onMounted, onBeforeUnmount } from 'vue'
import {
  X, Save, Undo2, Redo2, Bold, Italic, Underline, Heading2, Heading3, Pilcrow, List, ListOrdered,
  Quote, SquareCode, Link2, Image, Eraser, Upload,
} from 'lucide-vue-next'

const props = defineProps({
  open: Boolean,
  title: { type: String, default: 'Dars matni' },
  modelValue: { type: String, default: '' },
  saving: Boolean,
})
const emit = defineEmits(['close', 'save'])

const area = ref(null)
const fileInput = ref(null)
const dirty = ref(false)
const words = ref(0)
let initial = ''

function load() {
  if (!area.value) return
  area.value.innerHTML = props.modelValue || '<p><br></p>'
  initial = area.value.innerHTML
  dirty.value = false
  count()
}
function count() { words.value = (area.value?.innerText.match(/\S+/g) || []).length }
function onInput() { dirty.value = area.value.innerHTML !== initial; count() }

watch(() => props.open, (o) => { if (o) nextTick(() => { load(); area.value?.focus() }) })

function cmd(name, value = null) {
  area.value.focus()
  document.execCommand(name, false, value)
  onInput()
}
const block = (tag) => cmd('formatBlock', `<${tag}>`)

function addLink() {
  const url = prompt('Havola manzili (https://...)', 'https://')
  if (url && /^https?:\/\//i.test(url)) cmd('createLink', url)
}
function addImageUrl() {
  const url = prompt('Rasm manzili (https://...)', 'https://')
  if (url && /^https?:\/\//i.test(url)) cmd('insertImage', url)
}
// Mavjud darslardagi kabi rasm matn ichiga joylanadi, alohida fayl yuklash shart emas.
function onFile(e) {
  const f = e.target.files?.[0]
  e.target.value = ''
  if (!f || !f.type.startsWith('image/')) return
  if (f.size > 3 * 1024 * 1024) { alert('Rasm 3 MB dan katta bo‘lmasin.'); return }
  const r = new FileReader()
  r.onload = () => cmd('insertImage', r.result)
  r.readAsDataURL(f)
}

// Boshqa joydan nusxalangan matn ortiqcha uslublarsiz, oddiy matn bo'lib qo'yiladi.
function onPaste(e) {
  e.preventDefault()
  cmd('insertText', e.clipboardData.getData('text/plain'))
}

const tools = [
  [{ i: Undo2, t: 'Bekor qilish (Ctrl+Z)', r: () => cmd('undo') }, { i: Redo2, t: 'Qaytarish (Ctrl+Y)', r: () => cmd('redo') }],
  [{ i: Heading2, t: 'Katta sarlavha', r: () => block('h2') }, { i: Heading3, t: 'Kichik sarlavha', r: () => block('h3') }, { i: Pilcrow, t: 'Oddiy matn', r: () => block('p') }],
  [{ i: Bold, t: 'Qalin (Ctrl+B)', r: () => cmd('bold') }, { i: Italic, t: 'Qiya (Ctrl+I)', r: () => cmd('italic') }, { i: Underline, t: 'Tagiga chizilgan (Ctrl+U)', r: () => cmd('underline') }],
  [{ i: List, t: 'Belgili ro‘yxat', r: () => cmd('insertUnorderedList') }, { i: ListOrdered, t: 'Raqamli ro‘yxat', r: () => cmd('insertOrderedList') }, { i: Quote, t: 'Eslatma bloki', r: () => block('blockquote') }, { i: SquareCode, t: 'Misol bloki (talabaga kod namunasi)', r: () => block('pre') }],
  [{ i: Link2, t: 'Havola qo‘shish', r: addLink }, { i: Upload, t: 'Kompyuterdan rasm qo‘shish', r: () => fileInput.value.click() }, { i: Image, t: 'Internetdagi rasm', r: addImageUrl }, { i: Eraser, t: 'Uslubni tozalash', r: () => cmd('removeFormat') }],
]

function save() { if (!props.saving && dirty.value) emit('save', area.value.innerHTML) }
function onKey(ev) {
  if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 's') { ev.preventDefault(); save() }
  if (ev.key === 'Escape') close()
}
function close() {
  if (dirty.value && !confirm('Saqlanmagan o‘zgarishlar bor. Baribir yopilsinmi?')) return
  emit('close')
}

const onBeforeUnload = (e) => { if (props.open && dirty.value) { e.preventDefault(); e.returnValue = '' } }
onMounted(() => { window.addEventListener('beforeunload', onBeforeUnload); if (props.open) load() })
onBeforeUnmount(() => window.removeEventListener('beforeunload', onBeforeUnload))
defineExpose({ markSaved: () => { initial = area.value.innerHTML; dirty.value = false } })
</script>

<template>
  <Teleport to="body">
    <Transition enter-active-class="transition duration-200" enter-from-class="opacity-0 scale-[0.98]" leave-active-class="transition duration-150" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 z-50 flex flex-col bg-canvas" @keydown="onKey">
        <header class="border-b border-line bg-surface">
          <div class="flex items-center gap-3 px-4 py-2.5">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-violet-500 text-white shadow-lg shadow-brand-500/30"><Pilcrow class="h-4 w-4" /></span>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-bold">{{ title }}</p>
              <p class="text-[11px] text-ink-3">{{ words }} so‘z <span v-if="dirty" class="ml-1 font-semibold text-amber-500">● saqlanmagan</span></p>
            </div>
            <button class="btn btn-primary btn-sm shine" :disabled="saving || !dirty" @click="save">
              <span v-if="saving" class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span><Save v-else class="h-4 w-4" />
              Saqlash <kbd class="hidden rounded bg-white/20 px-1 text-[10px] sm:inline">Ctrl+S</kbd>
            </button>
            <button class="btn btn-ghost btn-icon" title="Yopish (Esc)" @click="close"><X class="h-5 w-5" /></button>
          </div>
          <!-- Asboblar paneli -->
          <div class="flex flex-wrap items-center gap-1 border-t border-line px-3 py-1.5">
            <template v-for="(g, gi) in tools" :key="gi">
              <span v-if="gi" class="mx-1 h-5 w-px bg-line"></span>
              <button v-for="b in g" :key="b.t" type="button" class="btn btn-ghost btn-icon h-8 w-8" :title="b.t" @mousedown.prevent @click="b.r"><component :is="b.i" class="h-4 w-4" /></button>
            </template>
            <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="onFile" />
          </div>
        </header>

        <!-- Talaba ko'radigan ko'rinishda tahrirlanadi -->
        <div class="min-h-0 flex-1 overflow-y-auto bg-surface-2/50 px-3 py-6 sm:px-6">
          <div class="card mx-auto max-w-4xl p-6 sm:p-10">
            <div ref="area" contenteditable="true" spellcheck="false" class="prose-lesson min-h-[60vh] outline-none"
              @input="onInput" @paste="onPaste"></div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
