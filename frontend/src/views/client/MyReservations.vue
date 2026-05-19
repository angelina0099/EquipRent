<template>
  <div>
    <div class="page-header">
      <div>
        <h2 class="section-title">Mes réservations</h2>
        <p class="section-sub">Consultez et gérez vos locations en cours</p>
      </div>
      <RouterLink to="/catalogue" class="btn-new">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/></svg>
        Nouvelle réservation
      </RouterLink>
    </div>

    <!-- Filters -->
    <div class="filter-tabs">
      <button
        v-for="tab in tabs"
        :key="tab.value"
        :class="['tab', { active: activeTab === tab.value }]"
        @click="activeTab = tab.value"
      >
        {{ tab.label }}
        <span class="tab-count">{{ countByStatus(tab.value) }}</span>
      </button>
    </div>

    <!-- Loading -->
    <div v-if="resStore.loading" class="loading-rows">
      <div v-for="n in 4" :key="n" class="skeleton-row" />
    </div>

    <!-- Empty -->
    <div v-else-if="filtered.length === 0" class="empty-state">
      <svg viewBox="0 0 64 64" fill="none"><rect x="8" y="12" width="48" height="40" rx="4" stroke="#cbd5e1" stroke-width="2"/><path d="M20 26h24M20 34h16" stroke="#cbd5e1" stroke-width="2" stroke-linecap="round"/></svg>
      <h3>Aucune réservation</h3>
      <p>Vous n'avez aucune réservation {{ activeTab !== 'all' ? 'dans cette catégorie' : '' }}.</p>
      <RouterLink to="/catalogue" class="btn-go">Parcourir le catalogue</RouterLink>
    </div>

    <!-- Table -->
    <div v-else class="res-table-wrap">
      <table class="res-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Équipement</th>
            <th>Période</th>
            <th>Quantité</th>
            <th>Total</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="r in filtered" :key="r.id">
            <td class="id-cell">#{{ r.id }}</td>
            <td>
              <div class="eq-cell">
                <div class="eq-dot" :style="{ background: catColor(r.equipment?.category_id) }"></div>
                <div>
                  <div class="eq-cell-name">{{ r.equipment?.name }}</div>
                  <div class="eq-cell-cat">{{ r.equipment?.category?.name }}</div>
                </div>
              </div>
            </td>
            <td>
              <div class="date-range">
                <span>{{ formatDate(r.start_date) }}</span>
                <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                <span>{{ formatDate(r.end_date) }}</span>
              </div>
              <div class="days-count">{{ daysBetween(r.start_date, r.end_date) }} jour(s)</div>
            </td>
            <td class="qty-cell">{{ r.quantity }}</td>
            <td class="price-cell">{{ fmtP(r.total_price) }}</td>
            <td><StatusBadge :status="r.status" /></td>
            <td>
              <div class="actions-cell">
                <button
                  v-if="r.status === 'pending' || r.status === 'confirmed'"
                  class="btn-cancel"
                  @click="handleCancel(r)"
                  :disabled="cancelling === r.id"
                >
                  <span v-if="cancelling === r.id" class="spinner" />
                  <template v-else>Annuler</template>
                </button>
                <span v-else class="no-action">—</span>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Confirm cancel modal -->
    <BaseModal v-model="showConfirm" title="Confirmer l'annulation">
      <div class="confirm-body">
        <svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        <div>
          <p class="confirm-q">Annuler cette réservation ?</p>
          <p class="confirm-sub">La réservation <strong>#{{ selectedRes?.id }}</strong> sera annulée et le matériel remis en stock.</p>
        </div>
      </div>
      <template #footer>
        <button class="btn-modal-cancel" @click="showConfirm = false">Non, garder</button>
        <button class="btn-modal-confirm" @click="confirmCancel" :disabled="cancelling">Oui, annuler</button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useReservationStore } from '@/stores/reservation'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/shared/StatusBadge.vue'
import BaseModal from '@/components/shared/BaseModal.vue'

const resStore  = useReservationStore()
const toast     = useToast()
const activeTab = ref('all')
const cancelling = ref(null)
const showConfirm = ref(false)
const selectedRes = ref(null)

const tabs = [
  { label: 'Toutes',     value: 'all' },
  { label: 'En attente', value: 'pending' },
  { label: 'Confirmées', value: 'confirmed' },
  { label: 'Terminées',  value: 'completed' },
  { label: 'Annulées',   value: 'cancelled' },
]

