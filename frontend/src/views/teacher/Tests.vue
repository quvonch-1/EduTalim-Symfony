<script setup>
import { ref, onMounted, computed } from 'vue'
import { Plus, ClipboardCheck, Pencil, Trash2, Search, Clock, Hash, Users } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'

const ui = useUi()
const list = ref(null)
const q = ref('')
const load = async () => { list.value = (await api.get('/teacher/tests')).tests }
onMounted(load)
const filtered = computed(() => (list.value || []).filter((t) => t.nomi.toLowerCase().includes(q.value.toLowerCase())))
async function remove(t) {
  if (!(await ui.confirm({ title: 'Testni o‘chirish', message: `“${t.nomi}” va unga oid barcha natijalar o‘chiriladi.`, confirmText: 'O‘chirish', danger: true }))) return
  try { await api.del('/teacher/tests/' + t.id); ui.toast('Test o‘chirildi'); load() } catch (e) { ui.error(e) }
}
</script>

<template>
  <div>
    <PageHeader title="Testlar" subtitle="Savollar banki va testlar boshqaruvi">
      <RouterLink to="/oqituvchi/testlar/yangi" class="btn btn-primary"><Plus class="h-4 w-4" /> Yangi test</RouterLink>
    </PageHeader>
    <div class="relative mb-5 sm:w-80"><Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" /><input v-model="q" class="input h-10 pl-9" placeholder="Test qidirish..." /></div>
    <Loader v-if="!list" />
    <div v-else-if="filtered.length" class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th>Test</th><th>Dars</th><th>Savollar</th><th>Vaqt</th><th>Urinishlar</th><th>O‘rtacha</th><th>Holat</th><th></th></tr></thead>
        <tbody>
          <tr v-for="t in filtered" :key="t.id">
            <td class="max-w-xs"><div class="flex items-center gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-brand-500/10 text-brand-500"><ClipboardCheck class="h-4 w-4" /></span><div class="min-w-0"><p class="truncate font-semibold">{{ t.nomi }}</p><p class="truncate text-xs text-ink-3">{{ t.kurs }}</p></div></div></td>
            <td class="max-w-[180px] truncate text-ink-2">{{ t.dars || '—' }}</td>
            <td><span class="flex items-center gap-1"><Hash class="h-3.5 w-3.5 text-ink-3" />{{ t.savollar }}</span></td>
            <td><span class="flex items-center gap-1"><Clock class="h-3.5 w-3.5 text-ink-3" />{{ t.vaqt_chegarasi_daqiqa }} daq</span></td>
            <td><span class="flex items-center gap-1"><Users class="h-3.5 w-3.5 text-ink-3" />{{ t.urinishlar }}</span></td>
            <td>{{ t.ortacha !== null ? t.ortacha.toFixed(1) : '—' }}</td>
            <td><StatusBadge :status="t.holat" /></td>
            <td class="text-right whitespace-nowrap">
              <RouterLink :to="`/oqituvchi/testlar/${t.id}`" class="btn btn-ghost btn-icon"><Pencil class="h-4 w-4" /></RouterLink>
              <button class="btn btn-ghost btn-icon hover:!text-rose-500" @click="remove(t)"><Trash2 class="h-4 w-4" /></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else class="card"><EmptyState :icon="ClipboardCheck" title="Testlar yo‘q"><RouterLink to="/oqituvchi/testlar/yangi" class="btn btn-primary">Test yaratish</RouterLink></EmptyState></div>
  </div>
</template>
