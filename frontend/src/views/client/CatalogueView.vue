<template>
  <div>
    <!-- Filters bar -->
    <div class="filters-bar">
      <div class="search-wrap">
        <svg class="search-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/></svg>
        <input v-model="filters.search" class="search-input" placeholder="Rechercher un équipement..." @input="onFilter" />
      </div>
      <select v-model="filters.category_id" class="filter-select" @change="onFilter">
        <option value="">Toutes catégories</option>
        <option v-for="c in equipStore.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <select v-model="filters.status" class="filter-select" @change="onFilter">
        <option value="">Tous statuts</option>
        <option value="available">Disponible</option>
        <option value="maintenance">Maintenance</option>
      </select>
      <div class="price-range">
        <input v-model.number="filters.min_price" type="number" class="filter-input" placeholder="Prix min" @change="onFilter" />
        <span>—</span>
        <input v-model.number="filters.max_price" type="number" class="filter-input" placeholder="Prix max" @change="onFilter" />
      </div>
    </div>

    <!-- Category chips -->
    <div class="cat-chips">
      <button
        v-for="c in [{ id: '', name: 'Tout', icon: 'all' }, ...equipStore.categories]"
        :key="c.id"
        :class="['cat-chip', { active: filters.category_id === c.id }]"
        @click="filters.category_id = c.id; onFilter()"
      >
        {{ c.name }}
      </button>
    </div>

    <!-- Loading -->
    <div v-if="equipStore.loading" class="loading-grid">
      <div v-for="n in 8" :key="n" class="skeleton-card" />
    </div>

    <!-- Empty state -->
    <div v-else-if="!equipStore.items.length" class="empty-state">
      <svg viewBox="0 0 64 64" fill="none"><rect x="8" y="8" width="48" height="48" rx="8" stroke="#cbd5e1" stroke-width="2"/><path d="M22 32h20M32 22v20" stroke="#cbd5e1" stroke-width="2" stroke-linecap="round"/></svg>
      <h3>Aucun équipement trouvé</h3>
      <p>Essayez de modifier vos filtres de recherche.</p>
      <button class="btn-clear" @click="resetFilters">Réinitialiser les filtres</button>
    </div>

    <!-- Equipment grid -->
    <div v-else class="eq-grid">
      <article
        v-for="eq in equipStore.items"
        :key="eq.id"
        class="eq-card"
        @click="goDetail(eq.id)"
      >
        <!-- Image / placeholder -->
        <div class="eq-img" :style="{ background: catGradient(eq.category_id) }">
          <img v-if="eq.image" :src="imageUrl(eq.image)" :alt="eq.name" class="eq-photo" />
          <svg v-else class="eq-placeholder-icon" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.6)" stroke-width="1.5"><rect x="2" y="7" width="20" height="15" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2M12 12v4M10 14h4"/></svg>
          <span :class="['eq-status-pill', `status-${eq.status}`]">{{ statusLabel(eq.status) }}</span>
        </div>

        <div class="eq-body">
          <div class="eq-cat">{{ eq.category?.name }}</div>
          <h3 class="eq-name">{{ eq.name }}</h3>
          <p class="eq-brand">{{ eq.brand }} {{ eq.model_ref }}</p>

          <div class="eq-footer">
            <div class="eq-price">
              <span class="price-val">{{ fmtPrice(eq.daily_price) }}</span>
              <span class="price-unit">/ jour</span>
            </div>
            <div class="eq-avail">
              <span :class="['avail-dot', eq.available_quantity > 0 ? 'dot-green' : 'dot-red']" />
              {{ eq.available_quantity }} / {{ eq.quantity }} dispo.
            </div>
          </div>

          <button
            :class="['btn-reserve', { disabled: eq.available_quantity === 0 || eq.status !== 'available' }]"
            @click.stop="openReserve(eq)"
            :disabled="eq.available_quantity === 0 || eq.status !== 'available'"
          >
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>
            {{ eq.available_quantity > 0 && eq.status === 'available' ? 'Réserver' : 'Indisponible' }}
          </button>
        </div>
      </article>
    </div>

    <!-- Pagination -->
    <div v-if="equipStore.pagination && equipStore.pagination.lastPage > 1" class="pagination">
      <button class="pg-btn" :disabled="page === 1" @click="changePage(page - 1)">‹</button>
      <button
        v-for="p in pages"
        :key="p"
        :class="['pg-btn', { active: p === page }]"
        @click="changePage(p)"
      >{{ p }}</button>
      <button class="pg-btn" :disabled="page === equipStore.pagination.lastPage" @click="changePage(page + 1)">›</button>
    </div>

    <!-- Reservation Modal -->
    <BaseModal v-model="showModal" :title="`Réserver — ${selectedEq?.name}`">
      <ReservationForm v-if="selectedEq" :equipment="selectedEq" @done="onReservationDone" @cancel="showModal = false" />
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useEquipmentStore } from '@/stores/equipment'
import { useToast } from '@/composables/useToast'
import BaseModal from '@/components/shared/BaseModal.vue'
import ReservationForm from '@/components/client/ReservationForm.vue'
import { imageUrl } from '@/utils/media'

