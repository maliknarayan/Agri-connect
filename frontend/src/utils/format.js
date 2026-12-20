import { EQUIPMENT_BOOKING_STATUSES, FARMING_TYPES, ORDER_STATUSES, ROLE_LABELS } from './constants'

/**
 * @param {string|number|Date|null|undefined} value
 * @param {Intl.DateTimeFormatOptions} options
 */
export function formatDate(value, options = { day: 'numeric', month: 'short', year: 'numeric' }) {
  if (!value) return '—'
  const date = value instanceof Date ? value : new Date(value)
  if (Number.isNaN(date.getTime())) return '—'
  return new Intl.DateTimeFormat('en-IN', options).format(date)
}

/**
 * Formats a calendar date (YYYY-MM-DD) without UTC timezone shifting.
 */
export function formatDay(value, options = { day: 'numeric', month: 'short', year: 'numeric' }) {
  if (!value) return '—'
  const raw = /^\d{4}-\d{2}-\d{2}$/.test(String(value)) ? `${value}T00:00:00` : value
  return formatDate(raw, options)
}

export function formatDateTime(value) {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '—'
  return new Intl.DateTimeFormat('en-IN', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  }).format(date)
}

export function initials(name = '') {
  const parts = String(name).trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return 'A'
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
  return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase()
}

export function formatArea(area, unitLabel = '') {
  const value = Number(area)
  if (!Number.isFinite(value)) return '—'
  const formatted = value.toLocaleString('en-IN', { maximumFractionDigits: 2 })
  return unitLabel ? `${formatted} ${unitLabel}` : formatted
}

export function farmingTypeLabel(value) {
  return FARMING_TYPES.find((item) => item.value === value)?.label ?? '—'
}

export function roleLabel(value) {
  return ROLE_LABELS[value] ?? value
}

/**
 * Builds a readable place label from the API location object.
 * Skips empty parts and consecutive duplicates (e.g. "Pune, Pune").
 */
export function locationSummary(location, { includeState = false } = {}) {
  if (!location) return ''
  const parts = [location.village, location.taluka, location.district, includeState ? location.state : null]
    .map((part) => (part ? String(part).trim() : ''))
    .filter(Boolean)
    .filter((part, index, list) => part !== list[index - 1])

  return parts.join(', ')
}

export function pluralize(count, singular, plural = `${singular}s`) {
  return `${count} ${Number(count) === 1 ? singular : plural}`
}

const inrFormatter = new Intl.NumberFormat('en-IN', {
  style: 'currency',
  currency: 'INR',
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

const quantityFormatter = new Intl.NumberFormat('en-IN', { maximumFractionDigits: 2 })

export function formatPrice(value) {
  const amount = Number(value)
  if (!Number.isFinite(amount)) return '—'
  return inrFormatter.format(amount)
}

export function formatQuantity(value) {
  const quantity = Number(value)
  if (!Number.isFinite(quantity)) return '—'
  return quantityFormatter.format(quantity)
}

export function produceUnitLabel(value, units = []) {
  return units.find((item) => item.value === value)?.label ?? value ?? '—'
}

export function sumLandArea(farms = []) {
  const totals = {}
  for (const farm of farms) {
    const unit = farm.land_unit_label || farm.land_unit || ''
    totals[unit] = (totals[unit] ?? 0) + (Number(farm.total_land_area) || 0)
  }
  return Object.entries(totals)
    .map(([unit, value]) => formatArea(value, unit))
    .join(' + ') || '—'
}

/**
 * Maps an equipment booking status to a StatusBadge tone.
 */
export function bookingBadge(status) {
  return EQUIPMENT_BOOKING_STATUSES.find((item) => item.value === status)?.badge ?? 'neutral'
}

/**
 * Maps a produce order status to a StatusBadge tone.
 */
export function orderBadge(status) {
  return ORDER_STATUSES.find((item) => item.value === status)?.badge ?? 'neutral'
}

/**
 * Maps an order payment status to a StatusBadge tone.
 */
export function paymentStatusBadge(status) {
  return status === 'paid' ? 'approved' : 'pending'
}

/**
 * Formats a Date as a local YYYY-MM-DD string for date inputs and API payloads.
 */
export function toDateInputValue(date) {
  const value = date instanceof Date ? date : new Date(date)
  if (Number.isNaN(value.getTime())) return ''
  const year = value.getFullYear()
  const month = String(value.getMonth() + 1).padStart(2, '0')
  const day = String(value.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

/**
 * Returns a new Date offset from a YYYY-MM-DD string (or today) by a number of days.
 */
export function addDays(dateValue, days) {
  const base = dateValue ? new Date(`${dateValue}T00:00:00`) : new Date()
  base.setDate(base.getDate() + days)
  return base
}

/**
 * Number of inclusive rental days between two YYYY-MM-DD strings (minimum 0).
 */
export function rentalDays(startDate, endDate) {
  if (!startDate || !endDate) return 0
  const start = new Date(`${startDate}T00:00:00`)
  const end = new Date(`${endDate}T00:00:00`)
  if (Number.isNaN(start.getTime()) || Number.isNaN(end.getTime()) || end < start) return 0
  return Math.round((end - start) / 86400000) + 1
}
