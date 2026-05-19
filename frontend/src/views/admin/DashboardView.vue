<template>
  <div>
    <div class="stat-grid">
      <div v-for="s in statCards" :key="s.label" class="stat-card">
        <div :class="['stat-icon', s.color]"><component :is="s.icon" /></div>
        <div>
          <div class="stat-label">{{ s.label }}</div>
          <div class="stat-val">{{ s.value }}</div>
          <div class="stat-sub">{{ s.sub }}</div>
        </div>
      </div>
    </div>

    <div v-if="pendingCount > 0" class="pending-alert">
      <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/></svg>
      <span><strong>{{ pendingCount }}</strong> reservation(s) en attente de validation</span>
      <RouterLink to="/admin/reservations" class="alert-link">Traiter -></RouterLink>
    </div>

    <div class="charts-row">
      <div class="chart-card">
        <h3 class="chart-title">Reservations par mois</h3>
        <div class="chart-canvas-wrap">
          <canvas ref="barRef" class="chart-canvas"></canvas>
        </div>
      </div>

      <div class="chart-card">
        <h3 class="chart-title">Repartition des statuts</h3>
        <div class="chart-canvas-wrap chart-canvas-wrap--doughnut">
          <canvas ref="doRef" class="chart-canvas"></canvas>
        </div>
      </div>
    </div>

    <div class="table-card">
      <div class="tc-header">
        <h3 class="chart-title" style="margin:0">Reservations recentes</h3>
        <RouterLink to="/admin/reservations" class="see-all">Voir tout -></RouterLink>
      </div>
      <div v-if="adminStore.loading" class="tloading">Chargement...</div>
      <table v-else class="dtable">
        <thead><tr><th>#</th><th>Client</th><th>Equipement</th><th>Dates</th><th>Total</th><th>Statut</th></tr></thead>
        <tbody>
          <tr v-for="r in recentRes" :key="r.id">
            <td class="id-col">#{{ r.id }}</td>
            <td>
              <div class="user-cell">
                <div class="ucell-av">{{ r.user?.name?.[0] }}</div>
                <div>
                  <div class="ucell-name">{{ r.user?.name }}</div>
                  <div class="ucell-email">{{ r.user?.email }}</div>
                </div>
              </div>
            </td>
            <td class="font-medium">{{ r.equipment?.name }}</td>
            <td>
              <div>{{ fmtD(r.start_date) }}</div>
              <div class="text-muted">{{ fmtD(r.end_date) }}</div>
            </td>
            <td class="price-col">{{ fmtP(r.total_price) }}</td>
            <td><StatusBadge :status="r.status" /></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="table-card" style="margin-top:16px">
      <h3 class="chart-title" style="margin-bottom:14px">Equipements les plus loues</h3>
      <div v-if="adminStore.stats?.top_equipment" class="top-eq-list">
        <div v-for="(eq, i) in adminStore.stats.top_equipment" :key="eq.id" class="top-eq-item">
          <span class="top-rank">{{ i + 1 }}</span>
          <div class="top-info">
            <div class="top-name">{{ eq.name }}</div>
            <div class="top-price">{{ fmtP(eq.daily_price) }} / j</div>
          </div>
          <div class="top-bar-wrap">
            <div class="top-bar" :style="{ width: barWidth(eq.confirmed_count) + '%' }"></div>
          </div>
          <span class="top-count">{{ eq.confirmed_count }} loc.</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick, h } from 'vue'
import { useAdminStore } from '@/stores/admin'
import { useReservationStore } from '@/stores/reservation'
import StatusBadge from '@/components/shared/StatusBadge.vue'

const adminStore = useAdminStore()
const resStore = useReservationStore()
let barChart = null
let doChart = null
const barRef = ref(null)
const doRef = ref(null)

const fmtP = (v) => new Intl.NumberFormat('fr-MA', { style: 'currency', currency: 'MAD', minimumFractionDigits: 0 }).format(v || 0)
const fmtD = (d) => d ? new Date(d).toLocaleDateString('fr-MA', { day: '2-digit', month: 'short' }) : '-'

