<template>
  <Teleport to="body">
    <Transition name="modal">
      <div v-if="modelValue" class="modal-overlay" @mousedown.self="$emit('update:modelValue', false)">
        <section :class="['modal-box', `modal-box--${size}`]" role="dialog" aria-modal="true">
          <header class="modal-header">
            <h3 class="modal-title">{{ title }}</h3>
            <button class="modal-close" type="button" aria-label="Fermer" @click="$emit('update:modelValue', false)">
              <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
            </button>
          </header>
          <div class="modal-body">
            <slot />
          </div>
          <footer v-if="$slots.footer" class="modal-footer">
            <slot name="footer" />
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: '' },
  size: { type: String, default: 'md' },
})

defineEmits(['update:modelValue'])
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  z-index: 1200;
  display: grid;
  place-items: center;
  padding: 1.2rem;
  background: rgba(15, 23, 42, 0.52);
  backdrop-filter: blur(4px);
}

.modal-box {
  width: 100%;
  max-height: min(88vh, 780px);
  overflow: auto;
  border-radius: 18px;
  border: 1px solid rgba(255, 255, 255, 0.35);
  background: linear-gradient(170deg, #ffffff, #f8fbff);
  box-shadow: 0 20px 60px rgba(15, 23, 42, 0.28);
}

.modal-box--sm { max-width: 420px; }
.modal-box--md { max-width: 580px; }
.modal-box--lg { max-width: 760px; }

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
  padding: 1.1rem 1.25rem 0;
}

.modal-title {
  font-size: 1rem;
  font-weight: 800;
  color: #0f172a;
}

.modal-close {
  width: 30px;
  height: 30px;
  display: grid;
  place-items: center;
  border-radius: 9px;
  color: #64748b;
}

.modal-close:hover {
  color: #0f172a;
  background: #eef4fb;
}

.modal-close svg {
  width: 16px;
  height: 16px;
}

.modal-body {
  padding: 1rem 1.25rem;
}

.modal-footer {
  padding: 0 1.25rem 1.1rem;
  display: flex;
  justify-content: flex-end;
  gap: 0.55rem;
}

.modal-enter-active,
.modal-leave-active {
  transition: opacity 0.2s ease;
}

.modal-enter-active .modal-box,
.modal-leave-active .modal-box {
  transition: transform 0.22s ease;
}

.modal-enter-from,
.modal-leave-to {
  opacity: 0;
}

.modal-enter-from .modal-box,
.modal-leave-to .modal-box {
  transform: translateY(10px) scale(0.98);
}
</style>
