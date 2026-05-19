<template>
  <div>
    <!-- Equipment summary -->
    <div class="eq-summary">
      <div class="eq-img-thumb" :style="{ background: catGradient(equipment.category_id) }">
        <img v-if="equipment.image" :src="imageUrl(equipment.image)" alt="" />
        <svg v-else viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.7)" stroke-width="1.5"><rect x="2" y="7" width="20" height="15" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/></svg>
      </div>
      <div>
        <div class="eq-sum-name">{{ equipment.name }}</div>
        <div class="eq-sum-brand">{{ equipment.brand }}</div>
        <div class="eq-sum-price">{{ fmtP(equipment.daily_price) }} <span>/ jour</span></div>
      </div>
    </div>

    <!-- Form -->
    <div class="form-grid">
      <div class="fg">
        <label>Date de début <span class="req">*</span></label>
        <input v-model="form.start_date" type="date" class="fi" :min="today" @change="recalc" />
        <span v-if="v.start" class="verr">{{ v.start }}</span>
      </div>
      <div class="fg">
        <label>Date de fin <span class="req">*</span></label>
        <input v-model="form.end_date" type="date" class="fi" :min="form.start_date || today" @change="recalc" />
        <span v-if="v.end" class="verr">{{ v.end }}</span>
      </div>
    </div>

    <div class="fg">
      <label>Quantité <span class="req">*</span> <span class="hint">(max : {{ equipment.available_quantity }})</span></label>
      <input v-model.number="form.quantity" type="number" class="fi" min="1" :max="equipment.available_quantity" @input="recalc" />
      <span v-if="v.qty" class="verr">{{ v.qty }}</span>
    </div>

    <div class="fg">
      <label>Notes <span class="hint">(optionnel)</span></label>
      <textarea v-model="form.notes" class="fi" rows="2" placeholder="Informations complémentaires..."></textarea>
    </div>

    <!-- Price summary -->
    <div v-if="calc.days > 0" class="price-summary">
      <div class="ps-row">
        <span>{{ calc.days }} jour(s) × {{ fmtP(equipment.daily_price) }} × {{ form.quantity }} unité(s)</span>
        <span>{{ fmtP(calc.subtotal) }}</span>
      </div>
      <div class="ps-row">
        <span>Caution remboursable</span>
        <span>{{ fmtP((equipment.deposit || 0) * form.quantity) }}</span>
      </div>
      <div class="ps-row total">
        <span>Total location</span>
        <span>{{ fmtP(calc.subtotal) }}</span>
      </div>
    </div>

    <div v-if="apiError" class="api-err">{{ apiError }}</div>

    <div class="form-actions">
      <button class="btn-cancel" type="button" @click="$emit('cancel')">Annuler</button>
      <button class="btn-confirm" type="button" @click="submit" :disabled="loading">
        <span v-if="loading" class="spinner" />
        <svg v-else viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414L8.414 15l-4.121-4.121a1 1 0 011.414-1.414L8.414 12.172l6.879-6.879a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
        Confirmer la réservation
      </button>
    </div>
  </div>
</template>

<script setup>
import { reactive, computed, ref } from 'vue'
import { useReservationStore } from '@/stores/reservation'
import { imageUrl } from '@/utils/media'

const props = defineProps({
  equipment: { type: Object, required: true },
})
const emit = defineEmits(['done', 'cancel'])

const resStore = useReservationStore()
const loading  = ref(false)
const apiError = ref('')

const today = new Date().toISOString().split('T')[0]

const form = reactive({
  start_date: '',
  end_date:   '',
  quantity:   1,
  notes:      '',
})

const v = reactive({ start: '', end: '', qty: '' })

const CAT_COLORS = {
  1:'linear-gradient(135deg,#475569,#334155)',2:'linear-gradient(135deg,#7c3aed,#5b21b6)',
  3:'linear-gradient(135deg,#0284c7,#0369a1)',4:'linear-gradient(135deg,#16a34a,#15803d)',
  5:'linear-gradient(135deg,#d97706,#b45309)',6:'linear-gradient(135deg,#dc2626,#b91c1c)',
}
const catGradient = (id) => CAT_COLORS[id] || 'linear-gradient(135deg,#475569,#334155)'
const fmtP = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD', minimumFractionDigits: 0 }).format(v || 0)

