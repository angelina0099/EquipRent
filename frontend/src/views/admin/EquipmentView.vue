<template>
  <div>
    <div class="toolbar">
      <div class="search-wrap">
        <svg class="si" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/></svg>
        <input v-model="search" class="search-input" placeholder="Rechercher..." />
      </div>
      <select v-model="filterCat" class="filter-sel">
        <option value="">Toutes catégories</option>
        <option v-for="c in equipStore.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
      </select>
      <select v-model="filterStatus" class="filter-sel">
        <option value="">Tous statuts</option>
        <option value="available">Disponible</option>
        <option value="maintenance">Maintenance</option>
        <option value="unavailable">Indisponible</option>
      </select>
      <button class="btn-add" @click="openAdd">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/></svg>
        Ajouter
      </button>
    </div>

    <div class="card">
      <div v-if="equipStore.loading" class="loading-rows">
        <div v-for="n in 5" :key="n" class="sk-row" />
      </div>

      <div v-else-if="filtered.length === 0" class="empty">
        <p>Aucun équipement trouvé.</p>
      </div>

      <div v-else class="table-wrap">
        <table class="dtbl">
          <thead>
            <tr>
              <th>#</th>
              <th>Équipement</th>
              <th>Catégorie</th>
              <th>Prix / j</th>
              <th>Stock</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="eq in filtered" :key="eq.id">
              <td class="id-col">#{{ eq.id }}</td>
              <td>
                <div class="eq-cell">
                  <div class="eq-thumb" :style="{ background: catGrad(eq.category_id) }">
                    <img v-if="eq.image" :src="imageUrl(eq.image)" />
                    <svg v-else viewBox="0 0 20 20" fill="rgba(255,255,255,.6)"><path d="M4 3a2 2 0 100 4h12a2 2 0 100-4H4z"/><path fill-rule="evenodd" d="M3 8h14v7a2 2 0 01-2 2H5a2 2 0 01-2-2V8zm5 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z" clip-rule="evenodd"/></svg>
                  </div>
                  <div>
                    <div class="eq-name">{{ eq.name }}</div>
                    <div class="eq-brand">{{ eq.brand }}</div>
                  </div>
                </div>
              </td>
              <td>
                <span class="cat-badge">{{ eq.category?.name }}</span>
              </td>
              <td class="price-col">{{ fmtP(eq.daily_price) }}</td>
              <td>
                <div class="stock-cell">
                  <div class="stock-bar-wrap">
                    <div class="stock-bar" :style="{ width: stockPct(eq) + '%', background: stockColor(eq) }"></div>
                  </div>
                  <span :style="{ color: stockColor(eq) }">{{ eq.available_quantity }}/{{ eq.quantity }}</span>
                </div>
              </td>
              <td><StatusBadge :status="eq.status" /></td>
              <td>
                <div class="actions-cell">
                  <button class="btn-icon" @click="openEdit(eq)" title="Modifier">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/></svg>
                  </button>
                  <button class="btn-icon btn-icon--danger" @click="handleDelete(eq)" title="Supprimer">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Equipment Form Modal -->
    <BaseModal v-model="showModal" :title="isEdit ? 'Modifier l\'équipement' : 'Ajouter un équipement'">
      <form @submit.prevent="save">
        <div class="form-grid">
          <div class="fg">
            <label>Nom <span class="req">*</span></label>
            <input v-model="form.name" class="fi" required />
          </div>
          <div class="fg">
            <label>Catégorie <span class="req">*</span></label>
            <select v-model.number="form.category_id" class="fi" required>
              <option v-for="c in equipStore.categories" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </div>
          <div class="fg">
            <label>Prix / jour (MAD) <span class="req">*</span></label>
            <input v-model.number="form.daily_price" type="number" min="0" step="0.01" class="fi" required />
          </div>
          <div class="fg">
            <label>Caution (MAD)</label>
            <input v-model.number="form.deposit" type="number" min="0" step="0.01" class="fi" />
          </div>
          <div class="fg">
            <label>Qté totale <span class="req">*</span></label>
            <input v-model.number="form.quantity" type="number" min="1" class="fi" required />
          </div>
          <div class="fg">
            <label>Qté disponible <span class="req">*</span></label>
            <input v-model.number="form.available_quantity" type="number" min="0" class="fi" required />
          </div>
          <div class="fg">
            <label>Marque</label>
            <input v-model="form.brand" class="fi" />
          </div>
          <div class="fg">
            <label>Référence modèle</label>
            <input v-model="form.model_ref" class="fi" />
          </div>
        </div>
        <div class="fg">
          <label>Statut <span class="req">*</span></label>
          <select v-model="form.status" class="fi" required>
            <option value="available">Disponible</option>
            <option value="maintenance">En maintenance</option>
            <option value="unavailable">Indisponible</option>
          </select>
        </div>
        <div class="fg">
          <label>Description</label>
          <textarea v-model="form.description" class="fi" rows="2"></textarea>
        </div>
        <div class="fg">
          <label>Image</label>
          <input type="file" accept="image/*" class="fi" @change="onImage" />
          <div v-if="imagePreview" class="img-preview-wrap">
            <span class="img-preview-label">Aperçu image</span>
            <img :src="imagePreview" alt="Aperçu équipement" class="img-preview" />
          </div>
        </div>
        <div v-if="formError" class="form-err">{{ formError }}</div>
      </form>
      <template #footer>
        <button class="btn-cancel-modal" type="button" @click="showModal = false">Annuler</button>
        <button class="btn-save-modal" type="button" @click="save" :disabled="saving">
          <span v-if="saving" class="spinner" />
          <template v-else>{{ isEdit ? 'Enregistrer' : 'Ajouter' }}</template>
        </button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useEquipmentStore } from '@/stores/equipment'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/shared/StatusBadge.vue'
