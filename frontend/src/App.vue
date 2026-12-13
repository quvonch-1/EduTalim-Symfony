<script setup>
import Toaster from '@/components/Toaster.vue'
import ConfirmDialog from '@/components/ConfirmDialog.vue'
import Snowfall from '@/components/Snowfall.vue'
</script>

<template>
  <RouterView />
  <Snowfall />
  <Toaster />
  <ConfirmDialog />
</template>
