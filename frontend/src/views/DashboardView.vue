
<script setup>
import { ref, computed, onMounted } from 'vue'
import { endpointService } from '../services/endpointService'
import StatusBadge from '../components/StatusBadge.vue'

import {
  getEndpointStatus,
  formatLatency,
  formatDate,
  getErrorMessage,
} from '../utils/monitoring'

const endpoints = ref([])
const loading = ref(true)
const errorMessage = ref('')

const summary = computed(() => ({
  total: endpoints.value.length,

  healthy: endpoints.value.filter(
    (endpoint) => getEndpointStatus(endpoint) === 'healthy',
  ).length,

  failed: endpoints.value.filter(
    (endpoint) => getEndpointStatus(endpoint) === 'failed',
  ).length,

  paused: endpoints.value.filter(
    (endpoint) => getEndpointStatus(endpoint) === 'paused',
  ).length,

  pending: endpoints.value.filter(
    (endpoint) => getEndpointStatus(endpoint) === 'pending',
  ).length,
}))

async function loadEndpoints() {
  loading.value = true
  errorMessage.value = ''

  try {
    endpoints.value = await endpointService.getAll()
  } catch (error) {
    errorMessage.value = getErrorMessage(error)
  } finally {
    loading.value = false
  }
}

onMounted(loadEndpoints)
</script>

<template>
  <main class="page">
    <header class="page-header">
      <div>
        <p class="muted">ENDPOINTWATCH</p>
        <h1>Monitoring Overview</h1>
        <p class="muted">
          Pantau kesehatan dan performa API.
        </p>
      </div>

      <button
        class="button"
        :disabled="loading"
        @click="loadEndpoints"
      >
        {{ loading ? 'Loading...' : 'Refresh' }}
      </button>
    </header>

    <p v-if="loading" role="status">
      Memuat data monitoring...
    </p>

    <section
      v-else-if="errorMessage"
      class="panel"
      role="alert"
    >
      <p>{{ errorMessage }}</p>

      <button
        class="button"
        @click="loadEndpoints"
      >
        Coba lagi
      </button>
    </section>

    <template v-else>
      <section class="summary-grid">
        <article
          v-for="(value, name) in summary"
          :key="name"
          class="panel summary-card"
        >
          <p class="muted">{{ name }}</p>
          <strong>{{ value }}</strong>
        </article>
      </section>

      <section class="panel">
        <h2>Monitored Endpoints</h2>

        <p
          v-if="!endpoints.length"
          class="muted"
        >
          Belum ada endpoint yang dipantau.
        </p>

        <div
          v-for="endpoint in endpoints"
          :key="endpoint.id"
          class="endpoint-row"
        >
          <div class="endpoint-info">
            <strong>{{ endpoint.name }}</strong>

            <p class="muted">
              {{ endpoint.url }}
            </p>

            <small class="muted">
              Last check:
              {{ formatDate(endpoint.latest_check?.checked_at) }}
            </small>
          </div>

          <div class="endpoint-result">
            <StatusBadge
              :status="getEndpointStatus(endpoint)"
            />

            <small>
              {{
                formatLatency(
                  endpoint.latest_check?.response_time_ms,
                )
              }}
            </small>
          </div>
        </div>
      </section>
    </template>
  </main>
</template>

<style scoped>
.summary-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.summary-card p {
  margin-bottom: 12px;
  text-transform: capitalize;
  font-size: 0.85rem;
}

.summary-card strong {
  font-size: 2rem;
}

.endpoint-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  padding: 20px 0;
  border-bottom: 1px solid var(--line);
}

.endpoint-row:last-child {
  border-bottom: none;
}

.endpoint-info {
  min-width: 0;
  overflow-wrap: anywhere;
}

.endpoint-info p {
  font-size: 0.85rem;
  margin: 6px 0;
}

.endpoint-result {
  display: grid;
  justify-items: end;
  gap: 8px;
}

@media (max-width: 640px) {
  .endpoint-row {
    align-items: start;
    flex-direction: column;
  }

  .endpoint-result {
    justify-items: start;
  }
}
</style>
