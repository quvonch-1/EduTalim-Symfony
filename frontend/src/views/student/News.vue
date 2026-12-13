<script setup>
import { ref, onMounted } from 'vue'
import { Newspaper } from 'lucide-vue-next'
import { api } from '@/lib/api'
import { relative } from '@/lib/format'
import PageHeader from '@/components/PageHeader.vue'
import EmptyState from '@/components/EmptyState.vue'
import Loader from '@/components/Loader.vue'
import Avatar from '@/components/Avatar.vue'

const list = ref(null)
onMounted(async () => { list.value = (await api.get('/student/news')).news })
</script>

<template>
  <div class="mx-auto max-w-3xl">
    <PageHeader title="Yangiliklar" subtitle="Kurslaringiz bo‘yicha e’lonlar" />
    <Loader v-if="!list" />
    <div v-else-if="list.length" class="relative space-y-5 before:absolute before:bottom-4 before:left-[19px] before:top-4 before:w-px before:bg-line">
      <article v-for="n in list" :key="n.id" class="relative flex gap-4">
        <Avatar :name="n.muallif" :size="40" class="relative z-10" />
        <div class="card flex-1 p-5">
          <div class="flex flex-wrap items-center gap-x-2 text-xs text-ink-3"><b class="text-ink-2">{{ n.muallif }}</b> · {{ n.kurs }} · {{ relative(n.yaratilgan_vaqt) }}</div>
          <h3 class="mt-2 text-lg font-bold">{{ n.sarlavha }}</h3>
          <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-2">{{ n.matn }}</p>
        </div>
      </article>
    </div>
    <div v-else class="card"><EmptyState :icon="Newspaper" title="Hozircha yangilik yo‘q" /></div>
  </div>
</template>
