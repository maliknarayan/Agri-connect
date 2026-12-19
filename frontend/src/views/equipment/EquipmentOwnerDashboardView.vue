<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowRight,
  BadgeCheck,
  Building2,
  CalendarDays,
  Hourglass,
  MapPin,
  Phone,
  Plus,
  Settings,
  ShoppingBasket,
  Tractor,
  UserRound,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { listOwnerBookings, listOwnListings } from '@/services/equipmentOwner.service'
import { useAuthStore } from '@/stores/auth'
import { getApiError } from '@/utils/errors'
import {
  bookingBadge,
  formatDay,
  locationSummary,
  pluralize,
} from '@/utils/format'

const auth = useAuthStore()

const listings = ref([])
const bookings = ref([])
const loading = ref(true)
const error = ref('')

const firstName = computed(() => auth.user?.name?.split(' ')[0] ?? 'there')
const profile = computed(() => auth.equipmentOwnerProfile)
const profilePlace = computed(
  () => locationSummary(profile.value?.location, { includeState: true }) || 'Service location not set',
)

const totalListings = computed(() => listings.value.length)
const liveListings = computed(
  () => listings.value.filter((listing) => listing.status === 'approved' && listing.is_publicly_visible).length,
)
const pendingListings = computed(() => listings.value.filter((listing) => listing.status === 'pending').length)
const rejectedListings = computed(() => listings.value.filter((listing) => listing.status === 'rejected').length)

const awaitingBookings = computed(() => bookings.value.filter((booking) => booking.status === 'requested'))
const approvedBookings = computed(() => bookings.value.filter((booking) => booking.status === 'approved'))
const completedBookings = computed(() => bookings.value.filter((booking) => booking.status === 'completed'))
const recentAwaiting = computed(() => awaitingBookings.value.slice(0, 3))

async function loadDashboard() {
  loading.value = true
  error.value = ''
  try {
    const [listingsResponse, bookingsResponse] = await Promise.all([
      listOwnListings(),
      listOwnerBookings(),
    ])
    listings.value = listingsResponse.data.data ?? []
    bookings.value = bookingsResponse.data.data ?? []
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load your equipment owner dashboard right now.').message
    listings.value = []
    bookings.value = []
  } finally {
    loading.value = false
  }
}

onMounted(loadDashboard)
</script>