const equipStore = useEquipmentStore()
const router     = useRouter()
const toast      = useToast()

const page       = ref(1)
const showModal  = ref(false)
const selectedEq = ref(null)

const filters = reactive({
  search: '', category_id: '', status: '', min_price: null, max_price: null,
})

const CAT_COLORS = {
  1: 'linear-gradient(135deg,#475569,#334155)',
  2: 'linear-gradient(135deg,#7c3aed,#5b21b6)',
  3: 'linear-gradient(135deg,#0284c7,#0369a1)',
  4: 'linear-gradient(135deg,#16a34a,#15803d)',
  5: 'linear-gradient(135deg,#d97706,#b45309)',
  6: 'linear-gradient(135deg,#dc2626,#b91c1c)',
}

const catGradient = (id) => CAT_COLORS[id] || 'linear-gradient(135deg,#475569,#334155)'
const fmtPrice    = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD', minimumFractionDigits: 0 }).format(v)
const statusLabel = (s) => ({ available: 'Disponible', maintenance: 'Maintenance', unavailable: 'Indisponible' }[s] || s)

const pages = computed(() => {
  if (!equipStore.pagination) return []
  const last = equipStore.pagination.lastPage
  return Array.from({ length: Math.min(last, 7) }, (_, i) => i + 1)
})

let debounceTimer = null
function onFilter() {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => { page.value = 1; fetchData() }, 350)
}

function resetFilters() {
  Object.assign(filters, { search: '', category_id: '', status: '', min_price: null, max_price: null })
  fetchData()
}

async function fetchData() {
  const params = { page: page.value, per_page: 12 }
  if (filters.search)     params.search      = filters.search
  if (filters.category_id) params.category_id = filters.category_id
  if (filters.status)     params.status      = filters.status
  if (filters.min_price)  params.min_price   = filters.min_price
  if (filters.max_price)  params.max_price   = filters.max_price
  await equipStore.fetchEquipment(params)
}

