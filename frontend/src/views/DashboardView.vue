<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'

import {
  Globe,
  CheckCircle2,
  AlertCircle,
  PauseCircle,
  Clock,
  RefreshCw,
  Activity,
} from 'lucide-vue-next'

import { endpointService } from '../services/endpointService'

import StatusBadge from '../components/StatusBadge.vue'
import StatCard from '../components/StatCard.vue'
import HealthChart from '../components/HealthChart.vue'

import { getEndpointStatus, formatLatency, formatDate, getErrorMessage } from '../utils/monitoring'
import { RouterLink } from 'vue-router'

const endpoints = ref([])
const loading = ref(false)
const initialized = ref(false)
const errorMessage = ref('')
const lastUpdated = ref(null)
const autoRefresh = ref(true)

let refreshTimer = null

const summary = computed(() => {
  const result = {
    total: endpoints.value.length,
    healthy: 0,
    failed: 0,
    paused: 0,
    pending: 0,
  }

  for (const endpoint of endpoints.value) {
    const status = getEndpointStatus(endpoint)

    result[status]++
  }

  return result
})

const averageLatency = computed(() => {
  const checks = endpoints.value
    .filter((endpoint) => endpoint.is_active)
    .map((endpoint) => endpoint.latest_check)
    .filter((check) => check && typeof check.response_time_ms === 'number')

  if (!checks.length) return null

  const total = checks.reduce((sum, check) => sum + check.response_time_ms, 0)

  return Math.round(total / checks.length)
})

async function loadEndpoints() {
  if (loading.value) return

  loading.value = true
  errorMessage.value = ''

  try {
    endpoints.value = await endpointService.getAll()

    lastUpdated.value = new Date().toISOString()
    initialized.value = true
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  loadEndpoints()

  refreshTimer = window.setInterval(() => {
    if (autoRefresh.value && document.visibilityState === 'visible') {
      loadEndpoints()
    }
  }, 30000)
})

onUnmounted(() => {
  if (refreshTimer !== null) {
    window.clearInterval(refreshTimer)
  }
})
</script>

