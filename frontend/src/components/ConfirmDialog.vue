<script setup>
import { ref, watch, onMounted } from 'vue'
import { AlertTriangle, X } from 'lucide-vue-next'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    default: 'Confirm action',
  },
  message: {
    type: String,
    required: true,
  },
  confirmLabel: {
    type: String,
    default: 'Confirm',
  },
  pending: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['close', 'confirm'])

const dialog = ref(null)

function syncDialog() {
  if (!dialog.value) return

  if (props.open && !dialog.value.open) {
    dialog.value.showModal()
  } else if (!props.open && dialog.value.open) {
    dialog.value.close()
  }
}

function close() {
  if (!props.pending) {
    emit('close')
  }
}

onMounted(syncDialog)

watch(() => props.open, syncDialog)
</script>

<template>
  <dialog
    ref="dialog"
    class="confirm-dialog"
    aria-labelledby="confirm-dialog-title"
    @cancel.prevent="close"
  >
    <section class="dialog">
      <header class="dialog-header">
        <div class="warning-icon">
          <AlertTriangle :size="23" />
        </div>

        <button
          type="button"
          class="close-button"
          aria-label="Close dialog"
          :disabled="pending"
          @click="close"
        >
          <X :size="20" />
        </button>
      </header>

      <h2 id="confirm-dialog-title">{{ title }}</h2>

      <p class="muted description">
        {{ message }}
      </p>

      <footer class="dialog-actions">
        <button type="button" class="button" :disabled="pending" autofocus @click="close">
          Cancel
        </button>

        <button
          type="button"
          class="button danger-confirm"
          :disabled="pending"
          @click="emit('confirm')"
        >
          {{ pending ? 'Processing...' : confirmLabel }}
        </button>
      </footer>
    </section>
  </dialog>
</template>

<style scoped>
.confirm-dialog {
  width: min(440px, calc(100% - 32px));
  max-height: calc(100dvh - 40px);
  padding: 0;
  border: 1px solid #3f3f46;
  border-radius: 16px;
  background: var(--surface);
  color: var(--ink);
}

.confirm-dialog::backdrop {
  background: rgba(0, 0, 0, 0.76);
  backdrop-filter: blur(4px);
}

.dialog {
  padding: 26px;
}

.dialog-header {
  display: flex;
  justify-content: space-between;
  align-items: start;
  margin-bottom: 24px;
}

.warning-icon {
  display: grid;
  place-items: center;
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: rgba(248, 113, 113, 0.1);
  color: var(--danger);
}

.close-button {
  padding: 4px;
  border: none;
  background: transparent;
  color: var(--muted);
}

.description {
  font-size: 0.875rem;
  line-height: 1.7;
  margin-bottom: 28px;
}

.dialog-actions {
  display: flex;
  justify-content: end;
  gap: 10px;
}

.danger-confirm {
  background: #dc2626;
  color: white;
  border-color: #dc2626;
}

.danger-confirm:hover {
  background: #b91c1c;
}
</style>
