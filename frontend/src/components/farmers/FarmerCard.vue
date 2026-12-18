<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight, BadgeCheck, MapPin, Sprout } from '@lucide/vue'
import { farmingTypeLabel, initials, locationSummary, pluralize } from '@/utils/format'

const props = defineProps({
  farmer: { type: Object, required: true },
})

const user = computed(() => props.farmer.user ?? {})
const place = computed(() => locationSummary(props.farmer.location) || 'Maharashtra')
const crops = computed(() => props.farmer.primary_crops ?? [])
const topCrops = computed(() => crops.value.slice(0, 3))
const moreCrops = computed(() => Math.max(0, crops.value.length - 3))
const farmCount = computed(() => props.farmer.farms?.length ?? 0)
</script>

<template>
  <RouterLink
    :to="{ name: 'farmer-detail', params: { id: farmer.id } }"
    class="group surface-card flex flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-lift focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
  >
    <div class="relative h-24 bg-gradient-to-br from-brand-800 via-brand-600 to-brand-500">
      <div
        class="absolute inset-0 opacity-25"
        style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 16px 16px"
        aria-hidden="true"
      ></div>
      <span
        v-if="farmer.farming_type_label"
        class="absolute right-3 top-3 rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm"
      >
        {{ farmingTypeLabel(farmer.farming_type) }}
      </span>
    </div>

    <div class="relative flex flex-1 flex-col px-5 pb-5">
      <div class="-mt-8 mb-3 flex items-end justify-between">
        <span
          class="grid h-16 w-16 place-items-center overflow-hidden rounded-2xl border-4 border-white bg-harvest-100 text-lg font-bold text-harvest-700 shadow-sm"
        >
          <img
            v-if="user.avatar_url"
            :src="user.avatar_url"
            :alt="user.name"
            class="h-full w-full object-cover"
            loading="lazy"
          />
          <template v-else>{{ initials(user.name) }}</template>
        </span>
        <span
          class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-[11px] font-semibold text-brand-700 ring-1 ring-inset ring-brand-200/80"
        >
          <BadgeCheck :size="13" aria-hidden="true" />
          Verified farmer
        </span>
      </div>

      <h3 class="text-base font-bold text-ink transition group-hover:text-brand-700">
        {{ user.name }}
      </h3>
      <p class="mt-1 flex items-start gap-1.5 text-sm text-muted">
        <MapPin :size="15" class="mt-0.5 shrink-0" aria-hidden="true" />
        <span>{{ place }}</span>
      </p>

      <div class="mt-4 flex flex-wrap gap-1.5">
        <span
          v-for="crop in topCrops"
          :key="crop"
          class="rounded-full bg-sand px-2.5 py-0.5 text-xs font-medium text-brand-800"
        >
          {{ crop }}
        </span>
        <span v-if="moreCrops > 0" class="rounded-full bg-sand px-2.5 py-0.5 text-xs font-medium text-muted">
          +{{ moreCrops }}
        </span>
        <span v-if="crops.length === 0" class="text-xs text-muted">No crops listed yet</span>
      </div>

      <div class="mt-5 flex flex-1 items-end">
        <div class="flex w-full items-center justify-between border-t border-brand-50 pt-4 text-sm">
          <span class="inline-flex items-center gap-1.5 font-medium text-muted">
            <Sprout :size="15" aria-hidden="true" />
            {{ pluralize(farmCount, 'farm') }}
          </span>
          <span class="inline-flex items-center gap-1 font-semibold text-brand-700">
            View profile
            <ArrowRight :size="15" class="transition group-hover:translate-x-0.5" aria-hidden="true" />
          </span>
        </div>
      </div>
    </div>
  </RouterLink>
</template>
