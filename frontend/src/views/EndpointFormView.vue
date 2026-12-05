<script setup>
import { ref, reactive, computed, onMounted } from 'vue'

import { useRoute, useRouter, RouterLink } from 'vue-router'

import {
  ArrowLeft,
  Globe,
  Settings2,
  Save,
  AlertCircle,
  RefreshCw,
  ShieldCheck,
} from 'lucide-vue-next'

import { endpointService } from '../services/endpointService'
import { getErrorMessage } from '../utils/monitoring'

const route = useRoute()
const router = useRouter()

const isEdit = computed(() => route.name === 'endpoint-edit')

const loading = ref(false)
const saving = ref(false)
const loadFailed = ref(false)
const errorMessage = ref('')
const errors = ref({})

const form = reactive({
  name: '',
  url: '',
  expected_status: 200,
  timeout_seconds: 5,
  latency_threshold_ms: 1000,
  expect_json: false,
  is_active: true,
})

async function loadEndpoint() {
  if (!isEdit.value) return

  loading.value = true
  loadFailed.value = false
  errorMessage.value = ''

  try {
    const endpoint = await endpointService.getById(route.params.id)

    Object.assign(form, {
      name: endpoint.name,
      url: endpoint.url,
      expected_status: endpoint.expected_status,
      timeout_seconds: endpoint.timeout_seconds,
      latency_threshold_ms: endpoint.latency_threshold_ms,
      expect_json: endpoint.expect_json,
      is_active: endpoint.is_active,
    })
  } catch (error) {
    loadFailed.value = true
    errorMessage.value = getErrorMessage(error)
  } finally {
    loading.value = false
  }
}

async function submit() {
  if (saving.value || loading.value || loadFailed.value) {
    return
  }

  saving.value = true
  errorMessage.value = ''
  errors.value = {}

  const payload = {
    ...form,
    name: form.name.trim(),
    url: form.url.trim(),
  }

  try {
    if (isEdit.value) {
      await endpointService.update(route.params.id, payload)
    } else {
      await endpointService.create(payload)
    }

    await router.push({ name: 'endpoints' })
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors ?? {}

      errorMessage.value = 'Please correct the invalid configuration.'
    } else {
      errorMessage.value = getErrorMessage(error)
    }
  } finally {
    saving.value = false
  }
}

onMounted(loadEndpoint)
</script>

<template>
  <div class="form-page">
    <RouterLink :to="{ name: 'endpoints' }" class="back-link">
      <ArrowLeft :size="17" />
      Back to endpoints
    </RouterLink>

    <header class="form-heading">
      <p class="eyebrow">MONITORING CONFIGURATION</p>

      <h1>
        {{ isEdit ? 'Edit endpoint' : 'Add endpoint' }}
      </h1>

      <p class="muted">
        {{
          isEdit
            ? 'Update your endpoint monitoring settings.'
            : 'Configure a new HTTP monitoring target.'
        }}
      </p>
    </header>

    <div v-if="errorMessage" class="error-banner" role="alert">
      <AlertCircle :size="18" />
      {{ errorMessage }}
    </div>

    <section v-if="loading" class="panel loading-state" role="status">
      <RefreshCw :size="26" class="spinning" />
      Loading endpoint configuration...
    </section>

    <section v-else-if="loadFailed" class="panel loading-state">
      <p>Unable to load endpoint configuration.</p>

      <button class="button" @click="loadEndpoint">Try again</button>
    </section>

    <form v-else class="endpoint-form" @submit.prevent="submit">
      <fieldset :disabled="saving">
        <section class="panel form-section">
          <header class="section-heading">
            <div class="section-icon">
              <Globe :size="20" />
            </div>

            <div>
              <h2>General information</h2>

              <p class="muted">Identify the endpoint you want to monitor.</p>
            </div>
          </header>

          <div class="field">
            <label for="name">Endpoint name</label>

            <input
              id="name"
              v-model="form.name"
              type="text"
              maxlength="100"
              placeholder="Example Website"
              required
            />

            <p v-if="errors.name" class="field-error">
              {{ errors.name[0] }}
            </p>
          </div>

          <div class="field">
            <label for="url">Target URL</label>

            <div class="url-input">
              <span>GET</span>

              <input
                id="url"
                v-model="form.url"
                type="url"
                maxlength="2048"
                placeholder="https://example.com"
                required
              />
            </div>

            <p v-if="errors.url" class="field-error">
              {{ errors.url[0] }}
            </p>

            <div class="security-note">
              <ShieldCheck :size="17" />

              <div>
                <strong>Allowed targets only</strong>

                <p>URLs must be registered in the server's monitoring allowlist.</p>

                <small> Default demo targets: https://example.com and https://example.org </small>
              </div>
            </div>
          </div>
        </section>

        <section class="panel form-section">
          <header class="section-heading">
            <div class="section-icon">
              <Settings2 :size="20" />
            </div>

            <div>
              <h2>Monitoring configuration</h2>

              <p class="muted">Define what counts as a successful response.</p>
            </div>
          </header>

          <div class="form-grid">
            <div class="field">
              <label for="expected-status"> Expected HTTP status </label>

              <input
                id="expected-status"
                v-model.number="form.expected_status"
                type="number"
                min="100"
                max="599"
                required
              />

              <small class="muted"> HTTP status that the target must return. </small>

              <p v-if="errors.expected_status" class="field-error">
                {{ errors.expected_status[0] }}
              </p>
            </div>

            <div class="field">
              <label for="timeout"> Timeout (seconds) </label>

              <input
                id="timeout"
                v-model.number="form.timeout_seconds"
                type="number"
                min="1"
                max="30"
                required
              />

              <small class="muted"> Maximum time allowed for an HTTP request. </small>

              <p v-if="errors.timeout_seconds" class="field-error">
                {{ errors.timeout_seconds[0] }}
              </p>
            </div>

            <div class="field">
              <label for="latency-threshold"> Latency threshold (ms) </label>

              <input
                id="latency-threshold"
                v-model.number="form.latency_threshold_ms"
                type="number"
                min="100"
                max="30000"
                required
              />

              <small class="muted">
                Fail the check when measured latency exceeds this value.
              </small>

              <p v-if="errors.latency_threshold_ms" class="field-error">
                {{ errors.latency_threshold_ms[0] }}
              </p>
            </div>
          </div>

          <div class="toggle-section">
            <label class="toggle-row">
              <div>
                <strong>Require valid JSON</strong>

                <p class="muted">Fail the check when the response is not valid JSON.</p>
              </div>

              <input
                v-model="form.expect_json"
                type="checkbox"
                class="switch-input"
                role="switch"
              />
            </label>

            <p v-if="errors.expect_json" class="field-error">
              {{ errors.expect_json[0] }}
            </p>

            <label class="toggle-row">
              <div>
                <strong>Automatic monitoring</strong>

                <p class="muted">Automatically schedule checks every 60 seconds.</p>
              </div>

              <input v-model="form.is_active" type="checkbox" class="switch-input" role="switch" />
            </label>

            <p v-if="errors.is_active" class="field-error">
              {{ errors.is_active[0] }}
            </p>
          </div>
        </section>
      </fieldset>

      <footer class="form-actions">
        <RouterLink :to="{ name: 'endpoints' }" class="button" v-if="!saving"> Cancel </RouterLink>

        <button type="submit" class="button button--primary" :disabled="saving">
          <RefreshCw v-if="saving" :size="17" class="spinning" />

          <Save v-else :size="17" />

          {{ saving ? 'Saving...' : isEdit ? 'Save changes' : 'Create endpoint' }}
        </button>
      </footer>
    </form>
  </div>
