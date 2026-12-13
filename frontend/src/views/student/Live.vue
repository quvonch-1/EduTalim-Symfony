<script setup>
import { ref, onMounted } from 'vue'
import { Video, ExternalLink, CalendarDays } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { dateTime, relative } from '@/lib/format'
import PageHeader from '@/components/PageHeader.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'

const list = ref(null)
onMounted(async () => { list.value = (await api.get('/student/live')).sessions })
const past = (s) => new Date(s.boshlanish_vaqti.replace(' ', 'T')).getTime() < Date.now() - 2 * 3600e3
const platform = { zoom: 'Zoom', google_meet: 'Google Meet', other: 'Onlayn' }
</script>

<template>
  <div>
    <PageHeader title="Jonli darslar" subtitle="O‘qituvchilaringiz rejalashtirgan onlayn mashg‘ulotlar" />
    <Loader v-if="!list" />
    <div v-else-if="list.length" class="grid gap-4 md:grid-cols-2">
      <div v-for="s in list" :key="s.id" class="card flex gap-5 p-5" :class="past(s) && 'opacity-60'">
        <div class="flex w-16 shrink-0 flex-col items-center justify-center rounded-2xl bg-gradient-to-br from-pink-500 to-rose-500 py-3 text-white">
          <span class="text-2xl font-extrabold leading-none">{{ new Date(s.boshlanish_vaqti.replace(' ', 'T')).getDate() }}</span>
          <span class="mt-1 text-[11px] uppercase">{{ dateTime(s.boshlanish_vaqti).split(',')[0].split('-')[1] }}</span>
        </div>
        <div class="min-w-0 flex-1">
          <div class="flex items-center gap-2"><span class="badge badge-gray">{{ platform[s.platforma] }}</span><span class="text-xs text-ink-3">{{ relative(s.boshlanish_vaqti) }}</span></div>
          <h3 class="mt-2 font-bold">{{ s.sarlavha }}</h3>
          <p class="mt-1 text-xs text-ink-3">{{ s.kurs }} · {{ s.oqituvchi }}</p>
          <p v-if="s.tavsif" class="mt-2 line-clamp-2 text-sm text-ink-2">{{ s.tavsif }}</p>
          <div class="mt-4 flex items-center gap-3">
            <a v-if="!past(s)" :href="s.uchrashuv_manzili" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><Video class="h-3.5 w-3.5" /> Qo‘shilish <ExternalLink class="h-3 w-3" /></a>
            <span class="flex items-center gap-1 text-xs text-ink-2"><CalendarDays class="h-3.5 w-3.5" /> {{ dateTime(s.boshlanish_vaqti) }}</span>
          </div>
        </div>
      </div>
    </div>
    <div v-else class="card"><EmptyState :icon="Video" title="Jonli darslar rejalashtirilmagan" text="O‘qituvchi dars belgilaganda shu yerda paydo bo‘ladi." /></div>
  </div>
</template>