const calc = computed(() => {
  if (!form.start_date || !form.end_date) return { days: 0, subtotal: 0 }
  const days = Math.max(0, Math.round((new Date(form.end_date) - new Date(form.start_date)) / 86400000) + 1)
  return { days, subtotal: days * (props.equipment.daily_price || 0) * (form.quantity || 1) }
})

function recalc() {
  v.start = ''; v.end = ''; v.qty = ''
}

function validate() {
  let ok = true
  if (!form.start_date) { v.start = 'Choisissez une date de début.'; ok = false }
  if (!form.end_date)   { v.end   = 'Choisissez une date de fin.';   ok = false }
  if (form.end_date < form.start_date) { v.end = 'La date de fin doit être après la date de début.'; ok = false }
  if (!form.quantity || form.quantity < 1) { v.qty = 'Quantité invalide.'; ok = false }
  if (form.quantity > props.equipment.available_quantity) { v.qty = `Maximum ${props.equipment.available_quantity} unité(s).`; ok = false }
  return ok
}

async function submit() {
  recalc()
  if (!validate()) return
  loading.value  = true
  apiError.value = ''
  try {
    await resStore.create({
      equipment_id: props.equipment.id,
      start_date:   form.start_date,
      end_date:     form.end_date,
      quantity:     form.quantity,
      notes:        form.notes,
    })
    emit('done')
  } catch (e) {
    apiError.value = e.response?.data?.message || 'Erreur lors de la réservation.'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.eq-summary { display: flex; gap: 12px; align-items: center; padding: 12px; background: #f8fafc; border-radius: 10px; margin-bottom: 18px; }
.eq-img-thumb { width: 56px; height: 56px; border-radius: 10px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.eq-img-thumb img { width: 100%; height: 100%; object-fit: cover; }
.eq-img-thumb svg { width: 28px; height: 28px; }
.eq-sum-name { font-weight: 600; font-size: .9rem; }
.eq-sum-brand { font-size: .75rem; color: #64748b; }
.eq-sum-price { font-size: .95rem; font-weight: 700; color: #b45309; margin-top: 2px; }
.eq-sum-price span { font-size: .72rem; font-weight: 400; color: #94a3b8; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.fg { margin-bottom: 13px; }
.fg label { display: block; font-size: .78rem; font-weight: 500; color: #475569; margin-bottom: 5px; }
.req { color: #ef4444; }
.hint { font-weight: 400; color: #94a3b8; }
.fi { width: 100%; padding: 8px 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: .85rem; font-family: inherit; outline: none; background: #fff; color: #1e293b; }
.fi:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,159,11,.1); }
textarea.fi { resize: vertical; }
.verr { font-size: .72rem; color: #b91c1c; margin-top: 3px; display: block; }
.price-summary { background: #f8fafc; border-radius: 10px; padding: 12px 14px; margin-bottom: 14px; }
.ps-row { display: flex; justify-content: space-between; font-size: .8rem; padding: 3px 0; color: #475569; }
.ps-row.total { border-top: 1px solid #e2e8f0; margin-top: 7px; padding-top: 7px; font-weight: 600; color: #1e293b; font-size: .88rem; }
.api-err { background: #fee2e2; color: #b91c1c; padding: 9px 12px; border-radius: 8px; font-size: .8rem; margin-bottom: 12px; }
.form-actions { display: flex; gap: 8px; justify-content: flex-end; }
.btn-cancel  { padding: 8px 16px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: .85rem; cursor: pointer; font-family: inherit; }
.btn-confirm { display: flex; align-items: center; gap: 6px; padding: 8px 18px; background: #f59e0b; color: #0f172a; border: none; border-radius: 8px; font-size: .85rem; font-weight: 600; cursor: pointer; font-family: inherit; transition: background .15s; }
.btn-confirm:hover:not(:disabled) { background: #d97706; }
.btn-confirm:disabled { opacity: .6; cursor: not-allowed; }
.btn-confirm svg { width: 15px; height: 15px; }
.spinner { width: 14px; height: 14px; border: 2px solid currentColor; border-top-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 480px) { .form-grid { grid-template-columns: 1fr; } }
</style>
