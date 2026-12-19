<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowRight,
  BadgeCheck,
  ClipboardCheck,
  Handshake,
  MapPin,
  ShieldCheck,
  ShoppingBasket,
  Sprout,
  UserPlus,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import FarmerCard from '@/components/farmers/FarmerCard.vue'
import ProduceCard from '@/components/produce/ProduceCard.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { listFarmers } from '@/services/farmer.service'
import { listProduce } from '@/services/produce.service'
import { useAuthStore } from '@/stores/auth'
import { getApiError } from '@/utils/errors'
import { initials, locationSummary } from '@/utils/format'

const auth = useAuthStore()

const featured = ref([])
const featuredMeta = ref(null)
const loading = ref(true)
const error = ref('')

const produce = ref([])
const produceLoading = ref(true)
const produceError = ref('')

const totalFarmers = computed(() => featuredMeta.value?.total ?? null)
const spotlight = computed(() => featured.value[0] ?? null)

const foundationFeatures = [
  {
    icon: BadgeCheck,
    title: 'Verified farmer directory',
    text: 'Browse approved farmer profiles with their location, farming type, primary crops and farms.',
  },
  {
    icon: Sprout,
    title: 'Farmer accounts & farm records',
    text: 'Farmers register with their first farm, then add, edit and organise farms with photographs.',
  },
  {
    icon: Handshake,
    title: 'Buyer accounts',
    text: 'Buyers create a profile, keep their location and buyer type current, and discover verified farmers.',
  },
  {
    icon: ClipboardCheck,
    title: 'Admin verification & audit trail',
    text: 'Administrators review farmer applications, manage account access and every action is logged.',
  },
]

const farmerSteps = [
  {
    title: 'Register with your first farm',
    text: 'Create your farmer account, add your location, farming type, crops and first farm details.',
  },
  {
    title: 'Admin reviews your profile',
    text: 'Our verification team checks your details. Approved farmers are listed in the public directory.',
  },
  {
    title: 'Manage your farms',
    text: 'Keep farm areas, irrigation details and photographs up to date from your farmer workspace.',
  },
]

const buyerSteps = [
  {
    title: 'Create a buyer account',
    text: 'Sign up with your name, contact details, location and the type of buyer you are.',
  },
  {
    title: 'Discover verified farmers',
    text: 'Search the directory by name, crop, district or farming type and explore complete farm profiles.',
  },
  {
    title: 'Keep your details current',
    text: 'Update your location and buyer profile whenever your sourcing needs change.',
  },
]

async function loadFeatured() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await listFarmers({ per_page: 3, page: 1 })
    featured.value = data.data ?? []
    featuredMeta.value = data.meta ?? null
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load verified farmers right now.').message
    featured.value = []
  } finally {
    loading.value = false
  }
}

async function loadProduce() {
  produceLoading.value = true
  produceError.value = ''
  try {
    const { data } = await listProduce({ per_page: 3, page: 1 })
    produce.value = data.data ?? []
  } catch (requestError) {
    produceError.value = getApiError(requestError, 'Unable to load fresh produce right now.').message
    produce.value = []
  } finally {
    produceLoading.value = false
  }
}

onMounted(() => {
  loadFeatured()
  loadProduce()
})
</script>

