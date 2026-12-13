<script setup>
import { Inbox } from 'lucide-vue-next'
defineProps({ title: String, text: String, icon: { type: [Object, Function], default: () => Inbox } })
</script>

<template>
  <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <div class="relative mb-4">
      <div class="absolute inset-0 rounded-full bg-brand-500/20 blur-xl"></div>
      <span class="relative grid h-14 w-14 place-items-center rounded-2xl border border-line bg-surface-2 text-ink-3">
        <component :is="icon" class="h-6 w-6" />
      </span>
    </div>
    <h3 class="font-semibold text-ink">{{ title }}</h3>
    <p v-if="text" class="mt-1 max-w-sm text-sm text-ink-2">{{ text }}</p>
    <div class="mt-5"><slot /></div>
  </div>
</template>
