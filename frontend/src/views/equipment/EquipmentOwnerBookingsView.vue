<script setup>
import { computed, onMounted, ref } from 'vue'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  BadgeCheck,
  CalendarDays,
  CircleAlert,
  CircleCheck,
  CircleX,
  Clock3,
  ImageOff,
  IndianRupee,
  UserRound,
} from '@lucide/vue'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import {
  approveBooking,
  completeBooking,
  listOwnerBookings,
  rejectBooking,
} from '@/services/equipmentOwner.service'
import { fieldError, getApiError } from '@/utils/errors'
import {
  bookingBadge,
  formatDate,
  formatDay,
  formatPrice,
  pluralize,
} from '@/utils/format'

const TABS = [
  { value: '', label: 'All requests' },
  { value: 'requested', label: 'Awaiting response' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
  { value: 'completed', label: 'Completed' },
  { value: 'cancelled', label: 'Cancelled' },
]

const toast = useToast()
const confirm = useConfirm()

const activeStatus = ref('')
const bookings = ref([])
const loading = ref(true)
const error = ref('')
const actionId = ref(null)

const approveDialogOpen = ref(false)
const approveTarget = ref(null)
const approveNote = ref('')
const approveErrors = ref({})
const approveGeneralError = ref('')
const approving = ref(false)

const rejectDialogOpen = ref(false)
const rejectTarget = ref(null)
const rejectNote = ref('')
const rejectErrors = ref({})
const rejectGeneralError = ref('')
const rejecting = ref(false)

const busy = computed(() => approving.value || rejecting.value || actionId.value !== null)
const emptyCopy = computed(() => {
  switch (activeStatus.value) {
    case 'requested':
      return {
        title: 'No booking requests awaiting response',
        description: 'New rental requests from farmers will appear here for you to approve or reject.',
      }
    case 'approved':
      return {
        title: 'No approved bookings yet',
        description: 'Bookings you approve will appear here until you mark them as completed.',
      }
    case 'rejected':
      return {
        title: 'No rejected booking requests',
        description: 'Booking requests you decline with a note will be listed here.',
      }
    case 'completed':
      return {
        title: 'No completed rentals yet',
        description: 'Approved bookings you mark as completed will be listed here.',
      }
    case 'cancelled':
      return {
        title: 'No cancelled booking requests',
        description: 'Requests cancelled by farmers will be listed here.',
      }
    default:
      return {
        title: 'No booking requests yet',
        description: 'When a farmer sends a rental request for one of your approved equipment listings, it will appear here for you to respond.',
      }
  }
})

async function fetchBookings() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await listOwnerBookings(activeStatus.value)
    bookings.value = data.data ?? []
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load booking requests right now.').message
    bookings.value = []
  } finally {
    loading.value = false
  }
}

function setStatus(next) {
  if (next === activeStatus.value) return
  activeStatus.value = next
  fetchBookings()
}

function estimatedTotal(booking) {
  return Number(booking.days ?? 0) * Number(booking.listing?.price_per_day ?? 0)
}

function openApprove(booking) {
  approveTarget.value = booking
  approveNote.value = ''
  approveErrors.value = {}
  approveGeneralError.value = ''
  approveDialogOpen.value = true
}

async function submitApprove() {
  if (approving.value || !approveTarget.value) return
  approveErrors.value = {}
  approveGeneralError.value = ''

  approving.value = true
  try {
    const response = await approveBooking(approveTarget.value.id, approveNote.value.trim() || null)
    approveDialogOpen.value = false
    toast.add({
      severity: 'success',
      summary: 'Booking request approved',
      detail: response.data.message ?? 'Booking request approved.',
      life: 3500,
    })
    await fetchBookings()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to approve this booking request right now.')
    approveErrors.value = apiError.errors
    const specific =
      fieldError(apiError.errors, 'response_note') ||
      fieldError(apiError.errors, 'status') ||
      fieldError(apiError.errors, 'start_date')
    if (specific && apiError.status === 422) {
      approveGeneralError.value = specific
    } else {
      approveGeneralError.value = apiError.message
    }
    if (apiError.status === 404) {
      approveDialogOpen.value = false
      await fetchBookings()
    }
  } finally {
    approving.value = false
  }
}

