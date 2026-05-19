<template>
  <div>
    <!-- Filters -->
    <div class="filter-tabs">
      <button v-for="t in tabs" :key="t.v" :class="['tab',{active:filterStatus===t.v}]" @click="filterStatus=t.v;page=1;load()">
        {{ t.label }}
        <span class="tab-count">{{ countByStatus(t.v) }}</span>
      </button>
    </div>

    <div class="card">
      <div v-if="resStore.loading" class="loading-rows">
        <div v-for="n in 6" :key="n" class="sk-row" />
      </div>
      <div v-else-if="!resStore.adminReservations.length" class="empty">Aucune réservation dans cette catégorie.</div>
      <div v-else class="table-wrap">
        <table class="dtbl">
          <thead>
            <tr>
              <th>#</th><th>Client</th><th>Équipement</th><th>Période</th><th>Qté</th><th>Total</th><th>Statut</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="r in resStore.adminReservations" :key="r.id">
              <td class="id-col">#{{ r.id }}</td>
              <td>
                <div class="user-cell">
                  <div class="u-av">{{ r.user?.name?.[0] }}</div>
                  <div>
                    <div class="u-name">{{ r.user?.name }}</div>
                    <div class="u-email">{{ r.user?.email }}</div>
                  </div>
                </div>
              </td>
              <td>
                <div class="eq-name">{{ r.equipment?.name }}</div>
                <div class="eq-cat">{{ r.equipment?.category?.name }}</div>
              </td>
              <td>
                <div class="date-line">{{ fmtD(r.start_date) }}</div>
                <div class="date-line muted">→ {{ fmtD(r.end_date) }}</div>
                <div class="days-badge">{{ days(r) }}j</div>
              </td>
              <td class="qty-col">{{ r.quantity }}</td>
              <td class="price-col">{{ fmtP(r.total_price) }}</td>
              <td><StatusBadge :status="r.status" /></td>
              <td>
                <button class="btn-edit" @click="openStatus(r)">
                  <svg viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/></svg>
                  Statut
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="resStore.pagination?.lastPage > 1" class="pagination">
        <button class="pg-btn" :disabled="page===1" @click="changePage(page-1)">‹</button>
        <button v-for="p in totalPages" :key="p" :class="['pg-btn',{active:p===page}]" @click="changePage(p)">{{ p }}</button>
        <button class="pg-btn" :disabled="page===resStore.pagination.lastPage" @click="changePage(page+1)">›</button>
      </div>
    </div>

    <!-- Status Modal -->
    <BaseModal v-model="showModal" title="Modifier le statut">
      <div v-if="selected" class="res-recap">
        <div class="rr-row"><span>Réservation</span><strong>#{{ selected.id }}</strong></div>
        <div class="rr-row"><span>Client</span><strong>{{ selected.user?.name }}</strong></div>
        <div class="rr-row"><span>Équipement</span><strong>{{ selected.equipment?.name }}</strong></div>
        <div class="rr-row"><span>Période</span><strong>{{ fmtD(selected.start_date) }} → {{ fmtD(selected.end_date) }}</strong></div>
        <div class="rr-row"><span>Total</span><strong>{{ fmtP(selected.total_price) }}</strong></div>
      </div>

      <div class="fg" style="margin-top:14px">
        <label>Nouveau statut</label>
        <div class="status-grid">
          <button
            v-for="s in statuses"
            :key="s.value"
            :class="['status-opt', { active: stf.status === s.value }]"
            type="button"
            @click="stf.status = s.value"
          >
            <span :class="['s-dot', s.color]"></span>
            {{ s.label }}
          </button>
        </div>
      </div>

      <div class="fg">
        <label>Note administrative</label>
        <textarea v-model="stf.note" class="fi" rows="2" placeholder="Remarque interne..."></textarea>
      </div>

      <div v-if="formErr" class="form-err">{{ formErr }}</div>

      <template #footer>
        <button class="btn-cancel-modal" @click="showModal=false">Annuler</button>
        <button class="btn-save-modal" @click="saveStatus" :disabled="saving">
          <span v-if="saving" class="spinner" />
          <template v-else>Confirmer</template>
        </button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useReservationStore } from '@/stores/reservation'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/shared/StatusBadge.vue'
