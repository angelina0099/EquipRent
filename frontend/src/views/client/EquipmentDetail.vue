<template>
  <div>
    <button class="back-btn" @click="router.back()">
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L7.414 9H15a1 1 0 110 2H7.414l2.293 2.293a1 1 0 010 1.414z" clip-rule="evenodd"/></svg>
      Retour au catalogue
    </button>

    <div v-if="loading" class="loading-wrap">
      <div class="skeleton-hero" />
    </div>

    <div v-else-if="equipment" class="detail-grid">
      <!-- Left: image + info -->
      <div>
        <div class="detail-img" :style="{ background: catGradient(equipment.category_id) }">
          <img v-if="equipment.image" :src="imageUrl(equipment.image)" :alt="equipment.name" class="detail-photo" />
          <svg v-else viewBox="0 0 64 64" fill="none" stroke="rgba(255,255,255,.5)" stroke-width="1.5"><rect x="8" y="18" width="48" height="38" rx="4"/><path d="M40 18v-4a8 8 0 00-16 0v4M32 32v8M28 36h8"/></svg>
        </div>

        <div class="detail-card">
          <div class="detail-meta">
            <span class="meta-cat">{{ equipment.category?.name }}</span>
            <StatusBadge :status="equipment.status" />
          </div>
          <h1 class="detail-name">{{ equipment.name }}</h1>
          <p class="detail-brand">{{ equipment.brand }} — {{ equipment.model_ref }}</p>
          <p v-if="equipment.description" class="detail-desc">{{ equipment.description }}</p>

          <div class="spec-grid">
            <div class="spec-item">
              <span class="spec-label">Prix / jour</span>
              <span class="spec-val price">{{ fmtP(equipment.daily_price) }}</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Caution</span>
              <span class="spec-val">{{ fmtP(equipment.deposit) }}</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Stock total</span>
              <span class="spec-val">{{ equipment.quantity }} unités</span>
            </div>
            <div class="spec-item">
              <span class="spec-label">Disponibles</span>
              <span :class="['spec-val', equipment.available_quantity > 0 ? 'avail' : 'unavail']">
                {{ equipment.available_quantity }} unités
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Right: reservation form -->
      <div>
        <div class="reserve-panel">
          <h3 class="rp-title">Effectuer une réservation</h3>
          <div v-if="equipment.available_quantity === 0 || equipment.status !== 'available'" class="rp-unavail">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M13.477 14.89A6 6 0 015.11 6.524l8.367 8.368zm1.414-1.414L6.524 5.11a6 6 0 018.367 8.367zM18 10A8 8 0 11 2 10a8 8 0 0116 0z" clip-rule="evenodd"/></svg>
            <div>
              <strong>Équipement indisponible</strong>
              <p>Cet équipement n'est pas disponible à la réservation actuellement.</p>
            </div>
          </div>
          <ReservationForm v-else :equipment="equipment" @done="onReservationDone" @cancel="router.push('/catalogue')" />
        </div>
      </div>
    </div>

    <div v-else class="not-found">
      <h2>Équipement introuvable</h2>
      <RouterLink to="/catalogue" class="btn-back-cat">Retour au catalogue</RouterLink>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useEquipmentStore } from '@/stores/equipment'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/shared/StatusBadge.vue'
import ReservationForm from '@/components/client/ReservationForm.vue'
import { imageUrl } from '@/utils/media'

const route      = useRoute()
const router     = useRouter()
const equipStore = useEquipmentStore()
const toast      = useToast()

const equipment = ref(null)
const loading   = ref(true)

const CAT_COLORS = {
  1:'linear-gradient(135deg,#475569,#334155)',2:'linear-gradient(135deg,#7c3aed,#5b21b6)',
  3:'linear-gradient(135deg,#0284c7,#0369a1)',4:'linear-gradient(135deg,#16a34a,#15803d)',
  5:'linear-gradient(135deg,#d97706,#b45309)',6:'linear-gradient(135deg,#dc2626,#b91c1c)',
}
const catGradient = (id) => CAT_COLORS[id] || 'linear-gradient(135deg,#475569,#334155)'
const fmtP = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD', minimumFractionDigits: 0 }).format(v || 0)

function onReservationDone() {
  toast.success('Réservation effectuée ! Consultez vos réservations.')
  router.push('/reservations')
}

onMounted(async () => {
  try {
    await equipStore.fetchOne(route.params.id)
    equipment.value = equipStore.current
  } catch {
    toast.error('Équipement introuvable.')
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.back-btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: .82rem; cursor: pointer; font-family: inherit; color: #475569; margin-bottom: 20px; transition: all .12s; }
.back-btn svg { width: 15px; height: 15px; }
.back-btn:hover { border-color: #f59e0b; color: #b45309; }
.detail-grid { display: grid; grid-template-columns: 1fr 380px; gap: 20px; align-items: start; }
.detail-img { height: 260px; border-radius: 14px; display: flex; align-items: center; justify-content: center; overflow: hidden; margin-bottom: 16px; }
.detail-photo { width: 100%; height: 100%; object-fit: cover; }
.detail-img svg { width: 80px; height: 80px; }
.detail-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; }
.detail-meta { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.meta-cat { font-size: .72rem; color: #94a3b8; text-transform: uppercase; letter-spacing: .06em; }
.detail-name { font-size: 1.4rem; font-weight: 700; margin-bottom: 4px; }
.detail-brand { color: #64748b; font-size: .85rem; margin-bottom: 10px; }
.detail-desc { color: #475569; font-size: .85rem; line-height: 1.7; margin-bottom: 16px; }
.spec-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.spec-item { background: #f8fafc; border-radius: 9px; padding: 11px 13px; }
.spec-label { display: block; font-size: .7rem; color: #94a3b8; font-weight: 500; text-transform: uppercase; letter-spacing: .05em; margin-bottom: 3px; }
.spec-val { font-size: 1rem; font-weight: 600; }
.spec-val.price  { color: #b45309; }
.spec-val.avail  { color: #15803d; }
.spec-val.unavail{ color: #b91c1c; }
.reserve-panel { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; position: sticky; top: 20px; }
.rp-title { font-size: 1rem; font-weight: 600; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; }
.rp-unavail { display: flex; gap: 12px; padding: 14px; background: #fff7ed; border-radius: 10px; }
.rp-unavail svg { width: 22px; height: 22px; color: #d97706; flex-shrink: 0; margin-top: 1px; }
.rp-unavail strong { font-size: .88rem; }
.rp-unavail p { font-size: .8rem; color: #64748b; margin-top: 3px; }
.skeleton-hero { height: 400px; border-radius: 14px; background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%); background-size: 400% 100%; animation: shimmer 1.5s infinite; }
@keyframes shimmer { 0%{background-position:100%} 100%{background-position:-100%} }
.not-found { text-align: center; padding: 60px; }
.btn-back-cat { display: inline-block; margin-top: 14px; padding: 8px 18px; background: #f59e0b; color: #0f172a; border-radius: 9px; font-weight: 600; }
@media (max-width: 860px) { .detail-grid { grid-template-columns: 1fr; } .reserve-panel { position: static; } }
</style>
