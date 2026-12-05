<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'

import {
  Plus,
  Globe,
  Search,
  RefreshCw,
  Play,
  Pause,
  Pencil,
  Trash2,
  AlertCircle,
  CheckCircle2,
} from 'lucide-vue-next'

import { endpointService } from '../services/endpointService'
import StatusBadge from '../components/StatusBadge.vue'
import ConfirmDialog from '../components/ConfirmDialog.vue'

import { getEndpointStatus, formatLatency, formatDate, getErrorMessage } from '../utils/monitoring'

const endpoints = ref([])
const loading = ref(false)
const initialized = ref(false)

const search = ref('')
const statusFilter = ref('all')

const errorMessage = ref('')
const successMessage = ref('')

const pendingIds = ref([])
const selectedEndpoint = ref(null)
const deleting = ref(false)

const filteredEndpoints = computed(() => {
  const keyword = search.value.trim().toLowerCase()

  return endpoints.value.filter((endpoint) => {
    const matchesSearch =
      endpoint.name.toLowerCase().includes(keyword) || endpoint.url.toLowerCase().includes(keyword)

    const matchesStatus =
      statusFilter.value === 'all' || getEndpointStatus(endpoint) === statusFilter.value

    return matchesSearch && matchesStatus
  })
})

function isPending(id) {
  return pendingIds.value.includes(id)
}

function startAction(id) {
  pendingIds.value.push(id)
  errorMessage.value = ''
  successMessage.value = ''
}

function finishAction(id) {
  pendingIds.value = pendingIds.value.filter((pendingId) => pendingId !== id)
}

async function loadEndpoints() {
  if (loading.value) return

  loading.value = true
  errorMessage.value = ''

  try {
    endpoints.value = await endpointService.getAll()
    initialized.value = true
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    loading.value = false
  }
}

async function runCheck(endpoint) {
  if (isPending(endpoint.id)) return

  startAction(endpoint.id)

  try {
    const result = await endpointService.runCheck(endpoint.id)

    if (result.is_success) {
      successMessage.value = `${endpoint.name}: monitoring check passed.`
    } else {
      errorMessage.value = `${endpoint.name}: ${
        result.failure_message ?? 'Monitoring check failed.'
      }`
    }

    // Update the latest result immediately.
    const current = endpoints.value.find((item) => item.id === endpoint.id)

    if (current) {
      current.latest_check = result
    }
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    finishAction(endpoint.id)
  }
}

async function toggleMonitoring(endpoint) {
  if (isPending(endpoint.id)) return

  startAction(endpoint.id)

  try {
    const updated = await endpointService.update(endpoint.id, {
      is_active: !endpoint.is_active,
    })

    const current = endpoints.value.find((item) => item.id === endpoint.id)

    if (current) {
      Object.assign(current, updated)
    }

    successMessage.value = updated.is_active
      ? `Monitoring resumed for ${endpoint.name}.`
      : `Monitoring paused for ${endpoint.name}.`
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    finishAction(endpoint.id)
  }
}

function requestDelete(endpoint) {
  if (isPending(endpoint.id)) return

  selectedEndpoint.value = endpoint
}

function closeDeleteDialog() {
  if (!deleting.value) {
    selectedEndpoint.value = null
  }
}

async function deleteEndpoint() {
  if (!selectedEndpoint.value || deleting.value) return

  const endpoint = selectedEndpoint.value

  deleting.value = true
  startAction(endpoint.id)

  try {
    await endpointService.remove(endpoint.id)

    endpoints.value = endpoints.value.filter((item) => item.id !== endpoint.id)

    successMessage.value = `${endpoint.name} was deleted successfully.`
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    deleting.value = false
    selectedEndpoint.value = null
    finishAction(endpoint.id)
  }
}

function clearFilters() {
  search.value = ''
  statusFilter.value = 'all'
}

onMounted(loadEndpoints)
</script>

