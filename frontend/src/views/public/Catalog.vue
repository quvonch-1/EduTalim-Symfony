<script setup>
import { ref, onMounted, watch } from 'vue'
import { Search, SearchX } from 'lucide-vue-next'
import { api } from '@/lib/api'
import CourseCard from '@/components/CourseCard.vue'
import Loader from '@/components/Loader.vue'
import EmptyState from '@/components/EmptyState.vue'

const q = ref('')
const toifa = ref('')
const courses = ref([])
const categories = ref([])
const loading = ref(true)
let timer
async function load() {
  loading.value = true
  try {
    const params = new URLSearchParams({ q: q.value, toifa: toifa.value })
    const r = await api.get('/public/courses?' + params)
    courses.value = r.courses
    categories.value = r.categories
  } finally { loading.value = false }
}
onMounted(load)
watch(q, () => { clearTimeout(timer); timer = setTimeout(load, 300) })
watch(toifa, load)
</script>

<template>
  <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
    <div class="max-w-2xl">
      <h1 class="text-3xl font-extrabold sm:text-4xl">Kurslar katalogi</h1>
      <p class="mt-3 text-ink-2">O‘zingizga mos yo‘nalishni tanlang va bugunoq o‘qishni boshlang.</p>
    </div>
    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
      <div class="relative flex-1">
        <Search class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-3" />
        <input v-model="q" class="input pl-10" placeholder="Kurs nomi yoki mavzu bo‘yicha qidirish..." />
      </div>
      <div class="flex gap-2 overflow-x-auto">
        <button class="btn" :class="toifa === '' ? 'btn-primary' : 'btn-secondary'" @click="toifa = ''">Barchasi</button>
        <button v-for="c in categories" :key="c" class="btn" :class="toifa === c ? 'btn-primary' : 'btn-secondary'" @click="toifa = c">{{ c }}</button>
      </div>
    </div>
    <div class="mt-8">
      <Loader v-if="loading" cards :rows="3" />
      <div v-else-if="courses.length" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <CourseCard v-for="c in courses" :key="c.id" :course="c" />
      </div>
      <div v-else class="card"><EmptyState :icon="SearchX" title="Kurs topilmadi" text="Qidiruv so‘zini o‘zgartirib ko‘ring." /></div>
    </div>
  </div>
</template>
