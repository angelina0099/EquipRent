<template>
  <span :class="['badge', variantClass]">
    <span class="badge-dot"></span>
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  status: { type: String, required: true },
})

const MAP = {
  available: { label: 'Disponible', cls: 'badge--success' },
  unavailable: { label: 'Indisponible', cls: 'badge--danger' },
  maintenance: { label: 'Maintenance', cls: 'badge--warning' },
  pending: { label: 'En attente', cls: 'badge--warning' },
  confirmed: { label: 'Confirmee', cls: 'badge--success' },
  completed: { label: 'Terminee', cls: 'badge--info' },
  cancelled: { label: 'Annulee', cls: 'badge--danger' },
  admin: { label: 'Admin', cls: 'badge--info' },
  client: { label: 'Client', cls: 'badge--neutral' },
}

const variantClass = computed(() => MAP[props.status]?.cls || 'badge--neutral')
const label = computed(() => MAP[props.status]?.label || props.status)
</script>

<style scoped>
.badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border-radius: 999px;
  border: 1px solid transparent;
  padding: 0.2rem 0.6rem;
  font-size: 0.72rem;
  font-weight: 700;
  white-space: nowrap;
}

.badge-dot {
  width: 0.4rem;
  height: 0.4rem;
  border-radius: 999px;
  background: currentColor;
}

.badge--success {
  background: #ecfdf3;
  color: #15803d;
  border-color: #bbf7d0;
}

.badge--danger {
  background: #fef2f2;
  color: #b91c1c;
  border-color: #fecaca;
}

.badge--warning {
  background: #fffbeb;
  color: #b45309;
  border-color: #fde68a;
}

.badge--info {
  background: #eff6ff;
  color: #1d4ed8;
  border-color: #bfdbfe;
}

.badge--neutral {
  background: #f8fafc;
  color: #475569;
  border-color: #e2e8f0;
}
</style>
