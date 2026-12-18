<script setup>
defineProps({
  message: { type: String, default: 'Loading…' },
  compact: { type: Boolean, default: false },
})
</script>

<template>
  <div
    class="flex flex-col items-center justify-center gap-3 text-center"
    :class="compact ? 'py-8' : 'py-16'"
    role="status"
    aria-live="polite"
  >
    <span
      class="inline-block h-8 w-8 animate-spin rounded-full border-[3px] border-brand-100 border-t-brand-600"
      aria-hidden="true"
    ></span>
    <p class="text-sm font-medium text-muted">{{ message }}</p>
  </div>
</template>
