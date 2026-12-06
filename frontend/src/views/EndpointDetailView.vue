<script setup>
import { ref, computed, onMounted } from 'vue'

import { useRoute, RouterLink } from 'vue-router'

import {
  ArrowLeft,
  Play,
  Pencil,
  RefreshCw,
  AlertCircle,
  CheckCircle2,
  Activity,
  Timer,
  TrendingDown,
  TrendingUp,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next'

import { endpointService } from '../services/endpointService'

import StatusBadge from '../components/StatusBadge.vue'
import StatCard from '../components/StatCard.vue'
import LatencyChart from '../components/LatencyChart.vue'
import CheckTimeline from '../components/CheckTimeline.vue'

import {
  getEndpointStatus,
  formatLatency,
  formatDate,
  calculateUptime,
  calculateAverageLatency,
  getErrorMessage,
} from '../utils/monitoring'

const route = useRoute()

const endpoint = ref(null)
const recentChecks = ref([])
const history = ref([])

const loading = ref(false)
const checking = ref(false)
const historyLoading = ref(false)

const initialized = ref(false)
const errorMessage = ref('')
const historyError = ref('')
const checkFeedback = ref(null)

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
  from: null,
  to: null,
})

const endpointId = computed(() => route.params.id)

const successRate = computed(() => calculateUptime(recentChecks.value))

const averageLatency = computed(() => calculateAverageLatency(recentChecks.value))

const latencyValues = computed(() =>
  recentChecks.value
    .map((check) => check.response_time_ms)
    .filter((value) => typeof value === 'number'),
)

const minimumLatency = computed(() =>
  latencyValues.value.length ? Math.min(...latencyValues.value) : null,
)

const maximumLatency = computed(() =>
  latencyValues.value.length ? Math.max(...latencyValues.value) : null,
)

function applyHistory(response) {
  history.value = response.data

  pagination.value = {
    current_page: response.current_page,
    last_page: response.last_page,
    total: response.total,
    from: response.from,
    to: response.to,
  }
}

async function loadDetail() {
  if (loading.value || historyLoading.value) return

  loading.value = true
  errorMessage.value = ''
  historyError.value = ''

  try {
    const [detail, latest] = await Promise.all([
      endpointService.getById(endpointId.value),
      endpointService.getChecks(endpointId.value, 1),
    ])

    endpoint.value = detail
    recentChecks.value = latest.data

    applyHistory(latest)

    initialized.value = true
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    loading.value = false
  }
}

async function loadHistory(page) {
  if (
    historyLoading.value ||
    loading.value ||
    checking.value ||
    page < 1 ||
    page > pagination.value.last_page
  ) {
    return
  }

  historyLoading.value = true
  historyError.value = ''

  try {
    const response = await endpointService.getChecks(endpointId.value, page)

    applyHistory(response)
  } catch (error) {
    historyError.value = getErrorMessage(error)
  } finally {
    historyLoading.value = false
  }
}

async function runCheck() {
  if (checking.value || loading.value || historyLoading.value) {
    return
  }

  checking.value = true
  checkFeedback.value = null
  errorMessage.value = ''

  try {
    const result = await endpointService.runCheck(endpointId.value)

    checkFeedback.value = {
      success: result.is_success,

      message: result.is_success
        ? 'Monitoring check passed.'
        : (result.failure_message ?? 'Monitoring check failed.'),
    }

    await loadDetail()
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    checking.value = false
  }
}

onMounted(loadDetail)
</script>

