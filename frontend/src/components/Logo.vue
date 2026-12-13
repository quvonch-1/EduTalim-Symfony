<script setup>
defineProps({ small: Boolean })
</script>

<template>
  <RouterLink to="/" class="flex items-center gap-2.5 font-display font-extrabold tracking-tight text-ink">
    <span class="grid place-items-center rounded-xl bg-gradient-to-br from-brand-500 to-violet-600 text-white shadow-lg shadow-brand-600/30"
      :class="small ? 'h-8 w-8' : 'h-9 w-9'">
      <svg viewBox="0 0 24 24" class="h-[60%] w-[60%]" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M2 9.5 12 5l10 4.5L12 14 2 9.5Z" fill="currentColor" fill-opacity=".25" />
        <path d="M6 11.5v4.5c0 1.2 2.7 3 6 3s6-1.8 6-3v-4.5" />
      </svg>
    </span>
    <span :class="small ? 'text-lg' : 'text-xl'">Edu<span class="text-brand-600 dark:text-brand-400">Talim</span></span>
  </RouterLink>
</template>
