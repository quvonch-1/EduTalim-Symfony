<script setup>
defineProps({ rows: { type: Number, default: 3 }, cards: Boolean })
</script>

<template>
  <div v-if="cards" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    <div v-for="i in rows" :key="i" class="card space-y-3 p-5">
      <div class="skeleton h-32 w-full"></div>
      <div class="skeleton h-4 w-2/3"></div>
      <div class="skeleton h-3 w-1/2"></div>
    </div>
  </div>
  <div v-else class="space-y-3">
    <div v-for="i in rows" :key="i" class="card flex items-center gap-4 p-5">
      <div class="skeleton h-11 w-11 rounded-xl"></div>
      <div class="flex-1 space-y-2"><div class="skeleton h-4 w-1/3"></div><div class="skeleton h-3 w-1/2"></div></div>
    </div>
  </div>
</template>
