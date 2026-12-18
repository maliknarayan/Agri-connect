<script setup>
defineProps({
  label: { type: String, required: true },
  forId: { type: String, required: true },
  error: { type: String, default: '' },
  hint: { type: String, default: '' },
  required: { type: Boolean, default: false },
  optional: { type: Boolean, default: false },
})
</script>

<template>
  <div>
    <label class="field-label" :for="forId">
      {{ label }}
      <span v-if="required" class="text-red-600" aria-hidden="true">*</span>
      <span v-else-if="optional" class="ml-1 font-normal text-muted">(optional)</span>
    </label>
    <slot />
    <p v-if="error" :id="`${forId}-error`" class="field-error" role="alert">{{ error }}</p>
    <p v-else-if="hint" class="field-hint">{{ hint }}</p>
  </div>
</template>
