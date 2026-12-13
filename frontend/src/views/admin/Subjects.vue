<script setup>
import { ref, onMounted } from 'vue'
import { Plus, Library, Trash2 } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Modal from '@/components/Modal.vue'

const ui = useUi()
const d = ref(null)
const f = ref(null)
const load = async () => { d.value = await api.get('/admin/subjects') }
onMounted(load)
const open = () => (f.value = { fan_nomi: '', fan_kodi: '', semestr: 1, tavsif: '', oqituvchi_id: '' })
async function save() { try { await api.post('/admin/subjects', f.value); ui.toast('Fan qo‘shildi'); f.value = null; load() } catch (e) { ui.error(e) } }
async function remove(s) {
  if (!(await ui.confirm({ title: 'Fanni o‘chirish', message: s.fan_nomi, confirmText: 'O‘chirish', danger: true }))) return
  await api.del('/admin/subjects/' + s.id); load()
}
</script>

<template>
  <div>
    <PageHeader title="Universitet fanlari" subtitle="O‘quv rejasidagi fanlar va mas’ul o‘qituvchilar">
      <button class="btn btn-primary" @click="open"><Plus class="h-4 w-4" /> Fan qo‘shish</button>
    </PageHeader>
    <Loader v-if="!d" />
    <div v-else-if="d.subjects.length" class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th>Kod</th><th>Fan</th><th>Semestr</th><th>O‘qituvchi</th><th>Holat</th><th></th></tr></thead>
        <tbody>
          <tr v-for="s in d.subjects" :key="s.id">
            <td class="font-mono text-xs font-semibold">{{ s.fan_kodi }}</td>
            <td><p class="font-semibold">{{ s.fan_nomi }}</p><p class="line-clamp-1 text-xs text-ink-3">{{ s.tavsif }}</p></td>
            <td>{{ s.semestr }}-semestr</td>
            <td class="text-ink-2">{{ s.oqituvchi || '—' }}</td>
            <td><StatusBadge :status="s.holat" /></td>
            <td class="text-right"><button class="btn btn-ghost btn-icon hover:!text-rose-500" @click="remove(s)"><Trash2 class="h-4 w-4" /></button></td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else class="card"><EmptyState :icon="Library" title="Fanlar kiritilmagan"><button class="btn btn-primary" @click="open">Fan qo‘shish</button></EmptyState></div>

    <Modal :open="!!f" title="Yangi fan" @close="f = null">
      <form v-if="f" id="sub-form" class="space-y-4" @submit.prevent="save">
        <div class="grid gap-4 sm:grid-cols-[1fr_140px]">
          <div><label class="label">Fan nomi</label><input v-model="f.fan_nomi" class="input" required /></div>
          <div><label class="label">Kod</label><input v-model="f.fan_kodi" class="input uppercase" placeholder="WEB101" required /></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div><label class="label">Semestr</label><input v-model.number="f.semestr" type="number" min="1" max="12" class="input" /></div>
          <div><label class="label">O‘qituvchi</label><select v-model="f.oqituvchi_id" class="input"><option value="">— Belgilanmagan —</option><option v-for="t in d.teachers" :key="t.id" :value="t.id">{{ t.ism }}</option></select></div>
        </div>
        <div><label class="label">Tavsif</label><textarea v-model="f.tavsif" rows="3" class="input"></textarea></div>
      </form>
      <template #footer><button class="btn btn-secondary" @click="f = null">Bekor qilish</button><button class="btn btn-primary" form="sub-form">Saqlash</button></template>
    </Modal>
  </div>
</template>
