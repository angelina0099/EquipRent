<template>
  <div>
    <div class="toolbar">
      <div class="search-wrap">
        <svg class="si" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/></svg>
        <input v-model="search" class="search-input" placeholder="Rechercher un utilisateur..." @input="loadUsers" />
      </div>
      <select v-model="filterRole" class="filter-sel" @change="loadUsers">
        <option value="">Tous les rôles</option>
        <option value="client">Clients</option>
        <option value="admin">Administrateurs</option>
      </select>
      <button class="btn-add" @click="openAdd">
        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a1 1 0 011 1v5h5a1 1 0 110 2h-5v5a1 1 0 11-2 0v-5H4a1 1 0 110-2h5V4a1 1 0 011-1z" clip-rule="evenodd"/></svg>
        Ajouter
      </button>
    </div>

    <div class="card">
      <div v-if="adminStore.loading" class="loading-rows">
        <div v-for="n in 5" :key="n" class="sk-row" />
      </div>
      <div v-else-if="!adminStore.users.length" class="empty">Aucun utilisateur trouvé.</div>
      <div v-else class="table-wrap">
        <table class="dtbl">
          <thead>
            <tr>
              <th>#</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Rôle</th><th>Réservations</th><th>Inscrit le</th><th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="u in adminStore.users" :key="u.id">
              <td class="id-col">#{{ u.id }}</td>
              <td>
                <div class="user-cell">
                  <div class="u-av">{{ u.name?.[0] }}</div>
                  <span class="u-name">{{ u.name }}</span>
                </div>
              </td>
              <td class="email-col">{{ u.email }}</td>
              <td class="muted">{{ u.phone || '—' }}</td>
              <td><StatusBadge :status="u.role" /></td>
              <td>
                <span class="res-count">{{ u.reservations_count || 0 }}</span>
              </td>
              <td class="muted">{{ fmtD(u.created_at) }}</td>
              <td>
                <div class="actions-cell">
                  <button class="btn-icon" @click="openEdit(u)">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/></svg>
                  </button>
                  <button class="btn-icon btn-icon--danger" @click="handleDelete(u)" :disabled="u.id === auth.user?.id">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="adminStore.pagination?.lastPage > 1" class="pagination">
        <button class="pg-btn" :disabled="page===1" @click="changePage(page-1)">‹</button>
        <button v-for="p in totalPages" :key="p" :class="['pg-btn',{active:p===page}]" @click="changePage(p)">{{ p }}</button>
        <button class="pg-btn" :disabled="page===adminStore.pagination.lastPage" @click="changePage(page+1)">›</button>
      </div>
    </div>

    <!-- User form modal -->
    <BaseModal v-model="showModal" :title="isEdit ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur'">
      <div class="fg">
        <label>Nom complet <span class="req">*</span></label>
        <input v-model="form.name" class="fi" required />
      </div>
      <div class="fg">
        <label>Email <span class="req">*</span></label>
        <input v-model="form.email" type="email" class="fi" required />
      </div>
      <div class="form-row">
        <div class="fg">
          <label>Téléphone</label>
          <input v-model="form.phone" class="fi" />
        </div>
        <div class="fg">
          <label>Rôle <span class="req">*</span></label>
          <select v-model="form.role" class="fi">
            <option value="client">Client</option>
            <option value="admin">Administrateur</option>
          </select>
        </div>
      </div>
      <div v-if="!isEdit" class="fg">
        <label>Mot de passe <span class="req">*</span></label>
        <input v-model="form.password" type="password" class="fi" required minlength="8" />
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
import { ref, reactive, computed, onMounted } from 'vue'
import { useAdminStore } from '@/stores/admin'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'
import StatusBadge from '@/components/shared/StatusBadge.vue'
import BaseModal from '@/components/shared/BaseModal.vue'

const adminStore = useAdminStore()
const auth       = useAuthStore()
const toast      = useToast()

const search    = ref('')
const filterRole = ref('')
const page      = ref(1)
const showModal = ref(false)
const isEdit    = ref(false)
const saving    = ref(false)
const formErr   = ref('')
const form      = reactive({ id: null, name: '', email: '', phone: '', role: 'client', password: '' })

const fmtD = (d) => d ? new Date(d).toLocaleDateString('fr-MA', { year: 'numeric', month: 'short', day: 'numeric' }) : '—'
const totalPages = computed(() => {
  const last = adminStore.pagination?.lastPage || 1
  return Array.from({ length: Math.min(last, 7) }, (_, i) => i + 1)
})

async function loadUsers() {
  const params = { page: page.value, per_page: 15 }
  if (search.value)    params.search = search.value
  if (filterRole.value) params.role  = filterRole.value
  await adminStore.fetchUsers(params)
}

function changePage(p) { page.value = p; loadUsers() }

function openAdd() {
  Object.assign(form, { id: null, name: '', email: '', phone: '', role: 'client', password: '' })
  formErr.value = ''; isEdit.value = false; showModal.value = true
}
function openEdit(u) {
  Object.assign(form, { id: u.id, name: u.name, email: u.email, phone: u.phone || '', role: u.role, password: '' })
  formErr.value = ''; isEdit.value = true; showModal.value = true
}

