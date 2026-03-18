<template>
  <div
    v-if="show"
    :class="[
      'fixed top-4 right-4 p-4 rounded-lg shadow-lg border-l-4 max-w-sm transition-all duration-300 z-50',
      type === 'success' 
        ? 'bg-green-50 border-green-500 text-green-700'
        : 'bg-red-50 border-red-500 text-red-700'
    ]"
  >
    <div class="flex items-center">
      <Icon 
        :name="type === 'success' ? 'lucide:check-circle' : 'lucide:alert-circle'" 
        class="w-5 h-5 mr-2" 
      />
      <span class="font-medium text-sm">{{ message }}</span>
      <button @click="$emit('close')" class="ml-auto">
        <Icon name="lucide:x" class="w-4 h-4" />
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  show: boolean
  message: string
  type: 'success' | 'error'
}>()

defineEmits<{
  close: []
}>()
</script>