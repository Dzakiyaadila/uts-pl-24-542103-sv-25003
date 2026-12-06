<script setup>
defineProps({
  label: {
    type: String,
    required: true,
  },

  value: {
    type: [Number, String],
    required: true,
  },

  description: {
    type: String,
    default: '',
  },

  variant: {
    type: String,
    default: 'default',
  },
})
</script>

<template>
  <article class="stat-card" :class="`stat-card--${variant}`">
    <div class="stat-header">
      <span>{{ label }}</span>

      <div class="stat-icon">
        <slot name="icon" />
      </div>
    </div>

    <strong class="stat-value">
      {{ value }}
    </strong>

    <p class="stat-description">
      {{ description }}
    </p>
  </article>
</template>

<style scoped>
.stat-card {
  display: grid;
  gap: 14px;
  padding: 20px;

  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 12px;

  --stat-color: var(--ink);
}

.stat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;

  color: var(--muted);
  font-size: 0.8rem;
}

.stat-icon {
  display: grid;
  place-items: center;

  color: var(--stat-color);
}

.stat-value {
  color: var(--stat-color);
  font-size: 2rem;
  font-weight: 650;
  line-height: 1;
  font-variant-numeric: tabular-nums;
}

.stat-description {
  margin: 0;
  color: var(--muted);
  font-size: 0.7rem;
}

.stat-card--healthy {
  --stat-color: var(--success);
}

.stat-card--failed {
  --stat-color: var(--danger);
}

.stat-card--pending {
  --stat-color: var(--warning);
}

.stat-card--paused {
  --stat-color: var(--muted);
}
</style>
