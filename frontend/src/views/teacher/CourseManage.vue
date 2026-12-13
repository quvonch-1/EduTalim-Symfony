<script setup>
import { ref, onMounted } from 'vue'
import { ChevronLeft, Plus, Pencil, Trash2, Eye, EyeOff, Video, AlignLeft, Paperclip, ClipboardCheck, FileText, GripVertical, Settings2, Upload, X, Download, FilePen } from 'lucide-vue-next'
import { computed } from 'vue'
import { api } from '@/lib/api'
import { money } from '@/lib/format'
import { useUi } from '@/stores/ui'
import { useAuth } from '@/stores/auth'
import LessonEditor from '@/components/LessonEditor.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Modal from '@/components/Modal.vue'
import CourseForm from './CourseForm.vue'

const props = defineProps({ id: String })
const ui = useUi()
const auth = useAuth()
const isAdmin = computed(() => ['admin', 'super_admin'].includes(auth.user?.rol))
const d = ref(null)
const editCourse = ref(false)
const lesson = ref(null) // tahrirlanayotgan dars
const materials = ref([])
const files = ref([])
const video = ref(null)
const busy = ref(false)

const load = async () => { d.value = await api.get('/teacher/courses/' + props.id) }
onMounted(load)

async function saveCourse(data) {
  try { await api.put('/teacher/courses/' + props.id, data); ui.toast('Kurs yangilandi'); editCourse.value = false; load() } catch (e) { ui.error(e) }
}
async function openLesson(l) {
  files.value = []; video.value = null; materials.value = []
  if (l) {
    const r = await api.get('/teacher/lessons/' + l.id)
    lesson.value = { ...r.lesson, video_manzili: r.lesson.video_manzili?.startsWith('fayl:') ? r.lesson.video_manzili : r.lesson.video_manzili || '' }
    materials.value = r.materials
  } else {
    lesson.value = { nomi: '', tavsif: '', video_manzili: '', holat: 'published', tartib_raqami: (d.value.lessons.at(-1)?.tartib_raqami || 0) + 1 }
  }
}
async function saveLesson() {
  const fd = new FormData()
  for (const k of ['nomi', 'tavsif', 'video_manzili', 'holat', 'tartib_raqami']) fd.append(k, lesson.value[k] ?? '')
  if (video.value) fd.append('video', video.value)
  for (const f of files.value) fd.append('materiallar[]', f)
  busy.value = true
  try {
    await api.post(lesson.value.id ? `/teacher/lessons/${lesson.value.id}` : `/teacher/courses/${props.id}/lessons`, fd)
    ui.toast(lesson.value.id ? 'Dars saqlandi' : 'Dars qo‘shildi')
    lesson.value = null
    load()
  } catch (e) { ui.error(e) } finally { busy.value = false }
}
// ── Dars matni muharriri ──
const codeLesson = ref(null)
const codeHtml = ref('')
const codeSaving = ref(false)
const editor = ref(null)
async function openCode(l) {
  try {
    const r = await api.get('/teacher/lessons/' + l.id)
    codeHtml.value = r.lesson.html || ''
    codeLesson.value = l
  } catch (e) { ui.error(e) }
}
async function saveCode(html) {
  codeSaving.value = true
  try {
    await api.put(`/teacher/lessons/${codeLesson.value.id}/html`, { html })
    editor.value?.markSaved()
    ui.toast('Dars matni saqlandi ✨')
    load()
  } catch (e) { ui.error(e) } finally { codeSaving.value = false }
}

async function toggle(l) { try { await api.post(`/teacher/lessons/${l.id}/toggle`); load() } catch (e) { ui.error(e) } }
async function remove(l) {
  if (!(await ui.confirm({ title: 'Darsni o‘chirish', message: `“${l.nomi}” darsi va uning materiallari o‘chiriladi. Bu amalni qaytarib bo‘lmaydi.`, confirmText: 'O‘chirish', danger: true }))) return
  try { await api.del('/teacher/lessons/' + l.id); ui.toast('Dars o‘chirildi'); load() } catch (e) { ui.error(e) }
}
async function removeMaterial(m) {
  if (!(await ui.confirm({ title: 'Materialni o‘chirish', message: m.asl_fayl_nomi, confirmText: 'O‘chirish', danger: true }))) return
  await api.del('/teacher/materials/' + m.id)
  materials.value = materials.value.filter((x) => x.id !== m.id)
}
</script>