async function save() {
  formErr.value = ''; saving.value = true
  try {
    if (isEdit.value) {
      await adminStore.updateUser(form.id, { name: form.name, email: form.email, phone: form.phone, role: form.role })
      toast.success('Utilisateur modifié.')
    } else {
      await adminStore.createUser({ name: form.name, email: form.email, phone: form.phone, role: form.role, password: form.password })
      toast.success('Utilisateur créé.')
    }
    showModal.value = false
  } catch (e) {
    formErr.value = e.response?.data?.message || 'Erreur.'
  } finally { saving.value = false }
}

async function handleDelete(u) {
  if (u.id === auth.user?.id) return
  if (!confirm(`Supprimer "${u.name}" ?`)) return
  try {
    await adminStore.deleteUser(u.id)
    toast.success('Utilisateur supprimé.')
  } catch (e) { toast.error(e.response?.data?.message || 'Impossible.') }
}

onMounted(loadUsers)
</script>

<style scoped>
.toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px; }
.search-wrap { position: relative; flex: 1; min-width: 200px; }
.si { position: absolute; left: 9px; top: 50%; transform: translateY(-50%); width: 14px; height: 14px; color: #94a3b8; }
.search-input { width: 100%; padding: 7px 10px 7px 30px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; font-size: .83rem; outline: none; font-family: inherit; }
.search-input:focus { border-color: #f59e0b; }
.filter-sel { padding: 7px 10px; border: 1px solid #e2e8f0; border-radius: 9px; background: #fff; font-size: .82rem; cursor: pointer; outline: none; font-family: inherit; }
.btn-add { display: flex; align-items: center; gap: 6px; padding: 7px 14px; background: #f59e0b; border: none; border-radius: 9px; font-weight: 600; font-size: .83rem; cursor: pointer; font-family: inherit; color: #0f172a; }
.btn-add svg { width: 14px; height: 14px; }
.btn-add:hover { background: #d97706; }
.card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; }
.table-wrap { overflow-x: auto; }
.dtbl { width: 100%; border-collapse: collapse; font-size: .82rem; }
.dtbl thead th { padding: 9px 12px; text-align: left; font-size: .68rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .05em; border-bottom: 1px solid #f1f5f9; background: #f8fafc; }
.dtbl tbody td { padding: 11px 12px; border-bottom: 1px solid #f8fafc; vertical-align: middle; }
.dtbl tbody tr:hover { background: #fafbfc; }
.dtbl tbody tr:last-child td { border-bottom: none; }
.id-col { color: #94a3b8; font-size: .76rem; font-family: monospace; }
.user-cell { display: flex; align-items: center; gap: 8px; }
.u-av { width: 28px; height: 28px; border-radius: 50%; background: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: .72rem; font-weight: 700; color: #0f172a; flex-shrink: 0; }
.u-name { font-weight: 600; }
.email-col { color: #475569; font-size: .78rem; }
.muted     { color: #94a3b8; font-size: .78rem; }
.res-count { display: inline-block; background: #f1f5f9; color: #475569; padding: 2px 8px; border-radius: 20px; font-size: .72rem; font-weight: 600; }
.actions-cell { display: flex; gap: 5px; }
.btn-icon { width: 28px; height: 28px; border-radius: 7px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #475569; }
.btn-icon svg { width: 13px; height: 13px; }
.btn-icon:hover { background: #f8fafc; }
.btn-icon--danger { border-color: #fecaca; color: #b91c1c; }
.btn-icon--danger:hover { background: #fee2e2; }
.btn-icon:disabled { opacity: .3; cursor: not-allowed; }
.pagination { display: flex; gap: 5px; justify-content: center; padding: 14px; }
.pg-btn { width: 30px; height: 30px; border-radius: 7px; border: 1px solid #e2e8f0; background: #fff; cursor: pointer; font-size: .8rem; font-family: inherit; }
.pg-btn:hover:not(:disabled) { border-color: #f59e0b; }
.pg-btn.active { background: #f59e0b; border-color: #f59e0b; color: #0f172a; font-weight: 700; }
.pg-btn:disabled { opacity: .4; cursor: not-allowed; }
.loading-rows { padding: 16px; display: flex; flex-direction: column; gap: 8px; }
.sk-row { height: 48px; border-radius: 8px; background: linear-gradient(90deg,#f1f5f9 25%,#e2e8f0 50%,#f1f5f9 75%); background-size: 400% 100%; animation: shimmer 1.5s infinite; }
@keyframes shimmer { 0%{background-position:100%} 100%{background-position:-100%} }
.empty { text-align: center; padding: 36px; color: #94a3b8; font-size: .84rem; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.fg { margin-bottom: 13px; }
.fg label { display: block; font-size: .78rem; font-weight: 500; color: #475569; margin-bottom: 5px; }
.req { color: #ef4444; }
.fi { width: 100%; padding: 7px 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: .84rem; font-family: inherit; outline: none; }
.fi:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,159,11,.1); }
.form-err { background: #fee2e2; color: #b91c1c; padding: 9px 12px; border-radius: 8px; font-size: .8rem; }
.btn-cancel-modal { padding: 7px 14px; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; font-size: .84rem; cursor: pointer; font-family: inherit; }
.btn-save-modal { display: flex; align-items: center; gap: 5px; padding: 7px 16px; background: #f59e0b; color: #0f172a; border: none; border-radius: 8px; font-size: .84rem; font-weight: 600; cursor: pointer; font-family: inherit; }
.btn-save-modal:hover:not(:disabled) { background: #d97706; }
.btn-save-modal:disabled { opacity: .6; cursor: not-allowed; }
.spinner { width: 13px; height: 13px; border: 2px solid currentColor; border-top-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
</style>
