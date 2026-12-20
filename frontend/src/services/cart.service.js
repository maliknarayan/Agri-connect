import api from './api'

export function getCart() {
  return api.get('/buyer/cart')
}

export function addCartItem(produceListingId, quantity) {
  return api.post('/buyer/cart/items', {
    produce_listing_id: produceListingId,
    quantity,
  })
}

export function updateCartItem(itemId, quantity) {
  return api.put(`/buyer/cart/items/${itemId}`, { quantity })
}

export function removeCartItem(itemId) {
  return api.delete(`/buyer/cart/items/${itemId}`)
}

export function clearCart() {
  return api.delete('/buyer/cart')
}