<template>
  <div>
    <RouterLink :to="isAdmin ? '/admin/kurslar' : '/oqituvchi/kurslar'" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-ink-2 hover:text-ink"><ChevronLeft class="h-4 w-4" /> {{ isAdmin ? 'Kurslarni boshqarish' : 'Kurslarim' }}</RouterLink>
    <div v-if="isAdmin" class="mb-4 flex items-center gap-2 rounded-xl border border-amber-500/30 bg-amber-500/5 px-4 py-2.5 text-sm text-ink-2 animate-fade-up">
      👑 <span>Administrator rejimi: bu kursning sozlamalari, darslari va dars matnini to‘liq tahrirlay olasiz.</span>
    </div>
    <template v-if="d">
      <div class="card mb-6 flex flex-col gap-4 p-6 md:flex-row md:items-center">
        <div class="flex-1">
          <div class="flex items-center gap-2"><StatusBadge :status="d.course.holat" /><span class="text-sm text-ink-3">{{ d.course.toifa }} · {{ money(d.course.narx) }}</span></div>
          <h1 class="mt-2 text-2xl font-extrabold">{{ d.course.nomi }}</h1>
          <p class="mt-1 line-clamp-2 text-sm text-ink-2">{{ d.course.tavsif }}</p>
        </div>
        <div class="flex gap-2">
          <button class="btn btn-secondary" @click="editCourse = true"><Settings2 class="h-4 w-4" /> Sozlamalar</button>
          <button class="btn btn-primary" @click="openLesson(null)"><Plus class="h-4 w-4" /> Dars qo‘shish</button>
        </div>
      </div>

      <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
          <h2 class="font-bold">Darslar <span class="text-ink-3">({{ d.lessons.length }})</span></h2>
          <div class="flex gap-2">
            <RouterLink to="/oqituvchi/testlar" class="btn btn-ghost btn-sm"><ClipboardCheck class="h-3.5 w-3.5" /> Testlar</RouterLink>
            <RouterLink to="/oqituvchi/vazifalar" class="btn btn-ghost btn-sm"><FileText class="h-3.5 w-3.5" /> Vazifalar</RouterLink>
          </div>
        </div>
        <div v-if="d.lessons.length" class="stagger divide-y divide-line">
          <div v-for="l in d.lessons" :key="l.id" class="group flex items-center gap-4 px-5 py-3.5 hover:bg-surface-2/60">
            <GripVertical class="h-4 w-4 text-ink-3 opacity-0 group-hover:opacity-100" />
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-surface-3 text-sm font-bold">{{ l.tartib_raqami }}</span>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-semibold" :class="l.holat === 'hidden' && 'text-ink-3'">{{ l.nomi }}</p>
              <div class="mt-1 flex flex-wrap gap-3 text-xs text-ink-3">
                <span v-if="l.video_manzili" class="flex items-center gap-1"><Video class="h-3 w-3" />Video</span>
                <span v-if="l.mazmun_fayli" class="flex items-center gap-1"><AlignLeft class="h-3 w-3" />Matn</span>
                <span v-if="l.materiallar" class="flex items-center gap-1"><Paperclip class="h-3 w-3" />{{ l.materiallar }}</span>
                <span v-if="l.testlar" class="flex items-center gap-1"><ClipboardCheck class="h-3 w-3" />{{ l.testlar }} test</span>
                <span v-if="l.vazifalar" class="flex items-center gap-1"><FileText class="h-3 w-3" />{{ l.vazifalar }} vazifa</span>
              </div>
            </div>
            <StatusBadge :status="l.holat" class="hidden sm:inline-flex" />
            <div class="flex gap-1">
              <button class="btn btn-ghost btn-icon" :title="l.holat === 'published' ? 'Yashirish' : 'E’lon qilish'" @click="toggle(l)"><component :is="l.holat === 'published' ? EyeOff : Eye" class="h-4 w-4" /></button>
              <button class="btn btn-soft btn-sm" title="Dars matnini tahrirlash" @click="openCode(l)"><FilePen class="h-3.5 w-3.5" /> Matn</button>
              <button class="btn btn-ghost btn-icon" title="Tahrirlash" @click="openLesson(l)"><Pencil class="h-4 w-4" /></button>
              <button class="btn btn-ghost btn-icon hover:!text-rose-500" title="O‘chirish" @click="remove(l)"><Trash2 class="h-4 w-4" /></button>
            </div>
          </div>
        </div>
        <EmptyState v-else :icon="Video" title="Darslar yo‘q" text="Birinchi darsni qo‘shing."><button class="btn btn-primary" @click="openLesson(null)">Dars qo‘shish</button></EmptyState>
      </div>
    </template>
    <Loader v-else :rows="5" />

    <LessonEditor ref="editor" :open="!!codeLesson" :title="codeLesson ? `${codeLesson.tartib_raqami}. ${codeLesson.nomi}` : ''" :model-value="codeHtml" :saving="codeSaving"
      @close="codeLesson = null" @save="saveCode" />

    <CourseForm :open="editCourse" :course="d?.course" @close="editCourse = false" @save="saveCourse" />

    <Modal :open="!!lesson" :title="lesson?.id ? 'Darsni tahrirlash' : 'Yangi dars'" size="lg" @close="lesson = null">
      <form v-if="lesson" id="lesson-form" class="space-y-4" @submit.prevent="saveLesson">
        <div class="grid gap-4 sm:grid-cols-[1fr_120px_160px]">
          <div><label class="label">Dars nomi</label><input v-model="lesson.nomi" class="input" required /></div>
          <div><label class="label">Tartib №</label><input v-model.number="lesson.tartib_raqami" type="number" min="1" class="input" /></div>
          <div><label class="label">Holat</label><select v-model="lesson.holat" class="input"><option value="published">E’lon qilingan</option><option value="hidden">Yashirin</option></select></div>
        </div>
        <div><label class="label">Qisqacha tavsif</label><textarea v-model="lesson.tavsif" rows="3" class="input"></textarea></div>
        <div>
          <label class="label">Video (YouTube havolasi)</label>
          <input v-model="lesson.video_manzili" class="input" placeholder="https://www.youtube.com/watch?v=..." :disabled="!!video" />
          <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-sm text-brand-600 dark:text-brand-400">
            <Upload class="h-4 w-4" /> {{ video ? video.name : 'yoki video fayl yuklash (mp4, webm · 200 MB gacha)' }}
            <input type="file" accept="video/mp4,video/webm,video/ogg" class="sr-only" @change="video = $event.target.files[0]" />
          </label>
          <button v-if="video" type="button" class="ml-2 text-xs text-ink-3" @click="video = null">bekor qilish</button>
        </div>
        <div>
          <label class="label">Materiallar</label>
          <div v-if="materials.length" class="mb-2 space-y-1.5">
            <div v-for="m in materials" :key="m.id" class="flex items-center gap-2 rounded-lg bg-surface-2 px-3 py-2 text-sm">
              <Paperclip class="h-4 w-4 text-ink-3" /><span class="flex-1 truncate">{{ m.asl_fayl_nomi }}</span>
              <a :href="`/api/files/material/${m.id}`" class="text-ink-3 hover:text-ink"><Download class="h-4 w-4" /></a>
              <button type="button" class="text-ink-3 hover:text-rose-500" @click="removeMaterial(m)"><X class="h-4 w-4" /></button>
            </div>
          </div>
          <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-line-strong p-4 text-sm text-ink-2 hover:border-brand-500/60">
            <Upload class="h-4 w-4" /> {{ files.length ? files.length + ' ta fayl tanlandi' : 'PDF, DOCX, PPTX, ZIP fayllarni tanlang' }}
            <input type="file" multiple class="sr-only" @change="files = [...$event.target.files]" />
          </label>
        </div>
        <div v-if="lesson.id" class="flex items-center gap-3 rounded-xl border border-brand-500/20 bg-brand-500/5 px-4 py-3 text-sm">
          <FilePen class="h-5 w-5 shrink-0 text-brand-500" />
          <p class="flex-1 text-ink-2">{{ lesson.mazmun_fayli ? 'Dars matni:' : 'Dars matni hali yozilmagan.' }} <b v-if="lesson.mazmun_fayli" class="text-ink">{{ lesson.mazmun_fayli }}</b></p>
          <button type="button" class="btn btn-primary btn-sm" @click="openCode(lesson)">Matnini tahrirlash</button>
        </div>
        <p v-else class="text-xs text-ink-3">Dars matnini dars saqlangandan so‘ng «Matn» tugmasi orqali yozasiz.</p>
      </form>
      <template #footer>
        <button class="btn btn-secondary" @click="lesson = null">Bekor qilish</button>
        <button class="btn btn-primary" form="lesson-form" :disabled="busy">{{ busy ? 'Yuklanmoqda...' : 'Saqlash' }}</button>
      </template>
    </Modal>
  </div>
</template>
