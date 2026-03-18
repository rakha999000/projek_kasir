<template>
  <div>
    <NuxtPage />
  </div>
</template>

<script setup lang="ts">
const { initAuth } = useAuth()

onMounted(() => {
  initAuth()
  console.log('🚀 App mounted, auth initialized')
})
</script>