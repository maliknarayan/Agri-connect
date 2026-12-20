<script setup>
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import { ArrowRight, CircleAlert, ClipboardCheck, ShoppingBasket, Trash2 } from '@lucide/vue'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import CartItemCard from '@/components/cart/CartItemCard.vue'
import EmptyState from '@/components/common/EmptyState.vue'
import ErrorState from '@/components/common/ErrorState.vue'
import { useCartStore } from '@/stores/cart'
import { fieldError, getApiError } from '@/utils/errors'
import { formatPrice, pluralize } from '@/utils/format'

const cart = useCartStore()
const toast = useToast()
const confirm = useConfirm()

const updatingId = ref(null)
const removingId = ref(null)
const clearing = ref(false)

const busy = computed(() => updatingId.value !== null || removingId.value !== null || clearing.value)
const showSkeleton = computed(() => cart.loading && !cart.initialized)
const summary = computed(() => cart.summary)

onMounted(() => {
  cart.fetchCart({ force: true })
})

async function refreshCart() {
  await cart.fetchCart({ force: true })
}

async function handleUpdate(item, quantity) {
  if (updatingId.value !== null || removingId.value !== null) return
  updatingId.value = item.id
  try {
    const response = await cart.updateItem(item.id, quantity)
    toast.add({
      severity: 'success',
      summary: 'Cart updated',
      detail: response.message ?? 'Quantity updated.',
      life: 2500,
    })
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to update this item right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not update cart',
      detail: fieldError(apiError.errors, 'quantity') || apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 422) await refreshCart()
  } finally {
    updatingId.value = null
  }
}

function handleRemove(item) {
  confirm.require({
    header: 'Remove item from cart?',
    message: `Remove "${item.listing?.title ?? 'this produce'}" from your cart?`,
    acceptProps: { label: 'Remove item', severity: 'danger' },
    rejectProps: { label: 'Keep item', severity: 'secondary', outlined: true },
    accept: () => performRemove(item),
  })
}

async function performRemove(item) {
  if (busy.value) return
  removingId.value = item.id
  try {
    const response = await cart.removeItem(item.id)
    toast.add({
      severity: 'success',
      summary: 'Item removed',
      detail: response.message ?? 'Item removed from cart.',
      life: 3000,
    })
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to remove this item right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not remove item',
      detail: apiError.message,
      life: 4500,
    })
    if (apiError.status === 404 || apiError.status === 422) await refreshCart()
  } finally {
    removingId.value = null
  }
}

function handleClear() {
  confirm.require({
    header: 'Clear your cart?',
    message: `Remove all ${summary.value.line_count} ${summary.value.line_count === 1 ? 'item' : 'items'} from your cart? This cannot be undone.`,
    acceptProps: { label: 'Clear cart', severity: 'danger' },
    rejectProps: { label: 'Keep items', severity: 'secondary', outlined: true },
    accept: () => performClear(),
  })
}

async function performClear() {
  if (busy.value) return
  clearing.value = true
  try {
    const response = await cart.clear()
    toast.add({
      severity: 'success',
      summary: 'Cart cleared',
      detail: response.message ?? 'All items were removed from your cart.',
      life: 3000,
    })
  } catch (requestError) {
    const apiError = getApiError(requestError, 'Unable to clear your cart right now.')
    toast.add({
      severity: 'error',
      summary: 'Could not clear cart',
      detail: apiError.message,
      life: 4500,
    })
  } finally {
    clearing.value = false
  }
}
</script>

