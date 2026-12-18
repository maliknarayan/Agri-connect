<script setup>
import { Sprout } from '@lucide/vue'

defineProps({
  light: { type: Boolean, default: false },
  compact: { type: Boolean, default: false },
})
</script>

<template>
  <span class="inline-flex items-center gap-2.5">
    <span
      class="grid h-9 w-9 shrink-0 place-items-center rounded-xl shadow-sm"
      :class="light ? 'bg-cream text-brand-800' : 'bg-brand-700 text-cream'"
    >
      <Sprout :size="20" :stroke-width="2.3" aria-hidden="true" />
    </span>
    <span
      v-if="!compact"
      class="text-lg font-extrabold tracking-tight"
      :class="light ? 'text-white' : 'text-brand-900'"
    >
      Agri<span :class="light ? 'text-harvest-400' : 'text-harvest-600'">Connect</span>
    </span>
  </span>
</template>
