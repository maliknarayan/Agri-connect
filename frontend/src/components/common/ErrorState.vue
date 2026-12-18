<script setup>
import { CircleAlert, RefreshCw } from '@lucide/vue'
import Button from 'primevue/button'

defineProps({
  title: { type: String, default: 'Unable to load this section' },
  message: { type: String, default: 'Please try again in a moment.' },
  showRetry: { type: Boolean, default: true },
  retryLabel: { type: String, default: 'Try again' },
})

defineEmits(['retry'])
</script>

<template>
  <div class="flex flex-col items-center justify-center px-6 py-14 text-center" role="alert">
    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-red-50 text-red-600 ring-1 ring-red-100">
      <CircleAlert :size="26" aria-hidden="true" />
    </span>
    <h3 class="mt-4 text-base font-bold text-ink">{{ title }}</h3>
    <p class="mt-1.5 max-w-md text-sm leading-relaxed text-muted">{{ message }}</p>
    <Button
      v-if="showRetry"
      class="mt-5"
      severity="secondary"
      outlined
      size="small"
      @click="$emit('retry')"
    >
      <RefreshCw :size="15" aria-hidden="true" />
      {{ retryLabel }}
    </Button>
    <div v-if="$slots.default" class="mt-4">
      <slot />
    </div>
  </div>
</template>