function changePage(p) {
  page.value = p
  fetchData()
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function goDetail(id) { router.push(`/equipment/${id}`) }

function openReserve(eq) {
  selectedEq.value = eq
  showModal.value  = true
}

function onReservationDone() {
  showModal.value = false
  toast.success('Réservation effectuée avec succès !')
  fetchData()
}

onMounted(async () => {
  await equipStore.fetchCategories()
  await fetchData()
})
</script>

<style scoped>
.filters-bar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 14px; }
.search-wrap { position: relative; flex: 1; min-width: 200px; }
.search-icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: #94a3b8; }
.search-input { width: 100%; padding: 8px 11px 8px 33px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; font-size: .85rem; outline: none; font-family: inherit; }
.search-input:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,159,11,.1); }
.filter-select { padding: 8px 11px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; font-size: .83rem; color: #1e293b; cursor: pointer; outline: none; font-family: inherit; }
.price-range { display: flex; align-items: center; gap: 6px; }
.filter-input { width: 90px; padding: 7px 9px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; font-size: .83rem; font-family: inherit; outline: none; }
.cat-chips { display: flex; gap: 7px; flex-wrap: wrap; margin-bottom: 18px; }
.cat-chip { padding: 5px 13px; border-radius: 100px; border: 1px solid #e2e8f0; background: #fff; font-size: .78rem; font-weight: 500; cursor: pointer; color: #475569; transition: all .12s; }
.cat-chip:hover { border-color: #f59e0b; color: #b45309; }
.cat-chip.active { background: #f59e0b; border-color: #f59e0b; color: #0f172a; }
.eq-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
.eq-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; cursor: pointer; transition: border-color .15s, box-shadow .15s; }
.eq-card:hover { border-color: #f59e0b; box-shadow: 0 4px 18px rgba(245,159,11,.12); }
.eq-img { aspect-ratio: 4 / 3; min-height: 170px; display: flex; align-items: center; justify-content: center; position: relative; overflow: hidden; }
.eq-photo { width: 100%; height: 100%; object-fit: cover; }
.eq-placeholder-icon { width: 48px; height: 48px; }
.eq-status-pill { position: absolute; top: 10px; right: 10px; padding: 3px 9px; border-radius: 100px; font-size: .68rem; font-weight: 600; }
.status-available   { background: rgba(21,128,61,.9); color: #fff; }
.status-maintenance { background: rgba(180,83,9,.9); color: #fff; }
.status-unavailable { background: rgba(185,28,28,.9); color: #fff; }
.eq-body { padding: 13px; }
.eq-cat  { font-size: .68rem; color: #94a3b8; text-transform: uppercase; letter-spacing: .06em; margin-bottom: 3px; }
.eq-name { font-size: .95rem; font-weight: 600; margin-bottom: 2px; line-height: 1.3; }
.eq-brand { font-size: .75rem; color: #64748b; margin-bottom: 10px; }
.eq-footer { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
.eq-price { display: flex; align-items: baseline; gap: 3px; }
.price-val  { font-size: 1.05rem; font-weight: 700; color: #b45309; }
.price-unit { font-size: .72rem; color: #94a3b8; }
.eq-avail { display: flex; align-items: center; gap: 5px; font-size: .72rem; color: #64748b; }
.avail-dot { width: 7px; height: 7px; border-radius: 50%; flex-shrink: 0; }
.dot-green { background: #22c55e; }
.dot-red   { background: #ef4444; }
.btn-reserve { width: 100%; padding: 7px; background: #f59e0b; color: #0f172a; border: none; border-radius: 8px; font-size: .82rem; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: background .15s; font-family: inherit; }
.btn-reserve svg { width: 14px; height: 14px; }
.btn-reserve:hover:not(.disabled) { background: #d97706; }
.btn-reserve.disabled { background: #e2e8f0; color: #94a3b8; cursor: not-allowed; }
.loading-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
.skeleton-card { height: 360px; border-radius: 14px; background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%); background-size: 400% 100%; animation: shimmer 1.5s infinite; }
@keyframes shimmer { 0%{background-position:100%} 100%{background-position:-100%} }
.empty-state { text-align: center; padding: 60px 20px; }
.empty-state svg { width: 64px; height: 64px; margin: 0 auto 16px; display: block; }
.empty-state h3 { font-size: 1rem; font-weight: 600; margin-bottom: 6px; }
.empty-state p { color: #64748b; font-size: .85rem; margin-bottom: 16px; }
.btn-clear { padding: 7px 16px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: .83rem; cursor: pointer; font-family: inherit; }
.pagination { display: flex; gap: 6px; justify-content: center; margin-top: 28px; }
.pg-btn { width: 34px; height: 34px; border-radius: 8px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer; font-size: .85rem; font-family: inherit; color: #475569; transition: all .12s; }
.pg-btn:hover:not(:disabled) { border-color: #f59e0b; color: #b45309; }
.pg-btn.active { background: #f59e0b; border-color: #f59e0b; color: #0f172a; font-weight: 600; }
.pg-btn:disabled { opacity: .4; cursor: not-allowed; }
</style>
