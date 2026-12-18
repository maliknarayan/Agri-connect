<script setup>
import { computed, ref } from 'vue'
import { Plus, X } from '@lucide/vue'
import { CROP_SUGGESTIONS } from '@/utils/constants'

const props = defineProps({
  modelValue: { type: Array, default: () => [] },
  id: { type: String, required: true },
  max: { type: Number, default: 10 },
  invalid: { type: Boolean, default: false },
  placeholder: { type: String, default: 'Type a crop and press Enter' },
})

const emit = defineEmits(['update:modelValue'])

const draft = ref('')
const notice = ref('')

const selected = computed(() => props.modelValue ?? [])
const atMax = computed(() => selected.value.length >= props.max)
const remaining = computed(() => props.max - selected.value.length)

const availableSuggestions = computed(() =>
  CROP_SUGGESTIONS.filter(
    (item) => !selected.value.some((crop) => crop.toLowerCase() === item.toLowerCase()),
  ),
)

function cleanCrop(value) {
  return String(value).replace(/\s+/g, ' ').trim().slice(0, 60)
}

function addCrop(rawValue) {
  const value = cleanCrop(rawValue)
  if (!value) return

  if (atMax.value) {
    notice.value = `You can list up to ${props.max} primary crops. Remove one to add another.`
    return
  }

  if (selected.value.some((crop) => crop.toLowerCase() === value.toLowerCase())) {
    notice.value = `"${value}" is already in your list.`
    draft.value = ''
    return
  }

  notice.value = ''
  emit('update:modelValue', [...selected.value, value])
  draft.value = ''
}

function addFromDraft() {
  const parts = draft.value.split(',').map(cleanCrop).filter(Boolean)
  if (parts.length === 0) return

  const next = [...selected.value]
  let limitReached = false

  for (const part of parts) {
    if (next.length >= props.max) {
      limitReached = true
      break
    }
    if (!next.some((crop) => crop.toLowerCase() === part.toLowerCase())) {
      next.push(part)
    }
  }

  emit('update:modelValue', next)
  draft.value = ''
  notice.value = limitReached ? `You can list up to ${props.max} primary crops.` : ''
}

function onInput(event) {
  const value = event.target.value
  notice.value = ''
  if (value.includes(',')) {
    draft.value = value
    addFromDraft()
    return
  }
  draft.value = value
}

function removeCrop(index) {
  notice.value = ''
  emit(
    'update:modelValue',
    selected.value.filter((_, i) => i !== index),
  )
}
</script>

<template>
  <div>
    <div
      class="flex min-h-[2.9rem] flex-wrap items-center gap-2 rounded-[0.7rem] border bg-white px-2.5 py-2 transition focus-within:ring-2 focus-within:ring-brand-600/25"
      :class="invalid ? 'border-red-500' : 'border-[#d6cdb9]'"
      :aria-invalid="invalid || undefined"
    >
      <span
        v-for="(crop, index) in selected"
        :key="crop"
        class="inline-flex items-center gap-1 rounded-full bg-brand-50 py-1 pl-3 pr-1.5 text-xs font-semibold text-brand-800 ring-1 ring-inset ring-brand-200/80"
      >
        {{ crop }}
        <button
          type="button"
          class="grid h-4.5 w-4.5 place-items-center rounded-full text-brand-700 transition hover:bg-brand-200/70 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600"
          :aria-label="`Remove ${crop}`"
          @click="removeCrop(index)"
        >
          <X :size="11" aria-hidden="true" />
        </button>
      </span>

      <input
        :id="id"
        :value="draft"
        type="text"
        class="min-w-[9rem] flex-1 border-0 bg-transparent px-1 py-1 text-sm text-ink outline-none placeholder:text-[#8b948d] focus:ring-0"
        :placeholder="atMax ? 'Maximum reached' : selected.length ? 'Add another crop' : placeholder"
        :disabled="atMax"
        autocomplete="off"
        maxlength="60"
        @input="onInput"
        @keydown.enter.prevent="addFromDraft"
        @keydown.,.prevent="addFromDraft"
      />

      <button
        v-if="!atMax"
        type="button"
        class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-bold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600 disabled:opacity-40"
        :disabled="!draft.trim()"
        @click="addFromDraft"
      >
        <Plus :size="14" aria-hidden="true" />
        Add
      </button>
    </div>

    <p v-if="notice" class="mt-1.5 text-xs font-medium text-harvest-700" role="status">{{ notice }}</p>

    <div v-if="availableSuggestions.length && !atMax" class="mt-2.5">
      <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">
        Or pick from common crops
      </p>
      <div class="mt-1.5 flex flex-wrap gap-1.5">
        <button
          v-for="suggestion in availableSuggestions"
          :key="suggestion"
          type="button"
          class="rounded-full border border-brand-100 bg-cream px-2.5 py-0.5 text-xs font-medium text-brand-800 transition hover:border-brand-300 hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-brand-600"
          @click="addCrop(suggestion)"
        >
          + {{ suggestion }}
        </button>
      </div>
    </div>

    <p class="field-hint">
      {{ selected.length }} of {{ max }} selected<template v-if="remaining > 0"> · {{ remaining }} more possible</template>.
      Type any crop name, including local varieties.
    </p>
  </div>
</template>
