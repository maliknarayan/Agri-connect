<script setup>
import Password from 'primevue/password'

defineProps({
  modelValue: { type: String, default: '' },
  id: { type: String, required: true },
  invalid: { type: Boolean, default: false },
  placeholder: { type: String, default: '' },
  autocomplete: { type: String, default: 'current-password' },
})

defineEmits(['update:modelValue'])
</script>

<template>
  <Password
    :input-id="id"
    :model-value="modelValue"
    :feedback="false"
    toggle-mask
    :invalid="invalid"
    :placeholder="placeholder"
    :input-props="{ autocomplete }"
    :aria-invalid="invalid || undefined"
    class="w-full"
    input-class="w-full"
    @update:model-value="$emit('update:modelValue', $event ?? '')"
  />
</template>