<template>
  <div class="endpoints-page">
    <header class="page-heading">
      <div>
        <p class="eyebrow">MONITORING TARGETS</p>
        <h1>Endpoints</h1>

        <p class="muted subtitle">Configure and manage your monitoring targets.</p>
      </div>

      <RouterLink :to="{ name: 'endpoint-create' }" class="button button--primary">
        <Plus :size="18" />
        Add endpoint
      </RouterLink>
    </header>

    <div v-if="successMessage" class="feedback feedback--success" role="status">
      <CheckCircle2 :size="18" />
      {{ successMessage }}
    </div>

    <div v-if="errorMessage" class="feedback feedback--error" role="alert">
      <AlertCircle :size="18" />
      {{ errorMessage }}
    </div>

    <section class="toolbar">
      <div class="search-box">
        <Search :size="18" />

        <input
          v-model="search"
          type="search"
          aria-label="Search endpoints"
          placeholder="Search endpoints..."
        />
      </div>

      <select v-model="statusFilter" class="status-filter" aria-label="Filter by status">
        <option value="all">All statuses</option>
        <option value="healthy">Healthy</option>
        <option value="failed">Failed</option>
        <option value="paused">Paused</option>
        <option value="pending">Pending</option>
      </select>

      <button
        type="button"
        class="button"
        :disabled="loading || pendingIds.length > 0"
        @click="loadEndpoints"
      >
        <RefreshCw :size="16" :class="{ spinning: loading }" />

        Refresh
      </button>
    </section>

    <div v-if="loading && !initialized" class="panel empty-state" role="status">
      <RefreshCw :size="28" class="spinning" />
      <p>Loading endpoints...</p>
    </div>

    <div v-else-if="!initialized && errorMessage" class="panel empty-state">
      <AlertCircle :size="32" />

      <h2>Unable to load endpoints</h2>

      <button class="button" @click="loadEndpoints">Try again</button>
    </div>

    <template v-else-if="initialized">
      <p class="muted result-count">
        Showing {{ filteredEndpoints.length }} of {{ endpoints.length }} endpoints
      </p>

      <div v-if="!filteredEndpoints.length" class="panel empty-state">
        <Globe :size="36" />

        <h2>
          {{ endpoints.length ? 'No matching endpoints' : 'No endpoints yet' }}
        </h2>

        <p class="muted">
          {{
            endpoints.length
              ? 'Try a different search or status filter.'
              : 'Create your first endpoint to start monitoring.'
          }}
        </p>

        <RouterLink
          v-if="!endpoints.length"
          :to="{ name: 'endpoint-create' }"
          class="button button--primary"
        >
          <Plus :size="16" />
          Add endpoint
        </RouterLink>

        <button v-else class="button" @click="clearFilters">Clear filters</button>
      </div>

      <section v-else class="endpoints-grid">
        <article v-for="endpoint in filteredEndpoints" :key="endpoint.id" class="endpoint-card">
          <header class="card-header">
            <div class="endpoint-icon">
              <Globe :size="21" />
            </div>

            <StatusBadge :status="getEndpointStatus(endpoint)" />
          </header>

          <div class="endpoint-identity">
            <h2>
              <RouterLink
                :to="{
                  name: 'endpoint-detail',
                  params: { id: endpoint.id },
                }"
                class="endpoint-detail-link"
              >
                {{ endpoint.name }}
              </RouterLink>
            </h2>

            <p class="endpoint-url" :title="endpoint.url">
              {{ endpoint.url }}
            </p>
          </div>

          <div class="metrics-grid">
            <div>
              <small>HTTP status</small>

              <strong>
                {{ endpoint.latest_check?.status_code ?? '—' }}
              </strong>
            </div>

            <div>
              <small>Response time</small>

              <strong>
                {{ formatLatency(endpoint.latest_check?.response_time_ms) }}
              </strong>
            </div>

            <div>
              <small>Method</small>
              <strong class="http-method">GET</strong>
            </div>
          </div>

          <div class="configuration">
            <span> Expected: {{ endpoint.expected_status }} </span>

            <span> Timeout: {{ endpoint.timeout_seconds }}s </span>

            <span> Threshold: {{ endpoint.latency_threshold_ms }}ms </span>
          </div>

          <p v-if="endpoint.latest_check?.failure_message" class="failure-message">
            <AlertCircle :size="15" />

            {{ endpoint.latest_check.failure_message }}
          </p>

          <p class="last-check muted">
            Last check:
            {{ formatDate(endpoint.latest_check?.checked_at) }}
          </p>

          <footer class="card-actions">
            <button
              type="button"
              class="run-button"
              :disabled="isPending(endpoint.id) || loading"
              @click="runCheck(endpoint)"
            >
              <RefreshCw v-if="isPending(endpoint.id)" :size="16" class="spinning" />

              <Play v-else :size="16" />

              {{ isPending(endpoint.id) ? 'Processing...' : 'Run check' }}
            </button>

            <div class="secondary-actions">
              <button
                type="button"
                class="icon-button"
                :title="endpoint.is_active ? 'Pause monitoring' : 'Resume monitoring'"
                :aria-label="endpoint.is_active ? 'Pause monitoring' : 'Resume monitoring'"
                :disabled="isPending(endpoint.id) || loading"
                @click="toggleMonitoring(endpoint)"
              >
                <Pause v-if="endpoint.is_active" :size="17" />

                <Play v-else :size="17" />
              </button>

              <RouterLink
                v-if="!isPending(endpoint.id) && !loading"
                :to="{
                  name: 'endpoint-edit',
                  params: { id: endpoint.id },
                }"
                class="icon-button"
                title="Edit endpoint"
                aria-label="Edit endpoint"
              >
                <Pencil :size="17" />
              </RouterLink>

              <button
                type="button"
                class="icon-button delete-button"
                title="Delete endpoint"
                aria-label="Delete endpoint"
                :disabled="isPending(endpoint.id) || loading"
                @click="requestDelete(endpoint)"
              >
                <Trash2 :size="17" />
              </button>
            </div>
          </footer>
        </article>
      </section>
    </template>

    <ConfirmDialog
      :open="selectedEndpoint !== null"
      title="Delete endpoint?"
      :message="`${selectedEndpoint?.name ?? ''} and all of its monitoring history will be permanently deleted. This action cannot be undone.`"
      confirm-label="Delete endpoint"
      :pending="deleting"
      @close="closeDeleteDialog"
      @confirm="deleteEndpoint"
    />
  </div>