import BaseModal from '@/components/shared/BaseModal.vue'
import { imageUrl } from '@/utils/media'

const equipStore = useEquipmentStore()
const toast      = useToast()

const search       = ref('')
const filterCat    = ref('')
const filterStatus = ref('')
const showModal    = ref(false)
const isEdit       = ref(false)
const saving       = ref(false)
const formError    = ref('')
const imageFile    = ref(null)
const imagePreview = ref('')

const form = reactive({
  id: null, name: '', category_id: '', daily_price: 0, deposit: 0,
  quantity: 1, available_quantity: 1, brand: '', model_ref: '',
  status: 'available', description: '',
})

const CAT_GRADS = {
  1:'linear-gradient(135deg,#475569,#334155)',2:'linear-gradient(135deg,#7c3aed,#5b21b6)',
  3:'linear-gradient(135deg,#0284c7,#0369a1)',4:'linear-gradient(135deg,#16a34a,#15803d)',
  5:'linear-gradient(135deg,#d97706,#b45309)',6:'linear-gradient(135deg,#dc2626,#b91c1c)',
}
const catGrad   = (id) => CAT_GRADS[id] || 'linear-gradient(135deg,#475569,#334155)'
const fmtP      = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD', minimumFractionDigits: 0 }).format(v || 0)
const stockPct  = (eq) => eq.quantity ? Math.round((eq.available_quantity / eq.quantity) * 100) : 0
const stockColor = (eq) => stockPct(eq) > 50 ? '#22c55e' : stockPct(eq) > 20 ? '#f59e0b' : '#ef4444'

const filtered = computed(() => {
  let items = equipStore.items
  const q   = search.value.toLowerCase()
  if (q)             items = items.filter(e => e.name.toLowerCase().includes(q) || (e.brand || '').toLowerCase().includes(q))
  if (filterCat.value)    items = items.filter(e => Number(e.category_id) === Number(filterCat.value))
  if (filterStatus.value) items = items.filter(e => e.status === filterStatus.value)
  return items
})

