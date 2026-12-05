<script setup>
import { computed } from 'vue'

const props = defineProps({
  summary: {
    type: Object,
    required: true,
  },
})

const circumference = 2 * Math.PI * 44

const segments = computed(() => {
  const items = [
    {
      label: 'Healthy',
      value: props.summary.healthy,
      color: '#34d399',
    },
    {
      label: 'Failed',
      value: props.summary.failed,
      color: '#f87171',
    },
    {
      label: 'Paused',
      value: props.summary.paused,
      color: '#71717a',
    },
    {
      label: 'Pending',
      value: props.summary.pending,
      color: '#fbbf24',
    },
  ]

  const total = props.summary.total
  let offset = 0

  return items.map((item) => {
    const percentage = total ? item.value / total : 0

    const length = percentage * circumference

    const segment = {
      ...item,
      length,
      offset,
    }

    offset += length

    return segment
  })
})
</script>

<template>
  <section class="panel health-panel">
    <header>
      <h2>Endpoint health distribution</h2>

      <p class="muted">Current status of all monitored endpoints</p>
    </header>

    <div class="chart-content">
      <svg
        viewBox="0 0 120 120"
        class="donut-chart"
        role="img"
        :aria-label="`Endpoint distribution: ${summary.total} endpoints`"
      >
        <circle cx="60" cy="60" r="44" fill="none" stroke="#27272a" stroke-width="13" />

        <circle
          v-for="segment in segments"
          :key="segment.label"
          cx="60"
          cy="60"
          r="44"
          fill="none"
          :stroke="segment.color"
          stroke-width="13"
          :stroke-dasharray="`${segment.length} ${circumference}`"
          :stroke-dashoffset="-segment.offset"
          transform="rotate(-90 60 60)"
        />

        <text x="60" y="59" text-anchor="middle" class="chart-total">
          {{ summary.total }}
        </text>

        <text x="60" y="74" text-anchor="middle" class="chart-label">Endpoints</text>
      </svg>

      <div class="chart-legend">
        <div v-for="segment in segments" :key="segment.label" class="legend-row">
          <span
            class="legend-dot"
            :style="{
              background: segment.color,
            }"
          ></span>

          <span class="muted">
            {{ segment.label }}
          </span>

          <strong>
            {{ segment.value }}
          </strong>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.health-panel header p {
  font-size: 0.8rem;
}

.chart-content {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 40px;
  padding: 12px 0;
}

.donut-chart {
  width: 160px;
  max-width: 45%;
  flex-shrink: 0;
}

.chart-total {
  fill: var(--ink);
  font-size: 24px;
  font-weight: 650;
}

.chart-label {
  fill: var(--muted);
  font-size: 9px;
}

.chart-legend {
  display: grid;
  gap: 18px;
  flex: 1;
  max-width: 240px;
}

.legend-row {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 0.85rem;
}

.legend-row strong {
  margin-left: auto;
  font-variant-numeric: tabular-nums;
}

.legend-dot {
  width: 9px;
  height: 9px;
  border-radius: 50%;
}

@media (max-width: 480px) {
  .chart-content {
    gap: 16px;
  }
}
</style>
