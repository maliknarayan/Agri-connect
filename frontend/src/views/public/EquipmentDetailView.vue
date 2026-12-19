<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import {
  ArrowLeft,
  ArrowRight,
  BadgeCheck,
  CalendarDays,
  CircleAlert,
  ImageOff,
  IndianRupee,
  MapPin,
  Phone,
  Send,
  Tag,
  Tractor,
  UserRound,
  Wrench,
} from '@lucide/vue'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import FormField from '@/components/common/FormField.vue'
import { getEquipment } from '@/services/equipment.service'
import { createRental } from '@/services/rental.service'
import { useAuthStore } from '@/stores/auth'
import { fieldError, getApiError } from '@/utils/errors'
import {
  addDays,
  formatPrice,
  locationSummary,
  pluralize,
  rentalDays,
  toDateInputValue,
} from '@/utils/format'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const toast = useToast()

const listing = ref(null)
const loading = ref(true)
const error = ref('')
const errorStatus = ref(null)
const activeImageIndex = ref(0)

const dialogOpen = ref(false)
const submitting = ref(false)
const formErrors = ref({})
const formError = ref('')
const form = reactive({
  start_date: '',
  end_date: '',
  note: '',
})

const images = computed(() => listing.value?.images ?? [])
const activeImage = computed(() => images.value[activeImageIndex.value] ?? images.value[0] ?? null)
const category = computed(() => listing.value?.category ?? null)
const ownerProfile = computed(() => listing.value?.equipment_owner_profile ?? null)
const ownerUser = computed(() => ownerProfile.value?.user ?? null)
const makeModel = computed(() => [listing.value?.brand, listing.value?.model].filter(Boolean).join(' '))
const listingPlace = computed(
  () => locationSummary(listing.value?.location, { includeState: true }) || 'Maharashtra',
)
const ownerPlace = computed(
  () => locationSummary(ownerProfile.value?.location, { includeState: true }) || 'Maharashtra',
)
const isOwnListing = computed(() => Boolean(ownerUser.value?.id && ownerUser.value.id === auth.user?.id))
const isFarmer = computed(() => auth.hasRole('farmer'))
const canRequest = computed(
  () =>
    auth.isAuthenticated &&
    isFarmer.value &&
    !isOwnListing.value &&
    listing.value?.is_publicly_visible &&
    listing.value?.is_available,
)
const today = computed(() => toDateInputValue(new Date()))
const dayCount = computed(() => rentalDays(form.start_date, form.end_date))
const estimatedTotal = computed(() => dayCount.value * Number(listing.value?.price_per_day ?? 0))
const listingFieldError = computed(() => fieldError(formErrors.value, 'equipment_listing_id'))

async function loadListing() {
  loading.value = true
  error.value = ''
  errorStatus.value = null
  activeImageIndex.value = 0

  try {
    const { data } = await getEquipment(route.params.id)
    listing.value = data.data
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to load this equipment listing right now.')
    listing.value = null
    errorStatus.value = apiError.status
    error.value =
      apiError.status === 404
        ? 'This equipment listing does not exist or is not currently available in the equipment rental catalog.'
        : apiError.message
  } finally {
    loading.value = false
  }
}

function openRentalDialog() {
  if (!canRequest.value) return
  const start = addDays(null, 1)
  form.start_date = toDateInputValue(start)
  form.end_date = toDateInputValue(addDays(form.start_date, 1))
  form.note = ''
  formErrors.value = {}
  formError.value = ''
  dialogOpen.value = true
}

function onStartDateChange() {
  if (form.start_date && form.end_date && form.end_date < form.start_date) {
    form.end_date = form.start_date
  }
  if (formErrors.value.start_date || formErrors.value.end_date) {
    formErrors.value = { ...formErrors.value, start_date: [], end_date: [] }
  }
}

