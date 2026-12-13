<script setup>
import { ref, onMounted, computed } from 'vue'
import { Check, X, GraduationCap } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { dateTime } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Avatar from '@/components/Avatar.vue'

const ui = useUi()
const d = ref(null)
const pick = ref({})
const tab = ref('pending')
const load = async () => { d.value = await api.get('/admin/enrollments') }
onMounted(load)
const list = computed(() => (d.value?.enrollments || []).filter((e) => (tab.value === 'pending' ? e.holat === 'pending' : e.holat !== 'pending')))
async function approve(e) { try { await api.post(`/admin/enrollments/${e.id}/approve`, { oqituvchiId: pick.value[e.id] || 0 }); ui.toast('Talaba kursga qabul qilindi'); load() } catch (err) { ui.error(err) } }
async function reject(e) { try { await api.post(`/admin/enrollments/${e.id}/reject`); ui.toast('Ariza rad etildi'); load() } catch (err) { ui.error(err) } }
</script>

<template>
  <div>
    <PageHeader title="Kursga yozilishlar" subtitle="Talabalarni kursga qabul qilish va o‘qituvchi biriktirish" />
    <div class="mb-5 flex w-fit rounded-xl border border-line bg-surface p-1">
      <button v-for="t in [{ k: 'pending', l: 'Kutilayotgan' }, { k: 'all', l: 'Ko‘rib chiqilgan' }]" :key="t.k" class="rounded-lg px-3.5 py-1.5 text-sm font-medium" :class="tab === t.k ? 'bg-brand-600 text-white' : 'text-ink-2'" @click="tab = t.k">{{ t.l }}</button>
    </div>
    <Loader v-if="!d" />
    <div v-else-if="list.length" class="card overflow-x-auto">
      <table class="table">
        <thead><tr><th>Talaba</th><th>Kurs</th><th>Sana</th><th>O‘qituvchi</th><th>Holat</th><th v-if="tab === 'pending'"></th></tr></thead>
        <tbody>
          <tr v-for="e in list" :key="e.id">
            <td><div class="flex items-center gap-3"><Avatar :name="e.talaba" :size="32" /><div><p class="font-semibold">{{ e.talaba }}</p><p class="text-xs text-ink-3">{{ e.elektron_pochta }}</p></div></div></td>
            <td class="max-w-[220px] truncate">{{ e.kurs }}</td>
            <td class="whitespace-nowrap text-ink-2">{{ dateTime(e.yozilgan_vaqt) }}</td>
            <td>
              <select v-if="tab === 'pending'" v-model="pick[e.id]" class="input h-9 w-48 text-[13px]"><option :value="undefined">Kurs muallifi</option><option v-for="t in d.teachers" :key="t.id" :value="t.id">{{ t.ism }}</option></select>
              <span v-else class="text-ink-2">{{ e.oqituvchi || '—' }}</span>
            </td>
            <td><StatusBadge :status="e.holat" /></td>
            <td v-if="tab === 'pending'" class="whitespace-nowrap text-right">
              <button class="btn btn-success btn-sm" @click="approve(e)"><Check class="h-3.5 w-3.5" /> Qabul</button>
              <button class="btn btn-ghost btn-sm hover:!text-rose-500" @click="reject(e)"><X class="h-3.5 w-3.5" /></button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-else class="card"><EmptyState :icon="GraduationCap" title="Arizalar yo‘q" text="Yangi arizalar shu yerda ko‘rinadi." /></div>
  </div>
</template>