<template>
  <div class="space-y-6">
    <section class="relative overflow-hidden rounded-[1.5rem] bg-gradient-to-br from-brand-900 via-brand-800 to-brand-600 p-6 text-white shadow-lift sm:p-8">
      <div
        class="pointer-events-none absolute inset-0 opacity-[0.08]"
        style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 20px 20px"
        aria-hidden="true"
      ></div>
      <div class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-harvest-500/25 blur-3xl" aria-hidden="true"></div>

      <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <div class="max-w-2xl">
          <p class="text-xs font-bold uppercase tracking-[0.16em] text-harvest-400">Equipment owner workspace</p>
          <h2 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Welcome, {{ firstName }}</h2>
          <p class="mt-2 text-sm leading-relaxed text-brand-100">
            List your farm machinery for rent, keep availability up to date and respond to booking requests from
            farmers. Every new or edited listing is reviewed by the admin team before going live.
          </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
          <Button as="router-link" :to="{ name: 'equipment-owner-equipment' }" severity="contrast" class="bg-white text-brand-900 hover:bg-brand-50">
            <Plus :size="16" aria-hidden="true" />
            List equipment
          </Button>
          <Button
            as="router-link"
            :to="{ name: 'equipment-owner-bookings' }"
            severity="secondary"
            outlined
            class="border-white/40 bg-transparent text-white hover:bg-white/10"
          >
            <CalendarDays :size="16" aria-hidden="true" />
            Booking requests
          </Button>
        </div>
      </div>
    </section>

    <div v-if="loading" class="space-y-6">
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div v-for="n in 4" :key="n" class="surface-card p-5">
          <Skeleton width="50%" height="0.8rem" />
          <Skeleton width="35%" height="2rem" class="mt-4" />
          <Skeleton width="80%" height="0.8rem" class="mt-3" />
        </div>
      </div>
      <div class="grid gap-4 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]">
        <div class="surface-card p-6"><Skeleton width="35%" height="1.1rem" /><Skeleton width="100%" height="9rem" class="mt-4" /></div>
        <div class="surface-card p-6"><Skeleton width="45%" height="1.1rem" /><Skeleton width="100%" height="9rem" class="mt-4" /></div>
      </div>
    </div>

    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load your equipment owner dashboard" :message="error" @retry="loadDashboard" />
    </div>

    <template v-else>
      <!-- Stats -->
      <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Equipment owner statistics">
        <article class="surface-card p-5">
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Equipment listed</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
              <Tractor :size="18" aria-hidden="true" />
            </span>
          </div>
          <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ totalListings }}</p>
          <p class="mt-1 text-sm text-muted">
            <span class="font-semibold text-brand-700">{{ liveListings }} live</span> on the catalog
          </p>
        </article>

        <article class="surface-card p-5">
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Pending review</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
              <Hourglass :size="18" aria-hidden="true" />
            </span>
          </div>
          <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ pendingListings }}</p>
          <p class="mt-1 text-sm text-muted">
            {{ rejectedListings ? `${pluralize(rejectedListings, 'listing')} rejected — edit to resubmit` : 'Waiting for admin approval' }}
          </p>
        </article>

        <article class="surface-card p-5">
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Awaiting response</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
              <CalendarDays :size="18" aria-hidden="true" />
            </span>
          </div>
          <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ awaitingBookings.length }}</p>
          <p class="mt-1 text-sm text-muted">Booking requests need your approval or rejection</p>
        </article>

        <article class="surface-card p-5">
          <div class="flex items-center justify-between">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Approved rentals</p>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-50 text-brand-700">
              <BadgeCheck :size="18" aria-hidden="true" />
            </span>
          </div>
          <p class="mt-3 text-3xl font-extrabold tracking-tight text-ink">{{ approvedBookings.length }}</p>
          <p class="mt-1 text-sm text-muted">
            <span class="font-semibold text-brand-700">{{ completedBookings.length }} completed</span>
          </p>
        </article>
      </section>

      <section class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
        <!-- Business profile -->
        <article class="surface-card p-5 sm:p-6">
          <div class="flex items-start gap-3">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700 ring-1 ring-inset ring-harvest-100">
              <Building2 :size="21" aria-hidden="true" />
            </span>
            <div class="min-w-0 flex-1">
              <h2 class="text-base font-bold text-ink">Equipment business</h2>
              <p class="mt-0.5 text-sm text-muted">Details shown to farmers on your listings.</p>
            </div>
            <Button as="router-link" :to="{ name: 'equipment-owner-profile' }" severity="secondary" outlined size="small">
              Edit
            </Button>
          </div>

          <p class="mt-4 text-lg font-bold text-ink">{{ profile?.business_name || 'Business name not set' }}</p>
          <p v-if="profile?.description" class="mt-1.5 text-sm leading-relaxed text-muted">
            {{ profile.description }}
          </p>

          <div class="mt-4 space-y-2 rounded-xl bg-cream p-4 text-sm ring-1 ring-inset ring-brand-100/70">
            <p class="flex items-start gap-2 text-muted">
              <MapPin :size="15" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
              <span class="font-semibold text-ink">{{ profilePlace }}</span>
            </p>
            <p v-if="profile?.contact_number" class="flex items-start gap-2 text-muted">
              <Phone :size="15" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
              <span class="font-semibold text-ink">+91 {{ profile.contact_number }}</span>
            </p>
            <p class="flex items-start gap-2 text-muted">
              <UserRound :size="15" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
              <span class="font-semibold text-ink">{{ auth.user?.name }}</span>
            </p>
          </div>
        </article>

        <!-- Awaiting booking requests -->
        <article class="surface-card p-5 sm:p-6">
          <div class="flex items-center justify-between gap-3">
            <div>
              <h2 class="text-base font-bold text-ink">Booking requests awaiting response</h2>
              <p class="mt-0.5 text-sm text-muted">Respond quickly so farmers can plan their work.</p>
            </div>
            <RouterLink
              :to="{ name: 'equipment-owner-bookings' }"
              class="inline-flex shrink-0 items-center gap-1 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
              View all
              <ArrowRight :size="14" aria-hidden="true" />
            </RouterLink>
          </div>

          <div v-if="recentAwaiting.length === 0" class="mt-4 rounded-xl border border-dashed border-brand-200 bg-cream/60 px-4 py-6 text-center">
            <span class="mx-auto grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-600">
              <CalendarDays :size="18" aria-hidden="true" />
            </span>
            <p class="mt-2.5 text-sm font-bold text-ink">No requests waiting</p>
            <p class="mt-1 text-xs leading-relaxed text-muted">
              When a farmer requests one of your live listings, it will appear here for you to approve or reject.
            </p>
          </div>

          <ul v-else class="mt-4 space-y-3">
            <li
              v-for="booking in recentAwaiting"
              :key="booking.id"
              class="rounded-xl border border-brand-100 bg-cream/60 px-4 py-3"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold text-ink">{{ booking.listing?.title ?? 'Equipment listing' }}</p>
                <StatusBadge :status="bookingBadge(booking.status)" :label="booking.status_label" />
              </div>
              <p class="mt-1 text-xs text-muted">
                {{ booking.renter?.name || 'Farmer' }} ·
                {{ formatDay(booking.start_date) }} – {{ formatDay(booking.end_date) }} ·
                {{ pluralize(booking.days, 'day') }}
              </p>
            </li>
          </ul>
        </article>
      </section>

      <!-- Shortcuts -->
      <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <RouterLink
          :to="{ name: 'equipment-owner-equipment' }"
          class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
        >
          <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
            <Tractor :size="20" aria-hidden="true" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-bold text-ink group-hover:text-brand-700">My equipment</span>
            <span class="mt-0.5 block text-xs text-muted">Add, edit or pause your listings</span>
          </span>
          <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
        </RouterLink>

        <RouterLink
          :to="{ name: 'equipment-owner-profile' }"
          class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
        >
          <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
            <Building2 :size="20" aria-hidden="true" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Business profile</span>
            <span class="mt-0.5 block text-xs text-muted">Business name, contact and service area</span>
          </span>
          <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
        </RouterLink>

        <RouterLink
          :to="{ name: 'equipment-owner-account' }"
          class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
        >
          <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
            <Settings :size="20" aria-hidden="true" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Account settings</span>
            <span class="mt-0.5 block text-xs text-muted">Manage your photo, sign-in number and password</span>
          </span>
          <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
        </RouterLink>

        <RouterLink
          :to="{ name: 'equipment' }"
          class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
        >
          <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-harvest-50 text-harvest-700">
            <ShoppingBasket :size="20" aria-hidden="true" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-bold text-ink group-hover:text-brand-700">Equipment catalog</span>
            <span class="mt-0.5 block text-xs text-muted">See how listings appear to farmers</span>
          </span>
          <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
        </RouterLink>
      </section>
    </template>
  </div>
</template>
