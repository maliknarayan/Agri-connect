<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import {
  ArrowLeft,
  BadgeCheck,
  CalendarDays,
  Droplets,
  Mail,
  MapPin,
  Phone,
  Sprout,
  UserRound,
  Wheat,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import FarmCard from '@/components/farms/FarmCard.vue'
import { getFarmer } from '@/services/farmer.service'
import { getApiError } from '@/utils/errors'
import { farmingTypeLabel, formatDate, initials, locationSummary, pluralize, sumLandArea } from '@/utils/format'

const route = useRoute()

const farmer = ref(null)
const loading = ref(true)
const error = ref('')
const errorStatus = ref(null)

const user = computed(() => farmer.value?.user ?? {})
const place = computed(() => {
  const location = farmer.value?.location
  if (!location) return 'Maharashtra'
  return [locationSummary(location), location.state].filter(Boolean).join(', ') || 'Maharashtra'
})
const farms = computed(() => farmer.value?.farms ?? [])
const crops = computed(() => farmer.value?.primary_crops ?? [])
const totalArea = computed(() => sumLandArea(farms.value))

async function loadFarmer() {
  loading.value = true
  error.value = ''
  errorStatus.value = null

  try {
    const { data } = await getFarmer(route.params.id)
    farmer.value = data.data
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to load this farmer profile right now.')
    farmer.value = null
    errorStatus.value = apiError.status
    error.value =
      apiError.status === 404
        ? 'This farmer profile does not exist or has not been approved for the public directory yet.'
        : apiError.message
  } finally {
    loading.value = false
  }
}

onMounted(loadFarmer)
watch(() => route.params.id, loadFarmer)
</script>

<template>
  <div>
    <section class="border-b border-brand-100 bg-white/60">
      <div class="page-container py-6">
        <RouterLink
          :to="{ name: 'farmers' }"
          class="inline-flex items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          <ArrowLeft :size="16" aria-hidden="true" />
          Back to verified farmers
        </RouterLink>
      </div>
    </section>

    <section class="page-container py-8 sm:py-10">
      <div v-if="loading" class="space-y-6">
        <div class="surface-card overflow-hidden">
          <Skeleton height="9rem" border-radius="0" />
          <div class="px-6 pb-8 sm:px-8">
            <Skeleton shape="circle" size="6rem" class="-mt-12 mb-4" />
            <Skeleton width="16rem" height="1.5rem" />
            <Skeleton width="12rem" height="1rem" class="mt-3" />
            <Skeleton width="100%" height="0.9rem" class="mt-6" />
            <Skeleton width="80%" height="0.9rem" class="mt-2" />
          </div>
        </div>
        <div class="surface-card p-6">
          <Skeleton width="10rem" height="1.2rem" />
          <Skeleton width="100%" height="5rem" class="mt-4" />
        </div>
      </div>

      <div v-else-if="error" class="surface-card">
        <ErrorState
          :title="errorStatus === 404 ? 'Farmer profile not available' : 'We could not load this profile'"
          :message="error"
          :show-retry="errorStatus !== 404"
          @retry="loadFarmer"
        >
          <Button
            v-if="errorStatus === 404"
            as="router-link"
            :to="{ name: 'farmers' }"
            severity="secondary"
            outlined
            size="small"
          >
            <ArrowLeft :size="15" aria-hidden="true" />
            Browse verified farmers
          </Button>
        </ErrorState>
      </div>

      <div v-else-if="farmer">
        <!-- Profile header -->
        <article class="surface-card overflow-hidden">
          <div class="relative h-32 bg-gradient-to-br from-brand-900 via-brand-700 to-brand-500 sm:h-36">
            <div
              class="absolute inset-0 opacity-20"
              style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 18px 18px"
              aria-hidden="true"
            ></div>
            <span
              class="absolute right-5 top-5 inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-bold text-white backdrop-blur-sm ring-1 ring-inset ring-white/20"
            >
              <BadgeCheck :size="14" class="text-harvest-400" aria-hidden="true" />
              Verified farmer
            </span>
          </div>

          <div class="px-6 pb-8 sm:px-8">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
              <div class="min-w-0">
                <span
                  class="relative -mt-12 grid h-24 w-24 place-items-center overflow-hidden rounded-3xl border-4 border-white bg-harvest-100 text-2xl font-extrabold text-harvest-700 shadow-lift sm:-mt-14 sm:h-28 sm:w-28"
                >
                  <img
                    v-if="user.avatar_url"
                    :src="user.avatar_url"
                    :alt="user.name"
                    class="h-full w-full object-cover"
                  />
                  <template v-else>{{ initials(user.name) }}</template>
                </span>

                <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                  {{ user.name }}
                </h1>
                <p class="mt-2 flex items-start gap-1.5 text-sm text-muted sm:text-base">
                  <MapPin :size="17" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                  <span>{{ place }}</span>
                </p>
              </div>

              <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:shrink-0">
                <div class="rounded-2xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Farms</dt>
                  <dd class="mt-1 text-lg font-extrabold text-ink">{{ farms.length }}</dd>
                </div>
                <div class="rounded-2xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Land area</dt>
                  <dd class="mt-1 text-lg font-extrabold text-ink">{{ totalArea }}</dd>
                </div>
                <div class="col-span-2 rounded-2xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70 sm:col-span-1">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Farming type</dt>
                  <dd class="mt-1 text-lg font-extrabold text-ink">
                    {{ farmingTypeLabel(farmer.farming_type) }}
                  </dd>
                </div>
              </dl>
            </div>

            <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
              <div class="space-y-8">
                <div>
                  <h2 class="flex items-center gap-2 text-base font-bold text-ink">
                    <Wheat :size="18" class="text-brand-600" aria-hidden="true" />
                    Primary crops
                  </h2>
                  <div v-if="crops.length" class="mt-3 flex flex-wrap gap-2">
                    <span
                      v-for="crop in crops"
                      :key="crop"
                      class="rounded-full bg-brand-50 px-3.5 py-1 text-sm font-semibold text-brand-800 ring-1 ring-inset ring-brand-100"
                    >
                      {{ crop }}
                    </span>
                  </div>
                  <p v-else class="mt-2 text-sm text-muted">No primary crops listed yet.</p>
                </div>

                <div v-if="farmer.address">
                  <h2 class="flex items-center gap-2 text-base font-bold text-ink">
                    <UserRound :size="18" class="text-brand-600" aria-hidden="true" />
                    About the farm
                  </h2>
                  <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-muted sm:text-[0.95rem]">
                    {{ farmer.address }}
                  </p>
                </div>
              </div>

              <aside class="rounded-2xl bg-cream p-5 ring-1 ring-inset ring-brand-100/70">
                <h2 class="text-base font-bold text-ink">Contact & details</h2>
                <dl class="mt-4 space-y-4 text-sm">
                  <div v-if="user.mobile_number">
                    <dt class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                      <Phone :size="13" aria-hidden="true" />
                      Mobile
                    </dt>
                    <dd class="mt-1 font-semibold text-ink">
                      <a
                        :href="`tel:+91${user.mobile_number}`"
                        class="rounded transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                      >
                        +91 {{ user.mobile_number }}
                      </a>
                    </dd>
                  </div>
                  <div v-if="user.email">
                    <dt class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                      <Mail :size="13" aria-hidden="true" />
                      Email
                    </dt>
                    <dd class="mt-1 break-all font-semibold text-ink">
                      <a
                        :href="`mailto:${user.email}`"
                        class="rounded transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                      >
                        {{ user.email }}
                      </a>
                    </dd>
                  </div>
                  <div v-if="farmer.verified_at">
                    <dt class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                      <BadgeCheck :size="13" aria-hidden="true" />
                      Verified on
                    </dt>
                    <dd class="mt-1 font-semibold text-ink">{{ formatDate(farmer.verified_at) }}</dd>
                  </div>
                  <div>
                    <dt class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                      <CalendarDays :size="13" aria-hidden="true" />
                      Member since
                    </dt>
                    <dd class="mt-1 font-semibold text-ink">{{ formatDate(farmer.created_at) }}</dd>
                  </div>
                </dl>
              </aside>
            </div>
          </div>
        </article>

        <!-- Farms -->
        <section class="mt-10" aria-labelledby="farms-heading">
          <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
              <p class="eyebrow">
                <Sprout :size="14" aria-hidden="true" />
                Farm records
              </p>
              <h2 id="farms-heading" class="mt-2 text-2xl font-extrabold tracking-tight text-ink">
                {{ pluralize(farms.length, 'farm') }} on record
              </h2>
            </div>
            <p class="text-sm text-muted">
              Land details and photographs shared by {{ user.name?.split(' ')[0] ?? 'this farmer' }}.
            </p>
          </div>

          <div v-if="farms.length" class="mt-6 grid gap-6">
            <FarmCard v-for="farm in farms" :key="farm.id" :farm="farm" />
          </div>

          <div v-else class="surface-card mt-6">
            <EmptyState
              :icon="Droplets"
              title="No farms listed yet"
              description="This farmer has not added any farm records to their profile yet."
            />
          </div>
        </section>
      </div>
    </section>
  </div>
</template>
