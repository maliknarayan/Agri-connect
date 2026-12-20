<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  ArrowLeft,
  CircleAlert,
  ImageOff,
  MapPin,
  Package,
  Sprout,
  UserRound,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { cancelMyOrder, getMyOrder } from '@/services/order.service'
import { fieldError, getApiError } from '@/utils/errors'
import {
  formatDateTime,
  formatPrice,
  formatQuantity,
  locationSummary,
  orderBadge,
  paymentStatusBadge,
} from '@/utils/format'

const route = useRoute()
const toast = useToast()
const confirm = useConfirm()

const order = ref(null)
const loading = ref(true)
const error = ref('')
const errorStatus = ref(null)
const cancelling = ref(false)

const canCancel = computed(
  () => order.value?.status === 'pending' || order.value?.status === 'confirmed',
)
const farmerProfile = computed(() => order.value?.farmer_profile ?? null)
const farmerUser = computed(() => farmerProfile.value?.user ?? null)
const farmerPlace = computed(() =>
  locationSummary(farmerProfile.value?.location, { includeState: true }),
)
const deliveryPlace = computed(() =>
  locationSummary(order.value?.delivery_location, { includeState: true }),
)

async function loadOrder() {
  loading.value = true
  error.value = ''
  errorStatus.value = null
  try {
    const { data } = await getMyOrder(route.params.id)
    order.value = data.data
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to load this order right now.')
    order.value = null
    errorStatus.value = apiError.status
    error.value =
      apiError.status === 404
        ? 'This order could not be found. It may belong to another account or no longer exist.'
        : apiError.message
  } finally {
    loading.value = false
  }
}

function confirmCancel() {
  if (!order.value) return
  const current = order.value
  const wasConfirmed = current.status === 'confirmed'
  confirm.require({
    header: wasConfirmed ? 'Cancel confirmed order?' : 'Cancel order?',
    message: `Cancel order ${current.order_number} for ${formatPrice(current.total_amount)} from ${farmerUser.value?.name || 'the farmer'}? The reserved stock will be returned to the farmer.`,
    acceptProps: { label: 'Cancel order', severity: 'danger' },
    rejectProps: { label: 'Keep order', severity: 'secondary', outlined: true },
    accept: () => performCancel(),
  })
}

async function performCancel() {
  if (cancelling.value || !order.value) return
  cancelling.value = true
  try {
    const response = await cancelMyOrder(order.value.id)
    order.value = response.data.data
    toast.add({
      severity: 'success',
      summary: 'Order cancelled',
      detail: response.data.message ?? 'Order cancelled and stock returned to the farmer.',
      life: 4000,
    })
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to cancel this order right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not cancel order',
      detail: fieldError(apiError.errors, 'status') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 422) await loadOrder()
  } finally {
    cancelling.value = false
  }
}

onMounted(loadOrder)
watch(() => route.params.id, loadOrder)
</script>

