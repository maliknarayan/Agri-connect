<script setup>
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { CircleAlert, ImageOff, MapPin, Pencil, Tag, Trash2, Wrench } from '@lucide/vue'
import Button from 'primevue/button'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { formatPrice, locationSummary } from '@/utils/format'

const props = defineProps({
  listing: { type: Object, required: true },
  busy: { type: Boolean, default: false },
})

defineEmits(['edit', 'delete'])

const cover = computed(() => props.listing.images?.[0] ?? null)
const imageCount = computed(() => props.listing.images?.length ?? 0)
const makeModel = computed(() => [props.listing.brand, props.listing.model].filter(Boolean).join(' '))
const place = computed(() => locationSummary(props.listing.location) || 'Location not specified')
const isLive = computed(() => props.listing.status === 'approved' && props.listing.is_publicly_visible)
const hiddenWhileApproved = computed(() => props.listing.status === 'approved' && !props.listing.is_publicly_visible)
</script>

<template>
  <article class="surface-card overflow-hidden">
    <div class="flex flex-col sm:flex-row">
      <div class="relative h-48 w-full shrink-0 overflow-hidden bg-brand-50 sm:h-auto sm:w-56">
        <img
          v-if="cover"
          :src="cover.url"
          :alt="`${listing.title} photograph`"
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
      </div>

      <div class="flex flex-1 flex-col gap-4 p-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="min-w-0 truncate text-lg font-bold text-ink">{{ listing.title }}</h3>
              <StatusBadge :status="listing.status" :label="listing.status_label" />
            </div>
            <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
              <span v-if="listing.category?.name" class="inline-flex items-center gap-1 font-semibold text-brand-700">
                <Tag :size="13" aria-hidden="true" />
                {{ listing.category.name }}
              </span>
              <span v-if="makeModel" class="inline-flex items-center gap-1">
                <Wrench :size="13" aria-hidden="true" />
                {{ makeModel }}
              </span>
              <span class="inline-flex items-center gap-1">
                <MapPin :size="13" aria-hidden="true" />
                {{ place }}
              </span>
            </p>
          </div>

          <div class="flex items-center gap-2">
            <Button severity="secondary" outlined size="small" :disabled="busy" @click="$emit('edit', listing)">
              <Pencil :size="14" aria-hidden="true" />
              Edit
            </Button>
            <Button severity="danger" text size="small" :disabled="busy" @click="$emit('delete', listing)">
              <Trash2 :size="14" aria-hidden="true" />
              Remove
            </Button>
          </div>
        </div>

        <p class="line-clamp-2 text-sm leading-relaxed text-muted">{{ listing.description }}</p>

        <dl class="grid grid-cols-2 gap-3 text-sm sm:max-w-md">
          <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
            <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Rent per day</dt>
            <dd class="mt-0.5 font-bold text-ink">
              {{ formatPrice(listing.price_per_day) }}
              <span class="text-xs font-semibold text-muted">/ day</span>
            </dd>
          </div>
          <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
            <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Availability</dt>
            <dd class="mt-0.5 font-bold" :class="listing.is_available ? 'text-brand-700' : 'text-ink'">
              {{ listing.is_available ? 'Available for booking' : 'Paused by you' }}
            </dd>
          </div>
        </dl>

        <div
          v-if="listing.status === 'rejected'"
          class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
          role="note"
        >
          <p class="flex items-center gap-1.5 font-semibold">
            <CircleAlert :size="15" aria-hidden="true" />
            Admin feedback
          </p>
          <p class="mt-1 leading-relaxed">{{ listing.rejection_reason || 'No reason recorded.' }}</p>
          <p class="mt-1.5 text-xs text-red-700/90">
            Edit this listing and save it to resubmit for review.
          </p>
        </div>

        <div
          v-else-if="isLive"
          class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm font-semibold text-brand-700"
        >
          <span>Live on the equipment rental catalog</span>
          <RouterLink
            :to="{ name: 'equipment-detail', params: { id: listing.id } }"
            class="inline-flex items-center gap-1 text-xs font-bold underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
          >
            View public listing
          </RouterLink>
        </div>

        <p v-else-if="hiddenWhileApproved" class="text-sm leading-relaxed text-muted">
          Approved by the admin team, but not yet visible in the equipment catalog. Approved equipment appears
          publicly once your account is active, the equipment is marked available and its category is active.
        </p>

        <p v-else-if="listing.status === 'pending'" class="text-sm leading-relaxed text-muted">
          Waiting for the admin team to review this listing before it goes live in the equipment rental catalog.
        </p>
      </div>
    </div>
  </article>
</template>
