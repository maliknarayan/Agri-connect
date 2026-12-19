<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import {
  ArrowLeft,
  ArrowRight,
  BadgeCheck,
  ImageOff,
  IndianRupee,
  MapPin,
  Package,
  Sprout,
  Tag,
  UserRound,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { getProduce } from '@/services/produce.service'
import { PRODUCE_UNITS } from '@/utils/constants'
import { getApiError } from '@/utils/errors'
import { formatPrice, formatQuantity, locationSummary } from '@/utils/format'

const route = useRoute()

const listing = ref(null)
const loading = ref(true)
const error = ref('')
const errorStatus = ref(null)
const activeImageIndex = ref(0)

const images = computed(() => listing.value?.images ?? [])
const activeImage = computed(() => images.value[activeImageIndex.value] ?? images.value[0] ?? null)
const category = computed(() => listing.value?.category ?? null)
const farm = computed(() => listing.value?.farm ?? null)
const farmerProfile = computed(() => listing.value?.farmer_profile ?? null)
const farmerUser = computed(() => farmerProfile.value?.user ?? null)
const unitShort = computed(
  () => PRODUCE_UNITS.find((item) => item.value === listing.value?.unit)?.short ?? listing.value?.unit ?? '',
)
const farmPlace = computed(() => {
  const location = farm.value?.location
  if (!location) return 'Maharashtra'
  return [locationSummary(location), location.state].filter(Boolean).join(', ') || 'Maharashtra'
})
const farmerPlace = computed(() => {
  const location = farmerProfile.value?.location
  if (!location) return 'Maharashtra'
  return [locationSummary(location), location.state].filter(Boolean).join(', ') || 'Maharashtra'
})

async function loadListing() {
  loading.value = true
  error.value = ''
  errorStatus.value = null
  activeImageIndex.value = 0

  try {
    const { data } = await getProduce(route.params.id)
    listing.value = data.data
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to load this produce listing right now.')
    listing.value = null
    errorStatus.value = apiError.status
    error.value =
      apiError.status === 404
        ? 'This produce listing does not exist or is not currently available in the public marketplace.'
        : apiError.message
  } finally {
    loading.value = false
  }
}

onMounted(loadListing)
watch(() => route.params.id, loadListing)
</script>

<template>
  <div>
    <section class="border-b border-brand-100 bg-white/60">
      <div class="page-container py-6">
        <RouterLink
          :to="{ name: 'marketplace' }"
          class="inline-flex items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          <ArrowLeft :size="16" aria-hidden="true" />
          Back to marketplace
        </RouterLink>
      </div>
    </section>

    <section class="page-container py-8 sm:py-10">
      <div v-if="loading" class="grid gap-8 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)]">
        <div class="space-y-4">
          <Skeleton height="24rem" border-radius="1.25rem" />
          <div class="flex gap-3">
            <Skeleton v-for="n in 3" :key="n" width="5rem" height="4rem" border-radius="0.75rem" />
          </div>
        </div>
        <div class="space-y-4">
          <div class="surface-card p-6">
            <Skeleton width="35%" height="0.8rem" />
            <Skeleton width="80%" height="2rem" class="mt-3" />
            <Skeleton width="45%" height="1.6rem" class="mt-4" />
            <Skeleton width="100%" height="5rem" class="mt-5" />
          </div>
          <div class="surface-card p-6">
            <Skeleton width="40%" height="1rem" />
            <Skeleton width="100%" height="4rem" class="mt-4" />
          </div>
        </div>
      </div>

      <div v-else-if="error" class="surface-card">
        <ErrorState
          :title="errorStatus === 404 ? 'Produce listing not available' : 'We could not load this listing'"
          :message="error"
          :show-retry="errorStatus !== 404"
          @retry="loadListing"
        >
          <Button
            v-if="errorStatus === 404"
            as="router-link"
            :to="{ name: 'marketplace' }"
            severity="secondary"
            outlined
            size="small"
          >
            <ArrowLeft :size="15" aria-hidden="true" />
            Browse the marketplace
          </Button>
        </ErrorState>
      </div>

      <div v-else-if="listing">
        <div class="grid gap-8 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] lg:items-start">
          <!-- Gallery -->
          <div>
            <div class="surface-card relative overflow-hidden">
              <div class="relative aspect-[4/3] w-full bg-gradient-to-br from-brand-50 via-sand to-brand-100">
                <img
                  v-if="activeImage"
                  :src="activeImage.url"
                  :alt="`${listing.title} photograph`"
                  class="h-full w-full object-cover"
                />
                <div v-else class="flex h-full w-full flex-col items-center justify-center gap-2 text-brand-600">
                  <ImageOff :size="34" aria-hidden="true" />
                  <span class="text-sm font-medium text-muted">No photographs shared for this listing yet</span>
                </div>

                <span
                  v-if="category?.name"
                  class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-brand-800 shadow-sm ring-1 ring-inset ring-brand-100"
                >
                  <Tag :size="13" aria-hidden="true" />
                  {{ category.name }}
                </span>
                <span
                  v-if="images.length > 1"
                  class="absolute bottom-4 right-4 rounded-full bg-ink/70 px-3 py-1 text-xs font-semibold text-white backdrop-blur-sm"
                >
                  {{ activeImageIndex + 1 }} / {{ images.length }}
                </span>
              </div>
            </div>

            <div v-if="images.length > 1" class="mt-3 flex flex-wrap gap-3" role="group" aria-label="Listing photographs">
              <button
                v-for="(image, index) in images"
                :key="image.id"
                type="button"
                class="relative h-20 w-24 overflow-hidden rounded-xl border-2 bg-cream transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                :class="index === activeImageIndex ? 'border-brand-600' : 'border-transparent hover:border-brand-300'"
                :aria-label="`Show photograph ${index + 1}`"
                :aria-pressed="index === activeImageIndex"
                @click="activeImageIndex = index"
              >
                <img
                  :src="image.url"
                  :alt="`${listing.title} photograph ${index + 1}`"
                  class="h-full w-full object-cover"
                  loading="lazy"
                />
              </button>
            </div>

            <!-- About this produce -->
            <article class="surface-card mt-6 p-6 sm:p-7">
              <h2 class="flex items-center gap-2 text-base font-bold text-ink">
                <Sprout :size="18" class="text-brand-600" aria-hidden="true" />
                About this produce
              </h2>
              <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-muted sm:text-[0.95rem]">
                {{ listing.description }}
              </p>
              <dl class="mt-6 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Category</dt>
                  <dd class="mt-1 text-sm font-bold text-ink">{{ category?.name ?? 'Not specified' }}</dd>
                </div>
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Sold by</dt>
                  <dd class="mt-1 text-sm font-bold text-ink">{{ listing.unit_label }}</dd>
                </div>
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Listed on</dt>
                  <dd class="mt-1 text-sm font-bold text-ink">
                    {{ new Date(listing.created_at).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) }}
                  </dd>
                </div>
              </dl>
            </article>
          </div>

          <!-- Summary -->
          <aside class="space-y-5 lg:sticky lg:top-24">
            <article class="surface-card p-6 sm:p-7">
              <div class="flex flex-wrap items-center gap-2">
                <span
                  v-if="category?.name"
                  class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-brand-700 ring-1 ring-inset ring-brand-100"
                >
                  {{ category.name }}
                </span>
                <span
                  class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700 ring-1 ring-inset ring-brand-100"
                >
                  <BadgeCheck :size="12" aria-hidden="true" />
                  Admin approved
                </span>
              </div>

              <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                {{ listing.title }}
              </h1>

              <div class="mt-5 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                <span class="text-3xl font-extrabold tracking-tight text-brand-800">
                  {{ formatPrice(listing.price_per_unit) }}
                </span>
                <span class="text-sm font-semibold text-muted">per {{ unitShort }}</span>
              </div>

              <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                    <IndianRupee :size="12" aria-hidden="true" />
                    Price per {{ unitShort }}
                  </p>
                  <p class="mt-1 text-sm font-bold text-ink">{{ formatPrice(listing.price_per_unit) }}</p>
                </div>
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                    <Package :size="12" aria-hidden="true" />
                    Available stock
                  </p>
                  <p class="mt-1 text-sm font-bold text-ink">
                    {{ formatQuantity(listing.available_quantity) }} {{ listing.unit }}
                  </p>
                </div>
              </div>

              <p class="mt-5 text-sm leading-relaxed text-muted">
                AgriConnect does not take orders or payments on the platform yet. Reach out to the farmer
                through their profile to confirm availability, grading and pickup or delivery.
              </p>
            </article>

            <!-- Farmer and farm -->
            <article class="surface-card p-6 sm:p-7">
              <h2 class="flex items-center gap-2 text-base font-bold text-ink">
                <UserRound :size="18" class="text-brand-600" aria-hidden="true" />
                Grown by
              </h2>
              <p class="mt-3 text-lg font-bold text-ink">{{ farmerUser?.name || 'Verified farmer' }}</p>
              <p v-if="farmerProfile?.farming_type_label" class="mt-0.5 text-sm text-muted">
                {{ farmerProfile.farming_type_label }}
              </p>
              <p class="mt-2 flex items-start gap-1.5 text-sm text-muted">
                <MapPin :size="15" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                <span>{{ farmerPlace }}</span>
              </p>

              <div class="mt-4 rounded-xl bg-cream p-4 ring-1 ring-inset ring-brand-100/70">
                <p class="flex items-start gap-2 text-sm font-semibold text-ink">
                  <Sprout :size="16" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                  <span>{{ farm?.farm_name || 'Farm details not listed' }}</span>
                </p>
                <p class="mt-1.5 flex items-start gap-1.5 pl-6 text-xs leading-relaxed text-muted">
                  <MapPin :size="12" class="mt-0.5 shrink-0" aria-hidden="true" />
                  <span>{{ farmPlace }}</span>
                </p>
              </div>

              <Button
                v-if="farmerProfile?.id"
                as="router-link"
                :to="{ name: 'farmer-detail', params: { id: farmerProfile.id } }"
                severity="secondary"
                outlined
                class="mt-5 w-full"
              >
                View farmer profile
                <ArrowRight :size="15" aria-hidden="true" />
              </Button>
            </article>
          </aside>
        </div>
      </div>

      <div v-else class="surface-card">
        <EmptyState
          :icon="ImageOff"
          title="Produce listing not available"
          description="This listing could not be found."
        />
      </div>
    </section>
  </div>
</template>
