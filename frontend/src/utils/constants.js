export const FARMING_TYPES = [
  { value: 'conventional', label: 'Conventional farming' },
  { value: 'organic', label: 'Organic farming' },
  { value: 'natural', label: 'Natural farming' },
  { value: 'mixed', label: 'Mixed farming' },
]

export const LAND_UNITS = [
  { value: 'acre', label: 'Acre' },
  { value: 'hectare', label: 'Hectare' },
  { value: 'guntha', label: 'Guntha' },
]

export const IRRIGATION_TYPES = [
  { value: 'drip', label: 'Drip irrigation' },
  { value: 'sprinkler', label: 'Sprinkler' },
  { value: 'rainfed', label: 'Rainfed' },
  { value: 'canal', label: 'Canal' },
  { value: 'borewell', label: 'Borewell' },
  { value: 'other', label: 'Other' },
]

export const BUYER_TYPES = [
  { value: 'household', label: 'Household / Individual' },
  { value: 'retailer', label: 'Retailer' },
  { value: 'wholesaler', label: 'Wholesaler' },
  { value: 'hotel_restaurant', label: 'Hotel / Restaurant' },
  { value: 'institution', label: 'Institution / Bulk buyer' },
  { value: 'other', label: 'Other' },
]

export const CROP_SUGGESTIONS = [
  'Banana',
  'Mango',
  'Grapes',
  'Tomato',
  'Onion',
  'Sugarcane',
  'Cotton',
  'Soybean',
  'Wheat',
  'Rice',
  'Jowar',
  'Bajra',
  'Maize',
  'Gram',
  'Tur',
  'Groundnut',
  'Potato',
  'Chilli',
  'Brinjal',
  'Okra',
  'Cucumber',
  'Watermelon',
  'Muskmelon',
  'Papaya',
  'Guava',
  'Pomegranate',
  'Orange',
  'Sweet Lime',
  'Lemon',
  'Custard Apple',
  'Strawberry',
  'Cashew',
  'Coconut',
  'Areca Nut',
  'Turmeric',
  'Ginger',
  'Garlic',
  'Coriander',
  'Fenugreek',
  'Spinach',
  'Milk',
  'Flowers',
]

export const ROLE_LABELS = {
  super_admin: 'Super Admin',
  farmer: 'Farmer',
  buyer: 'Buyer',
  equipment_owner: 'Equipment Owner',
}

export const VERIFICATION_LABELS = {
  pending: 'Pending review',
  approved: 'Verified',
  rejected: 'Rejected',
}

export const ACTIVITY_ACTIONS = [
  { value: 'admin.login', label: 'Admin sign-in' },
  { value: 'farmer.registered', label: 'Farmer registered' },
  { value: 'buyer.registered', label: 'Buyer registered' },
  { value: 'admin.farmer_approved', label: 'Farmer approved' },
  { value: 'admin.farmer_rejected', label: 'Farmer rejected' },
  { value: 'admin.user_activated', label: 'User activated' },
  { value: 'admin.user_deactivated', label: 'User deactivated' },
  { value: 'farm.created', label: 'Farm created' },
  { value: 'farm.updated', label: 'Farm updated' },
  { value: 'farm.deleted', label: 'Farm deleted' },
  { value: 'produce.created', label: 'Produce listing created' },
  { value: 'produce.updated', label: 'Produce listing updated' },
  { value: 'produce.resubmitted', label: 'Produce listing resubmitted' },
  { value: 'produce.deleted', label: 'Produce listing deleted' },
  { value: 'admin.produce_approved', label: 'Produce listing approved' },
  { value: 'admin.produce_rejected', label: 'Produce listing rejected' },
  { value: 'equipment_owner.registered', label: 'Equipment owner registered' },
  { value: 'equipment.created', label: 'Equipment listing created' },
  { value: 'equipment.updated', label: 'Equipment listing updated' },
  { value: 'equipment.resubmitted', label: 'Equipment listing resubmitted' },
  { value: 'equipment.deleted', label: 'Equipment listing deleted' },
  { value: 'rental.requested', label: 'Equipment rental requested' },
  { value: 'rental.approved', label: 'Equipment rental approved' },
  { value: 'rental.rejected', label: 'Equipment rental rejected' },
  { value: 'rental.completed', label: 'Equipment rental completed' },
  { value: 'rental.cancelled', label: 'Equipment rental cancelled' },
  { value: 'admin.equipment_approved', label: 'Equipment listing approved' },
  { value: 'admin.equipment_rejected', label: 'Equipment listing rejected' },
  { value: 'order.placed', label: 'Order placed' },
  { value: 'order.confirmed', label: 'Order confirmed' },
  { value: 'order.rejected', label: 'Order rejected' },
  { value: 'order.delivered', label: 'Order delivered' },
  { value: 'order.cancelled', label: 'Order cancelled' },
  { value: 'auth.password_reset', label: 'Password reset' },
]

export const ACTION_LABELS = Object.fromEntries(ACTIVITY_ACTIONS.map((item) => [item.value, item.label]))

export const MAX_FARM_IMAGES = 5
export const MAX_IMAGE_BYTES = 4 * 1024 * 1024
export const FARM_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']

export const PRODUCE_UNITS = [
  { value: 'kg', label: 'Kilogram (kg)', short: 'kg' },
  { value: 'quintal', label: 'Quintal (100 kg)', short: 'quintal' },
  { value: 'tonne', label: 'Tonne (1,000 kg)', short: 'tonne' },
  { value: 'dozen', label: 'Dozen', short: 'dozen' },
  { value: 'piece', label: 'Piece', short: 'piece' },
  { value: 'bunch', label: 'Bunch', short: 'bunch' },
  { value: 'litre', label: 'Litre', short: 'litre' },
  { value: 'bag', label: 'Bag', short: 'bag' },
]

export const LISTING_STATUSES = [
  { value: 'pending', label: 'Pending review' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
]

export const MAX_PRODUCE_IMAGES = 5
export const PRODUCE_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']

export const MAX_EQUIPMENT_IMAGES = 5
export const EQUIPMENT_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']

export const EQUIPMENT_BOOKING_STATUSES = [
  { value: 'requested', label: 'Awaiting response', badge: 'info' },
  { value: 'approved', label: 'Approved', badge: 'approved' },
  { value: 'rejected', label: 'Rejected', badge: 'rejected' },
  { value: 'completed', label: 'Completed', badge: 'active' },
  { value: 'cancelled', label: 'Cancelled', badge: 'neutral' },
]

export const PAYMENT_METHODS = [
  {
    value: 'cash_on_delivery',
    label: 'Cash on delivery',
    description: 'Pay the farmer in cash when the produce is delivered to you.',
  },
  {
    value: 'pay_on_pickup',
    label: 'Pay on pickup',
    description: 'Collect the produce from the farmer and pay in cash at pickup.',
  },
]

export const ORDER_STATUSES = [
  { value: 'pending', label: 'Awaiting farmer', badge: 'pending' },
  { value: 'confirmed', label: 'Confirmed', badge: 'info' },
  { value: 'delivered', label: 'Delivered', badge: 'active' },
  { value: 'rejected', label: 'Rejected', badge: 'rejected' },
  { value: 'cancelled', label: 'Cancelled', badge: 'neutral' },
]