function openReject(booking) {
  rejectTarget.value = booking
  rejectNote.value = ''
  rejectErrors.value = {}
  rejectGeneralError.value = ''
  rejectDialogOpen.value = true
}

async function submitReject() {
  if (rejecting.value || !rejectTarget.value) return
  rejectErrors.value = {}
  rejectGeneralError.value = ''

  const note = rejectNote.value.trim()
  if (note.length < 5) {
    rejectErrors.value = { response_note: ['Please share a clear note (at least 5 characters).'] }
    return
  }

  rejecting.value = true
  try {
    const response = await rejectBooking(rejectTarget.value.id, note)
    rejectDialogOpen.value = false
    toast.add({
      severity: 'success',
      summary: 'Booking request rejected',
      detail: response.data.message ?? 'Booking request rejected.',
      life: 3500,
    })
    await fetchBookings()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to reject this booking request right now.')
    rejectErrors.value = apiError.errors
    const specific = fieldError(apiError.errors, 'response_note') || fieldError(apiError.errors, 'status')
    if (apiError.status === 422 && specific) {
      if (!fieldError(apiError.errors, 'response_note')) {
        rejectGeneralError.value = specific
      }
    } else if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      rejectGeneralError.value = apiError.message
    }
    if (apiError.status === 404) {
      rejectDialogOpen.value = false
      await fetchBookings()
    }
  } finally {
    rejecting.value = false
  }
}

function confirmComplete(booking) {
  confirm.require({
    header: 'Mark rental as completed?',
    message: `Mark the rental of "${booking.listing?.title ?? 'this equipment'}" for ${booking.renter?.name ?? 'the farmer'} (${formatDay(booking.start_date)} – ${formatDay(booking.end_date)}) as completed? This frees the equipment dates for other bookings.`,
    acceptProps: { label: 'Mark completed' },
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true },
    accept: () => performComplete(booking),
  })
}

async function performComplete(booking) {
  actionId.value = booking.id
  try {
    const response = await completeBooking(booking.id)
    toast.add({
      severity: 'success',
      summary: 'Booking completed',
      detail: response.data.message ?? 'Booking marked as completed.',
      life: 3500,
    })
    await fetchBookings()
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to complete this booking right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not complete booking',
      detail: fieldError(apiError.errors, 'status') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404) await fetchBookings()
  } finally {
    actionId.value = null
  }
}

onMounted(fetchBookings)
</script>

