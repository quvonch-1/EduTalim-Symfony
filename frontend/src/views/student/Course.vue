<script setup>
import { ref, onMounted } from 'vue'
import { Lock, CheckCircle2, PlayCircle, ClipboardCheck, FileText, Award, ChevronLeft, Video, AlignLeft } from 'lucide-vue-next'
import { api } from '@/lib/api'
import ProgressRing from '@/components/ProgressRing.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import Loader from '@/components/Loader.vue'
import { useUi } from '@/stores/ui'

const props = defineProps({ id: String })
const ui = useUi()
const d = ref(null)
const error = ref('')
onMounted(async () => {
  try { d.value = await api.get('/student/courses/' + props.id) } catch (e) { error.value = e.message }
})
const onLocked = () => ui.toast('Bu mavzu qulflangan. Avval oldingi mavzu testidan kamida 90% oling.', 'info')
</script>

<template>
  <div>
    <RouterLink to="/talaba" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-ink-2 hover:text-ink"><ChevronLeft class="h-4 w-4" /> Bosh sahifa</RouterLink>
    <div v-if="error" class="card p-8 text-center"><Lock class="mx-auto h-8 w-8 text-ink-3" /><p class="mt-3 font-semibold">{{ error }}</p><RouterLink :to="`/kurslar/${id}`" class="btn btn-primary mt-5">Kurs sahifasi</RouterLink></div>
    <template v-else-if="d">
      <div class="card mb-6 flex flex-col gap-6 p-6 md:flex-row md:items-center">
        <div class="flex-1">
          <p class="text-sm text-ink-3">{{ d.course.toifa }} · {{ d.course.oqituvchi }}</p>
          <h1 class="mt-1 text-2xl font-extrabold">{{ d.course.nomi }}</h1>
          <p class="mt-2 line-clamp-2 max-w-3xl text-sm text-ink-2">{{ d.course.tavsif }}</p>
        </div>
        <div class="flex items-center gap-4 rounded-2xl bg-surface-2 p-4">
          <ProgressRing :value="d.summary.percent" :size="72" :stroke="7" />
          <div>
            <p class="text-sm font-semibold">{{ d.summary.passed }} / {{ d.summary.total }} mavzu</p>
            <p class="text-xs text-ink-3">O‘tish chegarasi: {{ d.passPercent }}%</p>
          </div>
        </div>
      </div>

      <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
        <div class="card overflow-hidden">
          <div class="border-b border-line px-5 py-4"><h2 class="font-bold">Mavzular</h2></div>
          <ol class="stagger relative">
            <li v-for="(l, i) in d.lessons" :key="l.id" class="border-b border-line last:border-0">
              <component :is="l.ochiq ? 'RouterLink' : 'button'" :to="l.ochiq ? `/talaba/dars/${l.id}` : undefined" class="flex w-full items-center gap-4 px-5 py-4 text-left transition"
                :class="l.ochiq ? 'hover:bg-surface-2' : 'cursor-not-allowed opacity-55'" @click="!l.ochiq && onLocked()">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-sm font-bold"
                  :class="l.otdi ? 'bg-emerald-500 text-white' : l.ochiq ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'bg-surface-3 text-ink-3'">
                  <CheckCircle2 v-if="l.otdi" class="h-5 w-5" /><Lock v-else-if="!l.ochiq" class="h-4 w-4" /><span v-else>{{ i + 1 }}</span>
                </span>
                <div class="min-w-0 flex-1">
                  <p class="truncate text-sm font-semibold">{{ l.nomi }}</p>
                  <div class="mt-1 flex flex-wrap items-center gap-3 text-xs text-ink-3">
                    <span v-if="l.hasVideo" class="flex items-center gap-1"><Video class="h-3 w-3" /> Video</span>
                    <span v-if="l.hasContent" class="flex items-center gap-1"><AlignLeft class="h-3 w-3" /> Matn</span>
                    <span v-if="l.test" class="flex items-center gap-1"><ClipboardCheck class="h-3 w-3" /> Test · {{ l.test.savollarSoni }} savol</span>
                  </div>
                </div>
                <span v-if="l.foiz !== null" class="badge" :class="l.foiz >= d.passPercent ? 'badge-green' : 'badge-amber'">{{ l.foiz }}%</span>
                <PlayCircle v-else-if="l.ochiq" class="h-5 w-5 text-brand-500" />
              </component>
            </li>
          </ol>
        </div>
        <div class="space-y-6">
          <div class="card p-5">
            <h3 class="flex items-center gap-2 font-bold"><Award class="h-4 w-4 text-amber-500" /> Yakuniy loyihalar</h3>
            <p class="mt-1 text-xs text-ink-3">Kursni tamomlash uchun majburiy</p>
            <div v-if="d.projects.length" class="mt-4 space-y-2.5">
              <div v-for="p in d.projects" :key="p.id" class="flex items-center gap-3 rounded-xl border border-line p-3">
                <FileText class="h-4 w-4 shrink-0 text-ink-3" />
                <span class="flex-1 text-sm font-medium">{{ p.nomi }}</span>
                <StatusBadge v-if="p.javob_holati" :status="p.javob_holati" />
                <span v-else class="badge badge-gray">Topshirilmagan</span>
              </div>
              <RouterLink to="/talaba/vazifalar" class="btn btn-soft mt-2 w-full">Vazifalarga o‘tish</RouterLink>
            </div>
            <p v-else class="mt-4 text-sm text-ink-3">Majburiy loyiha belgilanmagan.</p>
          </div>
          <div class="card p-5 text-sm text-ink-2">
            <h3 class="mb-2 font-bold text-ink">Qanday ishlaydi?</h3>
            <p>Har mavzuni o‘qing, so‘ng uning testini ishlang. Testdan <b class="text-ink">{{ d.passPercent }}%</b> va undan yuqori natija olsangiz, keyingi mavzu avtomatik ochiladi.</p>
          </div>
        </div>
      </div>
    </template>
    <Loader v-else :rows="6" />
  </div>
</template>
