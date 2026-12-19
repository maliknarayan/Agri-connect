<script setup>
import { onMounted, ref } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  BadgeCheck,
  CalendarDays,
  CircleAlert,
  Clock3,
  ImageOff,
  IndianRupee,
  Tractor,
  UserRound,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { cancelRental, listMyRentals } from '@/services/rental.service'
import { fieldError, getApiError } from '@/utils/errors'
import {
  bookingBadge,
  formatDate,
  formatDay,
  formatPrice,
  locationSummary,
  pluralize,
} from '@/utils/format'

const toast = useToast()
const confirm = useConfirm()

const bookings = ref([])
const loading = ref(true)
const error = ref('')
const cancellingId = ref(null)

async function fetchRentals() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await listMyRentals()
    bookings.value = data.data ?? []
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load your equipment rentals right now.').message
    bookings.value = []
  } finally {
    loading.value = false
  }
}

function estimatedTotal(booking) {
  return Number(booking.days ?? 0) * Number(booking.listing?.price_per_day ?? 0)
}

function ownerPlace(booking) {
  return locationSummary(booking.listing?.equipment_owner_profile?.location, { includeState: true })
}

function canCancel(booking) {
  return booking.status === 'requested' || booking.status === 'approved'
}

function confirmCancel(booking) {
  const approved = booking.status === 'approved'
  confirm.require({
    header: approved ? 'Cancel approved rental?' : 'Cancel rental request?',
    message: approved
      ? `Cancel your approved rental of "${booking.listing?.title ?? 'this equipment'}" from ${formatDay(booking.start_date)} to ${formatDay(booking.end_date)}? The dates will be released to other farmers.`
      : `Cancel your rental request for "${booking.listing?.title ?? 'this equipment'}" from ${formatDay(booking.start_date)} to ${formatDay(booking.end_date)}?`,
    acceptProps: { label: approved ? 'Cancel rental' : 'Cancel request', severity: 'danger' },
    rejectProps: { label: 'Keep request', severity: 'secondary', outlined: true },
    accept: () => performCancel(booking),
  })
}

async function performCancel(booking) {
  cancellingId.value = booking.id
  try {
    const response = await cancelRental(booking.id)
    toast.add({
      severity: 'success',
      summary: 'Rental cancelled',
      detail: response.data.message ?? 'Rental request cancelled.',
      life: 3500,
    })
    await fetchRentals()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to cancel this rental request right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not cancel rental',
      detail: fieldError(apiError.errors, 'status') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 422) await fetchRentals()
  } finally {
    cancellingId.value = null
  }
}

