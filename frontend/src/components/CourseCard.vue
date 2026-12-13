<script setup>
import { BookOpen, Users, ClipboardCheck } from 'lucide-vue-next'
import { money, colorFor } from '@/lib/format'
defineProps({ course: Object })
</script>

<template>
  <RouterLink :to="`/kurslar/${course.id}`" class="card card-hover group flex flex-col overflow-hidden">
    <div class="relative h-40 overflow-hidden" :style="{ background: `linear-gradient(135deg, ${colorFor(course.nomi)}, ${colorFor(course.nomi + 'z')})` }">
      <div class="absolute inset-0 opacity-30" style="background-image: radial-gradient(circle at 20% 20%, #fff 0, transparent 40%), radial-gradient(circle at 80% 90%, #fff 0, transparent 35%)"></div>
      <BookOpen class="absolute -bottom-6 -right-4 h-36 w-36 text-white/15 transition duration-500 group-hover:scale-110 group-hover:-rotate-6" />
      <div class="absolute left-4 top-4 flex gap-2">
        <span v-if="course.toifa" class="badge bg-white/20 text-white backdrop-blur">{{ course.toifa }}</span>
      </div>
      <span class="absolute bottom-4 left-4 rounded-lg bg-white/95 px-2.5 py-1 text-sm font-bold text-slate-900 shadow">{{ money(course.narx) }}</span>
    </div>
    <div class="flex flex-1 flex-col p-5">
      <h3 class="line-clamp-2 text-[17px] font-bold leading-snug transition group-hover:text-brand-600 dark:group-hover:text-brand-400">{{ course.nomi }}</h3>
      <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-ink-2">{{ course.tavsif }}</p>
      <div class="mt-auto flex items-center gap-4 border-t border-line pt-4 text-xs font-medium text-ink-2" :class="{ 'mt-5': true }">
        <span class="flex items-center gap-1.5"><BookOpen class="h-3.5 w-3.5" /> {{ course.darslar_soni }} dars</span>
        <span class="flex items-center gap-1.5"><ClipboardCheck class="h-3.5 w-3.5" /> {{ course.testlar_soni }} test</span>
        <span class="flex items-center gap-1.5"><Users class="h-3.5 w-3.5" /> {{ course.talabalar_soni }}</span>
      </div>
      <p class="mt-3 text-xs text-ink-3">Muallif: <span class="font-medium text-ink-2">{{ course.oqituvchi }}</span></p>
    </div>
  </RouterLink>
</template>
