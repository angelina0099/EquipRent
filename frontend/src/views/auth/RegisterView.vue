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

        <h1>Creez votre compte pour commencer vos reservations.</h1>
        <p>
          En quelques etapes, vous accedez au catalogue professionnel et au suivi complet
          de vos locations.
        </p>

        <ul class="feature-list">
          <li>Acces au catalogue avec stock en direct</li>
          <li>Historique de vos reservations</li>
          <li>Mise a jour simple de votre profil client</li>
        </ul>
      </div>
    </aside>

    <main class="auth-main">
      <section class="auth-card surface">
        <h2>Creer un compte</h2>
        <p class="auth-sub">Rejoignez la plateforme EquipRent.</p>

        <div v-if="error" class="alert alert-danger">{{ error }}</div>

        <form @submit.prevent="handleRegister">
          <div class="form-grid">
            <div class="form-group">
              <label>Nom complet *</label>
              <input v-model="form.name" placeholder="Votre nom" required />
            </div>
            <div class="form-group">
              <label>Telephone</label>
              <input v-model="form.phone" placeholder="+212600000000" />
            </div>
          </div>

          <div class="form-group">
            <label>Email *</label>
            <input v-model="form.email" type="email" placeholder="vous@exemple.com" required />
          </div>

          <div class="form-group">
            <label>Adresse</label>
            <input v-model="form.address" placeholder="Votre adresse" />
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label>Mot de passe *</label>
              <input v-model="form.password" type="password" placeholder="Min. 8 caracteres" required minlength="8" />
            </div>
            <div class="form-group">
              <label>Confirmation *</label>
              <input v-model="form.password_confirmation" type="password" placeholder="Repeter le mot de passe" required />
            </div>
          </div>

          <button type="submit" class="btn-primary submit-btn" :disabled="loading">
            <span v-if="loading" class="spinner" />
            <template v-else>Creer mon compte</template>
          </button>
        </form>

        <p class="switch-link">
          Deja un compte ?
          <RouterLink to="/login">Se connecter</RouterLink>
        </p>
      </section>
    </main>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToast } from '@/composables/useToast'

const auth = useAuthStore()
const router = useRouter()
const toast = useToast()

const form = reactive({
  name: '',
  email: '',
  phone: '',
  address: '',
  password: '',
  password_confirmation: '',
})

const loading = ref(false)
const error = ref('')

async function handleRegister() {
  error.value = ''

  if (form.password !== form.password_confirmation) {
    error.value = 'Les mots de passe ne correspondent pas.'
    return
  }

  loading.value = true
  try {
    await auth.register(form)
    toast.success('Compte cree avec succes.')
    router.push('/catalogue')
  } catch (e) {
    const errs = e.response?.data?.errors
    error.value = errs ? Object.values(errs).flat().join(' ') : 'Erreur lors de l inscription.'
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
  padding: 0.66rem 0.72rem;
  border-radius: 12px;
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.14);
  font-size: 0.8rem;
}

.auth-main {
  display: grid;
  place-items: center;
  padding: 1.4rem;
}

.auth-card {
  width: min(520px, 100%);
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

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.7rem;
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

.alert {
  border-radius: 10px;
  padding: 0.62rem 0.72rem;
  font-size: 0.78rem;
  margin-bottom: 0.8rem;
  border: 1px solid transparent;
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

@media (max-width: 640px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
