<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowRight,
  BadgeCheck,
  CircleAlert,
  Hourglass,
  MapPin,
  Package,
  Plus,
  Settings,
  ShoppingBasket,
  Sprout,
  UserRound,
  Wheat,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import FarmCard from '@/components/farms/FarmCard.vue'
import { listFarms } from '@/services/farm.service'
import { listIncomingOrders } from '@/services/order.service'
import { useAuthStore } from '@/stores/auth'
import { getApiError } from '@/utils/errors'
import { formatDate, locationSummary, pluralize, sumLandArea } from '@/utils/format'

const auth = useAuthStore()

const farms = ref([])
const farmsLoading = ref(true)
const farmsError = ref('')

const pendingOrders = ref(0)
const pendingOrdersLoading = ref(true)
const pendingOrdersError = ref('')

const profile = computed(() => auth.farmerProfile)
const status = computed(() => profile.value?.verification_status ?? 'pending')
const firstName = computed(() => auth.user?.name?.split(' ')[0] ?? 'Farmer')
const crops = computed(() => profile.value?.primary_crops ?? [])
const place = computed(() => {
  const location = profile.value?.location
  if (!location) return 'Maharashtra'
  return [locationSummary(location), location.state].filter(Boolean).join(', ') || 'Maharashtra'
})
const previewFarms = computed(() => farms.value.slice(0, 2))

const statusBanner = computed(() => {
  if (status.value === 'approved') {
    return {
      icon: BadgeCheck,
      tone: 'border-brand-200 bg-brand-50 text-brand-900',
      title: 'Your farmer profile is verified',
      text: 'Your profile and farms are visible in the public farmer directory. Keep your details and farm records up to date.',
    }
  }
  if (status.value === 'rejected') {
    return {
      icon: CircleAlert,
      tone: 'border-red-200 bg-red-50 text-red-900',
      title: 'Your farmer registration was not approved',
      reason: profile.value?.rejection_reason ?? '',
      text: 'Please contact the AgriConnect administrator for next steps. Your profile is not shown in the public directory.',
    }
  }
  return {
    icon: Hourglass,
    tone: 'border-harvest-100 bg-harvest-50 text-harvest-700',
    title: 'Your registration is pending admin verification',
    text: 'Our admin team is reviewing your profile. You can keep adding farms and updating your details in the meantime — your profile will appear in the public directory once approved.',
  }
})

async function fetchFarms() {
  farmsLoading.value = true
  farmsError.value = ''
  try {
    const { data } = await listFarms()
    farms.value = data.data ?? []
  } catch (error) {
    farmsError.value = getApiError(error, 'Unable to load your farms right now.').message
    farms.value = []
  } finally {
    farmsLoading.value = false
  }
}

async function fetchPendingOrders() {
  pendingOrdersLoading.value = true
  pendingOrdersError.value = ''
  try {
    const { data } = await listIncomingOrders({ status: 'pending', per_page: 5, page: 1 })
    pendingOrders.value = data.meta?.total ?? data.data?.length ?? 0
  } catch (error) {
    pendingOrdersError.value = getApiError(error, 'Unable to load your order count right now.').message
    pendingOrders.value = 0
  } finally {
    pendingOrdersLoading.value = false
  }
}

onMounted(() => {
  fetchFarms()
  fetchPendingOrders()
  // Pick up verification changes made by an admin since the last sign-in.
  auth.refreshUser().catch(() => {})
})
</script>

