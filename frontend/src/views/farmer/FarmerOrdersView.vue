<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  BadgeCheck,
  CircleAlert,
  CircleCheck,
  ClipboardCheck,
  Clock3,
  ImageOff,
  MapPin,
  Package,
  UserRound,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import Skeleton from 'primevue/skeleton'
import Textarea from 'primevue/textarea'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import {
  confirmIncomingOrder,
  deliverIncomingOrder,
  listIncomingOrders,
  rejectIncomingOrder,
} from '@/services/order.service'
import { ORDER_STATUSES } from '@/utils/constants'
import { fieldError, getApiError } from '@/utils/errors'
import {
  formatDateTime,
  formatPrice,
  formatQuantity,
  locationSummary,
  orderBadge,
  paymentStatusBadge,
  pluralize,
} from '@/utils/format'

const PER_PAGE = 10

const TABS = [
  { value: '', label: 'All orders' },
  ...ORDER_STATUSES.map((status) => ({ value: status.value, label: status.label })),
]

const route = useRoute()
const router = useRouter()
const toast = useToast()
const confirm = useConfirm()

const activeStatus = ref(
  ORDER_STATUSES.some((status) => status.value === route.query.status) ? String(route.query.status) : '',
)
const page = ref(Number(route.query.page) > 0 ? Number(route.query.page) : 1)

const orders = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const actionId = ref(null)

const rejectDialogOpen = ref(false)
const rejectTarget = ref(null)
const rejectReason = ref('')
const rejectErrors = ref({})
const rejectGeneralError = ref('')
const rejecting = ref(false)

const busy = computed(() => actionId.value !== null || rejecting.value)
const rejectTargetLabel = computed(() =>
  rejectTarget.value ? `${rejectTarget.value.order_number} from ${buyerName(rejectTarget.value)}` : 'this order',
)

const emptyCopy = computed(() => {
  switch (activeStatus.value) {
    case 'pending':
      return {
        title: 'No orders awaiting your response',
        description: 'New produce orders from buyers will appear here for you to confirm or reject.',
      }
    case 'confirmed':
      return {
        title: 'No confirmed orders to deliver',
        description: 'Orders you confirm will appear here until you mark them as delivered.',
      }
    case 'delivered':
      return {
        title: 'No delivered orders yet',
        description: 'Orders you mark as delivered will be listed here with payment recorded.',
      }
    case 'rejected':
      return {
        title: 'No rejected orders',
        description: 'Orders you decline with a reason will be listed here; reserved stock is returned automatically.',
      }
    case 'cancelled':
      return {
        title: 'No cancelled orders',
        description: 'Orders cancelled by buyers before delivery will be listed here.',
      }
    default:
      return {
        title: 'No incoming produce orders yet',
        description:
          'When a buyer places an order for your approved produce, it will appear here for you to confirm, reject or mark as delivered.',
      }
  }
})

function syncQuery() {
  const query = {}
  if (activeStatus.value) query.status = activeStatus.value
  if (page.value > 1) query.page = String(page.value)
  router.replace({ query }).catch(() => {})
}

async function fetchOrders(targetPage = 1) {
  loading.value = true
  error.value = ''
  try {
    const params = { page: targetPage, per_page: PER_PAGE }
    if (activeStatus.value) params.status = activeStatus.value
    const { data } = await listIncomingOrders(params)
    orders.value = data.data ?? []
    meta.value = data.meta ?? null
    page.value = data.meta?.current_page ?? targetPage
    syncQuery()
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load incoming orders right now.').message
    orders.value = []
    meta.value = null
  } finally {
    loading.value = false
  }
}

function setStatus(next) {
  if (next === activeStatus.value) return
  activeStatus.value = next
  fetchOrders(1)
}