const pendingCount = computed(() => resStore.adminReservations.filter((r) => r.status === 'pending').length)
const recentRes = computed(() => [...resStore.adminReservations].reverse().slice(0, 6))

const barWidth = (count) => {
  const max = Math.max(...(adminStore.stats?.top_equipment?.map((e) => e.confirmed_count) || [1]))
  return max > 0 ? Math.round((count / max) * 100) : 0
}

const IconUsers = { render: () => h('svg', { viewBox: '0 0 20 20', fill: 'currentColor' }, [h('path', { d: 'M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z' })]) }
const IconBox = { render: () => h('svg', { viewBox: '0 0 20 20', fill: 'currentColor' }, [h('path', { d: 'M4 3a2 2 0 100 4h12a2 2 0 100-4H4z' }), h('path', { 'fill-rule': 'evenodd', d: 'M3 8h14v7a2 2 0 01-2 2H5a2 2 0 01-2-2V8zm5 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z', 'clip-rule': 'evenodd' })]) }
const IconCal = { render: () => h('svg', { viewBox: '0 0 20 20', fill: 'currentColor' }, [h('path', { 'fill-rule': 'evenodd', d: 'M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z', 'clip-rule': 'evenodd' })]) }
const IconMoney = { render: () => h('svg', { viewBox: '0 0 20 20', fill: 'currentColor' }, [h('path', { d: 'M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z' }), h('path', { 'fill-rule': 'evenodd', d: 'M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z', 'clip-rule': 'evenodd' })]) }

const statCards = computed(() => {
  const s = adminStore.stats
  if (!s) return []
  return [
    { label: 'Clients inscrits', value: s.total_users, sub: 'Comptes actifs', color: 'ic-blue', icon: IconUsers },
    { label: 'Equipements', value: s.total_equipment, sub: 'Dans le catalogue', color: 'ic-amber', icon: IconBox },
    { label: 'Reservations', value: s.total_reservations, sub: 'Toutes periodes', color: 'ic-purple', icon: IconCal },
    { label: 'Chiffre d\'affaires', value: fmtP(s.revenue_confirmed), sub: 'Confirmees/terminees', color: 'ic-green', icon: IconMoney },
  ]
})