function resetForm() {
  Object.assign(form, { id: null, name: '', category_id: equipStore.categories[0]?.id || '', daily_price: 0, deposit: 0, quantity: 1, available_quantity: 1, brand: '', model_ref: '', status: 'available', description: '' })
  imageFile.value = null
  imagePreview.value = ''
  formError.value = ''
}

function openAdd()  { resetForm(); isEdit.value = false; showModal.value = true }
function openEdit(eq) {
  Object.assign(form, { id: eq.id, name: eq.name, category_id: eq.category_id, daily_price: eq.daily_price, deposit: eq.deposit || 0, quantity: eq.quantity, available_quantity: eq.available_quantity, brand: eq.brand || '', model_ref: eq.model_ref || '', status: eq.status, description: eq.description || '' })
  imageFile.value = null
  imagePreview.value = eq.image ? imageUrl(eq.image) : ''
  formError.value = ''
  isEdit.value = true; showModal.value = true
}

function onImage(e) {
  const file = e.target.files[0] || null
  imageFile.value = file

  if (!file) {
    if (isEdit.value && form.id) {
      const current = equipStore.items.find((eq) => eq.id === form.id)
      imagePreview.value = current?.image ? imageUrl(current.image) : ''
    } else {
      imagePreview.value = ''
    }
    return
  }

  const reader = new FileReader()
  reader.onload = () => {
    imagePreview.value = reader.result
  }
  reader.readAsDataURL(file)
}

async function save() {
  formError.value = ''
  saving.value    = true
  try {
    const fd = new FormData()
    Object.entries(form).forEach(([k, v]) => { if (k !== 'id' && v !== null) fd.append(k, v) })
    if (imageFile.value) fd.append('image', imageFile.value)

    if (isEdit.value) {
      await equipStore.updateEquipment(form.id, fd)
      toast.success('Équipement mis à jour.')
    } else {
      await equipStore.createEquipment(fd)
      toast.success('Équipement ajouté.')
    }
    showModal.value = false
    await equipStore.fetchEquipment({ per_page: 50 })
  } catch (e) {
    const errs = e.response?.data?.errors
    formError.value = errs ? Object.values(errs).flat().join(' ') : (e.response?.data?.message || 'Erreur.')
  } finally {
    saving.value = false
  }
}

async function handleDelete(eq) {
  if (!confirm(`Supprimer "${eq.name}" ?`)) return
  try {
    await equipStore.deleteEquipment(eq.id)
    toast.success('Équipement supprimé.')
  } catch (e) {
    toast.error(e.response?.data?.message || 'Impossible de supprimer.')
  }
}

onMounted(async () => {
  await equipStore.fetchCategories()
  await equipStore.fetchEquipment({ per_page: 50 })
})
</script>

