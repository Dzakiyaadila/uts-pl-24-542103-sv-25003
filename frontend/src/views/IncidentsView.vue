<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'

import {
  Activity,
  AlertCircle,
  CheckCircle2,
  RefreshCw,
} from 'lucide-vue-next'

import StatCard from '../components/StatCard.vue'
import { incidentService } from '../services/incidentService'
import { formatDate, getErrorMessage } from '../utils/monitoring'

const incidents = ref([])
const loading = ref(true)
const initialized = ref(false)
const errorMessage = ref('')

const summary = computed(() => ({
  total: incidents.value.length,

  open: incidents.value.filter(
    (incident) => incident.status === 'open'
  ).length,

  resolved: incidents.value.filter(
    (incident) => incident.status === 'resolved'
  ).length,
}))

async function loadIncidents() {
  loading.value = true
  errorMessage.value = ''

  try {
    incidents.value = await incidentService.getAll()
    initialized.value = true
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    loading.value = false
  }
}

onMounted(loadIncidents)
</script>

<template>
  <div class="incidents-page">
    <header class="page-heading">
      <div>
        <p class="eyebrow">INCIDENT MANAGEMENT</p>

        <h1>Incidents</h1>

        <p class="muted subtitle">
          Track endpoint failures and service recovery.
        </p>
      </div>

      <button
        type="button"
        class="button"
        :disabled="loading"
        @click="loadIncidents"
      >
        <RefreshCw
          :size="16"
          :class="{ spinning: loading }"
        />

        {{ loading ? 'Loading...' : 'Refresh' }}
      </button>
    </header>

    <!-- Error feedback -->
    <div
      v-if="errorMessage"
      class="feedback-error"
      role="alert"
    >
      <AlertCircle :size="18" />

      <span>{{ errorMessage }}</span>
    </div>

    <!-- Initial loading state -->
    <div
      v-if="loading && !initialized"
      class="panel empty-state"
      role="status"
    >
      <RefreshCw
        :size="28"
        class="spinning"
      />

      <p>Loading incidents...</p>
    </div>

    <!-- Initial error state -->
    <div
      v-else-if="!initialized && errorMessage"
      class="panel empty-state"
    >
      <AlertCircle :size="32" />

      <h2>Unable to load incidents</h2>

      <button
        type="button"
        class="button"
        @click="loadIncidents"
      >
        Try again
      </button>
    </div>

    <template v-else-if="initialized">
      <!-- Incident summary -->
      <section class="stats-grid">
        <StatCard
          label="Total incidents"
          :value="summary.total"
          description="All recorded incidents"
        >
          <template #icon>
            <Activity :size="20" />
          </template>
        </StatCard>

        <StatCard
          label="Open incidents"
          :value="summary.open"
          description="Require attention"
          variant="failed"
        >
          <template #icon>
            <AlertCircle :size="20" />
          </template>
        </StatCard>

        <StatCard
          label="Resolved incidents"
          :value="summary.resolved"
          description="Services recovered"
          variant="healthy"
        >
          <template #icon>
            <CheckCircle2 :size="20" />
          </template>
        </StatCard>
      </section>

      <!-- Incident history -->
      <section class="panel history-panel">
        <header class="history-heading">
          <div>
            <h2>Incident history</h2>

            <p class="muted">
              Automatically recorded endpoint incidents.
            </p>
          </div>

          <span class="muted incident-count">
            {{ incidents.length }} incidents
          </span>
        </header>

        <!-- Empty state -->
        <div
          v-if="!incidents.length"
          class="empty-state"
        >
          <CheckCircle2 :size="36" />

          <h2>No incidents recorded</h2>

          <p class="muted">
            Incidents will appear after three
            consecutive failed endpoint checks.
          </p>
        </div>

        <!-- Incident table -->
        <div
          v-else
          class="table-wrapper"
        >
          <table class="incident-table">
            <thead>
              <tr>
                <th scope="col">Endpoint</th>
                <th scope="col">Status</th>
                <th scope="col">Opened at</th>
                <th scope="col">Resolved at</th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="incident in incidents"
                :key="incident.id"
              >
                <td>
                  <RouterLink
                    :to="{
                      name: 'endpoint-detail',
                      params: {
                        id: incident.endpoint_id,
                      },
                    }"
                    class="endpoint-link"
                  >
                    {{ incident.endpoint_name }}
                  </RouterLink>

                  <small class="incident-id">
                    Incident #{{ incident.id }}
                  </small>
                </td>

                <td>
                  <span
                    class="incident-status"
                    :class="
                      `incident-status--${incident.status}`
                    "
                  >
                    <AlertCircle
                      v-if="incident.status === 'open'"
                      :size="14"
                    />

                    <CheckCircle2
                      v-else
                      :size="14"
                    />

                    {{
                      incident.status === 'open'
                        ? 'Open'
                        : 'Resolved'
                    }}
                  </span>
                </td>

                <td>
                  {{ formatDate(incident.opened_at) }}
                </td>

                <td>
                  {{
                    incident.resolved_at
                      ? formatDate(incident.resolved_at)
                      : '—'
                  }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Business rule information -->
      <div class="incident-note">
        <Activity :size="18" />

        <p>
          Incidents automatically open after three
          consecutive failed checks and resolve after
          a successful check.
        </p>
      </div>
    </template>
  </div>
</template>

<style scoped>
.incidents-page {
  display: grid;
  gap: 24px;
  min-width: 0;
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

.stats-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18px;
}

.history-panel {
  min-width: 0;
  overflow: hidden;
}

.history-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  margin-bottom: 20px;
}