async function initCharts() {
  const { Chart, registerables } = await import('chart.js')
  Chart.register(...registerables)

  const s = adminStore.stats
  if (!s || !barRef.value || !doRef.value) return

  if (barChart) {
    barChart.destroy()
    barChart = null
  }
  if (doChart) {
    doChart.destroy()
    doChart = null
  }

  const monthLabels = ['Jan', 'Fev', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aou', 'Sep', 'Oct', 'Nov', 'Dec']
  const monthly = s.monthly_reservations || []
  const counts = monthLabels.map((_, i) => monthly.find((m) => m.month === i + 1)?.count || 0)

  barChart = new Chart(barRef.value, {
    type: 'bar',
    data: {
      labels: monthLabels,
      datasets: [{ label: 'Reservations', data: counts, backgroundColor: '#f59e0b', borderRadius: 6, borderSkipped: false }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, ticks: { stepSize: 1 } },
        x: { grid: { display: false } },
      },
    },
  })

  const byStatus = s.reservations_by_status || {}
  doChart = new Chart(doRef.value, {
    type: 'doughnut',
    data: {
      labels: ['En attente', 'Confirmees', 'Terminees', 'Annulees'],
      datasets: [{
        data: [byStatus.pending || 0, byStatus.confirmed || 0, byStatus.completed || 0, byStatus.cancelled || 0],
        backgroundColor: ['#f59e0b', '#22c55e', '#3b82f6', '#ef4444'],
        borderWidth: 2,
        borderColor: '#fff',
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: { legend: { position: 'bottom', labels: { padding: 12, font: { size: 11 } } } },
    },
  })
}

onMounted(async () => {
  await Promise.all([adminStore.fetchStats(), resStore.fetchAll()])
  await nextTick()
  await initCharts()
})
</script>

<style scoped>
.stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 12px; margin-bottom: 18px; }
.stat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px; display: flex; align-items: center; gap: 14px; }
.stat-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.stat-icon svg { width: 20px; height: 20px; }
.ic-blue { background: #dbeafe; color: #1d4ed8; }
.ic-amber { background: #fef3c7; color: #b45309; }
.ic-purple { background: #ede9fe; color: #7c3aed; }
.ic-green { background: #dcfce7; color: #15803d; }
.stat-label { font-size: .72rem; color: #64748b; font-weight: 500; margin-bottom: 1px; }
.stat-val { font-size: 1.3rem; font-weight: 700; line-height: 1.2; }
.stat-sub { font-size: .68rem; color: #94a3b8; margin-top: 2px; }
.pending-alert { display: flex; align-items: center; gap: 10px; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; padding: 11px 14px; margin-bottom: 18px; font-size: .84rem; color: #92400e; }
.pending-alert svg { width: 18px; height: 18px; color: #f59e0b; flex-shrink: 0; }
.alert-link { margin-left: auto; font-weight: 600; color: #b45309; text-decoration: none; }
.charts-row { display: grid; grid-template-columns: 1.2fr 1fr; gap: 14px; margin-bottom: 16px; }
.chart-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; }
.chart-title { font-size: .88rem; font-weight: 700; margin-bottom: 14px; }
.chart-canvas-wrap { position: relative; width: 100%; height: 280px; }
.chart-canvas-wrap--doughnut { height: 280px; }
.chart-canvas { width: 100% !important; height: 100% !important; }
.table-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; }
.tc-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
.see-all { font-size: .8rem; color: #f59e0b; font-weight: 600; text-decoration: none; }
.tloading { text-align: center; padding: 24px; color: #94a3b8; font-size: .84rem; }
.dtable { width: 100%; border-collapse: collapse; font-size: .81rem; }
.dtable thead th { padding: 8px 10px; text-align: left; font-size: .68rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: .05em; border-bottom: 1px solid #f1f5f9; }
.dtable tbody td { padding: 11px 10px; border-bottom: 1px solid #f8fafc; vertical-align: middle; }
.dtable tbody tr:last-child td { border-bottom: none; }
.dtable tbody tr:hover { background: #fafbfc; }
.id-col { color: #94a3b8; font-family: monospace; font-size: .76rem; }
.user-cell { display: flex; align-items: center; gap: 8px; }
.ucell-av { width: 28px; height: 28px; border-radius: 50%; background: #f59e0b; display: flex; align-items: center; justify-content: center; font-size: .72rem; font-weight: 700; color: #0f172a; flex-shrink: 0; }
.ucell-name { font-weight: 500; }
.ucell-email { font-size: .72rem; color: #94a3b8; }
.price-col { font-weight: 700; color: #b45309; }
.font-medium { font-weight: 500; }
.text-muted { color: #94a3b8; font-size: .75rem; }
.top-eq-list { display: flex; flex-direction: column; gap: 10px; }
.top-eq-item { display: flex; align-items: center; gap: 12px; }
.top-rank { width: 22px; height: 22px; background: #f1f5f9; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: .72rem; font-weight: 700; color: #475569; flex-shrink: 0; }
.top-info { min-width: 160px; }
.top-name { font-size: .82rem; font-weight: 600; }
.top-price { font-size: .72rem; color: #94a3b8; }
.top-bar-wrap { flex: 1; height: 6px; background: #f1f5f9; border-radius: 3px; overflow: hidden; }
.top-bar { height: 100%; background: #f59e0b; border-radius: 3px; transition: width .4s ease; }
.top-count { font-size: .75rem; font-weight: 600; color: #475569; white-space: nowrap; }
@media (max-width: 1024px) {
  .stat-grid { grid-template-columns: repeat(2, 1fr); }
  .charts-row { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
  .stat-grid { grid-template-columns: 1fr; }
  .chart-canvas-wrap { height: 230px; }
}
</style>
