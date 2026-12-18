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
  { value: 'auth.password_reset', label: 'Password reset' },
]

export const ACTION_LABELS = Object.fromEntries(ACTIVITY_ACTIONS.map((item) => [item.value, item.label]))

export const MAX_FARM_IMAGES = 5
export const MAX_IMAGE_BYTES = 4 * 1024 * 1024
export const FARM_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp']
