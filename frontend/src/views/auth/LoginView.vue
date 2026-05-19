<template>
  <div class="auth-shell">
    <aside class="auth-side">
      <div class="side-overlay"></div>
      <div class="side-inner">
        <RouterLink to="/" class="brand-link">
          <span class="brand-mark">ER</span>
          <span>
            <strong>EquipRent</strong>
            <small>Rental operations center</small>
          </span>
        </RouterLink>

        <h1>Connectez-vous pour gerer votre activite location.</h1>
        <p>
          Catalogue, reservations, suivi client et pilotage admin dans un seul espace.
        </p>

        <ul class="feature-list">
          <li v-for="f in features" :key="f.text">
            <span class="feature-icon">
              <component :is="f.icon" />
            </span>
            {{ f.text }}
          </li>
        </ul>
      </div>
    </aside>

    <main class="auth-main">
      <section class="auth-card surface">
        <h2>Connexion</h2>
        <p class="auth-sub">Bienvenue sur la plateforme EquipRent.</p>

        <div v-if="error" class="alert alert-danger">
          <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10A8 8 0 11 2 10a8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
          {{ error }}
        </div>

        <form @submit.prevent="handleLogin">
          <div class="form-group">
            <label>Email</label>
            <input v-model="form.email" type="email" placeholder="vous@exemple.com" required autofocus />
          </div>
          <div class="form-group">
            <label>Mot de passe</label>
            <input v-model="form.password" type="password" placeholder="********" required />
          </div>
          <button type="submit" class="btn-primary submit-btn" :disabled="loading">
            <span v-if="loading" class="spinner" />
            <template v-else>Se connecter</template>
          </button>
        </form>

        <p class="switch-link">
          Pas encore de compte ?
          <RouterLink to="/register">Creer un compte</RouterLink>
        </p>

        <div class="demo-creds">
          <p class="demo-title">Comptes de demonstration</p>
          <button type="button" class="demo-row" @click="fillDemo('admin')">
            <span class="demo-badge admin">Admin</span>
            <code>admin@equiprent.ma</code>
          </button>
          <button type="button" class="demo-row" @click="fillDemo('client')">
            <span class="demo-badge client">Client</span>
            <code>karim@example.com</code>
          </button>
        </div>
      </section>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const toast = useToast()

const form = reactive({ email: '', password: '' })
const loading = ref(false)
const error = ref('')

const features = [
  {
    text: 'Catalogue complet avec disponibilites',
    icon: { template: `<svg viewBox="0 0 20 20" fill="currentColor"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zm0 8a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zm6-6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zm0 8a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>` },
  },
  {
    text: 'Reservation en ligne avec confirmation rapide',
    icon: { template: `<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"/></svg>` },
  },
  {
    text: 'Historique et suivi des locations',
    icon: { template: `<svg viewBox="0 0 20 20" fill="currentColor"><path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9z"/><path fill-rule="evenodd" d="M4 5a2 2 0 012-2 3 3 0 003 3h2a3 3 0 003-3 2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm3 4a1 1 0 000 2h.01a1 1 0 100-2H7zm3 0a1 1 0 000 2h3a1 1 0 100-2h-3zm-3 4a1 1 0 100 2h.01a1 1 0 100-2H7zm3 0a1 1 0 100 2h3a1 1 0 100-2h-3z" clip-rule="evenodd"/></svg>` },
  },
]

function fillDemo(role) {
  if (role === 'admin') {
    form.email = 'admin@equiprent.ma'
    form.password = 'admin1234'
    return
  }
  form.email = 'karim@example.com'
  form.password = 'password'
}

