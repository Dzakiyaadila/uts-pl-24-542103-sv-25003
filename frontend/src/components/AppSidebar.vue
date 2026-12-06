<script setup>
import { ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'

import {
  Activity,
  LayoutDashboard,
  Globe,
  AlertCircle,
  LogOut,
  Menu,
  X,
} from 'lucide-vue-next'

import api, { TOKEN_KEY } from '../services/api'

const router = useRouter()
const loggingOut = ref(false)
const mobileOpen = ref(false)

async function logout() {
  if (loggingOut.value) return

  loggingOut.value = true

  try {
    await api.post('/logout')
  } catch {
    // Local sign-out remains available
    // even when the server is unreachable.
  } finally {
    sessionStorage.removeItem(TOKEN_KEY)
    loggingOut.value = false

    await router.replace({ name: 'login' })
  }
}
</script>

<template>
  <button
    class="mobile-toggle"
    aria-label="Toggle navigation"
    :aria-expanded="mobileOpen"
    @click="mobileOpen = !mobileOpen"
  >
    <X v-if="mobileOpen" :size="22" />
    <Menu v-else :size="22" />
  </button>

  <aside class="sidebar" :class="{ 'sidebar--open': mobileOpen }">
    <RouterLink
      to="/dashboard"
      class="brand"
      @click="mobileOpen = false"
    >
      <div class="brand-icon">
        <Activity :size="23" />
      </div>

      <div>
        <strong>EndpointWatch</strong>
        <small>API Monitoring</small>
      </div>
    </RouterLink>

    <nav class="navigation">
      <p class="nav-label">WORKSPACE</p>

      <RouterLink
        to="/dashboard"
        class="nav-link"
        @click="mobileOpen = false"
      >
        <LayoutDashboard :size="18" />
        <span>Overview</span>
      </RouterLink>

      <RouterLink
        :to="{ name: 'endpoints' }"
        class="nav-link"
        :class="{
          'router-link-active': $route.path.startsWith('/endpoints'),
        }"
        @click="mobileOpen = false"
      >
        <Globe :size="18" />
        <span>Endpoints</span>
      </RouterLink>

      <RouterLink
        :to="{ name: 'incidents' }"
        class="nav-link"
        @click="mobileOpen = false"
      >
        <AlertCircle :size="18" />
        <span>Incidents</span>
      </RouterLink>

      <div class="nav-divider"></div>

      <p class="nav-label">MONITORING</p>

      <div class="monitor-info">
        <Activity :size="17" />

        <div>
          <span>Automatic checks</span>
          <small>Configured: every 60s</small>
        </div>
      </div>
    </nav>

    <div class="sidebar-footer">
      <div class="environment">
        <span class="environment-dot"></span>
        Development
      </div>

      <button
        class="logout-button"
        :disabled="loggingOut"
        @click="logout"
      >
        <LogOut :size="18" />

        {{ loggingOut ? 'Signing out...' : 'Sign out' }}
      </button>

      <small class="version">EndpointWatch v0.1.0</small>
    </div>
  </aside>
</template>

<style scoped>
.sidebar {
  position: fixed;
  inset: 0 auto 0 0;
  z-index: 30;

  display: flex;
  flex-direction: column;

  width: 250px;
  padding: 26px 18px;

  background: #111113;
  border-right: 1px solid var(--line);
}

.brand {
  display: flex;
  align-items: center;
  gap: 11px;
  padding: 8px 4px;
  text-decoration: none;
}

.brand-icon {
  display: grid;
  place-items: center;

  width: 40px;
  height: 40px;

  background: rgba(52, 211, 153, 0.12);
  color: var(--accent);
  border-radius: 10px;
}

.brand strong {
  display: block;
  font-size: 0.92rem;
}

.brand small {
  display: block;
  margin-top: 4px;
  color: var(--muted);
  font-size: 0.7rem;
}

.navigation {
  display: grid;
  gap: 6px;
  margin-top: 46px;
}

.nav-label {
  padding: 0 12px;
  margin-bottom: 10px;

  color: #71717a;
  font-size: 0.65rem;
  letter-spacing: 0.1em;
  font-weight: 700;
}

.nav-link {
  display: flex;
  align-items: center;
  gap: 11px;

  min-height: 44px;
  padding: 11px 12px;

  border-radius: 8px;
  color: var(--muted);
  font-size: 0.875rem;
  text-decoration: none;
}

.nav-link:hover {
  background: var(--surface-hover);
  color: var(--ink);
}

.nav-link.router-link-active {
  background: rgba(52, 211, 153, 0.1);
  color: var(--accent);
  font-weight: 600;
}

.nav-link--disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.nav-link small {
  margin-left: auto;
  font-size: 0.65rem;
}

.nav-divider {
  height: 1px;
  margin: 20px 0;
  background: var(--line);
}

.monitor-info {
  display: flex;
  align-items: start;
  gap: 10px;
  padding: 10px 12px;
  color: var(--muted);
  font-size: 0.8rem;
}

.monitor-info svg {
  color: var(--accent);
}

.monitor-info small {
  display: block;
  margin-top: 6px;
  font-size: 0.7rem;
}

.sidebar-footer {
  display: grid;
  gap: 16px;
  margin-top: auto;
}

.environment {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px;

  border: 1px solid var(--line);
  border-radius: 8px;

  color: var(--muted);
  font-size: 0.75rem;
}

.environment-dot {
  width: 7px;
  height: 7px;

  background: var(--warning);
  border-radius: 50%;
}

.logout-button {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px;

  border: none;
  background: transparent;
  color: var(--muted);
  text-align: left;
  font-size: 0.85rem;
}

.logout-button:hover {
  color: var(--danger);
}

.logout-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.version {
  padding-left: 12px;
  color: #71717a;
  font-size: 0.7rem;
}

.mobile-toggle {
  display: none;
}

@media (max-width: 768px) {
  .sidebar {
    top: 60px;
    transform: translateX(-100%);
    transition: transform 200ms ease;
  }

  .sidebar--open {
    transform: translateX(0);
  }

  .mobile-toggle {
    position: fixed;
    top: 12px;
    left: 16px;
    z-index: 40;

    display: grid;
    place-items: center;

    width: 38px;
    height: 38px;

    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 8px;
    color: var(--ink);
  }
}
</style>