<template>
  <div class="dashboard">
    <header class="dashboard-header">
      <div>
        <p class="eyebrow">MONITORING WORKSPACE</p>

        <h1>Overview</h1>

        <p class="muted subtitle">Monitor your API health and performance.</p>
      </div>

      <div class="header-actions">
        <label class="auto-refresh">
          <input v-model="autoRefresh" type="checkbox" />

          Auto refresh
        </label>

        <button class="button" :disabled="loading" @click="loadEndpoints">
          <RefreshCw :size="16" :class="{ spinning: loading }" />

          Refresh
        </button>
      </div>
    </header>

    <div v-if="errorMessage" class="error-banner" role="alert">
      <AlertCircle :size="18" />

      <span>
        {{ errorMessage }}

        <template v-if="initialized"> Showing last available data. </template>
      </span>

      <button class="button" :disabled="loading" @click="loadEndpoints">Retry</button>
    </div>

    <div v-if="loading && !initialized" class="panel loading-panel" role="status">
      <RefreshCw :size="25" class="spinning" />

      <p>Loading monitoring data...</p>
    </div>

    <template v-else-if="initialized">
      <section class="stats-grid">
        <StatCard
          label="Total endpoints"
          :value="summary.total"
          description="All monitored targets"
        >
          <template #icon>
            <Globe :size="19" />
          </template>
        </StatCard>

        <StatCard
          label="Healthy"
          :value="summary.healthy"
          description="Latest check successful"
          variant="healthy"
        >
          <template #icon>
            <CheckCircle2 :size="19" />
          </template>
        </StatCard>

        <StatCard
          label="Failed"
          :value="summary.failed"
          description="Latest check failed"
          variant="failed"
        >
          <template #icon>
            <AlertCircle :size="19" />
          </template>
        </StatCard>

        <StatCard
          label="Paused"
          :value="summary.paused"
          description="Monitoring disabled"
          variant="paused"
        >
          <template #icon>
            <PauseCircle :size="19" />
          </template>
        </StatCard>

        <StatCard
          label="Pending"
          :value="summary.pending"
          description="Awaiting first check"
          variant="pending"
        >
          <template #icon>
            <Clock :size="19" />
          </template>
        </StatCard>
      </section>

      <section class="overview-grid">
        <HealthChart :summary="summary" />

        <article class="panel latency-panel">
          <header>
            <h2>Average response time</h2>

            <p class="muted">Latest measured checks of active endpoints</p>
          </header>

          <div class="latency-content">
            <Activity :size="30" />

            <strong>
              {{ averageLatency ?? '—' }}

              <small v-if="averageLatency !== null"> ms </small>
            </strong>

            <p class="muted">Includes successful and failed checks with measured latency.</p>
          </div>
        </article>
      </section>

      <section class="panel endpoints-panel">
        <header class="section-header">
          <div>
            <h2>Monitored endpoints</h2>

            <p class="muted">Latest monitoring results</p>
          </div>

          <RouterLink :to="{ name: 'endpoints' }" class="button"> Manage endpoints </RouterLink>
        </header>

        <div v-if="!endpoints.length" class="empty-state">
          <Globe :size="36" />

          <h2>No endpoints yet</h2>

          <p class="muted">Add an endpoint to start monitoring.</p>
          <RouterLink :to="{ name: 'endpoint-create' }" class="button button--primary">
            Add endpoint
          </RouterLink>
        </div>

        <div v-else class="table-container">
          <table>
            <thead>
              <tr>
                <th>Endpoint</th>
                <th>Status</th>
                <th>HTTP</th>
                <th>Response time</th>
                <th>Last check</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="endpoint in endpoints" :key="endpoint.id">
                <td>
                  <div class="endpoint-name">
                    <RouterLink
                      :to="{
                        name: 'endpoint-detail',
                        params: { id: endpoint.id },
                      }"
                      class="endpoint-name endpoint-link"
                    >
                      {{ endpoint.name }}
                    </RouterLink>
                  </div>

                  <div class="endpoint-url">
                    {{ endpoint.url }}
                  </div>
                </td>

                <td>
                  <StatusBadge :status="getEndpointStatus(endpoint)" />
                </td>

                <td class="numeric">
                  {{ endpoint.latest_check?.status_code ?? '—' }}
                </td>

                <td class="numeric">
                  {{ formatLatency(endpoint.latest_check?.response_time_ms) }}
                </td>

                <td class="date-cell">
                  {{ formatDate(endpoint.latest_check?.checked_at) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <footer class="dashboard-footer">
        <span>
          Last refreshed:
          {{ formatDate(lastUpdated) }}
        </span>

        <span>
          {{ autoRefresh ? 'Auto refresh every 30 seconds' : 'Auto refresh disabled' }}
        </span>
      </footer>
    </template>
  </div>
</template>

<style scoped>
.dashboard {
  display: grid;
  gap: 26px;
}

.dashboard-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
}

.eyebrow {
  margin-bottom: 10px;

  color: var(--accent);
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.12em;
}

.dashboard-header h1 {
  margin-bottom: 8px;
}

.subtitle {
  margin-bottom: 0;
  font-size: 0.9rem;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 18px;
}

.auto-refresh {
  display: flex;
  align-items: center;
  gap: 7px;

  color: var(--muted);
  font-size: 0.8rem;
  white-space: nowrap;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(5, minmax(0, 1fr));
  gap: 14px;
}

.overview-grid {
  display: grid;
  grid-template-columns: 1.4fr 1fr;
  gap: 20px;
}

.latency-panel header p {
  font-size: 0.8rem;
}

.latency-content {
  display: grid;
  justify-items: center;
  gap: 14px;
  padding: 25px 10px;
}

.latency-content svg {
  color: var(--accent);
}

.latency-content strong {
  font-size: 2.7rem;
  font-weight: 650;
  font-variant-numeric: tabular-nums;
}

.latency-content strong small {
  color: var(--muted);
  font-size: 1rem;
}

.latency-content p {
  margin-bottom: 0;
  font-size: 0.75rem;
  text-align: center;
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  margin-bottom: 18px;
}

.section-header p {
  margin-bottom: 0;
  font-size: 0.8rem;
}

.table-container {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  white-space: nowrap;
}

th {
  padding: 14px 12px;

  color: var(--muted);
  border-bottom: 1px solid var(--line);

  font-size: 0.75rem;
  font-weight: 500;
}

td {
  padding: 18px 12px;
  border-bottom: 1px solid var(--line);
  font-size: 0.85rem;
}

tbody tr:last-child td {
  border-bottom: none;
}

tbody tr:hover {
  background: var(--surface-elevated);
}

.endpoint-name {
  font-weight: 600;
}

.endpoint-url {
  max-width: 260px;
  overflow: hidden;
  text-overflow: ellipsis;

  margin-top: 5px;
  color: var(--muted);
  font-size: 0.75rem;
}

.numeric {
  font-variant-numeric: tabular-nums;
}

.date-cell {
  color: var(--muted);
  font-size: 0.75rem;
}

.loading-panel,
.empty-state {
  display: grid;
  justify-items: center;
  gap: 12px;

  padding: 50px 20px;
  text-align: center;
}

.empty-state svg,
.loading-panel svg {
  color: var(--muted);
}

.empty-state p,
.loading-panel p {
  margin: 0;
}

.error-banner {
  display: flex;
  align-items: center;
  gap: 12px;

  padding: 16px;

  background: rgba(248, 113, 113, 0.08);
  border: 1px solid rgba(248, 113, 113, 0.25);
  border-radius: 10px;

  color: var(--danger);
  font-size: 0.85rem;
}

.error-banner .button {
  margin-left: auto;
}

.dashboard-footer {
  display: flex;
  justify-content: space-between;
  gap: 12px;

  color: var(--muted);
  font-size: 0.75rem;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 1200px) {
  .stats-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 1000px) {
  .overview-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .dashboard-header {
    align-items: start;
    flex-direction: column;
  }

  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .dashboard-footer {
    flex-direction: column;
  }

  .error-banner {
    flex-wrap: wrap;
  }
}
.endpoint-link {
  color: var(--ink);
  text-decoration: none;
}

.endpoint-link:hover {
  color: var(--accent);
}
</style>
