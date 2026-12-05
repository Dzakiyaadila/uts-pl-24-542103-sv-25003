
<script setup>
import { computed } from 'vue'
import { getStatusLabel } from '../utils/monitoring'

const props = defineProps({
  status: {
    type: String,
    required: true,
  },
})

const label = computed(() =>
  getStatusLabel(props.status),
)
</script>

<template>
  <span
    class="monitor-status"
    :class="`monitor-status--${status}`"
  >
    <span class="status-dot" aria-hidden="true"></span>
    {{ label }}
  </span>
</template>


<style scoped>
.monitor-status {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 5px 10px;
  border: 1px solid transparent;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 600;
  white-space: nowrap;
}

.status-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: currentColor;
}

.monitor-status--healthy {
  background: rgba(52, 211, 153, 0.1);
  border-color: rgba(52, 211, 153, 0.2);
  color: #34d399;
}

.monitor-status--failed {
  background: rgba(248, 113, 113, 0.1);
  border-color: rgba(248, 113, 113, 0.2);
  color: #f87171;
}

.monitor-status--paused {
  background: rgba(161, 161, 170, 0.1);
  border-color: rgba(161, 161, 170, 0.2);
  color: #a1a1aa;
}

.monitor-status--pending {
  background: rgba(251, 191, 36, 0.1);
  border-color: rgba(251, 191, 36, 0.2);
  color: #fbbf24;
}
</style>