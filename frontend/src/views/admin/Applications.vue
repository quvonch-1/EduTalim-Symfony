<script setup>
import { ref, onMounted } from 'vue'
import { Check, X, UserCheck } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { dateTime } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Avatar from '@/components/Avatar.vue'

const ui = useUi()
const list = ref(null)
const load = async () => { list.value = (await api.get('/admin/applications')).applications }
onMounted(load)
async function review(a, action) {
  const ok = await ui.confirm({ title: action === 'approve' ? 'Arizani tasdiqlash' : 'Arizani rad etish', message: action === 'approve' ? `${a.ism} o‘qituvchi rolini oladi.` : `${a.ism} oddiy talaba sifatida qoladi.`, confirmText: action === 'approve' ? 'Tasdiqlash' : 'Rad etish', danger: action !== 'approve' })
  if (!ok) return
  try { await api.post(`/admin/applications/${a.id}/${action}`); ui.toast('Ariza ko‘rib chiqildi'); load() } catch (e) { ui.error(e) }
}
</script>

<template>
  <div>
    <PageHeader title="O‘qituvchi arizalari" subtitle="O‘qituvchi bo‘lishni istaganlar" />
    <Loader v-if="!list" />
    <div v-else-if="list.length" class="grid gap-4 lg:grid-cols-2">
      <div v-for="a in list" :key="a.id" class="card p-5">
        <div class="flex items-center gap-3">
          <Avatar :name="a.ism" :size="44" />
          <div class="min-w-0 flex-1"><p class="font-bold">{{ a.ism }}</p><p class="truncate text-xs text-ink-3">{{ a.elektron_pochta }} · {{ dateTime(a.yaratilgan_vaqt) }}</p></div>
          <StatusBadge :status="a.holat" />
        </div>
        <p class="mt-4 rounded-xl bg-surface-2 p-3.5 text-sm leading-relaxed text-ink-2">{{ a.ariza_izohi || 'Izoh qoldirilmagan.' }}</p>
        <div v-if="a.holat === 'pending'" class="mt-4 flex justify-end gap-2">
          <button class="btn btn-secondary btn-sm hover:!text-rose-500" @click="review(a, 'reject')"><X class="h-3.5 w-3.5" /> Rad etish</button>
          <button class="btn btn-success btn-sm" @click="review(a, 'approve')"><Check class="h-3.5 w-3.5" /> Tasdiqlash</button>
        </div>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="UserCheck" title="Arizalar yo‘q" /></div>
  </div>
</template>
