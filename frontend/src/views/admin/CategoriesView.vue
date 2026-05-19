<!-- CategoriesView.vue -->
<template>
  <div>
    <div class="toolbar">
      <h2 style="flex:1;font-size:.95rem;font-weight:700">{{ equipStore.categories.length }} catégorie(s)</h2>
      <button class="btn-add" @click="openAdd">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/></svg>
        Ajouter
      </button>
    </div>

    <div class="cat-grid">
      <div v-for="c in equipStore.categories" :key="c.id" class="cat-card">
        <div class="cat-icon-wrap" :style="{ background: catColor(c.id) }">
          <i :class="['fas', c.icon || 'fa-box']"></i>
        </div>
        <div class="cat-body">
          <div class="cat-name">{{ c.name }}</div>
          <div class="cat-desc">{{ c.description }}</div>
          <div class="cat-count">{{ eqCount(c.id) }} équipement(s)</div>
        </div>
        <div class="cat-actions">
          <button class="btn-icon" @click="openEdit(c)">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/></svg>
          </button>
          <button class="btn-icon btn-icon--danger" @click="handleDelete(c)">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
          </button>
        </div>
      </div>
    </div>

    <BaseModal v-model="showModal" :title="isEdit ? 'Modifier la catégorie' : 'Nouvelle catégorie'">
      <div class="fg">
        <label>Nom <span class="req">*</span></label>
        <input v-model="form.name" class="fi" required />
      </div>
      <div class="fg">
        <label>Icône (classe Font Awesome, ex: fa-hard-hat)</label>
        <div class="icon-input-row">
          <input v-model="form.icon" class="fi" placeholder="fa-box" />
          <div class="icon-preview"><i :class="['fas', form.icon || 'fa-box']"></i></div>
        </div>
      </div>
      <div class="fg">
        <label>Description</label>
        <textarea v-model="form.description" class="fi" rows="2"></textarea>
      </div>
      <div v-if="formErr" class="form-err">{{ formErr }}</div>
      <template #footer>
        <button class="btn-cancel-modal" @click="showModal = false">Annuler</button>
        <button class="btn-save-modal" @click="save" :disabled="saving">
          <span v-if="saving" class="spinner" />
          <template v-else>{{ isEdit ? 'Enregistrer' : 'Créer' }}</template>
        </button>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { useEquipmentStore } from '@/stores/equipment'
import { useToast } from '@/composables/useToast'
import BaseModal from '@/components/shared/BaseModal.vue'

const equipStore = useEquipmentStore()
const toast      = useToast()
const showModal  = ref(false)
const isEdit     = ref(false)
const saving     = ref(false)
const formErr    = ref('')
const form       = reactive({ id: null, name: '', icon: 'fa-box', description: '' })

const CAT_COLORS = { 1:'#475569',2:'#7c3aed',3:'#0284c7',4:'#16a34a',5:'#d97706',6:'#dc2626' }
const catColor = (id) => CAT_COLORS[id] || '#94a3b8'
const eqCount  = (catId) => equipStore.items.filter(e => e.category_id === catId).length

function openAdd()  { Object.assign(form, { id: null, name: '', icon: 'fa-box', description: '' }); formErr.value = ''; isEdit.value = false; showModal.value = true }
function openEdit(c){ Object.assign(form, { id: c.id, name: c.name, icon: c.icon || 'fa-box', description: c.description || '' }); formErr.value = ''; isEdit.value = true; showModal.value = true }

async function save() {
  formErr.value = ''; saving.value = true
  try {
    const payload = { name: form.name, icon: form.icon, description: form.description }
    if (isEdit.value) await equipStore.updateCategory(form.id, payload)
    else              await equipStore.createCategory(payload)
    toast.success(isEdit.value ? 'Catégorie modifiée.' : 'Catégorie créée.')
    showModal.value = false
  } catch (e) {
    formErr.value = e.response?.data?.message || 'Erreur.'
  } finally { saving.value = false }
}

async function handleDelete(c) {
  if (!confirm(`Supprimer "${c.name}" ?`)) return
  try {
    await equipStore.deleteCategory(c.id)
    toast.success('Catégorie supprimée.')
  } catch (e) { toast.error(e.response?.data?.message || 'Impossible.') }
}

onMounted(async () => {
  await equipStore.fetchCategories()
  await equipStore.fetchEquipment({ per_page: 100 })
})
</script>

<style scoped>
.toolbar { display: flex; gap: 10px; align-items: center; margin-bottom: 18px; }
.btn-add { display: flex; align-items: center; gap: 6px; padding: 7px 14px; background: #f59e0b; border: none; border-radius: 9px; font-weight: 600; font-size: .83rem; cursor: pointer; font-family: inherit; color: #0f172a; }
.btn-add svg { width: 14px; height: 14px; }
.btn-add:hover { background: #d97706; }
.cat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; }
.cat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; display: flex; align-items: flex-start; gap: 14px; }
.cat-icon-wrap { width: 42px; height: 42px; border-radius: 11px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 18px; flex-shrink: 0; }
.cat-body { flex: 1; min-width: 0; }
.cat-name  { font-weight: 700; font-size: .9rem; margin-bottom: 3px; }
.cat-desc  { font-size: .76rem; color: #64748b; margin-bottom: 5px; line-height: 1.4; }
.cat-count { font-size: .72rem; font-weight: 600; color: #94a3b8; }
.cat-actions { display: flex; flex-direction: column; gap: 5px; }
.btn-icon { width: 28px; height: 28px; border-radius: 7px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #475569; }
.btn-icon svg { width: 13px; height: 13px; }
.btn-icon:hover { background: #f8fafc; }
.btn-icon--danger { border-color: #fecaca; color: #b91c1c; }
.btn-icon--danger:hover { background: #fee2e2; }
.fg { margin-bottom: 13px; }
.fg label { display: block; font-size: .78rem; font-weight: 500; color: #475569; margin-bottom: 5px; }
.req { color: #ef4444; }
.fi { width: 100%; padding: 7px 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: .84rem; font-family: inherit; outline: none; }
.fi:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,159,11,.1); }
textarea.fi { resize: vertical; }
.icon-input-row { display: flex; gap: 8px; }
.icon-preview { width: 38px; height: 38px; border: 1px solid #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #475569; flex-shrink: 0; }
.form-err { background: #fee2e2; color: #b91c1c; padding: 9px 12px; border-radius: 8px; font-size: .8rem; }
.btn-cancel-modal { padding: 7px 14px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: .84rem; cursor: pointer; font-family: inherit; }
.btn-save-modal { display: flex; align-items: center; gap: 5px; padding: 7px 16px; background: #f59e0b; color: #0f172a; border: none; border-radius: 8px; font-size: .84rem; font-weight: 600; cursor: pointer; font-family: inherit; }
.btn-save-modal:hover:not(:disabled) { background: #d97706; }
.btn-save-modal:disabled { opacity: .6; cursor: not-allowed; }
.spinner { width: 13px; height: 13px; border: 2px solid currentColor; border-top-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