<template>
  <div>
    <!-- Hero -->
    <section class="relative overflow-hidden">
      <div class="pointer-events-none absolute -right-32 -top-32 h-96 w-96 rounded-full bg-brand-100/70 blur-3xl" aria-hidden="true"></div>
      <div class="pointer-events-none absolute -left-24 top-48 h-72 w-72 rounded-full bg-harvest-100/60 blur-3xl" aria-hidden="true"></div>

      <div class="page-container relative grid items-center gap-12 py-14 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-14 lg:py-20">
        <div>
          <span class="inline-flex items-center gap-2 rounded-full border border-brand-200/70 bg-white/80 px-3.5 py-1.5 text-xs font-bold text-brand-700 shadow-sm">
            <Sprout :size="14" class="text-harvest-600" aria-hidden="true" />
            For Maharashtra's farming community
          </span>

          <h1 class="mt-6 text-4xl font-extrabold leading-[1.08] tracking-tight text-ink sm:text-5xl xl:text-[3.4rem]">
            Where good harvests find
            <span class="relative inline-block text-brand-700">
              good people.
              <svg class="absolute -bottom-1.5 left-0 h-2.5 w-full text-harvest-400" viewBox="0 0 200 10" preserveAspectRatio="none" aria-hidden="true">
                <path d="M2 7.5C50 2.5 150 2.5 198 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
              </svg>
            </span>
          </h1>

          <p class="mt-5 max-w-xl text-base leading-relaxed text-muted sm:text-lg">
            AgriConnect is the trusted digital home for farmers, buyers and equipment owners — with verified
            farmer profiles, organised farm records and a community built on honest work.
          </p>

          <div class="mt-8 flex flex-wrap items-center gap-3">
            <template v-if="auth.isAuthenticated">
              <Button as="router-link" :to="auth.dashboardPath" size="large">
                Open your dashboard
                <ArrowRight :size="17" aria-hidden="true" />
              </Button>
              <Button as="router-link" :to="{ name: 'marketplace' }" severity="secondary" outlined size="large">
                <ShoppingBasket :size="17" aria-hidden="true" />
                Explore fresh produce
              </Button>
            </template>
            <template v-else>
              <Button as="router-link" :to="{ name: 'register', query: { role: 'farmer' } }" size="large">
                <Sprout :size="17" aria-hidden="true" />
                Join as a farmer
              </Button>
              <Button as="router-link" :to="{ name: 'marketplace' }" severity="secondary" outlined size="large">
                <ShoppingBasket :size="17" aria-hidden="true" />
                Explore fresh produce
                <ArrowRight :size="17" aria-hidden="true" />
              </Button>
            </template>
          </div>

          <p class="mt-6 flex items-start gap-2 text-sm text-muted">
            <ShieldCheck :size="17" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
            <span>Every farmer profile is reviewed and approved by the AgriConnect admin team before it is listed.</span>
          </p>
        </div>

        <!-- Live panel -->
        <div class="relative">
          <div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-brand-900 via-brand-800 to-brand-600 p-7 text-white shadow-lift sm:p-9">
            <div
              class="pointer-events-none absolute inset-0 opacity-[0.08]"
              style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px"
              aria-hidden="true"
            ></div>
            <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-harvest-500/25 blur-3xl" aria-hidden="true"></div>

            <div class="relative flex items-center justify-between gap-3">
              <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-brand-50 ring-1 ring-inset ring-white/15">
                <BadgeCheck :size="14" class="text-harvest-400" aria-hidden="true" />
                Live verified directory
              </span>
              <span class="rounded-full bg-harvest-500 px-3 py-1 text-xs font-bold text-white">Maharashtra</span>
            </div>

            <div class="relative mt-8">
              <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand-200">Verified farmers listed</p>
              <p class="mt-2 text-5xl font-extrabold tracking-tight sm:text-6xl">
                {{ loading ? '…' : error ? '—' : totalFarmers }}
              </p>
              <p class="mt-2 max-w-xs text-sm leading-relaxed text-brand-100">
                Real farmer profiles with their farms, crops and local roots — ready to explore.
              </p>
            </div>

            <div class="relative mt-8 grid grid-cols-3 gap-3 border-t border-white/10 pt-6 text-center">
              <div>
                <p class="text-xl font-extrabold">36</p>
                <p class="mt-0.5 text-[11px] font-medium text-brand-100">districts mapped</p>
              </div>
              <div class="border-x border-white/10">
                <p class="text-xl font-extrabold">358</p>
                <p class="mt-0.5 text-[11px] font-medium text-brand-100">talukas mapped</p>
              </div>
              <div>
                <p class="text-xl font-extrabold">44.8k+</p>
                <p class="mt-0.5 text-[11px] font-medium text-brand-100">villages mapped</p>
              </div>
            </div>
          </div>

          <div class="relative z-10 mx-auto -mt-7 w-[calc(100%-2rem)] rounded-2xl border border-brand-100 bg-white p-4 shadow-lift sm:w-[calc(100%-3rem)]">
            <p class="px-1 text-[11px] font-bold uppercase tracking-[0.12em] text-muted">Newest verified farmer</p>
            <div v-if="loading" class="mt-3 flex items-center gap-3">
              <Skeleton shape="circle" size="2.75rem" />
              <div class="flex-1 space-y-2">
                <Skeleton width="55%" height="0.85rem" />
                <Skeleton width="40%" height="0.7rem" />
              </div>
            </div>
            <RouterLink
              v-else-if="spotlight"
              :to="{ name: 'farmer-detail', params: { id: spotlight.id } }"
              class="group mt-3 flex items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
              <span class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-full bg-harvest-100 text-sm font-bold text-harvest-700">
                <img
                  v-if="spotlight.user?.avatar_url"
                  :src="spotlight.user.avatar_url"
                  :alt="spotlight.user.name"
                  class="h-full w-full object-cover"
                />
                <template v-else>{{ initials(spotlight.user?.name) }}</template>
              </span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-bold text-ink group-hover:text-brand-700">
                  {{ spotlight.user?.name }}
                </span>
                <span class="mt-0.5 flex items-center gap-1 truncate text-xs text-muted">
                  <MapPin :size="12" aria-hidden="true" />
                  {{ locationSummary(spotlight.location) || 'Maharashtra' }}
                </span>
              </span>
              <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
            </RouterLink>
            <p v-else class="mt-2 px-1 text-sm text-muted">
              Verified farmer spotlights will appear here as farmers join.
            </p>
          </div>
        </div>
      </div>
    </section>

    <!-- What's live -->
    <section class="page-container py-14 sm:py-16" aria-labelledby="foundation-heading">
      <div class="max-w-2xl">
        <p class="eyebrow">What's live on AgriConnect</p>
        <h2 id="foundation-heading" class="mt-3 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
          A solid foundation for the farm economy
        </h2>
        <p class="mt-4 text-base leading-relaxed text-muted">
          Everything here is live today — built on verified accounts, real location data and transparent
          admin review.
        </p>
      </div>

      <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <article
          v-for="feature in foundationFeatures"
          :key="feature.title"
          class="surface-card p-6 transition duration-200 hover:-translate-y-0.5 hover:shadow-lift"
        >
          <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">
            <component :is="feature.icon" :size="21" aria-hidden="true" />
          </span>
          <h3 class="mt-4 text-base font-bold text-ink">{{ feature.title }}</h3>
          <p class="mt-2 text-sm leading-relaxed text-muted">{{ feature.text }}</p>
        </article>
      </div>
    </section>

    <!-- Fresh produce marketplace -->
    <section class="page-container border-t border-brand-100/70 py-14 sm:py-16" aria-labelledby="marketplace-heading">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="max-w-2xl">
          <p class="eyebrow">
            <ShoppingBasket :size="14" aria-hidden="true" />
            Fresh produce marketplace
          </p>
          <h2 id="marketplace-heading" class="mt-3 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
            Today's harvest, listed by verified farmers
          </h2>
          <p class="mt-4 text-base leading-relaxed text-muted">
            Browse admin-approved produce listings with transparent farm-gate prices, available stock and the
            farms they come from — searchable by crop, category, district and unit.
          </p>
        </div>
        <Button as="router-link" :to="{ name: 'marketplace' }" severity="secondary" outlined>
          Browse the marketplace
          <ArrowRight :size="16" aria-hidden="true" />
        </Button>
      </div>

      <div class="mt-10">
        <div v-if="produceLoading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <div v-for="n in 3" :key="n" class="surface-card overflow-hidden">
            <Skeleton height="12rem" border-radius="0" />
            <div class="space-y-3 p-5">
              <Skeleton width="35%" height="0.75rem" />
              <Skeleton width="75%" height="1.2rem" />
              <Skeleton width="100%" height="0.85rem" />
              <Skeleton width="55%" height="1.5rem" />
              <Skeleton width="100%" height="3rem" class="mt-4" />
            </div>
          </div>
        </div>

        <div v-else-if="produceError" class="surface-card">
          <ErrorState title="We couldn't load fresh produce" :message="produceError" @retry="loadProduce" />
        </div>

        <div v-else-if="produce.length === 0" class="surface-card">
          <EmptyState
            :icon="ShoppingBasket"
            title="No produce listings yet"
            description="Approved produce from verified farmers will appear here as soon as it is listed and reviewed."
          >
            <Button as="router-link" :to="{ name: 'register', query: { role: 'farmer' } }" severity="secondary" outlined>
              <Sprout :size="16" aria-hidden="true" />
              List your produce as a farmer
            </Button>
          </EmptyState>
        </div>

        <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
          <ProduceCard v-for="listing in produce" :key="listing.id" :listing="listing" />
        </div>
      </div>
    </section>

    <!-- Featured farmers -->
    <section class="bg-white/70 py-14 sm:py-16" aria-labelledby="featured-farmers-heading">
      <div class="page-container">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
          <div class="max-w-2xl">
            <p class="eyebrow">Farmer directory</p>
            <h2 id="featured-farmers-heading" class="mt-3 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
              Meet recently verified farmers
            </h2>
            <p class="mt-4 text-base leading-relaxed text-muted">
              Explore the farms, crops and locations of farmers approved by our admin team.
            </p>
          </div>
          <Button as="router-link" :to="{ name: 'farmers' }" severity="secondary" outlined>
            View all farmers
            <ArrowRight :size="16" aria-hidden="true" />
          </Button>
        </div>

        <div class="mt-10">
          <div v-if="loading" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="n in 3" :key="n" class="surface-card overflow-hidden">
              <Skeleton height="6rem" border-radius="0" />
              <div class="px-5 pb-5">
                <Skeleton shape="circle" size="4rem" class="-mt-8 mb-3" />
                <Skeleton width="60%" height="1rem" />
                <Skeleton width="45%" height="0.8rem" class="mt-2" />
                <Skeleton width="100%" height="0.8rem" class="mt-5" />
                <Skeleton width="80%" height="0.8rem" class="mt-2" />
              </div>
            </div>
          </div>

          <div v-else-if="error" class="surface-card">
            <ErrorState title="We couldn't load featured farmers" :message="error" @retry="loadFeatured" />
          </div>

          <div v-else-if="featured.length === 0" class="surface-card">
            <EmptyState
              :icon="Sprout"
              title="No verified farmers yet"
              description="Farmer profiles appear here as soon as the admin team approves them."
            >
              <Button as="router-link" :to="{ name: 'register', query: { role: 'farmer' } }">
                <UserPlus :size="16" aria-hidden="true" />
                Register as a farmer
              </Button>
            </EmptyState>
          </div>

          <div v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <FarmerCard v-for="farmer in featured" :key="farmer.id" :farmer="farmer" />
          </div>
        </div>
      </div>
    </section>

    <!-- How it works -->
    <section class="page-container py-14 sm:py-18" aria-labelledby="how-it-works-heading">
      <div class="max-w-2xl">
        <p class="eyebrow">How it works</p>
        <h2 id="how-it-works-heading" class="mt-3 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
          Simple steps to get started
        </h2>
      </div>

      <div class="mt-10 grid gap-6 lg:grid-cols-2">
        <article class="surface-card p-6 sm:p-8">
          <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-700 text-white">
              <Sprout :size="21" aria-hidden="true" />
            </span>
            <div>
              <h3 class="text-lg font-bold text-ink">For farmers</h3>
              <p class="text-sm text-muted">From first registration to a listed profile</p>
            </div>
          </div>
          <ol class="mt-6 space-y-5">
            <li v-for="(step, index) in farmerSteps" :key="step.title" class="flex gap-4">
              <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-brand-50 text-sm font-bold text-brand-700 ring-1 ring-inset ring-brand-100">
                {{ index + 1 }}
              </span>
              <div>
                <h4 class="text-sm font-bold text-ink">{{ step.title }}</h4>
                <p class="mt-1 text-sm leading-relaxed text-muted">{{ step.text }}</p>
              </div>
            </li>
          </ol>
          <div class="mt-7 border-t border-brand-50 pt-6">
            <Button as="router-link" :to="{ name: 'register', query: { role: 'farmer' } }" severity="secondary" outlined>
              Register as a farmer
              <ArrowRight :size="16" aria-hidden="true" />
            </Button>
          </div>
        </article>

        <article class="surface-card p-6 sm:p-8">
          <div class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-harvest-500 text-white">
              <Handshake :size="21" aria-hidden="true" />
            </span>
            <div>
              <h3 class="text-lg font-bold text-ink">For buyers</h3>
              <p class="text-sm text-muted">Discover the people behind your produce</p>
            </div>
          </div>
          <ol class="mt-6 space-y-5">
            <li v-for="(step, index) in buyerSteps" :key="step.title" class="flex gap-4">
              <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-harvest-50 text-sm font-bold text-harvest-700 ring-1 ring-inset ring-harvest-100">
                {{ index + 1 }}
              </span>
              <div>
                <h4 class="text-sm font-bold text-ink">{{ step.title }}</h4>
                <p class="mt-1 text-sm leading-relaxed text-muted">{{ step.text }}</p>
              </div>
            </li>
          </ol>
          <div class="mt-7 border-t border-brand-50 pt-6">
            <Button as="router-link" :to="{ name: 'register', query: { role: 'buyer' } }" severity="secondary" outlined>
              Register as a buyer
              <ArrowRight :size="16" aria-hidden="true" />
            </Button>
          </div>
        </article>
      </div>
    </section>

    <!-- CTA band -->
    <section class="page-container pb-4">
      <div class="relative overflow-hidden rounded-[2rem] bg-brand-900 px-6 py-12 text-white sm:px-12 sm:py-14">
        <div class="pointer-events-none absolute -right-20 -top-20 h-72 w-72 rounded-full bg-brand-600/50 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 left-1/3 h-64 w-64 rounded-full bg-harvest-500/20 blur-3xl" aria-hidden="true"></div>

        <div class="relative flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
          <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-harvest-400">Be part of the network</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">
              Ready to grow with AgriConnect?
            </h2>
            <p class="mt-4 text-base leading-relaxed text-brand-100">
              Create a free account in minutes — whether you grow the food or bring it to the people.
            </p>
          </div>

          <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
            <template v-if="auth.isAuthenticated">
              <Button as="router-link" :to="auth.dashboardPath" size="large" class="btn-on-dark">
                Open your dashboard
                <ArrowRight :size="17" aria-hidden="true" />
              </Button>
            </template>
            <template v-else>
              <Button
                as="router-link"
                :to="{ name: 'register', query: { role: 'farmer' } }"
                size="large"
                class="btn-on-dark"
              >
                <Sprout :size="17" aria-hidden="true" />
                Join as a farmer
              </Button>
              <Button
                as="router-link"
                :to="{ name: 'register', query: { role: 'buyer' } }"
                size="large"
                severity="secondary"
                outlined
                class="btn-on-dark-outline"
              >
                <Handshake :size="17" aria-hidden="true" />
                Join as a buyer
              </Button>
            </template>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>