<template>
  <div class="space-y-6">
    <!-- Greeting -->
    <section class="relative overflow-hidden rounded-[1.5rem] bg-gradient-to-br from-brand-900 via-brand-800 to-brand-600 p-6 text-white shadow-lift sm:p-8">
      <div
        class="pointer-events-none absolute inset-0 opacity-[0.08]"
        style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px"
        aria-hidden="true"
      ></div>
      <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-harvest-500/25 blur-3xl" aria-hidden="true"></div>

      <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-2xl">
          <p class="text-xs font-bold uppercase tracking-[0.16em] text-harvest-400">Farmer workspace</p>
          <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">
            Welcome, {{ firstName }}
          </h2>
          <p class="mt-2 flex items-start gap-1.5 text-sm text-brand-100">
            <MapPin :size="15" class="mt-0.5 shrink-0" aria-hidden="true" />
            <span>{{ place }} · Member since {{ formatDate(auth.user?.created_at) }}</span>
          </p>
        </div>

        <div class="flex flex-wrap gap-2.5">
          <Button as="router-link" :to="{ name: 'farmer-produce' }" class="btn-on-dark">
            <ShoppingBasket :size="16" aria-hidden="true" />
            List produce
          </Button>
          <Button as="router-link" :to="{ name: 'farmer-farms', query: { new: '1' } }" severity="secondary" outlined class="btn-on-dark-outline">
            <Plus :size="16" aria-hidden="true" />
            Add a farm
          </Button>
          <Button as="router-link" :to="{ name: 'farmer-profile' }" severity="secondary" outlined class="btn-on-dark-outline">
            <UserRound :size="16" aria-hidden="true" />
            Edit profile
          </Button>
        </div>
      </div>
    </section>

    <!-- Verification banner -->
    <section
      class="flex flex-col gap-4 rounded-2xl border p-5 sm:flex-row sm:items-start sm:justify-between"
      :class="statusBanner.tone"
      role="status"
    >
      <div class="flex gap-3.5">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/70 ring-1 ring-inset ring-black/5">
          <component :is="statusBanner.icon" :size="20" aria-hidden="true" />
        </span>
        <div>
          <h3 class="text-sm font-bold sm:text-base">{{ statusBanner.title }}</h3>
          <p v-if="statusBanner.reason" class="mt-1.5 rounded-lg bg-white/70 px-3 py-2 text-sm">
            <span class="font-semibold">Reason shared by admin:</span> {{ statusBanner.reason }}
          </p>
          <p class="mt-1 text-sm leading-relaxed opacity-90">{{ statusBanner.text }}</p>
        </div>
      </div>

      <div class="flex shrink-0 flex-wrap items-center gap-2 sm:flex-col sm:items-end">
        <StatusBadge :status="status" :label="profile?.verification_status_label ?? 'Pending'" />
        <Button
          v-if="status === 'approved' && profile?.id"
          as="router-link"
          :to="{ name: 'farmer-detail', params: { id: profile.id } }"
          severity="secondary"
          outlined
          size="small"
        >
          View public profile
          <ArrowRight :size="14" aria-hidden="true" />
        </Button>
      </div>
    </section>

    <!-- Stats -->
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <article class="surface-card p-5">
        <div class="flex items-center justify-between">
          <p class="text-xs font-bold uppercase tracking-wider text-muted">Farms</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
            <Sprout :size="18" aria-hidden="true" />
          </span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">
          <template v-if="farmsLoading">…</template>
          <template v-else>{{ farms.length }}</template>
        </p>
        <p class="mt-1 text-sm text-muted">{{ pluralize(farms.length, 'farm') }} on record</p>
      </article>

      <article class="surface-card p-5">
        <div class="flex items-center justify-between">
          <p class="text-xs font-bold uppercase tracking-wider text-muted">Total land</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
            <MapPin :size="18" aria-hidden="true" />
          </span>
        </div>
        <p class="mt-3 text-2xl font-extrabold tracking-tight text-ink">
          <template v-if="farmsLoading">…</template>
          <template v-else>{{ sumLandArea(farms) }}</template>
        </p>
        <p class="mt-1 text-sm text-muted">Across all your farms</p>
      </article>

      <article class="surface-card p-5">
        <div class="flex items-center justify-between">
          <p class="text-xs font-bold uppercase tracking-wider text-muted">Primary crops</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
            <Wheat :size="18" aria-hidden="true" />
          </span>
        </div>
        <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ crops.length }}</p>
        <p class="mt-1 truncate text-sm text-muted">
          {{ crops.length ? crops.slice(0, 3).join(', ') : 'No crops listed yet' }}
        </p>
      </article>

      <article class="surface-card p-5">
        <div class="flex items-center justify-between">
          <p class="text-xs font-bold uppercase tracking-wider text-muted">Verification</p>
          <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
            <BadgeCheck :size="18" aria-hidden="true" />
          </span>
        </div>
        <div class="mt-3">
          <StatusBadge :status="status" :label="profile?.verification_status_label ?? 'Pending'" />
        </div>
        <p class="mt-2 text-sm text-muted">
          {{ status === 'approved' && profile?.verified_at ? `Verified on ${formatDate(profile.verified_at)}` : 'Reviewed by the admin team' }}
        </p>
      </article>
    </section>

    <!-- Farms preview -->
    <section aria-labelledby="your-farms-heading">
      <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h2 id="your-farms-heading" class="text-lg font-bold text-ink">Your farms</h2>
          <p class="mt-0.5 text-sm text-muted">Farm records shown on your farmer profile.</p>
        </div>
        <RouterLink
          v-if="!farmsLoading && !farmsError"
          :to="{ name: 'farmer-farms' }"
          class="inline-flex items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          Manage all farms
          <ArrowRight :size="15" aria-hidden="true" />
        </RouterLink>
      </div>

      <div class="mt-4">
        <div v-if="farmsLoading" class="grid gap-4">
          <div v-for="n in 2" :key="n" class="surface-card flex flex-col gap-4 p-5 sm:flex-row">
            <Skeleton width="14rem" height="9rem" border-radius="0.9rem" />
            <div class="flex-1 space-y-2.5">
              <Skeleton width="40%" height="1.1rem" />
              <Skeleton width="60%" height="0.85rem" />
              <Skeleton width="100%" height="3.2rem" />
            </div>
          </div>
        </div>

        <div v-else-if="farmsError" class="surface-card">
          <ErrorState title="We couldn't load your farms" :message="farmsError" @retry="fetchFarms" />
        </div>

        <div v-else-if="farms.length === 0" class="surface-card">
          <EmptyState
            :icon="Sprout"
            title="No farms added yet"
            description="Add your first farm with its land area, location and photographs so buyers know more about your work."
          >
            <Button as="router-link" :to="{ name: 'farmer-farms', query: { new: '1' } }">
              <Plus :size="16" aria-hidden="true" />
              Add your first farm
            </Button>
          </EmptyState>
        </div>

        <div v-else class="grid gap-4">
          <FarmCard v-for="farm in previewFarms" :key="farm.id" :farm="farm" />
        </div>
      </div>
    </section>

    <!-- Produce orders -->
    <section
      class="surface-card flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6"
      aria-labelledby="produce-orders-heading"
    >
      <div class="flex items-start gap-3">
        <span
          class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 ring-inset"
          :class="
            pendingOrders > 0
              ? 'bg-harvest-50 text-harvest-700 ring-harvest-100'
              : 'bg-brand-50 text-brand-700 ring-brand-100'
          "
        >
          <Package :size="21" aria-hidden="true" />
        </span>
        <div>
          <h2 id="produce-orders-heading" class="text-base font-bold text-ink">Produce orders</h2>
          <p v-if="pendingOrdersLoading" class="mt-0.5 text-sm text-muted">Checking for new orders…</p>
          <p v-else-if="pendingOrdersError" class="mt-0.5 text-sm text-red-700">
            {{ pendingOrdersError }}
            <button
              type="button"
              class="ml-1 font-semibold underline underline-offset-2 hover:text-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
              @click="fetchPendingOrders"
            >
              Try again
            </button>
          </p>
          <p v-else-if="pendingOrders > 0" class="mt-0.5 text-sm text-muted">
            {{ pluralize(pendingOrders, 'order') }} waiting for your confirmation. Stock is already reserved
            for the buyer.
          </p>
          <p v-else class="mt-0.5 text-sm text-muted">
            No orders are waiting for your response right now. New buyer orders will appear here.
          </p>
        </div>
      </div>

      <Button
        as="router-link"
        :to="{ name: 'farmer-orders', query: pendingOrders > 0 ? { status: 'pending' } : {} }"
        :severity="pendingOrders > 0 ? undefined : 'secondary'"
        :outlined="pendingOrders === 0"
        class="shrink-0"
      >
        {{ pendingOrders > 0 ? 'Review pending orders' : 'Open produce orders' }}
        <ArrowRight :size="16" aria-hidden="true" />
      </Button>
    </section>

    <!-- Quick links -->
    <section aria-label="Quick links" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <RouterLink
        :to="{ name: 'farmer-orders' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
          <Package :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Produce orders</span>
          <span class="mt-0.5 block text-xs text-muted">Confirm, reject or mark buyer orders as delivered</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'farmer-produce' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
          <ShoppingBasket :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">My produce</span>
          <span class="mt-0.5 block text-xs text-muted">List harvests with prices, stock and photos for the marketplace</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'farmer-farms' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
          <Sprout :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">My farms</span>
          <span class="mt-0.5 block text-xs text-muted">Add, edit or remove farm records and photos</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'farmer-profile' }"
        class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
      >
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
          <UserRound :size="20" aria-hidden="true" />
        </span>
        <span class="min-w-0 flex-1">
          <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Farmer profile</span>
          <span class="mt-0.5 block text-xs text-muted">Update farming type, crops, location and address</span>
        </span>
        <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
      </RouterLink>

      <RouterLink
        :to="{ name: 'farmer-account' }"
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
