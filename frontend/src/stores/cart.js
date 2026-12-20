import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import * as cartService from '@/services/cart.service'
import { getApiError } from '@/utils/errors'

const EMPTY_SUMMARY = {
  line_count: 0,
  available_line_count: 0,
  total_quantity: 0,
  subtotal: 0,
  farmer_count: 0,
  has_unavailable_items: false,
}

/**
 * Server-side buyer cart. Every mutating request returns the full cart payload
 * so items, summary totals and the header badge stay in sync.
 */
export const useCartStore = defineStore('cart', () => {
  const items = ref([])
  const summary = ref({ ...EMPTY_SUMMARY })
  const loading = ref(false)
  const initialized = ref(false)
  const error = ref('')
  let fetchPromise = null

  const count = computed(() => Number(summary.value.line_count ?? 0))
  const availableCount = computed(() => Number(summary.value.available_line_count ?? 0))
  const isEmpty = computed(() => items.value.length === 0)
  const canCheckout = computed(
    () => items.value.length > 0 && !summary.value.has_unavailable_items && availableCount.value > 0,
  )

  function applyCart(cart) {
    items.value = Array.isArray(cart?.items) ? cart.items : []
    summary.value = { ...EMPTY_SUMMARY, ...(cart?.summary ?? {}) }
    initialized.value = true
    error.value = ''
  }

  function reset() {
    items.value = []
    summary.value = { ...EMPTY_SUMMARY }
    loading.value = false
    initialized.value = false
    error.value = ''
    fetchPromise = null
  }

  async function fetchCart({ force = false } = {}) {
    if (initialized.value && !force) return
    if (fetchPromise) return fetchPromise

    loading.value = true
    error.value = ''

    fetchPromise = (async () => {
      try {
        const { data } = await cartService.getCart()
        applyCart(data.data)
      } catch (requestError) {
        const apiError = getApiError(requestError, 'Unable to load your cart right now.')
        if (apiError.status === 401 || apiError.status === 403) {
          reset()
        } else {
          error.value = apiError.message
        }
      } finally {
        loading.value = false
        fetchPromise = null
      }
    })()

    return fetchPromise
  }

  async function addItem(produceListingId, quantity) {
    const { data } = await cartService.addCartItem(produceListingId, quantity)
    applyCart(data.data)
    return data
  }

  async function updateItem(itemId, quantity) {
    const { data } = await cartService.updateCartItem(itemId, quantity)
    applyCart(data.data)
    return data
  }

  async function removeItem(itemId) {
    const { data } = await cartService.removeCartItem(itemId)
    applyCart(data.data)
    return data
  }

  async function clear() {
    const { data } = await cartService.clearCart()
    applyCart(data.data)
    return data
  }

  return {
    items,
    summary,
    loading,
    initialized,
    error,
    count,
    availableCount,
    isEmpty,
    canCheckout,
    fetchCart,
    addItem,
    updateItem,
    removeItem,
    clear,
    reset,
  }
})
