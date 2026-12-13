<script setup>
import { ref, onMounted, onBeforeUnmount, computed } from 'vue'
import { CheckCircle2, XCircle, Loader2, RefreshCw, ArrowRight } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { money, dateTime } from '@/lib/format'

// Click to'lovdan keyin foydalanuvchini shu sahifaga qaytaradi (return_url).
// To'lov holati faqat Click serveridan kelgan imzoli callback orqali o'zgaradi,
// shuning uchun bu yerda holatni bir necha soniya kuzatib turamiz.
const props = defineProps({ id: String })
const p = ref(null)
const error = ref('')
const tries = ref(0)
let timer

async function load() {
  try {
    p.value = (await api.get('/student/payments/' + props.id)).payment
    tries.value++
    if (p.value.holat === 'pending' && tries.value < 20) timer = setTimeout(load, 3000)
  } catch (e) { error.value = e.message }
}
onMounted(load)
onBeforeUnmount(() => clearTimeout(timer))

const state = computed(() => (p.value?.holat === 'paid' ? 'paid' : ['failed', 'refunded'].includes(p.value?.holat) ? 'failed' : 'pending'))
function retry() { tries.value = 0; clearTimeout(timer); load() }
</script>

<template>
  <div class="mx-auto max-w-lg py-6">
    <div v-if="error" class="card p-10 text-center"><XCircle class="mx-auto h-10 w-10 text-rose-500" /><p class="mt-4 font-semibold">{{ error }}</p></div>
    <div v-else-if="p" class="card overflow-hidden animate-fade-up">
      <div class="p-8 text-center text-white"
        :class="{ paid: 'bg-gradient-to-br from-emerald-500 to-teal-600', failed: 'bg-gradient-to-br from-rose-500 to-red-600', pending: 'bg-gradient-to-br from-sky-500 to-blue-700' }[state]">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-white/20">
          <CheckCircle2 v-if="state === 'paid'" class="h-9 w-9" />
          <XCircle v-else-if="state === 'failed'" class="h-9 w-9" />
          <Loader2 v-else class="h-9 w-9 animate-spin" />
        </span>
        <h1 class="mt-4 text-2xl font-extrabold">
          {{ state === 'paid' ? 'To‘lov qabul qilindi!' : state === 'failed' ? 'To‘lov amalga oshmadi' : 'To‘lov tekshirilmoqda...' }}
        </h1>
        <p class="mt-2 text-sm text-white/85">
          {{ state === 'paid' ? 'Kurs sizning kabinetingizga qo‘shildi.' : state === 'failed' ? 'Click to‘lovni bekor qildi. Qayta urinib ko‘ring.' : 'Click tasdig‘ini kutyapmiz. Bu odatda bir necha soniya oladi.' }}
        </p>
      </div>
      <dl class="divide-y divide-line text-sm">
        <div class="flex justify-between px-6 py-3"><dt class="text-ink-3">Kurs</dt><dd class="font-medium">{{ p.kurs }}</dd></div>
        <div class="flex justify-between px-6 py-3"><dt class="text-ink-3">Summa</dt><dd class="font-bold">{{ money(p.summa) }}</dd></div>
        <div class="flex justify-between px-6 py-3"><dt class="text-ink-3">Buyurtma</dt><dd class="font-mono">#{{ p.id }}</dd></div>
        <div v-if="p.tashqi_tolov_id" class="flex justify-between px-6 py-3"><dt class="text-ink-3">Click tranzaksiya</dt><dd class="font-mono">{{ p.tashqi_tolov_id }}</dd></div>
        <div v-if="p.tolangan_vaqt" class="flex justify-between px-6 py-3"><dt class="text-ink-3">Vaqt</dt><dd>{{ dateTime(p.tolangan_vaqt) }}</dd></div>
      </dl>
      <div class="flex flex-wrap justify-center gap-3 border-t border-line p-6">
        <RouterLink v-if="state === 'paid'" :to="`/talaba/kurs/${p.kurs_id}`" class="btn btn-primary">O‘qishni boshlash <ArrowRight class="h-4 w-4" /></RouterLink>
        <RouterLink v-else-if="state === 'failed'" :to="`/kurslar/${p.kurs_id}`" class="btn btn-primary">Qayta to‘lash</RouterLink>
        <button v-else class="btn btn-secondary" @click="retry"><RefreshCw class="h-4 w-4" /> Holatni yangilash</button>
        <RouterLink to="/talaba" class="btn btn-ghost">Bosh sahifa</RouterLink>
      </div>
    </div>
    <div v-else class="card p-10"><div class="skeleton mx-auto h-16 w-16 rounded-full"></div><div class="skeleton mx-auto mt-4 h-5 w-1/2"></div></div>
  </div>
</template>