import BaseModal from '@/components/shared/BaseModal.vue'

const resStore = useReservationStore()
const toast    = useToast()

const filterStatus = ref('')
const page         = ref(1)
const showModal    = ref(false)
const selected     = ref(null)
const saving       = ref(false)
const formErr      = ref('')
const stf          = reactive({ status: '', note: '' })

const tabs = [
  { label: 'Toutes',     v: '' },
  { label: 'En attente', v: 'pending' },
  { label: 'Confirmées', v: 'confirmed' },
  { label: 'Terminées',  v: 'completed' },
  { label: 'Annulées',   v: 'cancelled' },
]

const statuses = [
  { value: 'pending',   label: 'En attente', color: 'dot-warning' },
  { value: 'confirmed', label: 'Confirmée',  color: 'dot-success' },
  { value: 'completed', label: 'Terminée',   color: 'dot-info' },
  { value: 'cancelled', label: 'Annulée',    color: 'dot-danger' },
]

const fmtP = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD', minimumFractionDigits: 0 }).format(v || 0)
const fmtD = (d) => d ? new Date(d).toLocaleDateString('fr-MA', { day: '2-digit', month: 'short', year: 'numeric' }) : '—'
const days  = (r) => r.start_date && r.end_date ? Math.max(1, Math.round((new Date(r.end_date) - new Date(r.start_date)) / 86400000) + 1) : 1

const countByStatus = (s) => {
  if (!s) return resStore.adminReservations.length
  return resStore.adminReservations.filter(r => r.status === s).length
}

const totalPages = computed(() => {
  const last = resStore.pagination?.lastPage || 1
  return Array.from({ length: Math.min(last, 7) }, (_, i) => i + 1)
})

async function load() {
  const params = { page: page.value, per_page: 15 }
  if (filterStatus.value) params.status = filterStatus.value
  await resStore.fetchAll(params)
}

function changePage(p) { page.value = p; load() }

function openStatus(r) {
  selected.value = r
  stf.status     = r.status
  stf.note       = r.admin_notes || ''
  formErr.value  = ''
  showModal.value = true
}

async function saveStatus() {
  formErr.value = ''; saving.value = true
  try {
    await resStore.updateStatus(selected.value.id, { status: stf.status, admin_notes: stf.note })
    toast.success('Statut mis à jour.')
    showModal.value = false
  } catch (e) {
    formErr.value = e.response?.data?.message || 'Erreur.'
  } finally { saving.value = false }
}

onMounted(load)
</script>

