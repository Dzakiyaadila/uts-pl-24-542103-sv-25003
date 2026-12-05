<script setup>
import { computed } from 'vue'
import { formatDate, formatLatency, calculateUptime } from '../utils/monitoring'

const props = defineProps({
  checks: {
    type: Array,
    required: true,
  },
})

const chronologicalChecks = computed(() => [...props.checks].reverse())

const successRate = computed(() => calculateUptime(props.checks))

function getTooltip(check) {
  return [
    formatDate(check.checked_at),
    check.is_success ? 'Passed' : 'Failed',
    `HTTP: ${check.status_code ?? '—'}`,
    `Latency: ${formatLatency(check.response_time_ms)}`,
    check.failure_message,
  ]
    .filter(Boolean)
    .join('\n')
}
</script>

<template>
  <section class="panel timeline-panel">
    <header class="timeline-header">
      <div>
        <h2>Check availability</h2>

        <p class="muted">Success rate of the latest {{ checks.length }} checks</p>
      </div>

      <strong class="success-rate">
        {{ successRate === null ? '—' : `${successRate.toFixed(2)}%` }}
      </strong>
    </header>

    <div v-if="checks.length" class="timeline">
      <div
        v-for="check in chronologicalChecks"
        :key="check.id"
        class="timeline-bar"
        :class="check.is_success ? 'timeline-bar--healthy' : 'timeline-bar--failed'"
        :title="getTooltip(check)"
        :aria-label="getTooltip(check)"
        role="img"
      ></div>
    </div>

    <p v-else class="muted empty-message">No monitoring history available.</p>

    <div v-if="checks.length" class="timeline-labels">
      <span>
        {{ formatDate(chronologicalChecks[0]?.checked_at) }}
      </span>

      <span>
        {{ formatDate(chronologicalChecks[chronologicalChecks.length - 1]?.checked_at) }}
      </span>
    </div>

    <footer class="timeline-footer">
      <span>
        <i class="legend-dot healthy"></i>
        Passed
      </span>

      <span>
        <i class="legend-dot failed"></i>
        Failed
      </span>
    </footer>
  </section>
</template>

<style scoped>
.timeline-header {
  display: flex;
  justify-content: space-between;
  align-items: start;
  gap: 16px;
}

.timeline-header h2 {
  margin-bottom: 6px;
}

.timeline-header p {
  font-size: 0.8rem;
}

.success-rate {
  font-size: 1.5rem;
  font-variant-numeric: tabular-nums;
}

.timeline {
  display: flex;
  gap: 4px;
  margin: 18px 0 10px;
}

.timeline-bar {
  height: 30px;
  flex: 1;
  min-width: 0;
  border-radius: 3px;
  transition: opacity 150ms ease;
}

.timeline-bar:hover {
  opacity: 0.65;
}

.timeline-bar--healthy {
  background: var(--success);
}

.timeline-bar--failed {
  background: var(--danger);
}

.timeline-labels {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  color: var(--muted);
  font-size: 0.7rem;
}

.timeline-footer {
  display: flex;
  gap: 18px;
  margin-top: 22px;
}

.timeline-footer span {
  display: flex;
  align-items: center;
  gap: 7px;
  color: var(--muted);
  font-size: 0.75rem;
}

.legend-dot {
  width: 8px;
  height: 8px;
  border-radius: 2px;
}

.healthy {
  background: var(--success);
}

.failed {
  background: var(--danger);
}

.empty-message {
  padding: 20px 0;
  text-align: center;
  font-size: 0.85rem;
}

@media (max-width: 640px) {
  .timeline {
    gap: 2px;
  }
}
</style>
