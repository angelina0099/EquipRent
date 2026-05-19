<template>
  <div class="home-page">
    <header class="home-nav container">
      <RouterLink to="/" class="brand-link">
        <span class="brand-mark">ER</span>
        <span class="brand-copy">
          <strong>EquipRent</strong>
          <small>Equipment rental platform</small>
        </span>
      </RouterLink>

      <nav class="nav-actions">
        <RouterLink v-if="!auth.isAuthenticated" to="/login" class="btn-ghost">Connexion</RouterLink>
        <RouterLink v-if="!auth.isAuthenticated" to="/register" class="btn-primary">Creer un compte</RouterLink>
        <RouterLink v-else :to="auth.isAdmin ? '/admin/dashboard' : '/catalogue'" class="btn-primary">
          {{ auth.isAdmin ? 'Espace admin' : 'Mon catalogue' }}
        </RouterLink>
      </nav>
    </header>

    <main>
      <section class="hero container">
        <div class="hero-copy glass">
          <p class="hero-kicker">Gestion location moderne</p>
          <h1>Faites tourner votre parc materiel avec une interface rapide et claire.</h1>
          <p class="hero-lead">
            EquipRent centralise catalogue, reservations et suivi pour les equipes terrain,
            evenementiel et technique.
          </p>

          <div class="hero-actions">
            <RouterLink :to="primaryAction.to" class="btn-primary">{{ primaryAction.label }}</RouterLink>
            <RouterLink :to="secondaryAction.to" class="btn-secondary">{{ secondaryAction.label }}</RouterLink>
          </div>

          <div class="metrics-grid">
            <article v-for="card in statCards" :key="card.label" class="metric-card">
              <span class="metric-value">{{ card.value }}</span>
              <span class="metric-label">{{ card.label }}</span>
            </article>
          </div>
        </div>

        <aside class="hero-side surface">
          <h2>Pourquoi cette plateforme</h2>
          <ul class="benefit-list">
            <li>
              <strong>Disponibilite en temps reel</strong>
              <p>Stock, statut et quantites toujours synchronises.</p>
            </li>
            <li>
              <strong>Espace client + admin</strong>
              <p>Operations quotidiennes et pilotage dans une seule app.</p>
            </li>
            <li>
              <strong>Suivi complet</strong>
              <p>De la demande jusqu a la cloture de reservation.</p>
            </li>
          </ul>

          <div class="chip-wrap">
            <span v-for="cat in topCategories" :key="cat.id">{{ cat.name }}</span>
          </div>
        </aside>
      </section>

      <section class="section container">
        <header class="section-head">
          <h3>Workflow simple, impact direct</h3>
        </header>
        <div class="steps-grid">
          <article class="step-card">
            <span class="step-num">01</span>
            <h4>Explorer</h4>
            <p>Filtrez par categorie, statut et budget pour trouver vite le bon materiel.</p>
          </article>
          <article class="step-card">
            <span class="step-num">02</span>
            <h4>Reserver</h4>
            <p>Selectionnez dates et quantite, puis validez avec calcul clair des montants.</p>
          </article>
          <article class="step-card">
            <span class="step-num">03</span>
            <h4>Piloter</h4>
            <p>Suivez les statuts, l historique et les actions admin sans friction.</p>
          </article>
        </div>
      </section>

      <section class="section container">
        <header class="section-head">
          <h3>Materiel en vedette</h3>
          <RouterLink :to="auth.isAuthenticated ? '/catalogue' : '/login?redirect=%2Fcatalogue'" class="catalog-link">
            Voir le catalogue
          </RouterLink>
        </header>

        <div v-if="loading" class="featured-grid">
          <article v-for="n in 6" :key="n" class="featured-card skeleton"></article>
        </div>

        <div v-else-if="featured.length" class="featured-grid">
          <article v-for="eq in featured" :key="eq.id" class="featured-card" @click="openEquipment(eq.id)">
            <div class="featured-media">
              <img v-if="eq.image" :src="imageUrl(eq.image)" :alt="eq.name" loading="lazy" />
              <div v-else class="fallback-media">ER</div>
            </div>
            <div class="featured-body">
              <p class="featured-cat">{{ eq.category?.name || 'Equipement' }}</p>
              <h4>{{ eq.name }}</h4>
              <div class="featured-meta">
                <strong>{{ fmtPrice(eq.daily_price) }} / j</strong>
                <span :class="['stock-pill', eq.available_quantity > 0 ? 'ok' : 'ko']">
                  {{ eq.available_quantity > 0 ? 'Disponible' : 'Indisponible' }}
                </span>
              </div>
            </div>
          </article>
        </div>

        <p v-else class="empty-msg">Aucun equipement en vedette pour le moment.</p>
      </section>

      <section class="cta container surface">
        <div>
          <h3>Passez en production sans dette visuelle</h3>
          <p>
            Interface refaite pour une experience plus propre, plus rapide et facile a maintenir
            dans votre stack Laravel + Vue.
          </p>
        </div>
        <RouterLink :to="primaryAction.to" class="btn-primary">{{ primaryAction.label }}</RouterLink>
      </section>
    </main>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { equipmentApi, categoryApi } from '@/api/index'
