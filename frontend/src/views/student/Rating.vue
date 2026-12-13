<script setup>
import { ref, onMounted, computed } from 'vue'
import { Trophy, Crown, Medal, Swords } from 'lucide-vue-next'
import { api } from '@/lib/api'
import PageHeader from '@/components/PageHeader.vue'
import Avatar from '@/components/Avatar.vue'
import Loader from '@/components/Loader.vue'

const d = ref(null)
onMounted(async () => { d.value = await api.get('/student/rating') })
const podium = computed(() => (d.value ? [d.value.rating[1], d.value.rating[0], d.value.rating[2]] : []))
const myPlace = computed(() => (d.value?.rating.findIndex((r) => r.id === d.value.me) ?? -1) + 1)
const heights = ['h-28', 'h-36', 'h-24']
const colors = ['from-slate-300 to-slate-400', 'from-amber-300 to-amber-500', 'from-orange-300 to-orange-500']
</script>

<template>
  <div>
    <PageHeader title="Reyting" subtitle="Testlardagi eng yaxshi natijalar yig‘indisi bo‘yicha">
      <div v-if="myPlace" class="card flex items-center gap-3 px-4 py-2.5"><Trophy class="h-5 w-5 text-amber-500" /><span class="text-sm">Sizning o‘rningiz: <b class="text-lg">{{ myPlace }}</b></span></div>
    </PageHeader>
    <Loader v-if="!d" />
    <template v-else>
      <div class="card mb-6 flex items-end justify-center gap-3 px-4 pt-10 sm:gap-8">
        <div v-for="(p, i) in podium" :key="i" class="flex w-28 flex-col items-center sm:w-36">
          <template v-if="p">
            <Crown v-if="i === 1" class="mb-1 h-7 w-7 text-amber-400" />
            <Avatar :name="p.ism" :size="i === 1 ? 64 : 52" />
            <p class="mt-2 w-full truncate text-center text-sm font-bold">{{ p.ism }}</p>
            <p class="text-xs text-ink-3">{{ p.ball }} ball</p>
            <div class="mt-3 flex w-full items-start justify-center rounded-t-2xl bg-gradient-to-b pt-3 font-display text-3xl font-extrabold text-white" :class="[heights[i], colors[i]]">{{ [2, 1, 3][i] }}</div>
          </template>
        </div>
      </div>
      <div class="card overflow-hidden">
        <table class="table">
          <thead><tr><th class="w-16">#</th><th>Talaba</th><th class="text-right">Testlar</th><th class="text-right">G‘alabalar</th><th class="text-right">Ball</th></tr></thead>
          <tbody>
            <tr v-for="(r, i) in d.rating" :key="r.id" :class="r.id === d.me && '!bg-brand-500/10'">
              <td><span class="grid h-8 w-8 place-items-center rounded-lg text-sm font-bold" :class="i < 3 ? 'bg-amber-500/15 text-amber-600' : 'text-ink-3'"><Medal v-if="i < 3" class="h-4 w-4" /><template v-else>{{ i + 1 }}</template></span></td>
              <td><div class="flex items-center gap-3"><Avatar :name="r.ism" :size="32" /><span class="font-medium">{{ r.ism }}</span><span v-if="r.id === d.me" class="badge badge-brand">Siz</span></div></td>
              <td class="text-right text-ink-2">{{ r.testlar }}</td>
              <td class="text-right text-ink-2"><span class="inline-flex items-center gap-1"><Swords class="h-3.5 w-3.5" />{{ r.galabalar }}</span></td>
              <td class="text-right font-bold">{{ r.ball }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>