<template>
  <div class="detail-page">
    <RouterLink :to="{ name: 'endpoints' }" class="back-link">
      <ArrowLeft :size="17" />
      Back to endpoints
    </RouterLink>

    <div v-if="errorMessage" class="feedback feedback--error" role="alert">
      <AlertCircle :size="18" />

      <span>
        {{ errorMessage }}

        <template v-if="initialized"> Showing last available data. </template>
      </span>

      <button class="button" :disabled="loading || checking" @click="loadDetail">Retry</button>
    </div>

    <div v-if="loading && !initialized" class="panel loading-state" role="status">
      <RefreshCw :size="26" class="spinning" />
      Loading endpoint details...
    </div>

    <template v-else-if="endpoint && initialized">
      <header class="detail-header">
        <div class="endpoint-heading">
          <p class="eyebrow">ENDPOINT ANALYTICS</p>

          <div class="title-row">
            <h1>{{ endpoint.name }}</h1>

            <StatusBadge :status="getEndpointStatus(endpoint)" />
          </div>

          <div class="target-url">
            <span class="method">GET</span>
            <span>{{ endpoint.url }}</span>
          </div>
        </div>

        <div class="header-actions">
          <button
            class="button"
            :disabled="loading || checking || historyLoading"
            @click="loadDetail"
          >
            <RefreshCw :size="16" :class="{ spinning: loading }" />

            Refresh
          </button>

          <RouterLink
            v-if="!checking"
            :to="{
              name: 'endpoint-edit',
              params: { id: endpoint.id },
            }"
            class="button"
          >
            <Pencil :size="16" />
            Edit
          </RouterLink>

          <button
            class="button button--primary"
            :disabled="checking || loading || historyLoading"
            @click="runCheck"
          >
            <RefreshCw v-if="checking" :size="16" class="spinning" />

            <Play v-else :size="16" />

            {{ checking ? 'Running check...' : 'Run check' }}
          </button>
        </div>
      </header>

      <div
        v-if="checkFeedback"
        class="feedback"
        :class="checkFeedback.success ? 'feedback--success' : 'feedback--error'"
        role="status"
      >
        <CheckCircle2 v-if="checkFeedback.success" :size="18" />

        <AlertCircle v-else :size="18" />

        {{ checkFeedback.message }}
      </div>

      <section class="stats-grid">
        <StatCard
          label="Success rate"
          :value="successRate === null ? '—' : `${successRate.toFixed(2)}%`"
          :description="`Latest ${recentChecks.length} checks`"
        >
          <template #icon>
            <Activity :size="19" />
          </template>
        </StatCard>

        <StatCard
          label="Average latency"
          :value="formatLatency(averageLatency)"
          description="Measured responses"
        >
          <template #icon>
            <Timer :size="19" />
          </template>
        </StatCard>

        <StatCard
          label="Minimum latency"
          :value="formatLatency(minimumLatency)"
          description="Fastest measured check"
        >
          <template #icon>
            <TrendingDown :size="19" />
          </template>
        </StatCard>

        <StatCard
          label="Maximum latency"
          :value="formatLatency(maximumLatency)"
          description="Slowest measured check"
        >
          <template #icon>
            <TrendingUp :size="19" />
          </template>
        </StatCard>
      </section>

      <CheckTimeline :checks="recentChecks" />

      <LatencyChart :checks="recentChecks" :threshold="endpoint.latency_threshold_ms" />

      <section class="configuration-grid">
        <article class="panel">
          <h2>Monitoring configuration</h2>

          <dl class="config-list">
            <div>
              <dt>HTTP method</dt>
              <dd class="method">GET</dd>
            </div>

            <div>
              <dt>Expected status</dt>
              <dd>{{ endpoint.expected_status }}</dd>
            </div>

            <div>
              <dt>Timeout</dt>
              <dd>{{ endpoint.timeout_seconds }} s</dd>
            </div>

            <div>
              <dt>Latency threshold</dt>
              <dd>{{ endpoint.latency_threshold_ms }} ms</dd>
            </div>

            <div>
              <dt>Require JSON</dt>

              <dd>
                {{ endpoint.expect_json ? 'Yes' : 'No' }}
              </dd>
            </div>

            <div>
              <dt>Automatic monitoring</dt>

              <dd>
                {{ endpoint.is_active ? 'Enabled' : 'Disabled' }}
              </dd>
            </div>

            <div>
              <dt>Configured interval</dt>
              <dd>60 seconds</dd>
            </div>
          </dl>
        </article>

        <article class="panel">
          <h2>Latest check result</h2>

          <p v-if="!endpoint.latest_check" class="muted">No monitoring results yet.</p>

          <template v-else>
            <dl class="config-list">
              <div>
                <dt>Result</dt>

                <dd>
                  <StatusBadge :status="endpoint.latest_check.is_success ? 'healthy' : 'failed'" />
                </dd>
              </div>

              <div>
                <dt>HTTP status</dt>

                <dd>
                  {{ endpoint.latest_check.status_code ?? '—' }}
                </dd>
              </div>

              <div>
                <dt>Response time</dt>

                <dd>
                  {{ formatLatency(endpoint.latest_check.response_time_ms) }}
                </dd>
              </div>

              <div>
                <dt>Checked at</dt>

                <dd>
                  {{ formatDate(endpoint.latest_check.checked_at) }}
                </dd>
              </div>
            </dl>

            <div v-if="endpoint.latest_check.failure_type" class="failure-box">
              <strong>
                {{ endpoint.latest_check.failure_type }}
              </strong>

              <p>
                {{ endpoint.latest_check.failure_message }}
              </p>
            </div>
          </template>
        </article>
      </section>

      <section class="panel history-panel">
        <header class="history-header">
          <div>
            <h2>Check history</h2>

            <p class="muted">{{ pagination.total }} recorded checks</p>
          </div>

          <RefreshCw v-if="historyLoading" :size="18" class="spinning muted" />
        </header>

        <p v-if="historyError" class="field-error" role="alert">
          {{ historyError }}
        </p>

        <p v-if="!history.length" class="empty-state muted">No recorded checks available.</p>

        <div v-else class="table-container">
          <table>
            <thead>
              <tr>
                <th>Check ID</th>
                <th>Checked at</th>
                <th>Result</th>
                <th>HTTP</th>
                <th>Latency</th>
                <th>Failure reason</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="check in history" :key="check.id">
                <td class="muted">#{{ check.id }}</td>

                <td>
                  {{ formatDate(check.checked_at) }}
                </td>

                <td>
                  <StatusBadge :status="check.is_success ? 'healthy' : 'failed'" />
                </td>

                <td>
                  {{ check.status_code ?? '—' }}
                </td>

                <td>
                  {{ formatLatency(check.response_time_ms) }}
                </td>

                <td class="reason-cell">
                  <template v-if="check.failure_type">
                    <strong>
                      {{ check.failure_type }}
                    </strong>

                    <small>
                      {{ check.failure_message }}
                    </small>
                  </template>

                  <span v-else class="muted"> — </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <footer class="pagination">
          <span class="muted">
            Showing
            {{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }} of {{ pagination.total }}
          </span>

          <div class="pagination-actions">
            <button
              class="button"
              aria-label="Previous page"
              :disabled="pagination.current_page <= 1 || historyLoading || loading || checking"
              @click="loadHistory(pagination.current_page - 1)"
            >
              <ChevronLeft :size="17" />
            </button>

            <span>
              {{ pagination.current_page }}
              /
              {{ pagination.last_page }}
            </span>

            <button
              class="button"
              aria-label="Next page"
              :disabled="
                pagination.current_page >= pagination.last_page ||
                historyLoading ||
                loading ||
                checking
              "
              @click="loadHistory(pagination.current_page + 1)"
            >
              <ChevronRight :size="17" />
            </button>
          </div>
        </footer>
      </section>

      <footer class="detail-footer muted">
        Analytics are calculated from the latest
        {{ recentChecks.length }} checks. Historical results reflect the configuration used when
        each check was executed.
      </footer>
    </template>
  </div>
