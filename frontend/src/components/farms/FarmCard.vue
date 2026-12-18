<script setup>
import { computed } from 'vue'
import { Droplets, ImageOff, MapPin, Pencil, Star, Trash2 } from '@lucide/vue'
import Button from 'primevue/button'
import { formatArea, locationSummary } from '@/utils/format'

const props = defineProps({
  farm: { type: Object, required: true },
  actions: { type: Boolean, default: false },
  busy: { type: Boolean, default: false },
})

defineEmits(['edit', 'delete'])

const cover = computed(() => props.farm.images?.[0] ?? null)
const imageCount = computed(() => props.farm.images?.length ?? 0)
const place = computed(() => locationSummary(props.farm.location) || 'Location not specified')
</script>

<template>
  <article class="surface-card overflow-hidden">
    <div class="flex flex-col sm:flex-row">
      <div class="relative h-48 w-full shrink-0 overflow-hidden bg-brand-50 sm:h-auto sm:w-60">
        <img
          v-if="cover"
          :src="cover.url"
          :alt="`${farm.farm_name} photograph`"
          class="h-full w-full object-cover"
          loading="lazy"
        />
        <div
          v-else
          class="flex h-full min-h-44 w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-brand-50 via-sand to-brand-100 text-brand-600"
        >
          <ImageOff :size="26" aria-hidden="true" />
          <span class="text-xs font-medium text-muted">No photographs yet</span>
        </div>
        <span
          v-if="imageCount > 1"
          class="absolute bottom-3 right-3 rounded-full bg-ink/70 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm"
        >
          {{ imageCount }} photos
        </span>
        <span
          v-if="farm.is_primary"
          class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-harvest-500 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm"
        >
          <Star :size="12" fill="currentColor" aria-hidden="true" />
          Primary farm
        </span>
      </div>

      <div class="flex flex-1 flex-col gap-4 p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0">
            <h3 class="truncate text-lg font-bold text-ink">{{ farm.farm_name }}</h3>
            <p class="mt-1 flex items-start gap-1.5 text-sm text-muted">
              <MapPin :size="15" class="mt-0.5 shrink-0" aria-hidden="true" />
              <span>{{ place }}{{ farm.location?.state ? `, ${farm.location.state}` : '' }}</span>
            </p>
          </div>

          <div v-if="actions" class="flex items-center gap-2">
            <Button severity="secondary" outlined size="small" :disabled="busy" @click="$emit('edit', farm)">
              <Pencil :size="14" aria-hidden="true" />
              Edit
            </Button>
            <Button severity="danger" text size="small" :disabled="busy" @click="$emit('delete', farm)">
              <Trash2 :size="14" aria-hidden="true" />
              Remove
            </Button>
          </div>
        </div>

        <dl class="grid grid-cols-2 gap-3 text-sm sm:max-w-md">
          <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
            <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Land area</dt>
            <dd class="mt-0.5 font-bold text-ink">
              {{ formatArea(farm.total_land_area, farm.land_unit_label) }}
            </dd>
          </div>
          <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
            <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Irrigation</dt>
            <dd class="mt-0.5 flex items-center gap-1.5 font-bold text-ink">
              <Droplets :size="14" class="text-brand-500" aria-hidden="true" />
              {{ farm.irrigation_type_label || 'Not specified' }}
            </dd>
          </div>
        </dl>

        <p v-if="farm.address" class="text-sm leading-relaxed text-muted">
          {{ farm.address }}
        </p>
      </div>
    </div>
  </article>
</template>
