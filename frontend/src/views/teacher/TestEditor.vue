<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { ChevronLeft, Plus, Trash2, Check, Save, Copy, GripVertical } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import Loader from '@/components/Loader.vue'

const props = defineProps({ id: String })
const isNew = props.id === 'yangi'
const ui = useUi()
const router = useRouter()
const courses = ref([])
const lessons = ref([])
const t = ref(null)
const questions = ref([])
const busy = ref(false)
const letters = 'ABCDEF'

const blank = () => ({ matn: '', variantlar: [0, 1, 2, 3].map((i) => ({ matn: '', togri: i === 0 })) })

onMounted(async () => {
  courses.value = (await api.get('/teacher/courses')).courses
  if (isNew) {
    t.value = { nomi: '', kurs_id: courses.value[0]?.id || '', dars_id: '', vaqt_chegarasi_daqiqa: 10, savol_uchun_ball: 1, holat: 'draft' }
    questions.value = [blank()]
  } else {
    const r = await api.get('/teacher/tests/' + props.id)
    t.value = { ...r.test, dars_id: r.test.dars_id || '' }
    questions.value = r.questions.length ? r.questions : [blank()]
  }
  await loadLessons()
})
async function loadLessons() {
  if (!t.value.kurs_id) return
  lessons.value = (await api.get('/teacher/courses/' + t.value.kurs_id)).lessons
}
const setCorrect = (q, i) => q.variantlar.forEach((o, j) => (o.togri = i === j))
const total = computed(() => questions.value.filter((q) => q.matn.trim()).length * Number(t.value?.savol_uchun_ball || 0))

async function save() {
  busy.value = true
  try {
    const body = { ...t.value, questions: questions.value }
    if (isNew) {
      const r = await api.post('/teacher/tests', body)
      ui.toast('Test yaratildi')
      router.replace('/oqituvchi/testlar/' + r.id)
    } else {
      await api.put('/teacher/tests/' + props.id, body)
      ui.toast('Test saqlandi')
    }
  } catch (e) { ui.error(e) } finally { busy.value = false }
}
</script>

<template>
  <div v-if="t" class="mx-auto max-w-4xl">
    <RouterLink to="/oqituvchi/testlar" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-ink-2 hover:text-ink"><ChevronLeft class="h-4 w-4" /> Testlar</RouterLink>
    <PageHeader :title="isNew ? 'Yangi test' : 'Testni tahrirlash'" :subtitle="`${questions.length} savol · maksimal ${total} ball`">
      <button class="btn btn-primary" :disabled="busy" @click="save"><Save class="h-4 w-4" /> Saqlash</button>
    </PageHeader>

    <div class="card p-6">
      <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Test nomi</label><input v-model="t.nomi" class="input" placeholder="Masalan: 1-mavzu bo‘yicha test" /></div>
        <div><label class="label">Kurs</label><select v-model="t.kurs_id" class="input" @change="t.dars_id = ''; loadLessons()"><option v-for="c in courses" :key="c.id" :value="c.id">{{ c.nomi }}</option></select></div>
        <div><label class="label">Dars (mavzu)</label><select v-model="t.dars_id" class="input"><option value="">— Kurs bo‘yicha umumiy —</option><option v-for="l in lessons" :key="l.id" :value="l.id">{{ l.tartib_raqami }}. {{ l.nomi }}</option></select></div>
        <div class="grid grid-cols-3 gap-3 sm:col-span-2">
          <div><label class="label">Vaqt (daqiqa)</label><input v-model.number="t.vaqt_chegarasi_daqiqa" type="number" min="1" max="300" class="input" /></div>
          <div><label class="label">Savol bali</label><input v-model.number="t.savol_uchun_ball" type="number" min="0.1" step="0.5" class="input" /></div>
          <div><label class="label">Holat</label><select v-model="t.holat" class="input"><option value="draft">Qoralama</option><option value="published">E’lon qilingan</option><option value="closed">Yopilgan</option></select></div>
        </div>
      </div>
    </div>

    <TransitionGroup tag="div" class="mt-6 space-y-4" enter-from-class="opacity-0 -translate-y-2" enter-active-class="transition" leave-to-class="opacity-0" leave-active-class="transition">
      <div v-for="(q, qi) in questions" :key="qi" class="card p-5">
        <div class="flex items-start gap-3">
          <GripVertical class="mt-3 h-4 w-4 text-ink-3" />
          <span class="mt-1.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-brand-600 text-sm font-bold text-white">{{ qi + 1 }}</span>
          <textarea v-model="q.matn" rows="2" class="input flex-1" placeholder="Savol matni..."></textarea>
          <div class="flex flex-col gap-1">
            <button class="btn btn-ghost btn-icon" title="Nusxalash" @click="questions.splice(qi + 1, 0, JSON.parse(JSON.stringify(q)))"><Copy class="h-4 w-4" /></button>
            <button class="btn btn-ghost btn-icon hover:!text-rose-500" title="O‘chirish" :disabled="questions.length === 1" @click="questions.splice(qi, 1)"><Trash2 class="h-4 w-4" /></button>
          </div>
        </div>
        <div class="mt-4 grid gap-2 pl-[60px] sm:grid-cols-2">
          <div v-for="(o, oi) in q.variantlar" :key="oi" class="flex items-center gap-2 rounded-xl border-2 p-1.5 pl-2 transition" :class="o.togri ? 'border-emerald-500/60 bg-emerald-500/5' : 'border-line'">
            <button type="button" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-xs font-bold transition" :class="o.togri ? 'bg-emerald-500 text-white' : 'bg-surface-3 text-ink-2 hover:bg-emerald-500/20'"
              :title="'To‘g‘ri javob sifatida belgilash'" @click="setCorrect(q, oi)">
              <Check v-if="o.togri" class="h-4 w-4" /><template v-else>{{ letters[oi] }}</template>
            </button>
            <input v-model="o.matn" class="min-w-0 flex-1 bg-transparent px-1 text-sm outline-none" :placeholder="`${letters[oi]} variant`" />
            <button v-if="q.variantlar.length > 2" class="p-1 text-ink-3 hover:text-rose-500" @click="q.variantlar.splice(oi, 1); if (!q.variantlar.some((x) => x.togri)) q.variantlar[0].togri = true"><Trash2 class="h-3.5 w-3.5" /></button>
          </div>
          <button v-if="q.variantlar.length < 6" class="rounded-xl border-2 border-dashed border-line px-3 py-2.5 text-sm text-ink-3 hover:border-brand-500/50 hover:text-brand-600" @click="q.variantlar.push({ matn: '', togri: false })">+ Variant qo‘shish</button>
        </div>
      </div>
    </TransitionGroup>
    <button class="mt-4 flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-line-strong py-5 font-semibold text-ink-2 transition hover:border-brand-500 hover:bg-brand-500/5 hover:text-brand-600" @click="questions.push(blank())">
      <Plus class="h-5 w-5" /> Savol qo‘shish
    </button>
    <div class="sticky bottom-4 mt-6 flex justify-end"><button class="btn btn-primary btn-lg shadow-2xl" :disabled="busy" @click="save"><Save class="h-4 w-4" /> Testni saqlash</button></div>
  </div>
  <Loader v-else :rows="4" />
</template>
