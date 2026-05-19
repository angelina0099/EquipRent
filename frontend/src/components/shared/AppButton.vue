<!-- AppButton.vue -->
<template>
  <button
    v-bind="$attrs"
    :class="['app-btn', `app-btn--${variant}`, `app-btn--${size}`, { 'app-btn--loading': loading }]"
    :disabled="disabled || loading"
    @click="$emit('click', $event)"
  >
    <span v-if="loading" class="btn-spinner"></span>
    <slot />
  </button>
</template>

<script setup>
defineProps({
  variant:  { type: String,  default: 'default' },
  size:     { type: String,  default: 'md' },
  loading:  { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
})
defineEmits(['click'])
</script>

<style scoped>
.app-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border-radius: 10px;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid transparent;
  transition: all .15s;
  font-family: inherit;
  white-space: nowrap;
}
.app-btn:active:not(:disabled) { transform: scale(.98); }
.app-btn:disabled { opacity: .5; cursor: not-allowed; }

.app-btn--md  { padding: 7px 14px; font-size: .85rem; }
.app-btn--sm  { padding: 4px 10px; font-size: .78rem; }
.app-btn--lg  { padding: 10px 20px; font-size: .9rem; }

.app-btn--default { background: #fff; border-color: #dbe6f3; color: #1e293b; }
.app-btn--default:hover { background: #f8fbff; }
.app-btn--primary { background: linear-gradient(145deg, #f97316, #ea580c); border-color: #ea580c; color: #fff; box-shadow: 0 8px 18px rgba(249, 115, 22, .25); }
.app-btn--primary:hover { transform: translateY(-1px); }
.app-btn--danger  { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
.app-btn--danger:hover  { background: #fee2e2; }
.app-btn--ghost   { background: transparent; border-color: transparent; color: #475569; }
.app-btn--ghost:hover { background: #eef4fb; }

.btn-spinner {
  width: 13px; height: 13px;
  border: 2px solid currentColor; border-top-color: transparent;
  border-radius: 50%; animation: spin .7s linear infinite; flex-shrink: 0;
}
@keyframes spin { to { transform: rotate(360deg); } }
</style>
