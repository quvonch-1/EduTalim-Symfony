<script setup>
import { ref, onMounted } from 'vue'
import { Send, Trash2, Newspaper } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { relative } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'

const ui = useUi()
const list = ref(null)
const courses = ref([])
const f = ref({ kurs_id: '', sarlavha: '', matn: '' })
const load = async () => { list.value = (await api.get('/teacher/news')).news }
onMounted(async () => { load(); courses.value = (await api.get('/teacher/courses')).courses; f.value.kurs_id = courses.value[0]?.id || '' })
async function post() {
  try { await api.post('/teacher/news', f.value); ui.toast('Yangilik e’lon qilindi'); f.value.sarlavha = f.value.matn = ''; load() } catch (e) { ui.error(e) }
}
async function remove(n) {
  if (!(await ui.confirm({ title: 'Yangilikni o‘chirish', message: n.sarlavha, confirmText: 'O‘chirish', danger: true }))) return
  await api.del('/teacher/news/' + n.id); load()
}
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <PageHeader title="Yangiliklar" subtitle="Talabalaringizga e’lon yuboring" />
    <form class="card mb-6 space-y-3 p-5" @submit.prevent="post">
      <div class="grid gap-3 sm:grid-cols-[1fr_1.4fr]">
        <select v-model="f.kurs_id" class="input" required><option v-for="c in courses" :key="c.id" :value="c.id">{{ c.nomi }}</option></select>
        <input v-model="f.sarlavha" class="input" placeholder="Sarlavha" required />
      </div>
      <textarea v-model="f.matn" rows="3" class="input" placeholder="Talabalarga xabaringiz..." required></textarea>
      <div class="flex justify-end"><button class="btn btn-primary"><Send class="h-4 w-4" /> E’lon qilish</button></div>
    </form>
    <Loader v-if="!list" />
    <div v-else-if="list.length" class="space-y-3">
      <div v-for="n in list" :key="n.id" class="card p-5">
        <div class="flex items-start justify-between gap-3">
          <div><p class="text-xs text-ink-3">{{ n.kurs }} · {{ relative(n.yaratilgan_vaqt) }}</p><h3 class="mt-1 font-bold">{{ n.sarlavha }}</h3></div>
          <button class="btn btn-ghost btn-icon hover:!text-rose-500" @click="remove(n)"><Trash2 class="h-4 w-4" /></button>
        </div>
        <p class="mt-2 whitespace-pre-line text-sm text-ink-2">{{ n.matn }}</p>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="Newspaper" title="Hali yangilik yo‘q" /></div>
  </div>
</template>
