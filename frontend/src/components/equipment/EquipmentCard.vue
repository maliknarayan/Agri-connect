<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { ArrowRight, ImageOff, MapPin, Tag, Tractor, Wrench } from '@lucide/vue'
import { formatPrice, locationSummary } from '@/utils/format'

const props = defineProps({
  listing: { type: Object, required: true },
})

const cover = computed(() => props.listing.images?.[0] ?? null)
const imageCount = computed(() => props.listing.images?.length ?? 0)
const makeModel = computed(() => [props.listing.brand, props.listing.model].filter(Boolean).join(' '))
const place = computed(() => locationSummary(props.listing.location) || 'Maharashtra')
const ownerName = computed(() => props.listing.equipment_owner_profile?.business_name || 'Equipment owner')
</script>

<template>
  <article class="surface-card group flex h-full flex-col overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-lift">
    <RouterLink
      :to="{ name: 'equipment-detail', params: { id: listing.id } }"
      class="relative block aspect-[4/3] w-full overflow-hidden bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
      :aria-label="`View ${listing.title}`"
    >
      <img
        v-if="cover"
        :src="cover.url"
        :alt="`${listing.title} photograph`"
        class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]"
        loading="lazy"
      />
      <div
        v-else
        class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-brand-50 via-sand to-brand-100 text-brand-600"
      >
        <ImageOff :size="28" aria-hidden="true" />
        <span class="text-xs font-medium text-muted">No photograph yet</span>
      </div>

      <span
        v-if="listing.category?.name"
        class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold text-brand-800 shadow-sm ring-1 ring-inset ring-brand-100"
      >
        <Tag :size="11" aria-hidden="true" />
        {{ listing.category.name }}
      </span>
      <span
        v-if="imageCount > 1"
        class="absolute bottom-3 right-3 rounded-full bg-ink/70 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm"
      >
        {{ imageCount }} photos
      </span>
    </RouterLink>

    <div class="flex flex-1 flex-col p-5">
      <h3 class="min-w-0 text-lg font-bold leading-snug text-ink">
        <RouterLink
          :to="{ name: 'equipment-detail', params: { id: listing.id } }"
          class="rounded transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          {{ listing.title }}
        </RouterLink>
      </h3>

      <p v-if="makeModel" class="mt-1 flex items-center gap-1.5 text-xs font-semibold text-brand-700">
        <Wrench :size="12" aria-hidden="true" />
        {{ makeModel }}
      </p>

      <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-muted">
        {{ listing.description }}
      </p>

      <div class="mt-4 flex flex-wrap items-baseline gap-x-2 gap-y-1">
        <span class="text-2xl font-extrabold tracking-tight text-brand-800">
          {{ formatPrice(listing.price_per_day) }}
        </span>
        <span class="text-sm font-semibold text-muted">per day</span>
      </div>

      <div class="mt-auto space-y-1.5 border-t border-brand-50 pt-4 text-xs text-muted">
        <p class="flex items-start gap-1.5">
          <Tractor :size="13" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
          <span class="font-semibold text-ink">{{ ownerName }}</span>
        </p>
        <p class="flex items-start gap-1.5">
          <MapPin :size="13" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
          <span>{{ place }}</span>
        </p>
      </div>

      <RouterLink
        :to="{ name: 'equipment-detail', params: { id: listing.id } }"
        class="mt-4 inline-flex items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
      >
        View equipment details
        <ArrowRight :size="15" aria-hidden="true" />
      </RouterLink>
    </div>
  </article>
</template>
