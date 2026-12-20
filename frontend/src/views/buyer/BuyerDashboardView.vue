<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowRight,
  CalendarDays,
  ClipboardCheck,
  Handshake,
  MapPin,
  Search,
  Settings,
  ShoppingBasket,
  ShoppingCart,
  Sprout,
  UserRound,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import FarmerCard from '@/components/farmers/FarmerCard.vue'
import { listFarmers } from '@/services/farmer.service'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { getApiError } from '@/utils/errors'
import { formatDate, locationSummary } from '@/utils/format'

const auth = useAuthStore()
const cart = useCartStore()

const farmers = ref([])
const farmersTotal = ref(0)
const farmersLoading = ref(true)
const farmersError = ref('')

const profile = computed(() => auth.buyerProfile)
const firstName = computed(() => auth.user?.name?.split(' ')[0] ?? 'Buyer')
const place = computed(() => {
  const location = profile.value?.location
  if (!location) return 'Maharashtra'
  return [locationSummary(location), location.state].filter(Boolean).join(', ') || 'Maharashtra'
})

async function fetchFarmers() {
  farmersLoading.value = true
  farmersError.value = ''
  try {
    const { data } = await listFarmers({ per_page: 3, page: 1 })
    farmers.value = data.data ?? []
    farmersTotal.value = data.meta?.total ?? farmers.value.length
  } catch (error) {
    farmersError.value = getApiError(error, 'Unable to load verified farmers right now.').message
    farmers.value = []
  } finally {
    farmersLoading.value = false
  }
}

onMounted(() => {
  fetchFarmers()
  cart.fetchCart().catch(() => {})
  auth.refreshUser().catch(() => {})
})
</script>

