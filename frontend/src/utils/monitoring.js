
export function getEndpointStatus(endpoint) {
  if (!endpoint.is_active) {
    return 'paused'
  }

  if (!endpoint.latest_check) {
    return 'pending'
  }

  return endpoint.latest_check.is_success
    ? 'healthy'
    : 'failed'
}

export function getStatusLabel(status) {
  const labels = {
    healthy: 'Healthy',
    failed: 'Failed',
    paused: 'Paused',
    pending: 'Pending',
  }

  return labels[status] ?? 'Unknown'
}

export function formatLatency(milliseconds) {
  if (milliseconds === null || milliseconds === undefined) {
    return '—'
  }

  return `${milliseconds} ms`
}

export function formatDate(value) {
  if (!value) {
    return '—'
  }

  return new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'medium',
  }).format(new Date(value))
}

export function calculateUptime(checks) {
  if (!checks.length) {
    return null
  }

  const successful = checks.filter(
    (check) => check.is_success,
  ).length

  return (successful / checks.length) * 100
}

export function calculateAverageLatency(checks) {
  const validChecks = checks.filter(
    (check) =>
      typeof check.response_time_ms === 'number',
  )

  if (!validChecks.length) {
    return null
  }

  const total = validChecks.reduce(
    (sum, check) => sum + check.response_time_ms,
    0,
  )

  return Math.round(total / validChecks.length)
}

export function getErrorMessage(error) {
  if (!error.response) {
    return 'Tidak dapat terhubung ke server.'
  }

  const { status, data } = error.response

  if (status === 401) {
    return 'Sesi telah berakhir. Silakan login kembali.'
  }

  if (status === 403) {
    return 'Kamu tidak memiliki izin untuk tindakan ini.'
  }

  if (status === 404) {
    return 'Endpoint tidak ditemukan.'
  }

  if (status === 422) {
    return 'Konfigurasi endpoint tidak valid.'
  }

  if (status === 429) {
    return 'Terlalu banyak request. Coba lagi nanti.'
  }

  if (status >= 500) {
    return 'Server mengalami gangguan. Coba lagi nanti.'
  }

  return typeof data?.message === 'string'
    ? data.message
    : 'Terjadi kesalahan yang tidak diketahui.'
}