</template>

<style scoped>
.endpoints-page {
  display: grid;
  gap: 24px;
}

.page-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
}

.eyebrow {
  margin-bottom: 10px;
  color: var(--accent);
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.12em;
}

.page-heading h1 {
  margin-bottom: 8px;
}

.subtitle {
  margin: 0;
  font-size: 0.875rem;
}

.toolbar {
  display: flex;
  gap: 12px;
}

.search-box {
  display: flex;
  align-items: center;
  gap: 10px;
  flex: 1;

  padding: 0 14px;
  min-height: 44px;

  border: 1px solid var(--line);
  border-radius: 8px;
  background: var(--surface);
  color: var(--muted);
}

.search-box:focus-within {
  border-color: var(--accent);
}

.search-box input {
  flex: 1;
  width: 100%;
  min-width: 0;
  outline: none;
  border: none;
  background: transparent;
  color: var(--ink);
  font-size: 0.85rem;
}

.status-filter {
  padding: 10px 14px;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: var(--surface);
  color: var(--ink);
  font-size: 0.8rem;
}

.result-count {
  margin: 0;
  font-size: 0.75rem;
}

.endpoints-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(340px, 100%), 1fr));
  gap: 18px;
}

.endpoint-card {
  display: flex;
  flex-direction: column;
  gap: 18px;

  min-width: 0;
  padding: 22px;

  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 12px;
}