<style scoped>
.toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px; }
.search-wrap { position: relative; flex: 1; min-width: 180px; }
.si { position: absolute; left: 9px; top: 50%; transform: translateY(-50%); width: 14px; height: 14px; color: #94a3b8; }
.search-input { width: 100%; padding: 7px 10px 7px 30px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; font-size: .83rem; outline: none; font-family: inherit; }
.search-input:focus { border-color: #f59e0b; }
.filter-sel { padding: 7px 10px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; font-size: .82rem; color: #1e293b; cursor: pointer; outline: none; font-family: inherit; }
.btn-add { display: flex; align-items: center; gap: 6px; padding: 7px 14px; background: #f59e0b; border: none; border-radius: 9px; font-weight: 600; font-size: .83rem; cursor: pointer; font-family: inherit; color: #0f172a; }
.btn-add svg { width: 15px; height: 15px; }
.btn-add:hover { background: #d97706; }
.card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; }
.table-wrap { overflow-x: auto; }
.dtbl { width: 100%; border-collapse: collapse; font-size: .82rem; }
.dtbl thead th { padding: 10px 12px; text-align: left; font-size: .68rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .05em; border-bottom: 1px solid #f1f5f9; background: #f8fafc; }
.dtbl tbody td { padding: 12px; border-bottom: 1px solid #f8fafc; vertical-align: middle; }
.dtbl tbody tr:hover { background: #fafbfc; }
.dtbl tbody tr:last-child td { border-bottom: none; }
.id-col { color: #94a3b8; font-size: .76rem; font-family: monospace; }
.eq-cell { display: flex; align-items: center; gap: 10px; }
.eq-thumb { width: 36px; height: 36px; border-radius: 8px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.eq-thumb img { width: 100%; height: 100%; object-fit: cover; }
.eq-thumb svg { width: 18px; height: 18px; }
.eq-name  { font-weight: 600; }
.eq-brand { font-size: .72rem; color: #94a3b8; }
.cat-badge { display: inline-block; padding: 2px 8px; background: #f1f5f9; color: #475569; border-radius: 6px; font-size: .72rem; font-weight: 500; }
.price-col { font-weight: 700; color: #b45309; }
.stock-cell { display: flex; align-items: center; gap: 8px; }
.stock-bar-wrap { width: 50px; height: 5px; background: #f1f5f9; border-radius: 3px; overflow: hidden; }
.stock-bar { height: 100%; border-radius: 3px; }
.stock-cell span { font-size: .75rem; font-weight: 600; }
.actions-cell { display: flex; gap: 5px; }
.btn-icon { width: 30px; height: 30px; border-radius: 7px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #475569; transition: all .12s; }
.btn-icon svg { width: 14px; height: 14px; }
.btn-icon:hover { background: #f8fafc; color: #1e293b; }
.btn-icon--danger { border-color: #fecaca; color: #b91c1c; }
.btn-icon--danger:hover { background: #fee2e2; }
.loading-rows { padding: 16px; display: flex; flex-direction: column; gap: 8px; }
.sk-row { height: 50px; border-radius: 8px; background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%); background-size: 400% 100%; animation: shimmer 1.5s infinite; }
@keyframes shimmer { 0%{background-position:100%} 100%{background-position:-100%} }
.empty { text-align: center; padding: 40px; color: #94a3b8; font-size: .84rem; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.fg { margin-bottom: 12px; }
.fg label { display: block; font-size: .78rem; font-weight: 500; color: #475569; margin-bottom: 5px; }
.req { color: #ef4444; }
.fi { width: 100%; padding: 7px 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: .84rem; font-family: inherit; outline: none; background: #fff; color: #1e293b; }
.fi:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,159,11,.1); }
textarea.fi { resize: vertical; }
.img-preview-wrap { margin-top: 8px; display: inline-flex; flex-direction: column; gap: 5px; }
.img-preview-label { font-size: .72rem; color: #64748b; }
.img-preview { width: 88px; height: 88px; border-radius: 8px; object-fit: cover; border: 1px solid #e2e8f0; background: #f8fafc; }
.form-err { background: #fee2e2; color: #b91c1c; padding: 9px 12px; border-radius: 8px; font-size: .8rem; margin-top: 4px; }
.btn-cancel-modal { padding: 7px 14px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: .84rem; cursor: pointer; font-family: inherit; }
.btn-save-modal { display: flex; align-items: center; gap: 6px; padding: 7px 16px; background: #f59e0b; color: #0f172a; border: none; border-radius: 8px; font-size: .84rem; font-weight: 600; cursor: pointer; font-family: inherit; }
.btn-save-modal:hover:not(:disabled) { background: #d97706; }
.btn-save-modal:disabled { opacity: .6; cursor: not-allowed; }
.spinner { width: 13px; height: 13px; border: 2px solid currentColor; border-top-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 560px) { .form-grid { grid-template-columns: 1fr; } }
</style>