</template>

<style scoped>
.detail-page {
  display: grid;
  gap: 24px;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  width: fit-content;
  color: var(--muted);
  text-decoration: none;
  font-size: 0.8rem;
}

.back-link:hover {
  color: var(--accent);
}

.detail-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 24px;
}

.endpoint-heading {
  min-width: 0;
}

.eyebrow {
  margin-bottom: 10px;
  color: var(--accent);
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.12em;
}

.title-row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
  margin-bottom: 12px;
}

.title-row h1 {
  margin: 0;
  overflow-wrap: anywhere;
}

.target-url {
  display: flex;
  align-items: center;
  gap: 10px;
  color: var(--muted);
  font-size: 0.8rem;
  overflow-wrap: anywhere;
}

.method {
  color: var(--accent);
  font-weight: 700;
}

.header-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  flex-shrink: 0;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

.configuration-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.config-list {
  margin: 0;
}

.config-list > div {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;

  padding: 15px 0;
  border-bottom: 1px solid var(--line);
  font-size: 0.8rem;
}

.config-list > div:last-child {
  border-bottom: none;
}

.config-list dt {
  color: var(--muted);
}

.config-list dd {
  margin: 0;
  text-align: right;
  overflow-wrap: anywhere;
}

.failure-box {
  margin-top: 15px;
  padding: 15px;
  border: 1px solid rgba(248, 113, 113, 0.2);
  border-radius: 8px;
  background: rgba(248, 113, 113, 0.06);
  color: var(--danger);
  font-size: 0.8rem;
  line-height: 1.6;
}

