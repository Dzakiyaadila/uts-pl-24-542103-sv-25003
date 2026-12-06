<script setup>
import { computed } from 'vue'
import { formatDate } from '../utils/monitoring'

const props = defineProps({
  checks: {
    type: Array,
    required: true,
  },

  threshold: {
    type: Number,
    default: 1000,
  },
})

const width = 760
const height = 260

const padding = {
  top: 20,
  right: 24,
  bottom: 30,
  left: 65,
}

const plotWidth = width - padding.left - padding.right

const plotHeight = height - padding.top - padding.bottom

const chronologicalChecks = computed(() => [...props.checks].reverse())

const measuredChecks = computed(() =>
  props.checks.filter((check) => typeof check.response_time_ms === 'number'),
)

const maxY = computed(() => {
  const values = measuredChecks.value.map((check) => check.response_time_ms)

  const maximum = Math.max(...values, props.threshold, 100)

  return Math.ceil(maximum / 100) * 100
})

function getX(index) {
  const count = chronologicalChecks.value.length

  if (count <= 1) {
    return padding.left + plotWidth / 2
  }

  return padding.left + (index / (count - 1)) * plotWidth
}

function getY(value) {
  return padding.top + plotHeight - (value / maxY.value) * plotHeight
}

const ticks = computed(() =>
  Array.from({ length: 5 }, (_, index) => Math.round((maxY.value / 4) * index)),
)

const points = computed(() =>
  chronologicalChecks.value.map((check, index) => ({
    id: check.id,
    x: getX(index),

    y: typeof check.response_time_ms === 'number' ? getY(check.response_time_ms) : null,

    latency: check.response_time_ms,
    success: check.is_success,
    checkedAt: check.checked_at,
  })),
)

const segments = computed(() => {
  const result = []
  let current = []

  for (const point of points.value) {
    if (point.y === null) {
      if (current.length) {
        result.push(current)
      }

      current = []
    } else {
      current.push(point)
    }
  }

  if (current.length) {
    result.push(current)
  }

  return result.map((segment) => segment.map((point) => `${point.x},${point.y}`).join(' '))
})

const visiblePoints = computed(() => points.value.filter((point) => point.y !== null))

const thresholdY = computed(() => getY(props.threshold))
</script>

<template>
  <section class="panel chart-panel">
    <header class="chart-header">
      <div>
        <h2>Response time history</h2>

        <p class="muted">Latest {{ checks.length }} checks · milliseconds</p>
      </div>

      <span class="threshold-label"> Threshold: {{ threshold }} ms </span>
    </header>

    <div v-if="!measuredChecks.length" class="chart-empty muted">
      No measured response times available.
    </div>

    <template v-else>
      <div class="chart-container">
        <svg
          :viewBox="`0 0 ${width} ${height}`"
          class="latency-chart"
          role="img"
          aria-label="Response time history in milliseconds"
        >
          <g v-for="tick in ticks" :key="tick">
            <line
              :x1="padding.left"
              :x2="width - padding.right"
              :y1="getY(tick)"
              :y2="getY(tick)"
              class="grid-line"
            />

            <text :x="padding.left - 12" :y="getY(tick) + 4" text-anchor="end" class="axis-label">
              {{ tick }}
            </text>
          </g>

          <line
            :x1="padding.left"
            :x2="width - padding.right"
            :y1="thresholdY"
            :y2="thresholdY"
            class="threshold-line"
          />

          <polyline
            v-for="(segment, index) in segments"
            :key="index"
            :points="segment"
            class="latency-line"
          />

          <circle
            v-for="point in visiblePoints"
            :key="point.id"
            :cx="point.x"
            :cy="point.y"
            r="4"
            :fill="point.success ? '#34d399' : '#f87171'"
          >
            <title>{{ formatDate(point.checkedAt) }}: {{ point.latency }} ms</title>
          </circle>

          <text :x="padding.left" :y="height - 8" class="axis-label">Oldest check</text>

          <text :x="width - padding.right" :y="height - 8" text-anchor="end" class="axis-label">
            Latest check
          </text>
        </svg>
      </div>

      <div class="chart-legend">
        <span>
          <i class="dot dot--healthy"></i>
          Successful
        </span>

        <span>
          <i class="dot dot--failed"></i>
          Failed
        </span>

        <span>
          <i class="threshold-mark"></i>
          Current threshold
        </span>
      </div>

      <p class="chart-note muted">
        Points follow check order. Checks without measured latency appear as gaps.
      </p>
    </template>
  </section>
</template>

<style scoped>
.chart-header {
  display: flex;
  justify-content: space-between;
  align-items: start;
  gap: 15px;
}

.chart-header h2 {
  margin-bottom: 6px;
}

.chart-header p {
  font-size: 0.8rem;
}

.threshold-label {
  color: var(--warning);
  font-size: 0.75rem;
  white-space: nowrap;
}

.chart-container {
  width: 100%;
  overflow-x: auto;
}

.latency-chart {
  display: block;
  width: 100%;
  min-width: 480px;
}

.grid-line {
  stroke: var(--line);
  stroke-width: 1;
}

.axis-label {
  fill: var(--muted);
  font-size: 11px;
}

.threshold-line {
  stroke: var(--warning);
  stroke-width: 1.5;
  stroke-dasharray: 6 5;
}

.latency-line {
  fill: none;
  stroke: var(--accent);
  stroke-width: 2;
  stroke-linejoin: round;
  stroke-linecap: round;
}

.chart-legend {
  display: flex;
  flex-wrap: wrap;
  gap: 20px;
  justify-content: center;
  margin-top: 12px;
}

.chart-legend span {
  display: flex;
  align-items: center;
  gap: 7px;
  color: var(--muted);
  font-size: 0.75rem;
}

.dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
}

.dot--healthy {
  background: var(--success);
}

.dot--failed {
  background: var(--danger);
}

.threshold-mark {
  width: 14px;
  border-top: 2px dashed var(--warning);
}

.chart-note {
  margin: 18px 0 0;
  font-size: 0.7rem;
  text-align: center;
}

.chart-empty {
  padding: 60px 20px;
  text-align: center;
  font-size: 0.85rem;
}

@media (max-width: 640px) {
  .chart-header {
    flex-direction: column;
  }
}
</style>
