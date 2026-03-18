<template>
  <div>
    <h1>Redirecting...</h1>
  </div>
</template>

<script setup lang="ts">
definePageMeta({
  middleware: 'guest'
})

onMounted(() => {
  navigateTo('/auth/login')
})
</script>