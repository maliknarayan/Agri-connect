/**
 * Normalises Axios / network failures into a predictable shape for forms and views.
 *
 * @param {unknown} error
 * @param {string} fallback
 * @returns {{ status: number|null, message: string, errors: Record<string, string[]>, retryAfter: number|null }}
 */
export function getApiError(error, fallback = 'Something went wrong. Please try again.') {
  const response = error?.response

  if (response) {
    const data = response.data ?? {}
    const errors = data.errors && typeof data.errors === 'object' && !Array.isArray(data.errors) ? data.errors : {}

    return {
      status: response.status,
      message: data.message || fallback,
      errors,
      retryAfter: data.retry_after ?? null,
    }
  }

  if (error?.code === 'ECONNABORTED') {
    return {
      status: null,
      message: 'The request timed out. Please check your connection and try again.',
      errors: {},
      retryAfter: null,
    }
  }

  return {
    status: null,
    message: 'Unable to reach the AgriConnect server. Please check your connection and try again.',
    errors: {},
    retryAfter: null,
  }
}

/**
 * Returns the first error message for a field from a Laravel validation error bag.
 *
 * @param {Record<string, string[]|string>} errors
 * @param {string} field
 * @returns {string}
 */
export function fieldError(errors, field) {
  const value = errors?.[field]

  if (Array.isArray(value)) {
    return value[0] ?? ''
  }

  return typeof value === 'string' ? value : ''
}
