<script setup>
import { ref, onMounted, computed } from 'vue'
import { FileText, Clock, Upload, Award, MessageSquare, Download, Paperclip } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { dateTime, relative } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Modal from '@/components/Modal.vue'

const ui = useUi()
const list = ref(null)
const active = ref(null)
const note = ref('')
const file = ref(null)
const busy = ref(false)
const drag = ref(false)
const tab = ref('todo')

const load = async () => { list.value = (await api.get('/student/assignments')).assignments }
onMounted(load)
const filtered = computed(() => (list.value || []).filter((a) => (tab.value === 'todo' ? !a.javob_id : tab.value === 'sent' ? a.javob_id && a.javob_holati !== 'reviewed' : a.javob_holati === 'reviewed')))
const counts = computed(() => ({
  todo: (list.value || []).filter((a) => !a.javob_id).length,
  sent: (list.value || []).filter((a) => a.javob_id && a.javob_holati !== 'reviewed').length,
  done: (list.value || []).filter((a) => a.javob_holati === 'reviewed').length,
}))
const overdue = (a) => a.topshirish_muddati && new Date(a.topshirish_muddati.replace(' ', 'T')) < new Date()

function open(a) { active.value = a; note.value = a.talaba_izohi || ''; file.value = null }
function onDrop(e) { drag.value = false; file.value = e.dataTransfer.files[0] || null }

async function send() {
  const fd = new FormData()
  if (file.value) fd.append('fayl', file.value)
  fd.append('izoh', note.value)
  busy.value = true
  try {
    await api.post(`/student/assignments/${active.value.id}/submit`, fd)
    ui.toast('Javob yuborildi!')
    active.value = null
    await load()
  } catch (e) { ui.error(e) } finally { busy.value = false }
}
</script>

<template>
  <div>
    <PageHeader title="Vazifalar" subtitle="Amaliy topshiriqlarni bajaring va o‘qituvchidan baho oling" />
    <div class="mb-5 flex w-fit rounded-xl border border-line bg-surface p-1">
      <button v-for="t in [{ k: 'todo', l: 'Bajarilishi kerak' }, { k: 'sent', l: 'Tekshirilmoqda' }, { k: 'done', l: 'Baholangan' }]" :key="t.k"
        class="flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-sm font-medium transition" :class="tab === t.k ? 'bg-brand-600 text-white' : 'text-ink-2 hover:text-ink'" @click="tab = t.k">
        {{ t.l }} <span class="rounded-full px-1.5 text-xs" :class="tab === t.k ? 'bg-white/20' : 'bg-surface-3'">{{ counts[t.k] }}</span>
      </button>
    </div>
    <Loader v-if="!list" />
    <div v-else-if="filtered.length" class="space-y-3">
      <div v-for="a in filtered" :key="a.id" class="card flex flex-col gap-4 p-5 md:flex-row md:items-center">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl" :class="a.javob_holati === 'reviewed' ? 'bg-emerald-500/15 text-emerald-500' : 'bg-amber-500/15 text-amber-500'"><FileText class="h-5 w-5" /></span>
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-2">
            <h3 class="font-bold">{{ a.nomi }}</h3>
            <span v-if="a.majburiy" class="badge badge-red">Majburiy loyiha</span>
          </div>
          <p class="mt-1 line-clamp-2 text-sm text-ink-2">{{ a.topshiriq_matni }}</p>
          <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-3">
            <span>{{ a.kurs }}<template v-if="a.dars"> · {{ a.dars }}</template></span>
            <span v-if="a.topshirish_muddati" class="flex items-center gap-1" :class="overdue(a) && !a.javob_id && 'font-semibold text-rose-500'"><Clock class="h-3 w-3" /> {{ dateTime(a.topshirish_muddati) }} ({{ relative(a.topshirish_muddati) }})</span>
          </div>
          <div v-if="a.oqituvchi_izohi" class="mt-3 flex gap-2 rounded-xl bg-surface-2 p-3 text-sm"><MessageSquare class="mt-0.5 h-4 w-4 shrink-0 text-brand-500" /> {{ a.oqituvchi_izohi }}</div>
        </div>
        <div class="flex items-center gap-3 md:flex-col md:items-end">
          <div v-if="a.javob_holati === 'reviewed'" class="flex items-center gap-1.5 font-display text-xl font-extrabold text-emerald-500"><Award class="h-5 w-5" /> {{ a.ball }} / {{ a.maksimal_ball }}</div>
          <StatusBadge v-else-if="a.javob_holati" :status="a.javob_holati" />
          <button v-if="a.javob_holati !== 'reviewed'" class="btn btn-sm" :class="a.javob_id ? 'btn-secondary' : 'btn-primary'" @click="open(a)">
            <Upload class="h-3.5 w-3.5" /> {{ a.javob_id ? 'Qayta yuborish' : 'Javob yuborish' }}
          </button>
          <a v-if="a.fayl_bor" :href="`/api/files/submission/${a.javob_id}`" class="btn btn-ghost btn-sm"><Download class="h-3.5 w-3.5" /> Faylim</a>
        </div>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="FileText" title="Bu bo‘limda vazifa yo‘q" text="Yangi vazifalar paydo bo‘lganda shu yerda ko‘rasiz." /></div>

    <Modal :open="!!active" :title="active?.nomi" :subtitle="active?.kurs" size="lg" @close="active = null">
      <div class="rounded-xl bg-surface-2 p-4 text-sm leading-relaxed whitespace-pre-line">{{ active?.topshiriq_matni }}</div>
      <label class="mt-5 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed p-8 text-center transition"
        :class="drag ? 'border-brand-500 bg-brand-500/5' : 'border-line-strong hover:border-brand-500/60'"
        @dragover.prevent="drag = true" @dragleave="drag = false" @drop.prevent="onDrop">
        <input type="file" class="sr-only" @change="file = $event.target.files[0]" />
        <span class="grid h-12 w-12 place-items-center rounded-full bg-brand-500/10 text-brand-500"><Upload class="h-5 w-5" /></span>
        <p v-if="file" class="mt-3 flex items-center gap-2 text-sm font-semibold"><Paperclip class="h-4 w-4" />{{ file.name }}</p>
        <template v-else>
          <p class="mt-3 text-sm font-semibold">Faylni shu yerga tashlang yoki tanlang</p>
          <p class="mt-1 text-xs text-ink-3">PDF, DOCX, ZIP, rasm va boshqalar · 20 MB gacha</p>
        </template>
      </label>
      <div class="mt-4"><label class="label">Izoh yoki javob matni</label><textarea v-model="note" rows="4" class="input" placeholder="GitHub havolasi, izoh yoki javob..."></textarea></div>
      <template #footer>
        <button class="btn btn-secondary" @click="active = null">Bekor qilish</button>
        <button class="btn btn-primary" :disabled="busy || (!file && !note.trim())" @click="send"><Upload class="h-4 w-4" /> Yuborish</button>
      </template>
    </Modal>
  </div>
</template>