import { imageUrl } from '@/utils/media'

const router = useRouter()
const auth = useAuthStore()

const featured = ref([])
const categories = ref([])
const totalEquipment = ref(0)
const loading = ref(false)

const topCategories = computed(() => categories.value.slice(0, 5))

const statCards = computed(() => [
  { label: 'Categories', value: categories.value.length },
  { label: 'Equipements', value: totalEquipment.value },
  { label: 'Produits en vedette', value: featured.value.length },
])

const primaryAction = computed(() => {
  if (!auth.isAuthenticated) return { label: 'Se connecter', to: '/login' }
  if (auth.isAdmin) return { label: 'Aller au dashboard', to: '/admin/dashboard' }
  return { label: 'Ouvrir mon catalogue', to: '/catalogue' }
})

const secondaryAction = computed(() => {
  if (!auth.isAuthenticated) return { label: 'Explorer le catalogue', to: '/login?redirect=%2Fcatalogue' }
  return { label: 'Mes reservations', to: '/reservations' }
})

function fmtPrice(value) {
  const amount = Number(value || 0)
  return new Intl.NumberFormat('fr-MA', {
    style: 'currency',
    currency: 'MAD',
    maximumFractionDigits: 0,
  }).format(amount)
}

function openEquipment(id) {
  if (auth.isAuthenticated) {
    router.push(`/equipment/${id}`)
    return
  }
  router.push({ name: 'login', query: { redirect: `/equipment/${id}` } })
}

async function loadHomeData() {
  loading.value = true
  try {
    const [equipmentRes, categoriesRes] = await Promise.all([
      equipmentApi.list({ per_page: 6, page: 1 }),
      categoryApi.list(),
    ])

    featured.value = equipmentRes?.data?.data || []
    totalEquipment.value = Number(equipmentRes?.data?.total || featured.value.length)
    categories.value = categoriesRes?.data || []
  } catch {
    featured.value = []
    categories.value = []
    totalEquipment.value = 0
  } finally {
    loading.value = false
  }
}

onMounted(loadHomeData)
</script>

<style scoped>
.home-page {
  min-height: 100vh;
  padding-bottom: 2rem;
}

.home-nav {
  padding: 1rem 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
}

.brand-link {
  display: inline-flex;
  align-items: center;
  gap: 0.7rem;
}

.brand-mark {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 12px;
  display: grid;
  place-items: center;
  color: #fff;
  font-weight: 800;
  background: linear-gradient(145deg, #f97316, #ea580c);
  box-shadow: 0 8px 20px rgba(249, 115, 22, 0.3);
}

.brand-copy {
  display: flex;
  flex-direction: column;
  line-height: 1.1;
}

.brand-copy strong {
  color: #0f172a;
  font-size: 1.02rem;
}

.brand-copy small {
  color: #64748b;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.03em;
}

.nav-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.hero {
  margin-top: 0.5rem;
  display: grid;
  grid-template-columns: 1.2fr 0.8fr;
  gap: 1rem;
}

.hero-copy,
.hero-side {
  padding: 1.4rem;
}

.hero-kicker {
  font-size: 0.74rem;
  text-transform: uppercase;
  font-weight: 800;
  letter-spacing: 0.08em;
  color: #ea580c;
  margin-bottom: 0.7rem;
}

.hero-copy h1 {
  max-width: 18ch;
  font-size: clamp(1.45rem, 3.4vw, 2.35rem);
  margin-bottom: 0.85rem;
}

.hero-lead {
  max-width: 56ch;
  color: #475569;
  margin-bottom: 1.1rem;
}

.hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.55rem;
}

.metrics-grid {
  margin-top: 1.15rem;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.6rem;
}

.metric-card {
  border-radius: 12px;
  border: 1px solid #dbe6f3;
  background: #fff;
  padding: 0.78rem;
}

.metric-value {
  display: block;
  font-size: 1.18rem;
  font-weight: 800;
  color: #0f172a;
}

.metric-label {
  display: block;
  font-size: 0.72rem;
  color: #64748b;
  margin-top: 0.15rem;
}