.failure-box p {
  margin: 5px 0 0;
}

.history-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  margin-bottom: 20px;
}

.history-header h2 {
  margin-bottom: 6px;
}

.history-header p {
  margin: 0;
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
  padding: 13px 12px;
  border-bottom: 1px solid var(--line);
  color: var(--muted);
  font-size: 0.75rem;
  font-weight: 500;
}

td {
  padding: 16px 12px;
  border-bottom: 1px solid var(--line);
  font-size: 0.8rem;
  font-variant-numeric: tabular-nums;
}

tbody tr:last-child td {
  border-bottom: none;
}

tbody tr:hover {
  background: var(--surface-elevated);
}

.reason-cell {
  min-width: 200px;
  max-width: 300px;
  white-space: normal;
  overflow-wrap: anywhere;
}

.reason-cell strong {
  display: block;
  color: var(--danger);
  font-size: 0.75rem;
}

.reason-cell small {
  display: block;
  margin-top: 5px;
  color: var(--muted);
  font-size: 0.7rem;
  line-height: 1.5;
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  padding-top: 20px;
  border-top: 1px solid var(--line);
  font-size: 0.75rem;
}

.pagination-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.pagination-actions .button {
  min-height: 34px;
  padding: 7px;
}

.feedback {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 16px;
  border-radius: 9px;
  font-size: 0.8rem;
}

.feedback svg {
  flex-shrink: 0;
}

.feedback .button {
  margin-left: auto;
}

.feedback--error {
  color: var(--danger);
  background: rgba(248, 113, 113, 0.06);
  border: 1px solid rgba(248, 113, 113, 0.25);
}

.feedback--success {
  color: var(--success);
  background: rgba(52, 211, 153, 0.06);
  border: 1px solid rgba(52, 211, 153, 0.25);
}

.loading-state,
.empty-state {
  display: grid;
  justify-items: center;
  gap: 14px;
  padding: 50px 20px;
  text-align: center;
  color: var(--muted);
  font-size: 0.85rem;
}

.detail-footer {
  font-size: 0.75rem;
  line-height: 1.6;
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
  .detail-header {
    align-items: start;
    flex-direction: column;
  }
}

@media (max-width: 900px) {
  .stats-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .configuration-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .pagination {
    align-items: start;
    flex-direction: column;
  }

  .feedback {
    flex-wrap: wrap;
  }
}
</style>