<template>
  <div class="space-y-5">
    <RouterLink
      :to="{ name: 'buyer-orders' }"
      class="inline-flex items-center gap-1.5 rounded-lg text-sm font-semibold text-brand-700 transition hover:text-brand-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
    >
      <ArrowLeft :size="15" aria-hidden="true" />
      Back to my orders
    </RouterLink>

    <!-- Loading -->
    <div v-if="loading" class="space-y-5">
      <div class="surface-card p-5 sm:p-6">
        <Skeleton width="35%" height="0.8rem" />
        <Skeleton width="55%" height="2rem" class="mt-3" />
        <Skeleton width="70%" height="0.9rem" class="mt-3" />
        <Skeleton width="100%" height="4rem" class="mt-5" />
      </div>
      <div class="grid gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
        <div class="surface-card p-5 sm:p-6">
          <Skeleton width="35%" height="1.1rem" />
          <Skeleton width="100%" height="10rem" class="mt-4" />
        </div>
        <div class="surface-card p-5 sm:p-6">
          <Skeleton width="45%" height="1.1rem" />
          <Skeleton width="100%" height="10rem" class="mt-4" />
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState
        :title="errorStatus === 404 ? 'Order not found' : 'We could not load this order'"
        :message="error"
        :show-retry="errorStatus !== 404"
        @retry="loadOrder"
      >
        <Button
          v-if="errorStatus === 404"
          as="router-link"
          :to="{ name: 'buyer-orders' }"
          severity="secondary"
          outlined
          size="small"
        >
          <ArrowLeft :size="15" aria-hidden="true" />
          Back to my orders
        </Button>
      </ErrorState>
    </div>

    <!-- Order -->
    <template v-else-if="order">
      <!-- Header -->
      <section class="surface-card p-5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div class="min-w-0">
            <p class="text-xs font-bold uppercase tracking-wider text-muted">Order number</p>
            <div class="mt-1 flex flex-wrap items-center gap-2">
              <h2 class="text-2xl font-extrabold tracking-tight text-ink">{{ order.order_number }}</h2>
              <StatusBadge :status="orderBadge(order.status)" :label="order.status_label" />
              <StatusBadge
                :status="paymentStatusBadge(order.payment_status)"
                :label="order.payment_status_label"
              />
            </div>
            <p class="mt-2 text-sm text-muted">
              Placed on {{ formatDateTime(order.placed_at) }} · {{ order.payment_method_label }}
            </p>
          </div>

          <div class="flex shrink-0 flex-col items-start gap-3 lg:items-end">
            <p class="text-2xl font-extrabold tracking-tight text-brand-800">
              {{ formatPrice(order.total_amount) }}
            </p>
            <Button
              v-if="canCancel"
              size="small"
              severity="danger"
              outlined
              :loading="cancelling"
              :disabled="cancelling"
              @click="confirmCancel"
            >
              <X v-if="!cancelling" :size="14" aria-hidden="true" />
              Cancel order
            </Button>
          </div>
        </div>

        <div
          v-if="order.status === 'rejected' && order.rejection_reason"
          class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
          role="note"
        >
          <p class="flex items-center gap-1.5 font-semibold">
            <CircleAlert :size="15" aria-hidden="true" />
            Reason shared by the farmer
          </p>
          <p class="mt-1 whitespace-pre-line leading-relaxed">{{ order.rejection_reason }}</p>
        </div>

        <p
          v-else-if="order.status === 'pending'"
          class="mt-5 rounded-xl bg-harvest-50 px-4 py-3 text-sm text-harvest-900 ring-1 ring-inset ring-harvest-100"
        >
          Waiting for {{ farmerUser?.name || 'the farmer' }} to confirm this order. Stock is reserved for you
          until they respond.
        </p>
        <p
          v-else-if="order.status === 'confirmed'"
          class="mt-5 rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-900 ring-1 ring-inset ring-sky-100"
        >
          {{ farmerUser?.name || 'The farmer' }} confirmed this order and is preparing it. Pay
          {{ order.payment_method === 'cash_on_delivery' ? 'in cash on delivery' : 'in cash on pickup' }}.
        </p>
        <p
          v-else-if="order.status === 'delivered'"
          class="mt-5 rounded-xl bg-brand-50 px-4 py-3 text-sm text-brand-900 ring-1 ring-inset ring-brand-100"
        >
          This order was delivered on {{ formatDateTime(order.delivered_at) }} and payment was collected by
          the farmer. Thank you for buying local.
        </p>
        <p
          v-else-if="order.status === 'cancelled'"
          class="mt-5 rounded-xl bg-cream px-4 py-3 text-sm text-muted ring-1 ring-inset ring-brand-100/70"
        >
          You cancelled this order on {{ formatDateTime(order.cancelled_at) }}. The reserved stock was returned
          to the farmer.
        </p>
      </section>

      <div class="grid gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] lg:items-start">
        <!-- Items -->
        <article class="surface-card overflow-hidden">
          <div class="flex items-center gap-2 border-b border-brand-50 px-5 py-4 sm:px-6">
            <Package :size="18" class="text-brand-600" aria-hidden="true" />
            <h2 class="text-base font-bold text-ink">Items in this order</h2>
          </div>

          <ul class="divide-y divide-brand-50">
            <li v-for="item in order.items ?? []" :key="item.id" class="flex items-center gap-3.5 px-5 py-4 sm:px-6">
              <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-brand-50 text-brand-500 ring-1 ring-inset ring-brand-100">
                <img
                  v-if="item.image_url"
                  :src="item.image_url"
                  :alt="`${item.title} photograph`"
                  class="h-full w-full object-cover"
                  loading="lazy"
                />
                <ImageOff v-else :size="20" aria-hidden="true" />
              </span>
              <div class="min-w-0 flex-1">
                <p class="text-sm font-bold text-ink">{{ item.title }}</p>
                <p class="mt-0.5 text-xs text-muted">
                  {{ formatQuantity(item.quantity) }} {{ item.unit }} × {{ formatPrice(item.unit_price) }}
                </p>
              </div>
              <span class="shrink-0 text-sm font-bold text-ink">{{ formatPrice(item.line_total) }}</span>
            </li>
          </ul>

          <dl class="space-y-2.5 border-t border-brand-50 bg-cream/60 px-5 py-4 text-sm sm:px-6">
            <div class="flex items-center justify-between gap-3">
              <dt class="text-muted">Subtotal</dt>
              <dd class="font-semibold text-ink">{{ formatPrice(order.subtotal) }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3">
              <dt class="text-base font-bold text-ink">Total</dt>
              <dd class="text-xl font-extrabold tracking-tight text-brand-800">
                {{ formatPrice(order.total_amount) }}
              </dd>
            </div>
          </dl>
        </article>

        <aside class="space-y-5">
          <!-- Farmer -->
          <article class="surface-card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 text-base font-bold text-ink">
              <Sprout :size="18" class="text-brand-600" aria-hidden="true" />
              Sold by
            </h2>
            <p class="mt-3 text-base font-bold text-ink">{{ farmerUser?.name || 'Verified farmer' }}</p>
            <p v-if="farmerProfile?.farming_type_label" class="mt-0.5 text-sm text-muted">
              {{ farmerProfile.farming_type_label }}
            </p>
            <p v-if="farmerPlace" class="mt-2 flex items-start gap-1.5 text-sm text-muted">
              <MapPin :size="15" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
              <span>{{ farmerPlace }}</span>
            </p>
            <Button
              v-if="farmerProfile?.id"
              as="router-link"
              :to="{ name: 'farmer-detail', params: { id: farmerProfile.id } }"
              severity="secondary"
              outlined
              size="small"
              class="mt-4 w-full"
            >
              <UserRound :size="15" aria-hidden="true" />
              View farmer profile
            </Button>
          </article>

          <!-- Delivery -->
          <article class="surface-card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 text-base font-bold text-ink">
              <MapPin :size="18" class="text-brand-600" aria-hidden="true" />
              Delivery details
            </h2>
            <dl class="mt-3 space-y-2.5 text-sm">
              <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-muted">Recipient</dt>
                <dd class="mt-0.5 font-semibold text-ink">{{ order.recipient_name }}</dd>
              </div>
              <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-muted">Contact number</dt>
                <dd class="mt-0.5 font-semibold text-ink">{{ order.contact_number }}</dd>
              </div>
              <div>
                <dt class="text-xs font-bold uppercase tracking-wider text-muted">Address</dt>
                <dd class="mt-0.5 whitespace-pre-line leading-relaxed text-ink">{{ order.delivery_address }}</dd>
              </div>
              <div v-if="deliveryPlace">
                <dt class="text-xs font-bold uppercase tracking-wider text-muted">Location</dt>
                <dd class="mt-0.5 text-ink">{{ deliveryPlace }}</dd>
              </div>
              <div v-if="order.notes">
                <dt class="text-xs font-bold uppercase tracking-wider text-muted">Notes for farmer</dt>
                <dd class="mt-0.5 whitespace-pre-line leading-relaxed text-ink">{{ order.notes }}</dd>
              </div>
            </dl>
          </article>

          <!-- Timeline -->
          <article class="surface-card p-5 sm:p-6">
            <h2 class="text-base font-bold text-ink">Order timeline</h2>
            <dl class="mt-3 space-y-2 text-sm">
              <div class="flex items-start justify-between gap-3">
                <dt class="text-muted">Placed</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(order.placed_at) }}</dd>
              </div>
              <div v-if="order.confirmed_at" class="flex items-start justify-between gap-3">
                <dt class="text-muted">Confirmed</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(order.confirmed_at) }}</dd>
              </div>
              <div v-if="order.delivered_at" class="flex items-start justify-between gap-3">
                <dt class="text-muted">Delivered</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(order.delivered_at) }}</dd>
              </div>
              <div v-if="order.rejected_at" class="flex items-start justify-between gap-3">
                <dt class="text-muted">Rejected</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(order.rejected_at) }}</dd>
              </div>
              <div v-if="order.cancelled_at" class="flex items-start justify-between gap-3">
                <dt class="text-muted">Cancelled</dt>
                <dd class="text-right font-semibold text-ink">{{ formatDateTime(order.cancelled_at) }}</dd>
              </div>
              <div class="flex items-start justify-between gap-3 border-t border-brand-50 pt-2">
                <dt class="text-muted">Payment</dt>
                <dd class="text-right font-semibold text-ink">{{ order.payment_method_label }}</dd>
              </div>
            </dl>
          </article>
        </aside>
      </div>
    </template>
  </div>
</template>