function changePage(nextPage) {
  fetchOrders(nextPage)
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function buyerName(order) {
  return order.buyer?.name || 'Buyer'
}

function buyerContact(order) {
  return [order.buyer?.email, order.buyer?.mobile_number ? `+91 ${order.buyer.mobile_number}` : null]
    .filter(Boolean)
    .join(' · ')
}

function deliveryPlace(order) {
  return locationSummary(order.delivery_location, { includeState: true })
}

function confirmOrder(order) {
  confirm.require({
    header: 'Confirm this order?',
    message: `Confirm order ${order.order_number} from ${buyerName(order)} for ${formatPrice(order.total_amount)}? Stock is already reserved — confirming tells the buyer you will fulfil it.`,
    acceptProps: { label: 'Confirm order' },
    rejectProps: { label: 'Not yet', severity: 'secondary', outlined: true },
    accept: () => performConfirm(order),
  })
}

async function performConfirm(order) {
  if (busy.value) return
  actionId.value = order.id
  try {
    const response = await confirmIncomingOrder(order.id)
    toast.add({
      severity: 'success',
      summary: 'Order confirmed',
      detail: response.data.message ?? 'The buyer can see that you will fulfil this order.',
      life: 3500,
    })
    await fetchOrders(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to confirm this order right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not confirm order',
      detail: fieldError(apiError.errors, 'status') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 422) await fetchOrders(page.value)
  } finally {
    actionId.value = null
  }
}

function openReject(order) {
  rejectTarget.value = order
  rejectReason.value = ''
  rejectErrors.value = {}
  rejectGeneralError.value = ''
  rejectDialogOpen.value = true
}

async function submitReject() {
  if (rejecting.value || !rejectTarget.value) return
  rejectErrors.value = {}
  rejectGeneralError.value = ''

  const reason = rejectReason.value.trim()
  if (reason.length < 5) {
    rejectErrors.value = { reason: ['Please share a clear reason (at least 5 characters).'] }
    return
  }

  rejecting.value = true
  try {
    const response = await rejectIncomingOrder(rejectTarget.value.id, reason)
    const orderNumber = rejectTarget.value.order_number
    rejectDialogOpen.value = false
    toast.add({
      severity: 'success',
      summary: 'Order rejected',
      detail: response.data.message ?? `Order ${orderNumber} was rejected and stock returned.`,
      life: 4000,
    })
    await fetchOrders(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to reject this order right now.')
    rejectErrors.value = apiError.errors
    const statusMessage = fieldError(apiError.errors, 'status')
    if (statusMessage) {
      rejectGeneralError.value = statusMessage
    } else if (apiError.status !== 422 || Object.keys(apiError.errors).length === 0) {
      rejectGeneralError.value = apiError.message
    }
    if (apiError.status === 404) {
      rejectDialogOpen.value = false
      await fetchOrders(page.value)
    }
  } finally {
    rejecting.value = false
  }
}

function confirmDeliver(order) {
  confirm.require({
    header: 'Mark order as delivered?',
    message: `Mark order ${order.order_number} from ${buyerName(order)} as delivered? This records the payment as collected (${order.payment_method_label}) and completes the order.`,
    acceptProps: { label: 'Mark delivered' },
    rejectProps: { label: 'Cancel', severity: 'secondary', outlined: true },
    accept: () => performDeliver(order),
  })
}

async function performDeliver(order) {
  if (busy.value) return
  actionId.value = order.id
  try {
    const response = await deliverIncomingOrder(order.id)
    toast.add({
      severity: 'success',
      summary: 'Order delivered',
      detail: response.data.message ?? 'The order was marked as delivered and payment recorded.',
      life: 3500,
    })
    await fetchOrders(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to mark this order as delivered right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not mark order delivered',
      detail: fieldError(apiError.errors, 'status') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 422) await fetchOrders(page.value)
  } finally {
    actionId.value = null
  }
}

onMounted(() => fetchOrders(page.value))
</script>

<template>
  <div class="space-y-5">
    <p class="max-w-4xl text-sm leading-relaxed text-muted">
      Review produce orders placed by buyers. Stock is reserved when a buyer checks out — confirm an order to
      let them know you'll fulfil it, reject with a reason if you can't (stock returns to your listing
      automatically), and mark a confirmed order as delivered once the produce is handed over and cash is
      collected. No online payments are involved.
    </p>

    <!-- Status tabs -->
    <div
      class="inline-flex w-fit max-w-full flex-wrap gap-1 rounded-2xl border border-brand-100 bg-white p-1.5 shadow-soft"
      role="tablist"
      aria-label="Incoming order status"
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

    <p v-if="!loading && !error && meta?.total" class="text-sm font-medium text-muted" aria-live="polite">
      Showing <span class="font-bold text-ink">{{ meta.from }}–{{ meta.to }}</span> of
      <span class="font-bold text-ink">{{ meta.total }}</span>
      {{ meta.total === 1 ? 'order' : 'orders' }}
    </p>

    <!-- Loading -->
    <div v-if="loading" class="space-y-4">
      <div v-for="n in 2" :key="n" class="surface-card p-5 sm:p-6">
        <div class="flex items-start justify-between gap-4">
          <div class="flex-1 space-y-2">
            <Skeleton width="14rem" height="1.2rem" />
            <Skeleton width="20rem" height="0.85rem" />
            <Skeleton width="16rem" height="0.85rem" />
          </div>
          <Skeleton width="8rem" height="2.2rem" />
        </div>
        <div class="mt-5 grid gap-4 border-t border-brand-50 pt-5 sm:grid-cols-2">
          <Skeleton width="100%" height="5rem" />
          <Skeleton width="100%" height="5rem" />
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load incoming orders" :message="error" @retry="fetchOrders(page)" />
    </div>

    <!-- Empty -->
    <div v-else-if="orders.length === 0" class="surface-card">
      <EmptyState :icon="ClipboardCheck" :title="emptyCopy.title" :description="emptyCopy.description">
        <Button v-if="activeStatus" severity="secondary" outlined @click="setStatus('')">
          View all orders
        </Button>
      </EmptyState>
    </div>

    <!-- Orders -->
    <template v-else>
      <div class="space-y-4">
        <article
          v-for="order in orders"
          :key="order.id"
          class="surface-card overflow-hidden"
          :aria-label="`Order ${order.order_number}`"
        >
          <!-- Header -->
          <div class="flex flex-col gap-4 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex min-w-0 items-start gap-4">
              <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-inset ring-brand-100">
                <UserRound :size="24" aria-hidden="true" />
              </span>

              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <h2 class="text-lg font-bold text-ink">{{ buyerName(order) }}</h2>
                  <StatusBadge :status="orderBadge(order.status)" :label="order.status_label" />
                  <StatusBadge
                    :status="paymentStatusBadge(order.payment_status)"
                    :label="order.payment_status_label"
                  />
                </div>

                <div class="mt-2 flex flex-col gap-1.5 text-sm text-muted">
                  <p class="font-semibold text-brand-800">
                    {{ order.order_number }}
                    <span class="font-normal text-muted"> · {{ formatPrice(order.total_amount) }}</span>
                  </p>
                  <p v-if="buyerContact(order)">{{ buyerContact(order) }}</p>
                  <p class="flex items-start gap-1.5">
                    <MapPin :size="14" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                    <span>{{ deliveryPlace(order) || 'Delivery location not specified' }}</span>
                  </p>
                  <p class="text-xs">
                    Placed {{ formatDateTime(order.placed_at) }} · {{ order.payment_method_label }} ·
                    {{ pluralize(order.items_count ?? 0, 'item') }}
                  </p>
                </div>
              </div>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2.5">
              <template v-if="order.status === 'pending'">
                <Button
                  size="small"
                  :loading="actionId === order.id"
                  :disabled="busy"
                  @click="confirmOrder(order)"
                >
                  <BadgeCheck v-if="actionId !== order.id" :size="15" aria-hidden="true" />
                  Confirm order
                </Button>
                <Button
                  size="small"
                  severity="danger"
                  outlined
                  :disabled="busy"
                  @click="openReject(order)"
                >
                  <X :size="15" aria-hidden="true" />
                  Reject
                </Button>
              </template>
              <template v-else-if="order.status === 'confirmed'">
                <Button
                  size="small"
                  :loading="actionId === order.id"
                  :disabled="busy"
                  @click="confirmDeliver(order)"
                >
                  <CircleCheck v-if="actionId !== order.id" :size="15" aria-hidden="true" />
                  Mark delivered
                </Button>
              </template>
            </div>
          </div>

          <!-- Rejection reason -->
          <div
            v-if="order.status === 'rejected'"
            class="mx-5 mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:mx-6 sm:mb-6"
          >
            <p class="flex items-center gap-1.5 font-semibold">
              <CircleAlert :size="15" aria-hidden="true" />
              Reason you shared with the buyer
            </p>
            <p class="mt-1 whitespace-pre-line leading-relaxed">{{ order.rejection_reason || 'No reason recorded.' }}</p>
          </div>

          <!-- Details -->
          <div class="grid gap-5 border-t border-brand-50 p-5 sm:p-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)]">
            <div>
              <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                <Package :size="16" class="text-brand-600" aria-hidden="true" />
                Items ordered
              </h3>
              <ul class="mt-3 space-y-2.5">
                <li
                  v-for="item in order.items ?? []"
                  :key="item.id"
                  class="flex items-center gap-3 rounded-xl bg-cream px-3.5 py-2.5 ring-1 ring-inset ring-brand-100/70"
                >
                  <span class="grid h-11 w-11 shrink-0 place-items-center overflow-hidden rounded-lg bg-white text-brand-500 ring-1 ring-inset ring-brand-100">
                    <img
                      v-if="item.image_url"
                      :src="item.image_url"
                      :alt="`${item.title} photograph`"
                      class="h-full w-full object-cover"
                      loading="lazy"
                    />
                    <ImageOff v-else :size="17" aria-hidden="true" />
                  </span>
                  <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-ink">{{ item.title }}</p>
                    <p class="mt-0.5 text-xs text-muted">
                      {{ formatQuantity(item.quantity) }} {{ item.unit }} × {{ formatPrice(item.unit_price) }}
                    </p>
                  </div>
                  <span class="shrink-0 text-sm font-bold text-ink">{{ formatPrice(item.line_total) }}</span>
                </li>
              </ul>

              <dl class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-brand-50/70 px-3.5 py-2.5 ring-1 ring-inset ring-brand-100">
                <dt class="text-sm font-bold text-ink">Order total</dt>
                <dd class="text-base font-extrabold text-brand-800">{{ formatPrice(order.total_amount) }}</dd>
              </dl>

              <div
                v-if="order.notes"
                class="mt-4 rounded-xl border border-brand-100 bg-brand-50/50 px-4 py-3 text-sm text-ink"
              >
                <p class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-muted">
                  <Clock3 :size="12" aria-hidden="true" />
                  Buyer's notes
                </p>
                <p class="mt-1 whitespace-pre-line leading-relaxed">{{ order.notes }}</p>
              </div>
            </div>

            <div>
              <h3 class="flex items-center gap-2 text-sm font-bold text-ink">
                <MapPin :size="16" class="text-brand-600" aria-hidden="true" />
                Delivery details
              </h3>
              <dl class="mt-3 space-y-2.5 rounded-xl bg-cream px-4 py-3.5 text-sm ring-1 ring-inset ring-brand-100/70">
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
                <div v-if="deliveryPlace(order)">
                  <dt class="text-xs font-bold uppercase tracking-wider text-muted">Location</dt>
                  <dd class="mt-0.5 text-ink">{{ deliveryPlace(order) }}</dd>
                </div>
              </dl>

              <dl class="mt-3 space-y-1.5 text-xs text-muted">
                <div class="flex justify-between gap-3">
                  <dt>Payment method</dt>
                  <dd class="font-semibold text-ink">{{ order.payment_method_label }}</dd>
                </div>
                <div v-if="order.confirmed_at" class="flex justify-between gap-3">
                  <dt>Confirmed</dt>
                  <dd class="font-semibold text-ink">{{ formatDateTime(order.confirmed_at) }}</dd>
                </div>
                <div v-if="order.delivered_at" class="flex justify-between gap-3">
                  <dt>Delivered</dt>
                  <dd class="font-semibold text-ink">{{ formatDateTime(order.delivered_at) }}</dd>
                </div>
                <div v-if="order.cancelled_at" class="flex justify-between gap-3">
                  <dt>Cancelled by buyer</dt>
                  <dd class="font-semibold text-ink">{{ formatDateTime(order.cancelled_at) }}</dd>
                </div>
              </dl>
            </div>
          </div>
        </article>
      </div>

      <div v-if="meta && meta.last_page > 1" class="surface-card overflow-hidden">
        <AppPagination :meta="meta" unit="orders" @change="changePage" />
      </div>
    </template>

    <!-- Reject dialog -->
    <Dialog
      v-model:visible="rejectDialogOpen"
      modal
      :draggable="false"
      :closable="!rejecting"
      header="Reject order"
      :style="{ width: 'min(32rem, 94vw)' }"
    >
      <form id="reject-order-form" class="space-y-4 py-1" novalidate @submit.prevent="submitReject">
        <p class="text-sm leading-relaxed text-muted">
          Tell the buyer why order
          <strong class="font-semibold text-ink">{{ rejectTargetLabel }}</strong>
          can't be fulfilled. The reason is shown to the buyer and the reserved stock returns to your listing.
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
          <label for="reject-order-reason" class="field-label">
            Reason for rejection <span class="text-red-600" aria-hidden="true">*</span>
          </label>
          <Textarea
            id="reject-order-reason"
            v-model="rejectReason"
            rows="4"
            auto-resize
            maxlength="500"
            placeholder="e.g. The produce was damaged by rain and is not fit for delivery."
            :invalid="Boolean(fieldError(rejectErrors, 'reason'))"
            :aria-invalid="Boolean(fieldError(rejectErrors, 'reason')) || undefined"
          />
          <div class="mt-1 flex items-start justify-between gap-3">
            <p v-if="fieldError(rejectErrors, 'reason')" class="field-error" role="alert">
              {{ fieldError(rejectErrors, 'reason') }}
            </p>
            <p v-else class="field-hint">At least 5 characters. The buyer will see this reason.</p>
            <span class="shrink-0 text-xs text-muted">{{ rejectReason.length }}/500</span>
          </div>
        </div>
      </form>

      <template #footer>
        <div class="flex justify-end gap-2.5">
          <Button severity="secondary" outlined :disabled="rejecting" @click="rejectDialogOpen = false">
            Cancel
          </Button>
          <Button type="submit" form="reject-order-form" severity="danger" :loading="rejecting" :disabled="rejecting">
            {{ rejecting ? 'Rejecting…' : 'Reject order' }}
          </Button>
        </div>
      </template>
    </Dialog>
  </div>
</template>