.history-heading h2 {
  margin-bottom: 6px;
}

.history-heading p {
  margin: 0;
  font-size: 0.8rem;
}

.incident-count {
  font-size: 0.75rem;
  white-space: nowrap;
}

.table-wrapper {
  width: 100%;
  overflow-x: auto;
}

.incident-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 0.8rem;
}

.incident-table th {
  padding: 12px;
  color: var(--muted);
  background: var(--surface-elevated);
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.incident-table td {
  padding: 18px 12px;
  border-bottom: 1px solid var(--line);
  vertical-align: middle;
  white-space: nowrap;
}

.incident-table tbody tr:last-child td {
  border-bottom: none;
}

.incident-table tbody tr:hover {
  background: var(--surface-elevated);
}

.endpoint-link {
  color: var(--ink);
  font-weight: 600;
  text-decoration: none;
}

.endpoint-link:hover {
  color: var(--accent);
}

.incident-id {
  display: block;
  margin-top: 6px;
  color: var(--muted);
  font-size: 0.7rem;
}

.incident-status {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 9px;
  border-radius: 6px;
  font-size: 0.7rem;
  font-weight: 600;
}

.incident-status--open {
  background: rgba(248, 113, 113, 0.1);
  color: var(--danger);
}

.incident-status--resolved {
  background: rgba(52, 211, 153, 0.1);
  color: var(--success);
}

.empty-state {
  display: grid;
  justify-items: center;
  gap: 12px;
  padding: 48px 20px;
  text-align: center;
}

.empty-state > svg {
  color: var(--muted);
}

.empty-state h2,
.empty-state p {
  margin: 0;
}

.feedback-error {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 16px;
  border: 1px solid rgba(248, 113, 113, 0.25);
  border-radius: 9px;
  background: rgba(248, 113, 113, 0.06);
  color: var(--danger);
  font-size: 0.85rem;
}

.feedback-error svg {
  flex-shrink: 0;
}

.incident-note {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px 16px;
  border: 1px solid var(--line);
  border-radius: 9px;
  color: var(--muted);
  background: var(--surface);
  font-size: 0.8rem;
  line-height: 1.6;
}

.incident-note svg {
  flex-shrink: 0;
  color: var(--accent);
}

.incident-note p {
  margin: 0;
}

.spinning {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }

  .page-heading {
    align-items: flex-start;
    flex-direction: column;
  }

  .history-heading {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>