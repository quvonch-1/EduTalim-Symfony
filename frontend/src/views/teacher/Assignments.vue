<script setup>
import { ref, onMounted, watch } from 'vue'
import { Plus, FileText, Pencil, Trash2, Inbox, Clock } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { dateTime } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Modal from '@/components/Modal.vue'

const ui = useUi()
const list = ref(null)
const courses = ref([])
const lessons = ref([])
const f = ref(null)
const load = async () => { list.value = (await api.get('/teacher/assignments')).assignments }
onMounted(async () => { load(); courses.value = (await api.get('/teacher/courses')).courses })
watch(() => f.value?.kurs_id, async (id) => { lessons.value = id ? (await api.get('/teacher/courses/' + id)).lessons : [] })

function open(a) {
  f.value = a
    ? { ...a, dars_id: a.dars_id || '', topshirish_muddati: a.topshirish_muddati ? a.topshirish_muddati.slice(0, 16).replace(' ', 'T') : '', majburiy: !!a.majburiy }
    : { nomi: '', topshiriq_matni: '', kurs_id: courses.value[0]?.id || '', dars_id: '', topshirish_muddati: '', maksimal_ball: 100, majburiy: false }
}
async function save() {
  try {
    f.value.id ? await api.put('/teacher/assignments/' + f.value.id, f.value) : await api.post('/teacher/assignments', f.value)
    ui.toast('Vazifa saqlandi'); f.value = null; load()
  } catch (e) { ui.error(e) }
}
async function remove(a) {
  if (!(await ui.confirm({ title: 'Vazifani o‘chirish', message: `“${a.nomi}” va talabalarning javoblari o‘chiriladi.`, confirmText: 'O‘chirish', danger: true }))) return
  try { await api.del('/teacher/assignments/' + a.id); ui.toast('O‘chirildi'); load() } catch (e) { ui.error(e) }
}
</script>

<template>
  <div>
    <PageHeader title="Vazifalar" subtitle="Amaliy topshiriqlar va talabalar javoblari">
      <button class="btn btn-primary" @click="open(null)"><Plus class="h-4 w-4" /> Yangi vazifa</button>
    </PageHeader>
    <Loader v-if="!list" />
    <div v-else-if="list.length" class="grid gap-4 lg:grid-cols-2">
      <div v-for="a in list" :key="a.id" class="card flex flex-col p-5">
        <div class="flex items-start gap-3">
          <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-500/15 text-amber-500"><FileText class="h-5 w-5" /></span>
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2"><h3 class="font-bold">{{ a.nomi }}</h3><span v-if="a.majburiy" class="badge badge-red">Majburiy</span></div>
            <p class="mt-0.5 truncate text-xs text-ink-3">{{ a.kurs }}<template v-if="a.dars"> · {{ a.dars }}</template></p>
          </div>
          <div class="flex">
            <button class="btn btn-ghost btn-icon" @click="open(a)"><Pencil class="h-4 w-4" /></button>
            <button class="btn btn-ghost btn-icon hover:!text-rose-500" @click="remove(a)"><Trash2 class="h-4 w-4" /></button>
          </div>
        </div>
        <p class="mt-3 line-clamp-2 text-sm text-ink-2">{{ a.topshiriq_matni }}</p>
        <div class="mt-auto flex flex-wrap items-center gap-3 pt-4 text-xs text-ink-3">
          <span v-if="a.topshirish_muddati" class="flex items-center gap-1"><Clock class="h-3.5 w-3.5" /> {{ dateTime(a.topshirish_muddati) }}</span>
          <span>Maks: {{ a.maksimal_ball }} ball</span>
          <RouterLink :to="`/oqituvchi/vazifalar/${a.id}`" class="btn btn-sm ml-auto" :class="a.kutilmoqda ? 'btn-primary' : 'btn-secondary'">
            <Inbox class="h-3.5 w-3.5" /> {{ a.javoblar }} javob <span v-if="a.kutilmoqda" class="rounded-full bg-white/25 px-1.5">{{ a.kutilmoqda }} yangi</span>
          </RouterLink>
        </div>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="FileText" title="Vazifalar yo‘q"><button class="btn btn-primary" @click="open(null)">Vazifa yaratish</button></EmptyState></div>

    <Modal :open="!!f" :title="f?.id ? 'Vazifani tahrirlash' : 'Yangi vazifa'" size="lg" @close="f = null">
      <form v-if="f" id="as-form" class="space-y-4" @submit.prevent="save">
        <div><label class="label">Vazifa nomi</label><input v-model="f.nomi" class="input" required /></div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div><label class="label">Kurs</label><select v-model="f.kurs_id" class="input" required><option v-for="c in courses" :key="c.id" :value="c.id">{{ c.nomi }}</option></select></div>
          <div><label class="label">Dars</label><select v-model="f.dars_id" class="input"><option value="">— Umumiy —</option><option v-for="l in lessons" :key="l.id" :value="l.id">{{ l.tartib_raqami }}. {{ l.nomi }}</option></select></div>
        </div>
        <div><label class="label">Topshiriq matni</label><textarea v-model="f.topshiriq_matni" rows="6" class="input" required></textarea></div>
        <div class="grid gap-4 sm:grid-cols-3">
          <div><label class="label">Muddat</label><input v-model="f.topshirish_muddati" type="datetime-local" class="input" /></div>
          <div><label class="label">Maksimal ball</label><input v-model.number="f.maksimal_ball" type="number" min="1" class="input" /></div>
          <label class="flex cursor-pointer items-center gap-3 self-end rounded-xl border border-line px-3.5 h-11">
            <input v-model="f.majburiy" type="checkbox" class="h-4 w-4 accent-brand-600" /><span class="text-sm font-medium">Majburiy loyiha</span>
          </label>
        </div>
      </form>
      <template #footer>
        <button class="btn btn-secondary" @click="f = null">Bekor qilish</button>
        <button class="btn btn-primary" form="as-form">Saqlash</button>
      </template>
    </Modal>
  </div>
</template>