const CAT_COLORS = { 1:'#475569', 2:'#7c3aed', 3:'#0284c7', 4:'#16a34a', 5:'#d97706', 6:'#dc2626' }
const catColor = (id) => CAT_COLORS[id] || '#94a3b8'
const fmtP  = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD', minimumFractionDigits: 0 }).format(v || 0)
const formatDate = (d) => d ? new Date(d).toLocaleDateString('fr-MA', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'
const daysBetween = (s, e) => s && e ? Math.max(1, Math.round((new Date(e) - new Date(s)) / 86400000) + 1) : 0

const filtered = computed(() =>
  activeTab.value === 'all'
    ? resStore.myReservations
    : resStore.myReservations.filter(r => r.status === activeTab.value)
)

const countByStatus = (status) =>
  status === 'all'
    ? resStore.myReservations.length
    : resStore.myReservations.filter(r => r.status === status).length

function handleCancel(r) {
  selectedRes.value = r
  showConfirm.value = true
}

async function confirmCancel() {
  if (!selectedRes.value) return
  cancelling.value = selectedRes.value.id
  try {
    await resStore.cancel(selectedRes.value.id)
    toast.success('Réservation annulée.')
    showConfirm.value = false
  } catch (e) {
    toast.error(e.response?.data?.message || 'Impossible d\'annuler.')
  } finally {
    cancelling.value = null
  }
}

onMounted(() => resStore.fetchMine())
</script>

<style scoped>
.page-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 20px; gap: 12px; }
.section-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 2px; }
.section-sub { font-size: .82rem; color: #64748b; }
.btn-new { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #f59e0b; color: #0f172a; border-radius: 9px; font-weight: 600; font-size: .82rem; text-decoration: none; transition: background .15s; }
.btn-new svg { width: 14px; height: 14px; }
.btn-new:hover { background: #d97706; }
.filter-tabs { display: flex; gap: 4px; flex-wrap: wrap; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 1px; }
.tab { display: flex; align-items: center; gap: 6px; padding: 7px 13px; border: none; background: none; cursor: pointer; font-size: .82rem; color: #64748b; font-family: inherit; border-bottom: 2px solid transparent; margin-bottom: -1px; transition: all .12s; }
.tab:hover { color: #1e293b; }
.tab.active { color: #b45309; border-bottom-color: #f59e0b; font-weight: 600; }
.tab-count { background: #f1f5f9; color: #64748b; font-size: .68rem; padding: 1px 6px; border-radius: 20px; font-weight: 600; }
.tab.active .tab-count { background: #fef3c7; color: #b45309; }
.res-table-wrap { overflow-x: auto; }
.res-table { width: 100%; border-collapse: collapse; font-size: .83rem; }
.res-table thead th { padding: 10px 12px; text-align: left; font-size: .72rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .06em; border-bottom: 1px solid #e2e8f0; background: #f8fafc; }
.res-table tbody td { padding: 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
.res-table tbody tr:hover { background: #fafbfc; }
.res-table tbody tr:last-child td { border-bottom: none; }
.id-cell { color: #94a3b8; font-size: .78rem; font-family: monospace; }
.eq-cell { display: flex; align-items: center; gap: 9px; }
.eq-dot  { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.eq-cell-name { font-weight: 500; }
.eq-cell-cat  { font-size: .72rem; color: #94a3b8; }
.date-range { display: flex; align-items: center; gap: 5px; font-weight: 500; }
.date-range svg { width: 12px; height: 12px; color: #cbd5e1; }
.days-count { font-size: .72rem; color: #94a3b8; margin-top: 2px; }
.qty-cell   { font-weight: 600; text-align: center; }
.price-cell { font-weight: 700; color: #b45309; }
.actions-cell { display: flex; gap: 6px; }
.btn-cancel { padding: 4px 10px; border: 1px solid #fecaca; background: #fee2e2; color: #b91c1c; border-radius: 7px; font-size: .76rem; font-weight: 500; cursor: pointer; font-family: inherit; display: flex; align-items: center; gap: 4px; }
.btn-cancel:hover:not(:disabled) { background: #fecaca; }
.btn-cancel:disabled { opacity: .6; cursor: not-allowed; }
.no-action { color: #cbd5e1; font-size: .78rem; }
.spinner { width: 12px; height: 12px; border: 2px solid currentColor; border-top-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.skeleton-row { height: 56px; border-radius: 8px; background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%); background-size: 400% 100%; animation: shimmer 1.5s infinite; margin-bottom: 8px; }
@keyframes shimmer { 0%{background-position:100%} 100%{background-position:-100%} }
.empty-state { text-align: center; padding: 60px 20px; }
.empty-state svg { width: 64px; height: 64px; margin: 0 auto 14px; display: block; }
.empty-state h3 { font-size: 1rem; font-weight: 600; margin-bottom: 6px; }
.empty-state p { color: #64748b; font-size: .84rem; margin-bottom: 16px; }
.btn-go { display: inline-block; padding: 7px 18px; background: #f59e0b; color: #0f172a; border-radius: 9px; font-weight: 600; font-size: .84rem; text-decoration: none; }
.confirm-body { display: flex; gap: 14px; align-items: flex-start; margin-bottom: 4px; }
.confirm-body svg { width: 32px; height: 32px; flex-shrink: 0; }
.confirm-q   { font-weight: 600; margin-bottom: 4px; }
.confirm-sub { font-size: .82rem; color: #64748b; }
.btn-modal-cancel  { padding: 7px 14px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: .84rem; cursor: pointer; font-family: inherit; }
.btn-modal-confirm { padding: 7px 16px; border: none; background: #ef4444; color: #fff; border-radius: 8px; font-size: .84rem; font-weight: 600; cursor: pointer; font-family: inherit; }
.btn-modal-confirm:disabled { opacity: .6; cursor: not-allowed; }
</style>