</template>

<style scoped>
.form-page {
  display: grid;
  gap: 24px;
  max-width: 850px;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  width: fit-content;
  color: var(--muted);
  text-decoration: none;
  font-size: 0.8rem;
}

.back-link:hover {
  color: var(--accent);
}

.eyebrow {
  color: var(--accent);
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.12em;
}

.form-heading h1 {
  margin-bottom: 8px;
}

.form-heading > p:last-child {
  margin: 0;
  font-size: 0.875rem;
}

.endpoint-form,
fieldset {
  display: grid;
  gap: 20px;
}

fieldset {
  min-width: 0;
  margin: 0;
  padding: 0;
  border: none;
}

.form-section {
  display: grid;
  gap: 24px;
}

.section-heading {
  display: flex;
  align-items: center;
  gap: 12px;
}

.section-heading h2 {
  margin-bottom: 5px;
}

.section-heading p {
  margin: 0;
  font-size: 0.75rem;
}

.section-icon {
  display: grid;
  place-items: center;
  width: 42px;
  height: 42px;
  flex-shrink: 0;

  border-radius: 10px;
  color: var(--accent);
  background: rgba(52, 211, 153, 0.1);
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 22px;
}

.field small {
  font-size: 0.7rem;
  line-height: 1.5;
}

.url-input {
  display: flex;
  align-items: center;
  overflow: hidden;

  background: var(--background);
  border: 1px solid #3f3f46;
  border-radius: 8px;
}

.url-input:focus-within {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
}

.url-input span {
  padding: 0 14px;
  border-right: 1px solid var(--line);
  color: var(--accent);
  font-size: 0.75rem;
  font-weight: 700;
}

.url-input input {
  border: none;
  outline: none;
  min-width: 0;
}

.url-input input:focus {
  outline: none;
}

.security-note {
  display: flex;
  align-items: start;
  gap: 10px;

  padding: 14px;
  border: 1px solid rgba(96, 165, 250, 0.15);
  background: rgba(96, 165, 250, 0.05);
  border-radius: 8px;

  color: var(--info);
  font-size: 0.75rem;
  line-height: 1.6;
}

.security-note svg {
  flex-shrink: 0;
}

.security-note p {
  margin: 5px 0;
}

.toggle-section {
  display: grid;
  gap: 18px;
  padding-top: 20px;
  border-top: 1px solid var(--line);
}

.toggle-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 20px;
}

.toggle-row strong {
  font-size: 0.85rem;
}

.toggle-row p {
  margin: 5px 0 0;
  font-size: 0.75rem;
  line-height: 1.5;
}

.switch-input {
  appearance: none;
  position: relative;

  width: 40px;
  height: 23px;
  flex-shrink: 0;
  margin: 0;

  border: none;
  border-radius: 20px;
  background: #3f3f46;
  cursor: pointer;
  transition: background 150ms ease;
}

.switch-input::before {
  content: '';
  position: absolute;
  top: 3px;
  left: 3px;

  width: 17px;
  height: 17px;

  border-radius: 50%;
  background: #d4d4d8;
  transition: transform 150ms ease;
}

.switch-input:checked {
  background: var(--accent);
}

.switch-input:checked::before {
  transform: translateX(17px);
  background: var(--background);
}

.switch-input:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 3px;
}

.switch-input:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.form-actions {
  display: flex;
  justify-content: end;
  gap: 12px;
}

.error-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 15px;

  border: 1px solid rgba(248, 113, 113, 0.25);
  border-radius: 8px;
  background: rgba(248, 113, 113, 0.06);
  color: var(--danger);
  font-size: 0.85rem;
}

.loading-state {
  display: grid;
  justify-items: center;
  gap: 14px;
  padding: 40px;
  color: var(--muted);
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
  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
