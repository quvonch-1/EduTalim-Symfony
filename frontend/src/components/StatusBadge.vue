<script setup>
import { statusLabel, statusTone } from '@/lib/format'
defineProps({ status: String, label: String })
</script>

<template>
  <span class="badge" :class="'badge-' + (statusTone[status] || 'gray')">
    <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70"></span>
    {{ label || statusLabel[status] || status }}
  </span>
</template>