async function submitRental() {
  if (submitting.value || !listing.value) return
  formErrors.value = {}
  formError.value = ''

  submitting.value = true
  try {
    const response = await createRental({
      equipment_listing_id: listing.value.id,
      start_date: form.start_date || null,
      end_date: form.end_date || null,
      note: form.note.trim() || null,
    })
    dialogOpen.value = false
    toast.add({
      severity: 'success',
      summary: 'Rental request sent',
      detail: response.data.message ?? 'Rental request sent to the equipment owner.',
      life: 4000,
    })
    await router.push({ name: 'farmer-rentals' })
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to send your rental request right now. Please try again.')
    formErrors.value = apiError.errors

    if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      formError.value = apiError.message
    } else if (fieldError(apiError.errors, 'equipment_listing_id')) {
      formError.value = fieldError(apiError.errors, 'equipment_listing_id')
    }
  } finally {
    submitting.value = false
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
          :to="{ name: 'equipment' }"
          class="inline-flex items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
          <ArrowLeft :size="16" aria-hidden="true" />
          Back to equipment rental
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
          :title="errorStatus === 404 ? 'Equipment listing not available' : 'We could not load this listing'"
          :message="error"
          :show-retry="errorStatus !== 404"
          @retry="loadListing"
        >
          <Button
            v-if="errorStatus === 404"
            as="router-link"
            :to="{ name: 'equipment' }"
            severity="secondary"
            outlined
            size="small"
          >
            <ArrowLeft :size="15" aria-hidden="true" />
            Browse equipment rental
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
                  <span class="text-sm font-medium text-muted">No photographs shared for this equipment yet</span>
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

            <div v-if="images.length > 1" class="mt-3 flex flex-wrap gap-3" role="group" aria-label="Equipment photographs">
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

            <!-- About this equipment -->
            <article class="surface-card mt-6 p-6 sm:p-7">
              <h2 class="flex items-center gap-2 text-base font-bold text-ink">
                <Tractor :size="18" class="text-brand-600" aria-hidden="true" />
                About this equipment
              </h2>
              <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-muted sm:text-[0.95rem]">
                {{ listing.description }}
              </p>
              <dl class="mt-6 grid gap-3 sm:grid-cols-4">
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Category</dt>
                  <dd class="mt-1 text-sm font-bold text-ink">{{ category?.name ?? 'Not specified' }}</dd>
                </div>
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Brand</dt>
                  <dd class="mt-1 text-sm font-bold text-ink">{{ listing.brand || 'Not specified' }}</dd>
                </div>
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <dt class="text-[11px] font-bold uppercase tracking-wider text-muted">Model</dt>
                  <dd class="mt-1 text-sm font-bold text-ink">{{ listing.model || 'Not specified' }}</dd>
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

              <p v-if="makeModel" class="mt-1.5 flex items-center gap-1.5 text-sm font-semibold text-brand-700">
                <Wrench :size="14" aria-hidden="true" />
                {{ makeModel }}
              </p>

              <div class="mt-5 flex flex-wrap items-baseline gap-x-2 gap-y-1">
                <span class="text-3xl font-extrabold tracking-tight text-brand-800">
                  {{ formatPrice(listing.price_per_day) }}
                </span>
                <span class="text-sm font-semibold text-muted">per day</span>
              </div>

              <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                    <IndianRupee :size="12" aria-hidden="true" />
                    Rental price
                  </p>
                  <p class="mt-1 text-sm font-bold text-ink">{{ formatPrice(listing.price_per_day) }} per day</p>
                </div>
                <div class="rounded-xl bg-cream px-4 py-3 ring-1 ring-inset ring-brand-100/70">
                  <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">
                    <MapPin :size="12" aria-hidden="true" />
                    Equipment location
                  </p>
                  <p class="mt-1 text-sm font-bold text-ink">{{ listingPlace }}</p>
                </div>
              </div>

              <!-- Request action / guidance -->
              <div class="mt-5">
                <template v-if="canRequest">
                  <Button class="w-full" size="large" @click="openRentalDialog">
                    <CalendarDays :size="17" aria-hidden="true" />
                    Request rental
                  </Button>
                  <p class="mt-3 text-xs leading-relaxed text-muted">
                    Choose your rental dates and send a request to the equipment owner. They will approve,
                    reject or complete the booking from their workspace.
                  </p>
                </template>

                <template v-else-if="!auth.isAuthenticated">
                  <Button as="router-link" :to="{ name: 'login', query: { redirect: route.fullPath } }" class="w-full" size="large">
                    <ArrowRight :size="17" aria-hidden="true" />
                    Sign in to request a rental
                  </Button>
                  <p class="mt-3 text-xs leading-relaxed text-muted">
                    Rental requests are available to signed-in farmer accounts. New to AgriConnect?
                    <RouterLink :to="{ name: 'register', query: { role: 'farmer' } }" class="link-primary">
                      Register as a farmer
                    </RouterLink>
                    to get started.
                  </p>
                </template>

                <template v-else-if="isOwnListing">
                  <p class="rounded-xl border border-brand-100 bg-brand-50 px-4 py-3 text-sm leading-relaxed text-brand-900" role="note">
                    This is one of your own equipment listings. Manage availability and booking requests from
                    your equipment owner workspace.
                  </p>
                  <Button
                    as="router-link"
                    :to="{ name: 'equipment-owner-bookings' }"
                    severity="secondary"
                    outlined
                    class="mt-3 w-full"
                  >
                    Open booking requests
                  </Button>
                </template>

                <template v-else>
                  <p class="rounded-xl border border-harvest-100 bg-harvest-50 px-4 py-3 text-sm leading-relaxed text-harvest-700" role="note">
                    Only farmer accounts can send rental requests. Sign in with a farmer account to request
                    this equipment, or register as a farmer.
                  </p>
                  <RouterLink
                    :to="{ name: 'register', query: { role: 'farmer' } }"
                    class="mt-3 inline-flex text-sm font-semibold text-brand-700 underline-offset-2 hover:underline"
                  >
                    Register as a farmer
                  </RouterLink>
                </template>
              </div>

              <p class="mt-5 border-t border-brand-50 pt-4 text-sm leading-relaxed text-muted">
                AgriConnect does not collect rental payments online yet. Send a rental request to confirm
                availability and settle payment directly with the equipment owner.
              </p>
            </article>

            <!-- Equipment owner -->
            <article class="surface-card p-6 sm:p-7">
              <h2 class="flex items-center gap-2 text-base font-bold text-ink">
                <UserRound :size="18" class="text-brand-600" aria-hidden="true" />
                Listed by
              </h2>
              <p class="mt-3 text-lg font-bold text-ink">{{ ownerProfile?.business_name || 'Equipment owner' }}</p>
              <p v-if="ownerUser?.name" class="mt-0.5 text-sm text-muted">{{ ownerUser.name }}</p>
              <p v-if="ownerProfile?.description" class="mt-2 text-sm leading-relaxed text-muted">
                {{ ownerProfile.description }}
              </p>

              <div class="mt-4 space-y-2 rounded-xl bg-cream p-4 text-sm ring-1 ring-inset ring-brand-100/70">
                <p class="flex items-start gap-2 text-muted">
                  <MapPin :size="15" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                  <span class="font-semibold text-ink">{{ ownerPlace }}</span>
                </p>
                <p v-if="ownerProfile?.contact_number" class="flex items-start gap-2 text-muted">
                  <Phone :size="15" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                  <span class="font-semibold text-ink">+91 {{ ownerProfile.contact_number }}</span>
                </p>
              </div>
            </article>
          </aside>
        </div>
      </div>

      <div v-else class="surface-card">
        <EmptyState
          :icon="Tractor"
          title="Equipment listing not available"
          description="This listing could not be found."
        />
      </div>
    </section>

    <!-- Rental request dialog -->
    <Dialog
      v-model:visible="dialogOpen"
      modal
      :draggable="false"
      :closable="!submitting"
      header="Request equipment rental"
      :style="{ width: 'min(34rem, 94vw)' }"
    >
      <form id="rental-request-form" class="space-y-5 py-1" novalidate @submit.prevent="submitRental">
        <p class="text-sm leading-relaxed text-muted">
          Send a rental request for "<strong class="font-semibold text-ink">{{ listing?.title }}</strong>".
          The equipment owner will review the dates and respond.
        </p>

        <div
          v-if="formError"
          class="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800"
          role="alert"
        >
          <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
          <span>{{ formError }}</span>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <FormField label="Start date" for-id="rental-start-date" :error="fieldError(formErrors, 'start_date')" required>
            <input
              id="rental-start-date"
              v-model="form.start_date"
              type="date"
              class="date-input"
              :min="today"
              :aria-invalid="Boolean(fieldError(formErrors, 'start_date')) || undefined"
              @change="onStartDateChange"
            />
          </FormField>

          <FormField label="End date" for-id="rental-end-date" :error="fieldError(formErrors, 'end_date')" required>
            <input
              id="rental-end-date"
              v-model="form.end_date"
              type="date"
              class="date-input"
              :min="form.start_date || today"
              :aria-invalid="Boolean(fieldError(formErrors, 'end_date')) || undefined"
            />
          </FormField>
        </div>

        <div
          v-if="dayCount > 0"
          class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-cream px-4 py-3 text-sm ring-1 ring-inset ring-brand-100/70"
        >
          <span class="font-semibold text-ink">
            {{ pluralize(dayCount, 'day') }} × {{ formatPrice(listing?.price_per_day) }}
          </span>
          <span class="font-extrabold text-brand-800">Estimated {{ formatPrice(estimatedTotal) }}</span>
        </div>
        <p v-else class="text-xs leading-relaxed text-muted">
          Pick a start and end date. Both dates are included in the rental period.
        </p>

        <FormField
          label="Note for the owner"
          for-id="rental-note"
          :error="fieldError(formErrors, 'note')"
          hint="Optional. Mention the plot size, crop or any operator requirement."
          optional
        >
          <Textarea
            id="rental-note"
            v-model="form.note"
            rows="3"
            auto-resize
            maxlength="500"
            placeholder="e.g. Need the tractor with operator for 2 acres of wheat sowing."
            :invalid="Boolean(fieldError(formErrors, 'note'))"
          />
        </FormField>

        <p class="text-xs leading-relaxed text-muted">
          No online payment is collected. Estimated totals are shown for reference only — settle payment
          directly with the equipment owner once they approve your request.
        </p>
      </form>

      <template #footer>
        <div class="flex justify-end gap-2.5">
          <Button severity="secondary" outlined :disabled="submitting" @click="dialogOpen = false">Cancel</Button>
          <Button type="submit" form="rental-request-form" :loading="submitting" :disabled="submitting">
            <Send v-if="!submitting" :size="15" aria-hidden="true" />
            {{ submitting ? 'Sending…' : 'Send rental request' }}
          </Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