async function handleLogin() {
  error.value = ''
  loading.value = true
  try {
    await auth.login({ email: form.email, password: form.password })
    toast.success('Connexion reussie.')
    router.push(String(route.query.redirect || (auth.isAdmin ? '/admin/dashboard' : '/catalogue')))
  } catch (e) {
    error.value = e.response?.data?.message || e.message || 'Erreur de connexion. Verifiez vos identifiants.'
    toast.error(error.value)
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.auth-shell {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1.05fr 1fr;
}

.auth-side {
  position: relative;
  overflow: hidden;
  background:
    radial-gradient(100% 80% at 15% 20%, rgba(14, 165, 233, 0.3), transparent 60%),
    radial-gradient(95% 90% at 90% 85%, rgba(249, 115, 22, 0.22), transparent 58%),
    linear-gradient(155deg, #0f172a, #1e293b);
}

.side-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(15, 23, 42, 0.2), rgba(15, 23, 42, 0.65));
}

.side-inner {
  position: relative;
  z-index: 1;
  height: 100%;
  padding: 2.1rem;
  color: #dbe8f7;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.brand-link {
  display: inline-flex;
  align-items: center;
  gap: 0.65rem;
  margin-bottom: 1.4rem;
  color: #fff;
}

.brand-mark {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: linear-gradient(145deg, #f97316, #ea580c);
  color: #fff;
  font-weight: 800;
  box-shadow: 0 10px 20px rgba(249, 115, 22, 0.35);
}

.brand-link strong {
  display: block;
  font-size: 1rem;
}

.brand-link small {
  display: block;
  font-size: 0.72rem;
  color: #93c5fd;
  font-weight: 700;
}

.side-inner h1 {
  max-width: 18ch;
  color: #fff;
  font-size: clamp(1.4rem, 2.8vw, 2rem);
  margin-bottom: 0.75rem;
}

.side-inner p {
  max-width: 48ch;
  color: #cbd5e1;
  font-size: 0.86rem;
  margin-bottom: 1rem;
}

.feature-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.65rem;
}

.feature-list li {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.66rem 0.72rem;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.14);
  font-size: 0.8rem;
}

.feature-icon {
  width: 1.8rem;
  height: 1.8rem;
  border-radius: 9px;
  display: grid;
  place-items: center;
  background: rgba(249, 115, 22, 0.2);
  color: #fdba74;
  flex-shrink: 0;
}

.feature-icon :deep(svg) {
  width: 0.95rem;
  height: 0.95rem;
}

.auth-main {
  display: grid;
  place-items: center;
  padding: 1.4rem;
}

.auth-card {
  width: min(440px, 100%);
  padding: 1.3rem;
}

.auth-card h2 {
  font-size: 1.35rem;
}

.auth-sub {
  margin-top: 0.25rem;
  color: #64748b;
  font-size: 0.84rem;
  margin-bottom: 1rem;
}

.form-group {
  margin-bottom: 0.78rem;
}

.form-group label {
  display: block;
  margin-bottom: 0.35rem;
  font-size: 0.8rem;
  font-weight: 700;
  color: #334155;
}

.submit-btn {
  width: 100%;
  margin-top: 0.25rem;
}

.spinner {
  width: 14px;
  height: 14px;
  border: 2px solid currentColor;
  border-top-color: transparent;
  border-radius: 999px;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.switch-link {
  text-align: center;
  margin-top: 0.9rem;
  color: #64748b;
  font-size: 0.8rem;
}

.switch-link a {
  font-weight: 800;
}

.demo-creds {
  margin-top: 1rem;
  border: 1px solid #dbe6f3;
  border-radius: 12px;
  background: #f8fbff;
  padding: 0.75rem;
}

.demo-title {
  font-size: 0.74rem;
  font-weight: 800;
  color: #334155;
  margin-bottom: 0.4rem;
}

.demo-row {
  width: 100%;
  text-align: left;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  border-radius: 10px;
  padding: 0.45rem;
}

.demo-row:hover {
  background: #eef5fd;
}

.demo-row code {
  font-family: var(--font-mono);
  color: #1d4ed8;
  font-size: 0.79rem;
}

.demo-badge {
  border-radius: 999px;
  font-size: 0.68rem;
  font-weight: 800;
  padding: 0.17rem 0.5rem;
}

.demo-badge.admin {
  background: #dbeafe;
  color: #1d4ed8;
}

.demo-badge.client {
  background: #e2e8f0;
  color: #475569;
}

.alert {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  border-radius: 10px;
  padding: 0.62rem 0.72rem;
  font-size: 0.78rem;
  margin-bottom: 0.8rem;
  border: 1px solid transparent;
}

.alert svg {
  width: 14px;
  height: 14px;
  flex-shrink: 0;
}

.alert-danger {
  background: #fef2f2;
  color: #b91c1c;
  border-color: #fecaca;
}

@media (max-width: 920px) {
  .auth-shell {
    grid-template-columns: 1fr;
  }

  .auth-side {
    display: none;
  }
}
</style>
