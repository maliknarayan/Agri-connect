<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, default: 'neutral' },
  label: { type: String, required: true },
})

const STYLES = {
  pending: 'bg-harvest-50 text-harvest-700 ring-harvest-400/50',
  approved: 'bg-brand-50 text-brand-700 ring-brand-300/70',
  active: 'bg-brand-50 text-brand-700 ring-brand-300/70',
  rejected: 'bg-red-50 text-red-700 ring-red-200',
  inactive: 'bg-red-50 text-red-700 ring-red-200',
  neutral: 'bg-sand text-muted ring-brand-200/70',
  info: 'bg-sky-50 text-sky-700 ring-sky-200',
}

const DOTS = {
  pending: 'bg-harvest-500',
  approved: 'bg-brand-500',
  active: 'bg-brand-500',
  rejected: 'bg-red-500',
  inactive: 'bg-red-500',
  neutral: 'bg-brand-400',
  info: 'bg-sky-500',
}

const styleClass = computed(() => STYLES[props.status] ?? STYLES.neutral)
const dotClass = computed(() => DOTS[props.status] ?? DOTS.neutral)
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
    :class="styleClass"
  >
    <span class="h-1.5 w-1.5 rounded-full" :class="dotClass" aria-hidden="true"></span>
    {{ label }}
  </span>
</template>