<style scoped>
.filter-tabs { display: flex; gap: 4px; flex-wrap: wrap; margin-bottom: 16px; border-bottom: 1px solid #e2e8f0; }
.tab { display: flex; align-items: center; gap: 6px; padding: 7px 12px; border: none; background: none; cursor: pointer; font-size: .82rem; color: #64748b; font-family: inherit; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.tab:hover { color: #1e293b; }
.tab.active { color: #b45309; border-bottom-color: #f59e0b; font-weight: 600; }
.tab-count { background: #f1f5f9; color: #64748b; font-size: .68rem; padding: 1px 6px; border-radius: 20px; font-weight: 600; }
.tab.active .tab-count { background: #fef3c7; color: #b45309; }
.card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; }
.table-wrap { overflow-x: auto; }
.dtbl { width: 100%; border-collapse: collapse; font-size: .81rem; }
.dtbl thead th { padding: 9px 12px; text-align: left; font-size: .67rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .05em; border-bottom: 1px solid #f1f5f9; background: #f8fafc; }
.dtbl tbody td { padding: 11px 12px; border-bottom: 1px solid #f8fafc; vertical-align: middle; }
.dtbl tbody tr:hover { background: #fafbfc; }
.dtbl tbody tr:last-child td { border-bottom: none; }
.id-col { color: #94a3b8; font-size: .76rem; font-family: monospace; }
.user-cell { display: flex; align-items: center; gap: 8px; }
.u-av { width: 28px; height: 28px; border-radius: 50%; background: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: .72rem; font-weight: 700; color: #0f172a; flex-shrink: 0; }
.u-name  { font-weight: 600; font-size: .82rem; }
.u-email { font-size: .72rem; color: #94a3b8; }
.eq-name { font-weight: 500; }
.eq-cat  { font-size: .72rem; color: #94a3b8; }
.date-line { font-size: .81rem; }
.muted { color: #94a3b8; }
.days-badge { display: inline-block; background: #f1f5f9; color: #475569; padding: 1px 6px; border-radius: 5px; font-size: .68rem; font-weight: 600; margin-top: 3px; }
.qty-col  { font-weight: 600; text-align: center; }
.price-col { font-weight: 700; color: #b45309; }
.btn-edit { display: flex; align-items: center; gap: 5px; padding: 4px 10px; border: 1px solid #e2e8f0; border-radius: 7px; background: #fff; font-size: .76rem; font-weight: 500; cursor: pointer; font-family: inherit; color: #475569; }
.btn-edit svg { width: 12px; height: 12px; }
.btn-edit:hover { border-color: #f59e0b; color: #b45309; }
.loading-rows { padding: 16px; display: flex; flex-direction: column; gap: 8px; }
.sk-row { height: 50px; border-radius: 8px; background: linear-gradient(90deg,#f1f5f9 25%,#e2e8f0 50%,#f1f5f9 75%); background-size: 400% 100%; animation: shimmer 1.5s infinite; }
@keyframes shimmer { 0%{background-position:100%} 100%{background-position:-100%} }
.empty { text-align: center; padding: 40px; color: #94a3b8; font-size: .84rem; }
.pagination { display: flex; gap: 5px; justify-content: center; padding: 14px; }
.pg-btn { width: 30px; height: 30px; border-radius: 7px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer; font-size: .8rem; font-family: inherit; }
.pg-btn:hover:not(:disabled) { border-color: #f59e0b; }
.pg-btn.active { background: #f59e0b; border-color: #f59e0b; color: #0f172a; font-weight: 700; }
.pg-btn:disabled { opacity: .4; cursor: not-allowed; }
.res-recap { background: #f8fafc; border-radius: 10px; padding: 13px 15px; display: flex; flex-direction: column; gap: 6px; }
.rr-row { display: flex; justify-content: space-between; font-size: .82rem; color: #475569; }
.rr-row strong { color: #1e293b; }
.status-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 6px; }
.status-opt { display: flex; align-items: center; gap: 8px; padding: 9px 12px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; cursor: pointer; font-size: .82rem; font-weight: 500; font-family: inherit; transition: all .12s; }
.status-opt:hover { border-color: #f59e0b; }
.status-opt.active { border-color: #f59e0b; background: #fffbeb; }
.s-dot { width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0; }
.dot-warning { background: #f59e0b; }
.dot-success { background: #22c55e; }
.dot-info    { background: #3b82f6; }
.dot-danger  { background: #ef4444; }
.fg { margin-bottom: 13px; }
.fg label { display: block; font-size: .78rem; font-weight: 500; color: #475569; margin-bottom: 5px; }
.fi { width: 100%; padding: 7px 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: .84rem; font-family: inherit; outline: none; resize: vertical; }
.fi:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,159,11,.1); }
.form-err { background: #fee2e2; color: #b91c1c; padding: 9px 12px; border-radius: 8px; font-size: .8rem; }
.btn-cancel-modal { padding: 7px 14px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: .84rem; cursor: pointer; font-family: inherit; }
.btn-save-modal { display: flex; align-items: center; gap: 5px; padding: 7px 16px; background: #f59e0b; color: #0f172a; border: none; border-radius: 8px; font-size: .84rem; font-weight: 600; cursor: pointer; font-family: inherit; }
.btn-save-modal:hover:not(:disabled) { background: #d97706; }
.btn-save-modal:disabled { opacity: .6; cursor: not-allowed; }
.spinner { width: 13px; height: 13px; border: 2px solid currentColor; border-top-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