.hero-side h2 {
  font-size: 1.02rem;
  margin-bottom: 0.8rem;
}

.benefit-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.6rem;
}

.benefit-list li {
  padding: 0.72rem;
  border-radius: 12px;
  border: 1px solid #e3ecf7;
  background: #f8fbff;
}

.benefit-list strong {
  display: block;
  font-size: 0.86rem;
  margin-bottom: 0.2rem;
}

.benefit-list p {
  font-size: 0.78rem;
  color: #64748b;
}

.chip-wrap {
  margin-top: 0.9rem;
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.chip-wrap span {
  border-radius: 999px;
  border: 1px solid #dbe6f3;
  background: #fff;
  color: #334155;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.32rem 0.55rem;
}

.strip {
  margin-top: 0.95rem;
  border-radius: 14px;
  border: 1px solid #dbe6f3;
  background: #fff;
  padding: 0.72rem 1rem;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.85rem;
}

.strip-item {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  color: #334155;
  font-size: 0.78rem;
  font-weight: 700;
}

.dot {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background: #0ea5e9;
}

.section {
  margin-top: 1rem;
}

.section-head {
  margin-bottom: 0.65rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.8rem;
}

.section-head h3 {
  font-size: 1.03rem;
}

.catalog-link {
  font-size: 0.78rem;
  font-weight: 800;
}

.steps-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
}

.step-card {
  border-radius: 14px;
  border: 1px solid #dbe6f3;
  background: linear-gradient(175deg, #ffffff, #f6fafe);
  padding: 1rem;
}

.step-num {
  display: inline-grid;
  place-items: center;
  width: 2rem;
  height: 2rem;
  border-radius: 10px;
  background: #fff0e8;
  color: #c2410c;
  font-size: 0.75rem;
  font-weight: 800;
  margin-bottom: 0.6rem;
}

.step-card h4 {
  margin-bottom: 0.3rem;
  font-size: 0.95rem;
}

.step-card p {
  font-size: 0.8rem;
  color: #64748b;
}

.featured-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.75rem;
}

.featured-card {
  border-radius: 14px;
  overflow: hidden;
  border: 1px solid #dbe6f3;
  background: #fff;
  cursor: pointer;
  transition: transform 0.16s ease, box-shadow 0.2s ease;
}

.featured-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 14px 24px rgba(15, 23, 42, 0.12);
}

.featured-media {
  aspect-ratio: 4 / 3;
  min-height: 180px;
  background: linear-gradient(145deg, #0f172a, #334155);
}

.featured-media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.fallback-media {
  height: 100%;
  display: grid;
  place-items: center;
  color: #cbd5e1;
  font-weight: 800;
  letter-spacing: 0.08em;
}

.featured-body {
  padding: 0.8rem;
}

.featured-cat {
  color: #64748b;
  font-size: 0.72rem;
  margin-bottom: 0.12rem;
}

.featured-body h4 {
  font-size: 0.93rem;
  margin-bottom: 0.5rem;
}

.featured-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.45rem;
}

.featured-meta strong {
  font-size: 0.8rem;
}

.stock-pill {
  border-radius: 999px;
  font-size: 0.67rem;
  font-weight: 800;
  padding: 0.18rem 0.5rem;
}

.stock-pill.ok {
  background: #ecfdf3;
  color: #15803d;
}

.stock-pill.ko {
  background: #fef2f2;
  color: #b91c1c;
}

.skeleton {
  min-height: 250px;
  background: linear-gradient(90deg, #edf3fa 25%, #deebf7 50%, #edf3fa 75%);
  background-size: 320% 100%;
  animation: skeleton 1.4s linear infinite;
}

@keyframes skeleton {
  0% { background-position: 100% 50%; }
  100% { background-position: 0 50%; }
}

.empty-msg {
  border: 1px dashed #c8d7e9;
  background: #fff;
  border-radius: 12px;
  padding: 0.9rem;
  color: #64748b;
  font-size: 0.85rem;
}

.cta {
  margin-top: 1rem;
  padding: 1.25rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.cta h3 {
  font-size: 1.1rem;
  margin-bottom: 0.32rem;
}

.cta p {
  font-size: 0.84rem;
  color: #64748b;
  max-width: 56ch;
}

@media (max-width: 980px) {
  .hero,
  .featured-grid,
  .steps-grid {
    grid-template-columns: 1fr;
  }

  .metrics-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}

@media (max-width: 640px) {
  .home-nav {
    flex-direction: column;
    align-items: flex-start;
  }

  .metrics-grid {
    grid-template-columns: 1fr;
  }

  .cta {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