<template>
  <div class="space-y-6">
    <!-- Greeting -->
    <section class="relative overflow-hidden rounded-[1.5rem] bg-gradient-to-br from-harvest-700 via-harvest-600 to-brand-700 p-6 text-white shadow-lift sm:p-8">
      <div
        class="pointer-events-none absolute inset-0 opacity-[0.08]"
        style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px"
        aria-hidden="true"
      ></div>
      <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/15 blur-3xl" aria-hidden="true"></div>

      <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-2xl">
          <p class="text-xs font-bold uppercase tracking-[0.16em] text-harvest-100">Buyer workspace</p>
          <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Welcome, {{ firstName }}</h2>
          <p class="mt-2 flex items-start gap-1.5 text-sm text-white/85">
            <MapPin :size="15" class="mt-0.5 shrink-0" aria-hidden="true" />
            <span>{{ place }} · Member since {{ formatDate(auth.user?.created_at) }}</span>
          </p>
        </div>

        <div class="flex flex-wrap gap-2.5">
          <Button as="router-link" :to="{ name: 'marketplace' }" class="btn-on-dark">
            <ShoppingBasket :size="16" aria-hidden="true" />
            Browse fresh produce
          </Button>
          <Button as="router-link" :to="{ name: 'farmers' }" severity="secondary" outlined class="btn-on-dark-outline">
            <Search :size="16" aria-hidden="true" />
            Find verified farmers
          </Button>
          <Button as="router-link" :to="{ name: 'buyer-profile' }" severity="secondary" outlined class="btn-on-dark-outline">
            <UserRound :size="16" aria-hidden="true" />
            Edit buyer profile
          </Button>
        </div>
      </div>
    </section>

    <!-- Profile snapshot -->
    <section class="grid gap-4 sm:grid-cols-3">
      <article class="surface-card p-5">
        <div class="flex items-center justify-between">
          <p class="text-xs font-bold uppercase tracking-wider text-muted">Buyer type</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
            <Handshake :size="18" aria-hidden="true" />
          </span>
        </div>
        <p class="mt-3 text-lg font-extrabold leading-snug tracking-tight text-ink">
          {{ profile?.buyer_type_label ?? 'Not specified' }}
        </p>
        <RouterLink
          :to="{ name: 'buyer-profile' }"
          class="mt-2 inline-flex items-center gap-1 rounded text-xs font-semibold text-brand-700 hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          Update buyer type
          <ArrowRight :size="12" aria-hidden="true" />
        </RouterLink>
      </article>

      <article class="surface-card p-5">
        <div class="flex items-center justify-between">
          <p class="text-xs font-bold uppercase tracking-wider text-muted">Your location</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
            <MapPin :size="18" aria-hidden="true" />
          </span>
        </div>
        <p class="mt-3 text-lg font-extrabold leading-snug tracking-tight text-ink">
          {{ locationSummary(profile?.location) || 'Not specified' }}
        </p>
        <p class="mt-2 text-xs text-muted">{{ profile?.location?.state ?? 'Maharashtra' }}</p>
      </article>

      <article class="surface-card p-5">
        <div class="flex items-center justify-between">
          <p class="text-xs font-bold uppercase tracking-wider text-muted">Verified farmers</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
            <Sprout :size="18" aria-hidden="true" />
          </span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">
          <template v-if="farmersLoading">…</template>
          <template v-else-if="farmersError">—</template>
          <template v-else>{{ farmersTotal }}</template>
        </p>
        <p class="mt-1 flex items-center gap-1.5 text-xs text-muted">
          <CalendarDays :size="13" aria-hidden="true" />
          Available in the public directory
        </p>
      </article>
    </section>

    <!-- Suggested farmers -->
    <section aria-labelledby="explore-farmers-heading">
      <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h2 id="explore-farmers-heading" class="text-lg font-bold text-ink">Farmers to explore</h2>
          <p class="mt-0.5 text-sm text-muted">Recently verified farmers from across Maharashtra.</p>
        </div>
        <RouterLink
          :to="{ name: 'farmers' }"
          class="inline-flex items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          Browse all farmers
          <ArrowRight :size="15" aria-hidden="true" />
        </RouterLink>
      </div>

      <div class="mt-4">
        <div v-if="farmersLoading" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
          <div v-for="n in 3" :key="n" class="surface-card overflow-hidden">
            <Skeleton height="6rem" border-radius="0" />
            <div class="px-5 pb-5">
              <Skeleton shape="circle" size="4rem" class="-mt-8 mb-3" />
              <Skeleton width="60%" height="1rem" />
              <Skeleton width="45%" height="0.8rem" class="mt-2" />
              <Skeleton width="100%" height="0.8rem" class="mt-5" />
            </div>
          </div>
        </div>

        <div v-else-if="farmersError" class="surface-card">
          <ErrorState title="We couldn't load verified farmers" :message="farmersError" @retry="fetchFarmers" />
        </div>

        <div v-else-if="farmers.length === 0" class="surface-card">
          <EmptyState
            :icon="Sprout"
            title="No verified farmers to show yet"
            description="Farmer profiles appear in the directory as soon as the admin team approves them. Check back soon."
          >
            <Button as="router-link" :to="{ name: 'farmers' }" severity="secondary" outlined>
              Open the farmer directory
            </Button>
          </EmptyState>
        </div>

        <div v-else class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
          <FarmerCard v-for="farmer in farmers" :key="farmer.id" :farmer="farmer" />
        </div>
      </div>
    </section>

    <!-- Quick links -->
    <section aria-label="Quick links" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <RouterLink
        :to="{ name: 'buyer-cart' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
          <ShoppingCart :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">My cart</span>
          <span class="mt-0.5 block text-xs text-muted">
            {{ cart.count ? `${cart.count} ${cart.count === 1 ? 'item' : 'items'} ready for checkout` : 'Your cart is empty — add fresh produce to get started' }}
          </span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'buyer-orders' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
          <ClipboardCheck :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">My orders</span>
          <span class="mt-0.5 block text-xs text-muted">Track farmer confirmations, delivery and cancellations</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'marketplace' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
          <ShoppingBasket :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Fresh produce marketplace</span>
          <span class="mt-0.5 block text-xs text-muted">Browse approved produce with live prices and stock</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'farmers' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
          <Search :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Find verified farmers</span>
          <span class="mt-0.5 block text-xs text-muted">Search by name, crop, district or farming type</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'buyer-profile' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
          <UserRound :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Buyer profile</span>
          <span class="mt-0.5 block text-xs text-muted">Update your buyer type, location and address</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'buyer-account' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
          <Settings :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Account settings</span>
          <span class="mt-0.5 block text-xs text-muted">Change your photo, contact number or password</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>
    </section>
  </div>
</template>
