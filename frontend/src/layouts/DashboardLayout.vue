<script setup>
import { computed } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import AppSidebar from '../components/AppSidebar.vue'

const route = useRoute()

const pageTitle = computed(() => route.meta.title ?? 'Overview')
</script>

<template>
  <div class="dashboard-layout">
    <AppSidebar />

    <div class="workspace">
      <header class="topbar">
        <div class="breadcrumb">
          <span>Workspace</span>
          <span>/</span>
          <strong>{{ pageTitle }}</strong>
        </div>

        <div class="workspace-label">EndpointWatch</div>
      </header>

      <main class="workspace-content">
        <RouterView :key="$route.path" />
      </main>
    </div>
  </div>
</template>

<style scoped>
.dashboard-layout {
  min-height: 100vh;
}

.workspace {
  min-height: 100vh;
  margin-left: 250px;
}

.topbar {
  position: sticky;
  top: 0;
  z-index: 20;

  display: flex;
  align-items: center;
  justify-content: space-between;

  height: 60px;
  padding: 0 32px;

  background: var(--background);
  border-bottom: 1px solid var(--line);
}

.breadcrumb {
  display: flex;
  align-items: center;
  gap: 10px;

  color: var(--muted);
  font-size: 0.8rem;
}

.breadcrumb strong {
  color: var(--ink);
  font-weight: 500;
}

.workspace-label {
  color: var(--muted);
  font-size: 0.75rem;
}

.workspace-content {
  max-width: 1600px;
  margin: 0 auto;
  padding: 32px;
}

@media (max-width: 768px) {
  .workspace {
    margin-left: 0;
  }

  .topbar {
    padding: 0 16px 0 70px;
  }

  .workspace-label {
    display: none;
  }

  .workspace-content {
    padding: 24px 16px;
  }
}
</style>