.endpoint-card:hover {
  border-color: #3f3f46;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.endpoint-icon {
  display: grid;
  place-items: center;

  width: 42px;
  height: 42px;

  border: 1px solid var(--line);
  border-radius: 10px;
  background: var(--surface-elevated);
  color: var(--muted);
}

.endpoint-identity h2 {
  margin-bottom: 8px;
  font-size: 1.05rem;
  overflow-wrap: anywhere;
}

.endpoint-url {
  margin: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: var(--muted);
  font-size: 0.75rem;
}

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;

  padding: 16px 0;
  border-top: 1px solid var(--line);
  border-bottom: 1px solid var(--line);
}

.metrics-grid > div {
  display: grid;
  gap: 8px;
}

.metrics-grid small {
  color: var(--muted);
  font-size: 0.7rem;
}

.metrics-grid strong {
  font-size: 1rem;
  font-weight: 600;
  font-variant-numeric: tabular-nums;
}

.http-method {
  color: var(--accent);
}

.configuration {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.configuration span {
  padding: 5px 8px;
  background: var(--surface-elevated);
  color: var(--muted);
  border-radius: 5px;
  font-size: 0.65rem;
}

.last-check {
  margin: 0;
  font-size: 0.7rem;
}

.failure-message {
  display: flex;
  align-items: start;
  gap: 7px;
  padding: 10px;

  background: rgba(248, 113, 113, 0.06);
  border-radius: 7px;
  color: var(--danger);

  margin: 0;
  font-size: 0.75rem;
  line-height: 1.5;
}

.failure-message svg {
  flex-shrink: 0;
}

.card-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;

  margin-top: auto;
  padding-top: 14px;
  border-top: 1px solid var(--line);
}

.run-button {
  display: flex;
  align-items: center;
  gap: 7px;

  padding: 9px 11px;
  border: none;
  border-radius: 7px;

  background: rgba(52, 211, 153, 0.1);
  color: var(--accent);
  font-size: 0.75rem;
  font-weight: 600;
}

.run-button:hover {
  background: rgba(52, 211, 153, 0.18);
}

.secondary-actions {
  display: flex;
  gap: 5px;
}

.icon-button {
  display: grid;
  place-items: center;

  width: 34px;
  height: 34px;

  border: none;
  border-radius: 7px;
  background: transparent;
  color: var(--muted);
  text-decoration: none;
}

.icon-button:hover {
  color: var(--ink);
  background: var(--surface-hover);
}

.delete-button:hover {
  background: rgba(248, 113, 113, 0.1);
  color: var(--danger);
}

.run-button:disabled,
.icon-button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.feedback {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 16px;
  border-radius: 9px;
  font-size: 0.85rem;
}

.feedback svg {
  flex-shrink: 0;
}

.feedback--success {
  color: var(--success);
  border: 1px solid rgba(52, 211, 153, 0.25);
  background: rgba(52, 211, 153, 0.06);
}

.feedback--error {
  color: var(--danger);
  border: 1px solid rgba(248, 113, 113, 0.25);
  background: rgba(248, 113, 113, 0.06);
}

.empty-state {
  display: grid;
  justify-items: center;
  gap: 12px;
  padding: 50px 20px;
  text-align: center;
}

.empty-state > svg {
  color: var(--muted);
}

.empty-state p {
  margin-bottom: 0;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 640px) {
  .page-heading {
    align-items: start;
    flex-direction: column;
  }

  .toolbar {
    flex-wrap: wrap;
  }

  .search-box {
    flex-basis: 100%;
  }
}
.endpoint-detail-link {
  color: var(--ink);
  text-decoration: none;
  transition: color 150ms ease;
}

.endpoint-detail-link:hover {
  color: var(--accent);
}
</style>