<template>
  <div class="space-y-5">
    <p class="text-sm leading-relaxed text-muted">
      Review rental requests from farmers for your approved equipment. Approving a request holds those dates
      on the equipment; reject with a note if you can't fulfil it, and mark an approved rental as completed
      once the equipment has been handed over and returned. No online payments are involved.
    </p>

    <!-- Status tabs -->
    <div
      class="inline-flex w-fit max-w-full flex-wrap gap-1 rounded-2xl border border-brand-100 bg-white p-1.5 shadow-soft"
      role="tablist"
      aria-label="Booking request status"
    >
      <button
        v-for="tab in TABS"
        :key="tab.value"
        type="button"
        role="tab"
        :aria-selected="activeStatus === tab.value"
        class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        :class="
          activeStatus === tab.value
            ? 'bg-brand-700 text-white shadow-sm'
            : 'text-muted hover:bg-brand-50 hover:text-brand-900'
        "
        @click="setStatus(tab.value)"
      >
        {{ tab.label }}
      </button>
    </div>

    <p v-if="!loading && !error && bookings.length" class="text-sm font-medium text-muted" aria-live="polite">
      {{ pluralize(bookings.length, 'booking request') }}
    </p>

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
      <ErrorState title="We couldn't load booking requests" :message="error" @retry="fetchBookings" />
    </div>

    <!-- Empty -->
    <div v-else-if="bookings.length === 0" class="surface-card">
      <EmptyState :icon="CalendarDays" :title="emptyCopy.title" :description="emptyCopy.description" />
    </div>

    <!-- Bookings -->
    <div v-else class="space-y-4">
      <article
        v-for="booking in bookings"
        :key="booking.id"
        class="surface-card overflow-hidden"
        :aria-label="`Booking request: ${booking.listing?.title ?? 'Equipment'}`"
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
                <h2 class="text-lg font-bold text-ink">{{ booking.listing?.title ?? 'Equipment listing' }}</h2>
                <StatusBadge :status="bookingBadge(booking.status)" :label="booking.status_label" />
              </div>

              <div class="mt-2 flex flex-col gap-1.5 text-sm text-muted">
                <p v-if="booking.listing?.category?.name" class="font-semibold text-brand-700">
                  {{ booking.listing.category.name }}
                </p>
                <p class="flex items-start gap-1.5">
                  <UserRound :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />
                  <span>
                    {{ booking.renter?.name || 'Farmer' }}
                    <template v-if="booking.renter?.email"> · {{ booking.renter.email }}</template>
                    <template v-if="booking.renter?.mobile_number"> · +91 {{ booking.renter.mobile_number }}</template>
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
            <template v-if="booking.status === 'requested'">
              <Button
                size="small"
                :disabled="busy"
                @click="openApprove(booking)"
              >
                <BadgeCheck :size="15" aria-hidden="true" />
                Approve
              </Button>
              <Button
                size="small"
                severity="danger"
                outlined
                :disabled="busy"
                @click="openReject(booking)"
              >
                <CircleX :size="15" aria-hidden="true" />
                Reject
              </Button>
            </template>
            <template v-else-if="booking.status === 'approved'">
              <Button
                size="small"
                :loading="actionId === booking.id"
                :disabled="busy"
                @click="confirmComplete(booking)"
              >
                <CircleCheck v-if="actionId !== booking.id" :size="15" aria-hidden="true" />
                Mark completed
              </Button>
            </template>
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
                <dd class="mt-0.5 text-sm font-bold text-ink">
                  {{ formatPrice(booking.listing?.price_per_day) }}
                </dd>
                <dd class="text-xs font-semibold text-muted">per day</dd>
              </div>
              <div class="rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70">
                <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Estimated total</dt>
                <dd class="mt-0.5 text-sm font-bold text-brand-800">{{ formatPrice(estimatedTotal(booking)) }}</dd>
                <dd class="text-xs font-semibold text-muted">settled directly with farmer</dd>
              </div>
            </dl>

            <div
              v-if="booking.note"
              class="mt-4 rounded-xl border border-brand-100 bg-brand-50/50 px-4 py-3 text-sm text-ink"
            >
              <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                <Clock3 :size="12" aria-hidden="true" />
                Farmer's note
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
                <component
                  :is="booking.status === 'rejected' ? CircleAlert : BadgeCheck"
                  :size="13"
                  aria-hidden="true"
                />
                Your response note
              </p>
              <p class="mt-1 whitespace-pre-line leading-relaxed">{{ booking.response_note }}</p>
            </div>
            <p v-else class="rounded-xl bg-cream px-4 py-3 text-sm text-muted ring-1 ring-inset ring-brand-100/70">
              <template v-if="booking.status === 'requested'">
                No response sent yet. Approve or reject this request so the farmer knows where it stands.
              </template>
              <template v-else>No response note was added for this booking.</template>
            </p>
          </div>
        </div>
      </article>
    </div>

    <!-- Approve dialog -->
    <Dialog
      v-model:visible="approveDialogOpen"
      modal
      :draggable="false"
      :closable="!approving"
      header="Approve booking request"
      :style="{ width: 'min(32rem, 94vw)' }"
    >
      <form id="approve-booking-form" class="space-y-4 py-1" novalidate @submit.prevent="submitApprove">
        <p class="text-sm leading-relaxed text-muted">
          Approve the rental of "<strong class="font-semibold text-ink">{{ approveTarget?.listing?.title }}</strong>"
          for {{ approveTarget?.renter?.name || 'the farmer' }} from
          {{ formatDay(approveTarget?.start_date) }} to {{ formatDay(approveTarget?.end_date) }}?
          These dates will be held for this farmer.
        </p>

        <div
          v-if="approveGeneralError"
          class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
          role="alert"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ approveGeneralError }}</span>
        </div>

        <div>
          <label for="approve-booking-note" class="field-label">
            Response note <span class="ml-1 font-normal text-muted">(optional)</span>
          </label>
          <Textarea
            id="approve-booking-note"
            v-model="approveNote"
            rows="3"
            auto-resize
            maxlength="500"
            placeholder="e.g. Please collect the tractor from the farm at 8 AM. Bring your own diesel."
            :invalid="Boolean(fieldError(approveErrors, 'response_note'))"
          />
          <p v-if="fieldError(approveErrors, 'response_note')" class="field-error" role="alert">
            {{ fieldError(approveErrors, 'response_note') }}
          </p>
          <p v-else class="field-hint">Shared with the farmer on their rental request. Max 500 characters.</p>
        </div>
      </form>

      <template #footer>
        <div class="flex justify-end gap-2.5">
          <Button severity="secondary" outlined :disabled="approving" @click="approveDialogOpen = false">
            Cancel
          </Button>
          <Button type="submit" form="approve-booking-form" :loading="approving" :disabled="approving">
            {{ approving ? 'Approving…' : 'Approve request' }}
          </Button>
        </div>
      </template>
    </Dialog>

    <!-- Reject dialog -->
    <Dialog
      v-model:visible="rejectDialogOpen"
      modal
      :draggable="false"
      :closable="!rejecting"
      header="Reject booking request"
      :style="{ width: 'min(32rem, 94vw)' }"
    >
      <form id="reject-booking-form" class="space-y-4 py-1" novalidate @submit.prevent="submitReject">
        <p class="text-sm leading-relaxed text-muted">
          Tell {{ rejectTarget?.renter?.name || 'the farmer' }} why the request for
          "<strong class="font-semibold text-ink">{{ rejectTarget?.listing?.title }}</strong>"
          can't be approved. This note is shown on their rental request.
        </p>

        <div
          v-if="rejectGeneralError"
          class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
          role="alert"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ rejectGeneralError }}</span>
        </div>

        <div>
          <label for="reject-booking-note" class="field-label">
            Reason for rejection <span class="text-red-600" aria-hidden="true">*</span>
          </label>
          <Textarea
            id="reject-booking-note"
            v-model="rejectNote"
            rows="4"
            auto-resize
            maxlength="500"
            placeholder="e.g. The equipment is already committed for maintenance on these dates."
            :invalid="Boolean(fieldError(rejectErrors, 'response_note'))"
            :aria-invalid="Boolean(fieldError(rejectErrors, 'response_note')) || undefined"
          />
          <div class="mt-1 flex items-start justify-between gap-3">
            <p v-if="fieldError(rejectErrors, 'response_note')" class="field-error" role="alert">
              {{ fieldError(rejectErrors, 'response_note') }}
            </p>
            <p v-else class="field-hint">At least 5 characters. The farmer will see this note.</p>
            <span class="shrink-0 text-xs text-muted">{{ rejectNote.length }}/500</span>
          </div>
        </div>
      </form>

      <template #footer>
        <div class="flex justify-end gap-2.5">
          <Button severity="secondary" outlined :disabled="rejecting" @click="rejectDialogOpen = false">
            Cancel
          </Button>
          <Button type="submit" form="reject-booking-form" severity="danger" :loading="rejecting" :disabled="rejecting">
            {{ rejecting ? 'Rejecting…' : 'Reject request' }}
          </Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
