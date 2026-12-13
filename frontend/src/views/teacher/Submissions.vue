<script setup>
import { ref, onMounted } from 'vue'
import { ChevronLeft, Download, Award, MessageSquare, Inbox } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { dateTime, relative } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Avatar from '@/components/Avatar.vue'

const props = defineProps({ id: String })
const ui = useUi()
const d = ref(null)
const grading = ref({})
const load = async () => {
  d.value = await api.get(`/teacher/assignments/${props.id}/submissions`)
  for (const s of d.value.submissions) grading.value[s.id] = { ball: s.ball ?? '', izoh: s.oqituvchi_izohi || '' }
}
onMounted(load)
async function grade(s) {
  try { await api.post(`/teacher/submissions/${s.id}/grade`, grading.value[s.id]); ui.toast('Baho qo‘yildi'); load() } catch (e) { ui.error(e) }
}
</script>

<template>
  <div>
    <RouterLink to="/oqituvchi/vazifalar" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-ink-2 hover:text-ink"><ChevronLeft class="h-4 w-4" /> Vazifalar</RouterLink>
    <template v-if="d">
      <PageHeader :title="d.assignment.nomi" :subtitle="`${d.submissions.length} ta javob · maksimal ${d.assignment.maksimal_ball} ball`" />
      <div class="card mb-6 whitespace-pre-line p-5 text-sm leading-relaxed text-ink-2">{{ d.assignment.topshiriq_matni }}</div>
      <div v-if="d.submissions.length" class="space-y-4">
        <div v-for="s in d.submissions" :key="s.id" class="card p-5">
          <div class="flex flex-wrap items-center gap-3">
            <Avatar :name="s.talaba" />
            <div class="min-w-0 flex-1"><p class="font-semibold">{{ s.talaba }}</p><p class="text-xs text-ink-3">{{ s.elektron_pochta }} · {{ dateTime(s.yuborilgan_vaqt) }} ({{ relative(s.yuborilgan_vaqt) }})</p></div>
            <StatusBadge :status="s.holat" />
            <a v-if="s.fayl_bor" :href="`/api/files/submission/${s.id}`" class="btn btn-secondary btn-sm"><Download class="h-3.5 w-3.5" /> Fayl</a>
          </div>
          <div v-if="s.talaba_izohi" class="mt-4 flex gap-2 rounded-xl bg-surface-2 p-3 text-sm"><MessageSquare class="mt-0.5 h-4 w-4 shrink-0 text-ink-3" /><span class="whitespace-pre-line break-words">{{ s.talaba_izohi }}</span></div>
          <form class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-[140px_1fr_auto]" @submit.prevent="grade(s)">
            <div class="relative"><Award class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" /><input v-model="grading[s.id].ball" type="number" min="0" :max="d.assignment.maksimal_ball" step="0.5" class="input pl-9" placeholder="Ball" required /></div>
            <input v-model="grading[s.id].izoh" class="input" placeholder="Talabaga izoh (ixtiyoriy)" />
            <button class="btn" :class="s.holat === 'reviewed' ? 'btn-secondary' : 'btn-primary'">{{ s.holat === 'reviewed' ? 'Yangilash' : 'Baholash' }}</button>
          </form>
        </div>
      </div>
      <div v-else class="card"><EmptyState :icon="Inbox" title="Hali javob yo‘q" /></div>
    </template>
    <Loader v-else />
  </div>
</template>
