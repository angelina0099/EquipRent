<template>
  <div class="profile-grid">
    <!-- Profile card -->
    <div class="profile-card">
      <div class="avatar-section">
        <div class="big-avatar">{{ auth.user?.name?.[0] }}</div>
        <div>
          <h2 class="prof-name">{{ auth.user?.name }}</h2>
          <p class="prof-email">{{ auth.user?.email }}</p>
          <span class="role-badge">{{ auth.user?.role === 'admin' ? 'Administrateur' : 'Client' }}</span>
        </div>
      </div>

      <!-- Edit profile -->
      <div class="section-block">
        <h3 class="block-title">Informations personnelles</h3>
        <div v-if="profileSuccess" class="alert alert-success">Profil mis à jour avec succès.</div>
        <form @submit.prevent="updateProfile">
          <div class="fg">
            <label>Nom complet</label>
            <input v-model="pf.name" class="fi" required />
          </div>
          <div class="form-row">
            <div class="fg">
              <label>Téléphone</label>
              <input v-model="pf.phone" class="fi" placeholder="+212600000000" />
            </div>
            <div class="fg">
              <label>Adresse</label>
              <input v-model="pf.address" class="fi" placeholder="Votre adresse" />
            </div>
          </div>
          <button type="submit" class="btn-save" :disabled="profileLoading">
            <span v-if="profileLoading" class="spinner" />
            <template v-else>Enregistrer</template>
          </button>
        </form>
      </div>

      <!-- Change password -->
      <div class="section-block">
        <h3 class="block-title">Changer le mot de passe</h3>
        <div v-if="pwdSuccess" class="alert alert-success">Mot de passe mis à jour.</div>
        <div v-if="pwdError"   class="alert alert-danger">{{ pwdError }}</div>
        <form @submit.prevent="changePassword">
          <div class="fg">
            <label>Mot de passe actuel</label>
            <input v-model="pwd.current" type="password" class="fi" required />
          </div>
          <div class="form-row">
            <div class="fg">
              <label>Nouveau mot de passe</label>
              <input v-model="pwd.new" type="password" class="fi" minlength="8" required />
            </div>
            <div class="fg">
              <label>Confirmation</label>
              <input v-model="pwd.confirm" type="password" class="fi" required />
            </div>
          </div>
          <button type="submit" class="btn-save" :disabled="pwdLoading">
            <span v-if="pwdLoading" class="spinner" />
            <template v-else>Mettre à jour</template>
          </button>
        </form>
      </div>
    </div>

    <!-- Stats sidebar -->
    <div>
      <div class="stats-card">
        <h3 class="block-title">Mes statistiques</h3>
        <div class="stat-item">
          <span class="stat-label">Total réservations</span>
          <span class="stat-val">{{ stats.total }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-label">En attente</span>
          <span class="stat-val warning">{{ stats.pending }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Confirmées</span>
          <span class="stat-val success">{{ stats.confirmed }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Terminées</span>
          <span class="stat-val info">{{ stats.completed }}</span>
        </div>
        <div class="stat-item">
          <span class="stat-label">Annulées</span>
          <span class="stat-val danger">{{ stats.cancelled }}</span>
        </div>
        <div class="stat-divider" />
        <div class="stat-item">
          <span class="stat-label">Dépensé total</span>
          <span class="stat-val price">{{ fmtP(stats.spent) }}</span>
        </div>
      </div>

      <div class="info-card">
        <div class="info-row">
          <span class="info-label">Membre depuis</span>
          <span>{{ formatDate(auth.user?.created_at) }}</span>
        </div>
        <div class="info-row">
          <span class="info-label">Rôle</span>
          <span>{{ auth.user?.role === 'admin' ? 'Administrateur' : 'Client' }}</span>
        </div>
      </div>
      <button type="button" class="btn-logout" @click="handleLogout">Se déconnecter</button>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useReservationStore } from '@/stores/reservation'
import { useToast } from '@/composables/useToast'

const auth     = useAuthStore()
const resStore = useReservationStore()
const router   = useRouter()
const toast    = useToast()

const pf = reactive({ name: auth.user?.name || '', phone: auth.user?.phone || '', address: auth.user?.address || '' })
const pwd = reactive({ current: '', new: '', confirm: '' })
const profileLoading = ref(false)
const profileSuccess = ref(false)
const pwdLoading = ref(false)
const pwdSuccess = ref(false)
const pwdError   = ref('')

const fmtP = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD', minimumFractionDigits: 0 }).format(v || 0)
const formatDate = (d) => d ? new Date(d).toLocaleDateString('fr-MA', { year: 'numeric', month: 'long', day: 'numeric' }) : '—'

const stats = computed(() => {
  const rs = resStore.myReservations
  return {
    total:     rs.length,
    pending:   rs.filter(r => r.status === 'pending').length,
    confirmed: rs.filter(r => r.status === 'confirmed').length,
    completed: rs.filter(r => r.status === 'completed').length,
    cancelled: rs.filter(r => r.status === 'cancelled').length,
    spent:     rs.filter(r => ['confirmed','completed'].includes(r.status)).reduce((s,r) => s + r.total_price, 0),
  }
})

async function updateProfile() {
  profileLoading.value = true
  profileSuccess.value = false
  try {
    await auth.updateProfile({ name: pf.name, phone: pf.phone, address: pf.address })
    profileSuccess.value = true
    toast.success('Profil mis à jour.')
    setTimeout(() => profileSuccess.value = false, 3000)
  } catch { toast.error('Erreur lors de la mise à jour.') }
  finally  { profileLoading.value = false }
}

async function changePassword() {
  pwdError.value = ''; pwdSuccess.value = false
  if (pwd.new !== pwd.confirm) { pwdError.value = 'Les mots de passe ne correspondent pas.'; return }
  pwdLoading.value = true
  try {
    await auth.changePassword({ current_password: pwd.current, password: pwd.new, password_confirmation: pwd.confirm })
    pwdSuccess.value = true
    pwd.current = ''; pwd.new = ''; pwd.confirm = ''
    toast.success('Mot de passe mis à jour.')
    setTimeout(() => pwdSuccess.value = false, 3000)
  } catch (e) {
    pwdError.value = e.response?.data?.message || 'Erreur de mise à jour.'
  } finally { pwdLoading.value = false }
}

async function handleLogout() {
  await auth.logout()
  router.push({ name: 'home' })
}

onMounted(() => resStore.fetchMine())
</script>

<style scoped>
.profile-grid { display: grid; grid-template-columns: 1fr 280px; gap: 18px; align-items: start; }
.profile-card { display: flex; flex-direction: column; gap: 18px; }
.avatar-section { display: flex; align-items: center; gap: 16px; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; }
.big-avatar { width: 56px; height: 56px; border-radius: 50%; background: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; font-weight: 700; color: #0f172a; flex-shrink: 0; }
.prof-name  { font-size: 1.1rem; font-weight: 700; margin-bottom: 2px; }
.prof-email { font-size: .82rem; color: #64748b; margin-bottom: 6px; }
.role-badge { display: inline-block; padding: 2px 10px; background: #dbeafe; color: #1d4ed8; border-radius: 20px; font-size: .72rem; font-weight: 600; }
.section-block { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; }
.block-title { font-size: .9rem; font-weight: 700; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 1px solid #f1f5f9; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.fg { margin-bottom: 12px; }
.fg label { display: block; font-size: .78rem; font-weight: 500; color: #475569; margin-bottom: 5px; }
.fi { width: 100%; padding: 7px 10px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: .85rem; font-family: inherit; outline: none; background: #fff; }
.fi:focus { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,159,11,.1); }
.btn-save { padding: 7px 18px; background: #f59e0b; color: #0f172a; border: none; border-radius: 8px; font-size: .85rem; font-weight: 600; cursor: pointer; font-family: inherit; display: flex; align-items: center; gap: 6px; }
.btn-save:hover:not(:disabled) { background: #d97706; }
.btn-save:disabled { opacity: .6; cursor: not-allowed; }
.btn-logout { margin-top: 16px; width: 100%; padding: 12px 14px; border: none; border-radius: 10px; background: #ef4444; color: #fff; font-size: .95rem; font-weight: 700; cursor: pointer; }
.btn-logout:hover { background: #dc2626; }
.spinner { width: 13px; height: 13px; border: 2px solid currentColor; border-top-color: transparent; border-radius: 50%; animation: spin .7s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.alert { padding: 9px 12px; border-radius: 8px; font-size: .8rem; margin-bottom: 14px; }
.alert-success { background: #dcfce7; color: #15803d; }
.alert-danger  { background: #fee2e2; color: #b91c1c; }
.stats-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-bottom: 12px; }
.stat-item  { display: flex; justify-content: space-between; align-items: center; padding: 6px 0; font-size: .83rem; }
.stat-label { color: #64748b; }
.stat-val   { font-weight: 700; }
.stat-val.warning { color: #b45309; }
.stat-val.success { color: #15803d; }
.stat-val.info    { color: #1d4ed8; }
.stat-val.danger  { color: #b91c1c; }
.stat-val.price   { color: #b45309; }
.stat-divider { border-top: 1px solid #f1f5f9; margin: 8px 0; }
.info-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px; }
.info-row  { display: flex; justify-content: space-between; font-size: .8rem; padding: 5px 0; color: #1e293b; }
.info-label { color: #64748b; }
@media (max-width: 768px) { .profile-grid { grid-template-columns: 1fr; } .form-row { grid-template-columns: 1fr; } }
</style>
