<script setup>
import { ref, onMounted, computed } from 'vue'
import { Swords, Plus, Check, X, Play, Trophy, Clock } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { relative } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Modal from '@/components/Modal.vue'
import Avatar from '@/components/Avatar.vue'

const ui = useUi()
const d = ref(null)
const show = ref(false)
const f = ref({ raqibId: '', testId: '' })
const load = async () => { d.value = await api.get('/student/duels') }
onMounted(load)

const tests = computed(() => {
  const opp = d.value?.classmates.filter((c) => c.id === Number(f.value.raqibId)).map((c) => c.kurs_id) || []
  return (d.value?.tests || []).filter((t) => !f.value.raqibId || opp.includes(t.kurs_id))
})
const mates = computed(() => [...new Map((d.value?.classmates || []).map((c) => [c.id, c])).values()])
const myScore = (x) => (x.boshlovchi_id === d.value.me ? x.boshlovchi_balli : x.raqib_balli)
const oppName = (x) => (x.boshlovchi_id === d.value.me ? x.raqib : x.boshlovchi)

async function create() {
  try { await api.post('/student/duels', f.value); ui.toast('Taklif yuborildi!'); show.value = false; f.value = { raqibId: '', testId: '' }; load() } catch (e) { ui.error(e) }
}
async function answer(x, action) {
  try { await api.post(`/student/duels/${x.id}/${action}`); ui.toast(action === 'accept' ? 'Taklif qabul qilindi — omad!' : 'Taklif rad etildi'); load() } catch (e) { ui.error(e) }
}
</script>

<template>
  <div>
    <PageHeader title="Bellashuvlar" subtitle="Kursdoshingizni test bo‘yicha bellashuvga chorlang">
      <button class="btn btn-primary" @click="show = true"><Plus class="h-4 w-4" /> Yangi bellashuv</button>
    </PageHeader>
    <Loader v-if="!d" />
    <div v-else-if="d.duels.length" class="grid gap-4 lg:grid-cols-2">
      <div v-for="x in d.duels" :key="x.id" class="card p-5">
        <div class="flex items-center justify-between">
          <StatusBadge :status="x.holat" />
          <span class="text-xs text-ink-3">{{ relative(x.yaratilgan_vaqt) }}</span>
        </div>
        <div class="mt-4 flex items-center justify-between gap-3">
          <div class="flex flex-1 flex-col items-center text-center">
            <Avatar :name="x.boshlovchi" :size="48" />
            <p class="mt-2 text-sm font-semibold">{{ x.boshlovchi }}</p>
            <p class="font-display text-2xl font-extrabold" :class="x.golib_id === x.boshlovchi_id && 'text-emerald-500'">{{ x.boshlovchi_balli ?? '—' }}</p>
            <Trophy v-if="x.golib_id === x.boshlovchi_id" class="h-4 w-4 text-amber-400" />
          </div>
          <span class="grid h-12 w-12 place-items-center rounded-full bg-gradient-to-br from-rose-500 to-orange-500 text-white shadow-lg shadow-rose-500/30"><Swords class="h-5 w-5" /></span>
          <div class="flex flex-1 flex-col items-center text-center">
            <Avatar :name="x.raqib" :size="48" />
            <p class="mt-2 text-sm font-semibold">{{ x.raqib }}</p>
            <p class="font-display text-2xl font-extrabold" :class="x.golib_id === x.raqib_id && 'text-emerald-500'">{{ x.raqib_balli ?? '—' }}</p>
            <Trophy v-if="x.golib_id === x.raqib_id" class="h-4 w-4 text-amber-400" />
          </div>
        </div>
        <p class="mt-4 truncate rounded-lg bg-surface-2 px-3 py-2 text-center text-xs text-ink-2">{{ x.test }}</p>
        <div class="mt-4 flex justify-center gap-2">
          <template v-if="x.holat === 'pending' && x.raqib_id === d.me">
            <button class="btn btn-success btn-sm" @click="answer(x, 'accept')"><Check class="h-3.5 w-3.5" /> Qabul qilish</button>
            <button class="btn btn-secondary btn-sm" @click="answer(x, 'decline')"><X class="h-3.5 w-3.5" /> Rad etish</button>
          </template>
          <span v-else-if="x.holat === 'pending'" class="flex items-center gap-1.5 text-xs text-ink-3"><Clock class="h-3.5 w-3.5" /> {{ oppName(x) }} javobini kutyapmiz</span>
          <RouterLink v-else-if="x.holat === 'accepted' && myScore(x) === null" :to="`/talaba/test/${x.sinov_id}?duel=${x.id}`" class="btn btn-primary btn-sm"><Play class="h-3.5 w-3.5" /> Testni ishlash</RouterLink>
          <span v-else-if="x.holat === 'accepted'" class="text-xs text-ink-3">Raqib natijasi kutilmoqda</span>
          <span v-else-if="x.holat === 'completed'" class="text-sm font-semibold">{{ !x.golib_id ? 'Durang 🤝' : x.golib_id === d.me ? 'Siz g‘olib bo‘ldingiz! 🏆' : 'Keyingi safar omad!' }}</span>
        </div>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="Swords" title="Hali bellashuv yo‘q" text="Birinchi bo‘lib kursdoshingizni chorlang!"><button class="btn btn-primary" @click="show = true">Bellashuv yaratish</button></EmptyState></div>

    <Modal :open="show" title="Yangi bellashuv" subtitle="Ikkalangiz bir xil testni ishlaysiz — kim ko‘p ball olsa, g‘olib" size="sm" @close="show = false">
      <div class="space-y-4">
        <div><label class="label">Raqib</label>
          <select v-model="f.raqibId" class="input"><option value="" disabled>Kursdoshni tanlang</option><option v-for="m in mates" :key="m.id" :value="m.id">{{ m.ism }}</option></select>
        </div>
        <div><label class="label">Test</label>
          <select v-model="f.testId" class="input"><option value="" disabled>Testni tanlang</option><option v-for="t in tests" :key="t.id" :value="t.id">{{ t.nomi }}</option></select>
        </div>
        <p class="text-xs text-ink-3">Faqat sizga ochiq bo‘lgan mavzu testlarini tanlash mumkin.</p>
      </div>
      <template #footer>
        <button class="btn btn-secondary" @click="show = false">Bekor qilish</button>
        <button class="btn btn-primary" :disabled="!f.raqibId || !f.testId" @click="create"><Swords class="h-4 w-4" /> Chorlash</button>
      </template>
    </Modal>
  </div>
</template>
