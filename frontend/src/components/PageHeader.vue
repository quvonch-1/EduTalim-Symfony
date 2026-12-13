<script setup>
defineProps({ title: String, subtitle: String })
</script>

<template>
  <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
      <slot name="before" />
      <h1 class="text-2xl font-bold sm:text-[28px]">{{ title }}</h1>
      <p v-if="subtitle" class="mt-1.5 text-sm text-ink-2">{{ subtitle }}</p>
    </div>
    <div class="flex shrink-0 flex-wrap items-center gap-2"><slot /></div>
  </div>
</template>