<template>
  <div class="space-y-5">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
      <p class="max-w-3xl text-sm leading-relaxed text-muted">
        Review the produce you've added. Orders are sent to each farmer for confirmation and paid directly
        — cash on delivery or on pickup. AgriConnect does not collect online payments.
      </p>
      <Button as="router-link" :to="{ name: 'marketplace' }" severity="secondary" outlined class="shrink-0">
        <ShoppingBasket :size="16" aria-hidden="true" />
        Continue shopping
      </Button>
    </div>

    <div
      v-if="!showSkeleton && !cart.error && cart.items.length > 0 && summary.has_unavailable_items"
      class="flex items-start gap-2.5 rounded-2xl border border-harvest-200 bg-harvest-50 px-4 py-3.5 text-sm text-harvest-900"
      role="alert"
    >
      <CircleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
      <span>
        Some items in your cart are unavailable or exceed the current stock. Update or remove them before
        proceeding to checkout.
      </span>
    </div>

    <!-- Loading -->
    <div v-if="showSkeleton" class="grid gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:items-start">
      <div class="space-y-4">
        <div v-for="n in 2" :key="n" class="surface-card p-5">
          <div class="flex gap-4">
            <Skeleton width="5rem" height="5rem" border-radius="0.9rem" />
            <div class="flex-1 space-y-2">
              <Skeleton width="40%" height="1.1rem" />
              <Skeleton width="60%" height="0.85rem" />
              <Skeleton width="50%" height="2.4rem" class="mt-4" />
            </div>
          </div>
        </div>
      </div>
      <div class="surface-card p-5 sm:p-6">
        <Skeleton width="45%" height="1.1rem" />
        <Skeleton width="100%" height="6rem" class="mt-4" />
        <Skeleton width="100%" height="2.6rem" class="mt-5" />
      </div>
    </div>

    <!-- Error -->
    <div v-else-if="cart.error" class="surface-card">
      <ErrorState title="We couldn't load your cart" :message="cart.error" @retry="refreshCart" />
    </div>

    <!-- Empty -->
    <div v-else-if="cart.items.length === 0" class="surface-card">
      <EmptyState
        :icon="ShoppingBasket"
        title="Your cart is empty"
        description="Browse the marketplace and add fresh produce from verified farmers. Your items will wait here until you check out."
      >
        <div class="flex flex-wrap justify-center gap-2.5">
          <Button as="router-link" :to="{ name: 'marketplace' }">
            <ShoppingBasket :size="16" aria-hidden="true" />
            Browse fresh produce
          </Button>
          <Button as="router-link" :to="{ name: 'buyer-orders' }" severity="secondary" outlined>
            <ClipboardCheck :size="16" aria-hidden="true" />
            View my orders
          </Button>
        </div>
      </EmptyState>
    </div>

    <!-- Cart -->
    <div v-else class="grid gap-5 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:items-start">
      <div class="space-y-4">
        <CartItemCard
          v-for="item in cart.items"
          :key="item.id"
          :item="item"
          :updating="updatingId === item.id"
          :removing="removingId === item.id"
          @update="handleUpdate"
          @remove="handleRemove"
        />
      </div>

      <aside class="space-y-4 lg:sticky lg:top-24">
        <article class="surface-card p-5 sm:p-6">
          <h2 class="text-base font-bold text-ink">Order summary</h2>

          <dl class="mt-4 space-y-2.5 text-sm">
            <div class="flex items-center justify-between gap-3">
              <dt class="text-muted">Items</dt>
              <dd class="font-semibold text-ink">{{ pluralize(summary.line_count, 'item') }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3">
              <dt class="text-muted">Farmers</dt>
              <dd class="font-semibold text-ink">{{ pluralize(summary.farmer_count, 'farmer') }}</dd>
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-brand-50 pt-3">
              <dt class="text-base font-bold text-ink">Subtotal</dt>
              <dd class="text-xl font-extrabold tracking-tight text-brand-800">
                {{ formatPrice(summary.subtotal) }}
              </dd>
            </div>
          </dl>

          <p class="mt-4 rounded-xl bg-cream px-3.5 py-3 text-xs leading-relaxed text-muted ring-1 ring-inset ring-brand-100/70">
            <template v-if="summary.farmer_count > 1">
              Your cart has produce from {{ summary.farmer_count }} farmers, so checkout will create
              {{ summary.farmer_count }} separate orders — one per farmer.
            </template>
            <template v-else>
              Checkout sends one order to the farmer for confirmation.
            </template>
            Payment is made directly to the farmer — no online payment is collected on AgriConnect.
          </p>

          <div class="mt-5 space-y-2.5">
            <Button
              v-if="cart.canCheckout"
              as="router-link"
              :to="{ name: 'buyer-checkout' }"
              class="w-full"
            >
              Proceed to checkout
              <ArrowRight :size="16" aria-hidden="true" />
            </Button>
            <Button v-else disabled class="w-full">
              Proceed to checkout
              <ArrowRight :size="16" aria-hidden="true" />
            </Button>
            <p v-if="!cart.canCheckout" class="text-xs leading-relaxed text-harvest-700">
              Update or remove the unavailable items in your cart to continue to checkout.
            </p>

            <Button
              severity="secondary"
              outlined
              class="w-full"
              :loading="clearing"
              :disabled="busy"
              @click="handleClear"
            >
              <Trash2 v-if="!clearing" :size="15" aria-hidden="true" />
              Clear cart
            </Button>
          </div>
        </article>

        <RouterLink
          :to="{ name: 'buyer-orders' }"
          class="surface-card group flex items-center gap-4 p-5 transition hover:-translate-y-0.5 hover:shadow-lift"
        >
          <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700">
            <ClipboardCheck :size="20" aria-hidden="true" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-bold text-ink group-hover:text-brand-700">My orders</span>
            <span class="mt-0.5 block text-xs text-muted">Track order status and cancel pending orders</span>
          </span>
          <ArrowRight :size="17" class="shrink-0 text-brand-600 transition group-hover:translate-x-0.5" aria-hidden="true" />
        </RouterLink>
      </aside>
    </div>
  </div>
</template>
