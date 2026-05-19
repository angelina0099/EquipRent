import { reactive } from 'vue'

const state = reactive({
  toasts: [],
  nextId: 1,
})

export function useToast() {
  function add(type, message, duration = 3500) {
    const id = state.nextId++
    state.toasts.push({ id, type, message })
    setTimeout(() => remove(id), duration)
  }

  function remove(id) {
    const idx = state.toasts.findIndex(t => t.id === id)
    if (idx !== -1) state.toasts.splice(idx, 1)
  }

  return {
    toasts: state.toasts,
    success: (msg) => add('success', msg),
    error:   (msg) => add('error',   msg),
    info:    (msg) => add('info',    msg),
    warning: (msg) => add('warning', msg),
    remove,
  }
}
