<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import {
  ArrowRight,
  CircleAlert,
  ClipboardCheck,
  ImageOff,
  ShoppingBasket,
  Sprout,
  X,
} from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import AppPagination from '@/components/common/AppPagination.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import StatusBadge from '@/components/common/StatusBadge.vue'
import { cancelMyOrder, listMyOrders } from '@/services/order.service'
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
const cancellingId = ref(null)

const emptyCopy = computed(() => {
  switch (activeStatus.value) {
    case 'pending':
      return {
        title: 'No orders awaiting farmers',
        description: 'Orders you place will appear here until the farmer confirms or rejects them.',
      }
    case 'confirmed':
      return {
        title: 'No confirmed orders yet',
        description: 'Orders a farmer confirms will be listed here while they prepare your delivery.',
      }
    case 'delivered':
      return {
        title: 'No delivered orders yet',
        description: 'Orders marked as delivered by the farmer will appear here.',
      }
    case 'rejected':
      return {
        title: 'No rejected orders',
        description: 'If a farmer cannot fulfil an order, it will be listed here with their reason.',
      }
    case 'cancelled':
      return {
        title: 'No cancelled orders',
        description: 'Orders you cancel before delivery will be listed here.',
      }
    default:
      return {
        title: 'You have not placed any orders yet',
        description:
          'Add fresh produce to your cart, place an order, and track each farmer’s confirmation here.',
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
    const { data } = await listMyOrders(params)
    orders.value = data.data ?? []
    meta.value = data.meta ?? null
    page.value = data.meta?.current_page ?? targetPage
    syncQuery()
  } catch (requestError) {
    error.value = getApiError(requestError, 'Unable to load your orders right now.').message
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

function canCancel(order) {
  return order.status === 'pending' || order.status === 'confirmed'
}

function farmerName(order) {
  return order.farmer_profile?.user?.name || 'Farmer'
}

function farmerPlace(order) {
  return locationSummary(order.farmer_profile?.location, { includeState: true })
}

function confirmCancel(order) {
  const wasConfirmed = order.status === 'confirmed'
  confirm.require({
    header: wasConfirmed ? 'Cancel confirmed order?' : 'Cancel order?',
    message: `Cancel order ${order.order_number} for ${formatPrice(order.total_amount)} from ${farmerName(order)}? The reserved stock will be returned to the farmer.`,
    acceptProps: { label: 'Cancel order', severity: 'danger' },
    rejectProps: { label: 'Keep order', severity: 'secondary', outlined: true },
    accept: () => performCancel(order),
  })
}

async function performCancel(order) {
  if (cancellingId.value !== null) return
  cancellingId.value = order.id
  try {
    const response = await cancelMyOrder(order.id)
    toast.add({
      severity: 'success',
      summary: 'Order cancelled',
      detail: response.data.message ?? 'Order cancelled.',
      life: 4000,
    })
    await fetchOrders(page.value)
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to cancel this order right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not cancel order',
      detail: fieldError(apiError.errors, 'status') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 422) await fetchOrders(page.value)
  } finally {
    cancellingId.value = null
  }
}

onMounted(() => fetchOrders(page.value))
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
      <p class="max-w-3xl text-sm leading-relaxed text-muted">
        Track every order you've placed with farmers. You can cancel an order while it is awaiting the farmer
        or after it is confirmed, as long as it hasn't been delivered. Payment is settled directly with the
        farmer — no online payment is involved.
      </p>
      <Button as="router-link" :to="{ name: 'buyer-cart' }" severity="secondary" outlined class="shrink-0">
        <ShoppingBasket :size="16" aria-hidden="true" />
        Open cart
      </Button>
    </div>

    <!-- Status tabs -->
    <div
      class="inline-flex w-fit max-w-full flex-wrap gap-1 rounded-2xl border border-brand-100 bg-white p-1.5 shadow-soft"
      role="tablist"
      aria-label="Order status"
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
            <Skeleton width="12rem" height="1.2rem" />
            <Skeleton width="18rem" height="0.85rem" />
            <Skeleton width="14rem" height="0.85rem" />
          </div>
          <Skeleton width="6rem" height="1.6rem" />
        </div>
        <div class="mt-5 space-y-2 border-t border-brand-50 pt-5">
          <Skeleton width="100%" height="2.5rem" />
          <Skeleton width="100%" height="2.5rem" />
        </div>
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="surface-card">
      <ErrorState title="We couldn't load your orders" :message="error" @retry="fetchOrders(page)" />
    </div>

    <!-- Empty -->
    <div v-else-if="orders.length === 0" class="surface-card">
      <EmptyState :icon="ClipboardCheck" :title="emptyCopy.title" :description="emptyCopy.description">
        <Button v-if="activeStatus" severity="secondary" outlined @click="setStatus('')">
          View all orders
        </Button>
        <Button v-else as="router-link" :to="{ name: 'marketplace' }">
          <ShoppingBasket :size="16" aria-hidden="true" />
          Browse fresh produce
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
          <div class="flex flex-col gap-4 p-5 sm:p-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-bold text-ink">{{ order.order_number }}</h2>
                <StatusBadge :status="orderBadge(order.status)" :label="order.status_label" />
                <StatusBadge
                  :status="paymentStatusBadge(order.payment_status)"
                  :label="order.payment_status_label"
                />
              </div>

              <div class="mt-2 flex flex-col gap-1.5 text-sm text-muted">
                <p class="flex items-start gap-1.5">
                  <Sprout :size="14" class="mt-0.5 shrink-0 text-brand-600" aria-hidden="true" />
                  <span>
                    <span class="font-semibold text-ink">{{ farmerName(order) }}</span>
                    <template v-if="farmerPlace(order)"> · {{ farmerPlace(order) }}</template>
                  </span>
                </p>
                <p class="text-xs">
                  Placed {{ formatDateTime(order.placed_at) }} ·
                  {{ pluralize(order.items_count ?? 0, 'item') }} ·
                  {{ order.payment_method_label }}
                </p>
              </div>
            </div>

            <div class="flex shrink-0 flex-col items-start gap-3 lg:items-end">
              <p class="text-xl font-extrabold tracking-tight text-brand-800">
                {{ formatPrice(order.total_amount) }}
              </p>
              <div class="flex flex-wrap gap-2">
                <Button
                  as="router-link"
                  :to="{ name: 'buyer-order-detail', params: { id: order.id } }"
                  size="small"
                  severity="secondary"
                  outlined
                >
                  View details
                  <ArrowRight :size="14" aria-hidden="true" />
                </Button>
                <Button
                  v-if="canCancel(order)"
                  size="small"
                  severity="danger"
                  outlined
                  :loading="cancellingId === order.id"
                  :disabled="cancellingId !== null"
                  @click="confirmCancel(order)"
                >
                  <X v-if="cancellingId !== order.id" :size="14" aria-hidden="true" />
                  Cancel order
                </Button>
              </div>
            </div>
          </div>

          <div
            v-if="order.status === 'rejected' && order.rejection_reason"
            class="mx-5 mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:mx-6 sm:mb-6"
          >
            <p class="flex items-center gap-1.5 font-semibold">
              <CircleAlert :size="15" aria-hidden="true" />
              Reason shared by the farmer
            </p>
            <p class="mt-1 whitespace-pre-line leading-relaxed">{{ order.rejection_reason }}</p>
          </div>

          <div class="border-t border-brand-50 p-5 sm:p-6">
            <ul class="grid gap-3 sm:grid-cols-2">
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
          </div>
        </article>
      </div>

      <div v-if="meta && meta.last_page > 1" class="surface-card overflow-hidden">
        <AppPagination :meta="meta" unit="orders" @change="changePage" />
      </div>
    </template>
  </div>
</template>