onMounted(fetchRentals)
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <p class="text-sm leading-relaxed text-muted">
          Track the equipment rentals you've requested from equipment owners. When an owner approves a
          request, the dates are held for you — settle payment directly with the owner. You can cancel a
          request while it is awaiting a response or after it is approved.
        </p>
        <p v-if="!loading && !error && bookings.length" class="mt-1 text-sm font-semibold text-ink">
          {{ pluralize(bookings.length, 'rental request') }} on record
        </p>
      </div>
      <Button as="router-link" :to="{ name: 'equipment' }" severity="secondary" outlined class="shrink-0">
        <Tractor :size="16" aria-hidden="true" />
        Browse equipment
      </Button>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="space-y-4">
      <div v-for="n in 2" :key="n" class="surface-card p-5 sm:p-6">
        <div class="flex items-start gap-4">
          <Skeleton width="5rem" height="5rem" border-radius="0.9rem" />
          <div class="flex-1 space-y-2">
            <Skeleton width="14rem" height="1.1rem" />
            <Skeleton width="20rem" height="0.85rem" />
            <Skeleton width="12rem" height="0.85rem" />
          </div>
        </div>
        <div class="mt-5 grid gap-4 border-t border-brand-50 pt-5 sm:grid-cols-3">
          <Skeleton width="100%" height="3.5rem" />
          <Skeleton width="100%" height="3.5rem" />
          <Skeleton width="100%" height="3.5rem" />
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load your equipment rentals" :message="error" @retry="fetchRentals" />
    </div>

    <!-- Empty -->
    <div v-else-if="bookings.length === 0" class="surface-card">
      <EmptyState
        :icon="Tractor"
        title="No equipment rentals yet"
        description="Browse the equipment rental catalog and send a rental request to an equipment owner. Your requests and approved bookings will appear here."
      >
        <Button as="router-link" :to="{ name: 'equipment' }">
          <Tractor :size="16" aria-hidden="true" />
          Browse equipment
        </Button>
      </EmptyState>
    </div>

    <!-- Rentals -->
    <div v-else class="space-y-4">
      <article
        v-for="booking in bookings"
        :key="booking.id"
        class="surface-card overflow-hidden"
        :aria-label="`Rental request: ${booking.listing?.title ?? 'Equipment'}`"
      >
        <div class="flex flex-col gap-4 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
          <div class="flex min-w-0 items-start gap-4">
            <span class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-2xl bg-brand-50 text-brand-500 ring-1 ring-inset ring-brand-100">
              <img
                v-if="booking.listing?.images?.[0]?.url"
                :src="booking.listing.images[0].url"
                :alt="`${booking.listing.title} photograph`"
                class="h-full w-full object-cover"
                loading="lazy"
              />
              <ImageOff v-else :size="24" aria-hidden="true" />
            </span>

            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-bold text-ink">
                  <RouterLink
                    v-if="booking.listing?.is_publicly_visible"
                    :to="{ name: 'equipment-detail', params: { id: booking.listing.id } }"
                    class="rounded transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                  >
                    {{ booking.listing.title }}
                  </RouterLink>
                  <template v-else>{{ booking.listing?.title ?? 'Equipment listing' }}</template>
                </h2>
                <StatusBadge :status="bookingBadge(booking.status)" :label="booking.status_label" />
              </div>

              <div class="mt-2 flex flex-col gap-1.5 text-sm text-muted">
                <p v-if="booking.listing?.category?.name" class="font-semibold text-brand-700">
                  {{ booking.listing.category.name }}
                </p>
                <p class="flex items-start gap-1.5">
                  <UserRound :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />
                  <span>
                    {{ booking.listing?.equipment_owner_profile?.business_name || 'Equipment owner' }}
                    <template v-if="ownerPlace(booking)"> · {{ ownerPlace(booking) }}</template>
                  </span>
                </p>
                <p class="text-xs">
                  Requested {{ formatDate(booking.created_at) }}
                  <template v-if="booking.responded_at"> · Responded {{ formatDate(booking.responded_at) }}</template>
                  <template v-if="booking.completed_at"> · Completed {{ formatDate(booking.completed_at) }}</template>
                  <template v-if="booking.cancelled_at"> · Cancelled {{ formatDate(booking.cancelled_at) }}</template>
                </p>
              </div>
            </div>
          </div>

          <div class="flex shrink-0 flex-wrap gap-2.5">
            <Button
              v-if="canCancel(booking)"
              size="small"
              severity="danger"
              outlined
              :loading="cancellingId === booking.id"
              :disabled="cancellingId !== null"
              @click="confirmCancel(booking)"
            >
              <X v-if="cancellingId !== booking.id" :size="15" aria-hidden="true" />
              {{ booking.status === 'approved' ? 'Cancel rental' : 'Cancel request' }}
            </Button>
          </div>
        </div>

        <div class="grid gap-5 border-t border-brand-50 p-5 sm:p-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
          <div>
            <dl class="grid gap-3 sm:grid-cols-3">
              <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-muted">
                  <CalendarDays :size="12" aria-hidden="true" /> Rental dates
                </dt>
                <dd class="mt-0.5 text-sm font-bold text-ink">
                  {{ formatDay(booking.start_date) }} – {{ formatDay(booking.end_date) }}
                </dd>
                <dd class="text-xs font-semibold text-muted">{{ pluralize(booking.days, 'day') }}</dd>
              </div>
              <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                <dt class="flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider text-muted">
                  <IndianRupee :size="12" aria-hidden="true" /> Daily rental
                </dt>
                <dd class="mt-0.5 text-sm font-bold text-ink">{{ formatPrice(booking.listing?.price_per_day) }}</dd>
                <dd class="text-xs font-semibold text-muted">per day</dd>
              </div>
              <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Estimated total</dt>
                <dd class="mt-0.5 text-sm font-bold text-brand-800">{{ formatPrice(estimatedTotal(booking)) }}</dd>
                <dd class="text-xs font-semibold text-muted">settled directly with owner</dd>
              </div>
            </dl>

            <div
              v-if="booking.note"
              class="mt-4 rounded-xl border border-brand-100 bg-brand-50/50 px-4 py-3 text-sm text-ink"
            >
              <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                <Clock3 :size="12" aria-hidden="true" />
                Your note
              </p>
              <p class="mt-1 whitespace-pre-line leading-relaxed">{{ booking.note }}</p>
            </div>
          </div>

          <div>
            <div
              v-if="booking.response_note"
              class="rounded-xl border px-4 py-3 text-sm"
              :class="
                booking.status === 'rejected'
                  ? 'border-red-200 bg-red-50 text-red-800'
                  : 'border-brand-200 bg-brand-50 text-brand-900'
              "
            >
              <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider">
                <component :is="booking.status === 'rejected' ? CircleAlert : BadgeCheck" :size="13" aria-hidden="true" />
                Note from the equipment owner
              </p>
              <p class="mt-1 whitespace-pre-line leading-relaxed">{{ booking.response_note }}</p>
            </div>
            <p v-else class="rounded-xl bg-cream px-4 py-3 text-sm text-muted ring-1 ring-inset ring-brand-100/70">
              <template v-if="booking.status === 'requested'">
                Waiting for the equipment owner to respond to your request.
              </template>
              <template v-else>No note was shared by the equipment owner.</template>
            </p>
          </div>
        </div>
      </article>
    </div>
  </div>
</template>
