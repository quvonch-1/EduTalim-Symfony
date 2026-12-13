<script setup>
import { ref, onMounted } from 'vue'
import { Plus, Video, ExternalLink, Ban, RotateCcw } from 'lucide-vue-next'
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
const courses = ref([])
const f = ref(null)
const load = async () => { list.value = (await api.get('/teacher/live')).sessions }
onMounted(async () => { load(); courses.value = (await api.get('/teacher/courses')).courses })
const open = () => (f.value = { kurs_id: courses.value[0]?.id, sarlavha: '', platforma: 'google_meet', uchrashuv_manzili: '', boshlanish_vaqti: '', tavsif: '' })
async function save() { try { await api.post('/teacher/live', f.value); ui.toast('Jonli dars rejalashtirildi'); f.value = null; load() } catch (e) { ui.error(e) } }
async function toggle(s) { try { await api.post(`/teacher/live/${s.id}/cancel`); load() } catch (e) { ui.error(e) } }
const platform = { zoom: 'Zoom', google_meet: 'Google Meet', other: 'Boshqa' }
</script>

<template>
  <div>
    <PageHeader title="Jonli darslar" subtitle="Zoom yoki Google Meet orqali onlayn mashg‘ulotlar">
      <button class="btn btn-primary" @click="open"><Plus class="h-4 w-4" /> Rejalashtirish</button>
    </PageHeader>
    <Loader v-if="!list" />
    <div v-else-if="list.length" class="card divide-y divide-line">
      <div v-for="s in list" :key="s.id" class="flex flex-wrap items-center gap-4 p-5">
        <span class="grid h-11 w-11 place-items-center rounded-xl bg-pink-500/15 text-pink-500"><Video class="h-5 w-5" /></span>
        <div class="min-w-0 flex-1"><p class="font-semibold">{{ s.sarlavha }}</p><p class="text-xs text-ink-3">{{ s.kurs }} · {{ platform[s.platforma] }} · {{ dateTime(s.boshlanish_vaqti) }} ({{ relative(s.boshlanish_vaqti) }})</p></div>
        <StatusBadge :status="s.holat" />
        <a :href="s.uchrashuv_manzili" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><ExternalLink class="h-3.5 w-3.5" /> Havola</a>
        <button class="btn btn-ghost btn-sm" @click="toggle(s)"><component :is="s.holat === 'scheduled' ? Ban : RotateCcw" class="h-3.5 w-3.5" /> {{ s.holat === 'scheduled' ? 'Bekor qilish' : 'Tiklash' }}</button>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="Video" title="Jonli darslar yo‘q"><button class="btn btn-primary" @click="open">Rejalashtirish</button></EmptyState></div>

    <Modal :open="!!f" title="Jonli dars rejalashtirish" @close="f = null">
      <form v-if="f" id="live-form" class="space-y-4" @submit.prevent="save">
        <div><label class="label">Kurs</label><select v-model="f.kurs_id" class="input"><option v-for="c in courses" :key="c.id" :value="c.id">{{ c.nomi }}</option></select></div>
        <div><label class="label">Sarlavha</label><input v-model="f.sarlavha" class="input" required /></div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div><label class="label">Platforma</label><select v-model="f.platforma" class="input"><option value="google_meet">Google Meet</option><option value="zoom">Zoom</option><option value="other">Boshqa</option></select></div>
          <div><label class="label">Boshlanish vaqti</label><input v-model="f.boshlanish_vaqti" type="datetime-local" class="input" required /></div>
        </div>
        <div><label class="label">Uchrashuv havolasi</label><input v-model="f.uchrashuv_manzili" type="url" class="input" placeholder="https://meet.google.com/..." required /></div>
        <div><label class="label">Tavsif</label><textarea v-model="f.tavsif" rows="3" class="input"></textarea></div>
      </form>
      <template #footer><button class="btn btn-secondary" @click="f = null">Bekor qilish</button><button class="btn btn-primary" form="live-form">Saqlash</button></template>
    </Modal>
  </div>
</template>
