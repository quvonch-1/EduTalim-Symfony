<script setup>
import { ref, onMounted, computed } from 'vue'
import { ChevronLeft, ChevronRight, Download, FileText, ClipboardCheck, Lock, CheckCircle2, ExternalLink, Paperclip, Clock, List } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { relative } from '@/lib/format'
import StatusBadge from '@/components/StatusBadge.vue'
import Loader from '@/components/Loader.vue'

const props = defineProps({ id: String })
const d = ref(null)
const error = ref('')
const showList = ref(false)
onMounted(async () => {
  try { d.value = await api.get('/student/lessons/' + props.id) } catch (e) { error.value = e.message }
})
const index = computed(() => d.value?.lessons.findIndex((l) => l.id === d.value.lesson.id) ?? 0)
</script>

<template>
  <div>
    <div v-if="error" class="card mx-auto max-w-lg p-10 text-center">
      <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-amber-500/15 text-amber-500"><Lock class="h-6 w-6" /></span>
      <h2 class="mt-4 text-lg font-bold">Mavzu qulflangan</h2>
      <p class="mt-2 text-sm text-ink-2">{{ error }}</p>
      <button class="btn btn-primary mt-6" @click="$router.back()">Orqaga qaytish</button>
    </div>
    <div v-else-if="d" class="grid gap-6 xl:grid-cols-[1fr_300px]">
      <article class="min-w-0">
        <div class="mb-5 flex flex-wrap items-center gap-2 text-sm text-ink-2">
          <RouterLink :to="`/talaba/kurs/${d.lesson.kursId}`" class="inline-flex items-center gap-1 font-medium hover:text-ink"><ChevronLeft class="h-4 w-4" /> {{ d.lesson.kurs }}</RouterLink>
          <span class="text-ink-3">/</span><span>{{ index + 1 }}-mavzu</span>
          <button class="btn btn-secondary btn-sm ml-auto xl:hidden" @click="showList = !showList"><List class="h-4 w-4" /> Mavzular</button>
        </div>
        <h1 class="text-2xl font-extrabold sm:text-3xl">{{ d.lesson.nomi }}</h1>
        <p v-if="d.lesson.tavsif" class="mt-3 text-ink-2">{{ d.lesson.tavsif }}</p>

        <div v-if="d.lesson.video" class="mt-6 overflow-hidden rounded-2xl border border-line bg-black">
          <iframe v-if="d.lesson.video.type === 'youtube'" :src="d.lesson.video.src" class="aspect-video w-full" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen title="Video dars"></iframe>
          <video v-else-if="d.lesson.video.type === 'file'" :src="d.lesson.video.src" controls class="aspect-video w-full" preload="metadata"></video>
          <a v-else :href="d.lesson.video.src" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 p-10 text-white"><ExternalLink class="h-5 w-5" /> Videoni ochish</a>
        </div>

        <div v-if="d.lesson.html" class="card mt-6 p-6 sm:p-9">
          <div class="prose-lesson" v-html="d.lesson.html"></div>
        </div>

        <div v-if="d.materials.length" class="card mt-6 p-5">
          <h3 class="mb-3 flex items-center gap-2 font-bold"><Paperclip class="h-4 w-4" /> Materiallar</h3>
          <div class="grid gap-2 sm:grid-cols-2">
            <a v-for="m in d.materials" :key="m.id" :href="`/api/files/material/${m.id}`" class="flex items-center gap-3 rounded-xl border border-line p-3 transition hover:border-brand-500/50 hover:bg-surface-2">
              <span class="grid h-10 w-10 place-items-center rounded-lg bg-rose-500/10 text-rose-500"><FileText class="h-5 w-5" /></span>
              <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ m.asl_fayl_nomi }}</span>
              <Download class="h-4 w-4 text-ink-3" />
            </a>
          </div>
        </div>

        <!-- Mavzu testi -->
        <div v-if="d.state.test" class="relative mt-6 overflow-hidden rounded-2xl border p-6"
          :class="d.state.otdi ? 'border-emerald-500/30 bg-emerald-500/5' : 'border-brand-500/30 bg-brand-500/5'">
          <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl text-white" :class="d.state.otdi ? 'bg-emerald-500' : 'bg-brand-600'">
              <CheckCircle2 v-if="d.state.otdi" class="h-7 w-7" /><ClipboardCheck v-else class="h-7 w-7" />
            </span>
            <div class="flex-1">
              <h3 class="font-bold">{{ d.state.test.nomi }}</h3>
              <p class="mt-1 text-sm text-ink-2">
                {{ d.state.test.savollarSoni }} savol · {{ d.state.test.vaqt }} daqiqa ·
                <template v-if="d.state.foiz !== null">eng yaxshi natija: <b>{{ d.state.foiz }}%</b></template>
                <template v-else>hali ishlanmagan</template>
              </p>
              <p v-if="!d.state.otdi" class="mt-1 text-xs text-ink-3">Keyingi mavzuni ochish uchun kamida 90% oling.</p>
            </div>
            <RouterLink :to="`/talaba/test/${d.state.test.id}`" class="btn" :class="d.state.otdi ? 'btn-secondary' : 'btn-primary'">
              {{ d.state.foiz === null ? 'Testni boshlash' : 'Qayta ishlash' }}
            </RouterLink>
          </div>
        </div>

        <div v-if="d.assignments.length" class="card mt-6 p-5">
          <h3 class="mb-3 font-bold">Amaliy topshiriqlar</h3>
          <RouterLink v-for="a in d.assignments" :key="a.id" to="/talaba/vazifalar" class="flex items-center gap-3 rounded-xl p-3 hover:bg-surface-2">
            <FileText class="h-4 w-4 text-amber-500" />
            <span class="flex-1 text-sm font-medium">{{ a.nomi }} <span v-if="Number(a.majburiy)" class="badge badge-red ml-1">Majburiy</span></span>
            <span v-if="a.topshirish_muddati && !a.javob_holati" class="flex items-center gap-1 text-xs text-ink-3"><Clock class="h-3 w-3" />{{ relative(a.topshirish_muddati) }}</span>
            <StatusBadge v-if="a.javob_holati" :status="a.javob_holati" />
          </RouterLink>
        </div>

        <div class="mt-8 flex justify-between gap-3">
          <RouterLink v-if="d.prev" :to="`/talaba/dars/${d.prev.id}`" class="btn btn-secondary"><ChevronLeft class="h-4 w-4" /> Oldingi</RouterLink><span v-else></span>
          <RouterLink v-if="d.next?.ochiq" :to="`/talaba/dars/${d.next.id}`" class="btn btn-primary">Keyingi mavzu <ChevronRight class="h-4 w-4" /></RouterLink>
          <span v-else-if="d.next" class="btn btn-secondary pointer-events-none opacity-60"><Lock class="h-4 w-4" /> Keyingi mavzu qulflangan</span>
        </div>
      </article>

      <aside class="xl:block" :class="showList ? 'block' : 'hidden'">
        <div class="card sticky top-24 max-h-[calc(100vh-8rem)] overflow-y-auto p-2">
          <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-ink-3">Kurs mavzulari</p>
          <component :is="l.ochiq ? 'RouterLink' : 'div'" v-for="(l, i) in d.lessons" :key="l.id" :to="l.ochiq ? `/talaba/dars/${l.id}` : undefined"
            class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px]"
            :class="[l.id === d.lesson.id ? 'bg-brand-50 font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' : l.ochiq ? 'hover:bg-surface-2' : 'opacity-45']">
            <CheckCircle2 v-if="l.otdi" class="h-4 w-4 shrink-0 text-emerald-500" />
            <Lock v-else-if="!l.ochiq" class="h-3.5 w-3.5 shrink-0" />
            <span v-else class="grid h-4 w-4 shrink-0 place-items-center rounded-full border-2 border-current text-[8px]"></span>
            <span class="truncate">{{ i + 1 }}. {{ l.nomi }}</span>
          </component>
        </div>
      </aside>
    </div>
    <Loader v-else :rows="5" />
  </div>
</template>
