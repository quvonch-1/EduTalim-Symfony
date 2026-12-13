<script setup>
import { ref, onMounted } from 'vue'
import { Plus, BookOpen, Users, ClipboardCheck, Settings2, Crown } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { money, colorFor } from '@/lib/format'
import { useUi } from '@/stores/ui'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import CourseForm from './CourseForm.vue'

const ui = useUi()
const list = ref(null)
const show = ref(false)
const load = async () => { list.value = (await api.get('/teacher/courses')).courses }
onMounted(load)
async function create(data) {
  try { const r = await api.post('/teacher/courses', data); ui.toast(r.message); show.value = false; load() } catch (e) { ui.error(e) }
}
</script>

<template>
  <div>
    <PageHeader title="Kurslarim" subtitle="O‘zingiz yaratgan va sizga biriktirilgan kurslar">
      <button class="btn btn-primary" @click="show = true"><Plus class="h-4 w-4" /> Yangi kurs</button>
    </PageHeader>
    <Loader v-if="!list" cards />
    <div v-else-if="list.length" class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
      <div v-for="c in list" :key="c.id" class="card flex flex-col overflow-hidden">
        <div class="relative h-28" :style="{ background: `linear-gradient(135deg, ${colorFor(c.nomi)}, ${colorFor(c.nomi + 'z')})` }">
          <BookOpen class="absolute -bottom-4 right-3 h-24 w-24 text-white/15" />
          <div class="absolute left-4 top-4 flex gap-2"><StatusBadge :status="c.holat" class="bg-white/90 dark:bg-white/90" /><span v-if="c.egasi" class="badge bg-white/20 text-white"><Crown class="h-3 w-3" /> Muallif</span></div>
        </div>
        <div class="flex flex-1 flex-col p-5">
          <h3 class="font-bold">{{ c.nomi }}</h3>
          <p class="mt-1 line-clamp-2 text-sm text-ink-2">{{ c.tavsif }}</p>
          <div class="mt-4 grid grid-cols-3 gap-2 text-center">
            <div class="rounded-xl bg-surface-2 py-2"><BookOpen class="mx-auto h-4 w-4 text-ink-3" /><p class="mt-1 text-sm font-bold">{{ c.darslar }}</p></div>
            <div class="rounded-xl bg-surface-2 py-2"><ClipboardCheck class="mx-auto h-4 w-4 text-ink-3" /><p class="mt-1 text-sm font-bold">{{ c.testlar }}</p></div>
            <div class="rounded-xl bg-surface-2 py-2"><Users class="mx-auto h-4 w-4 text-ink-3" /><p class="mt-1 text-sm font-bold">{{ c.talabalar }}</p></div>
          </div>
          <div class="mt-auto flex items-center justify-between pt-5">
            <span class="text-sm font-semibold">{{ money(c.narx) }}</span>
            <RouterLink :to="`/oqituvchi/kurslar/${c.id}`" class="btn btn-soft btn-sm"><Settings2 class="h-3.5 w-3.5" /> Boshqarish</RouterLink>
          </div>
        </div>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="BookOpen" title="Hali kurs yo‘q" text="Birinchi kursingizni yarating — administrator tasdiqlagach talabalar ko‘radi."><button class="btn btn-primary" @click="show = true">Kurs yaratish</button></EmptyState></div>
    <CourseForm :open="show" @close="show = false" @save="create" />
  </div>
</template>
