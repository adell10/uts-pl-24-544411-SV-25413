<script setup>
import { onMounted, ref } from 'vue'
import { api, errorMessage } from '../lib/api'
import { toast } from '../lib/toast'
import { COLORS, formatDate } from '../lib/cafe'

// Bagian "Rencana mampir" di halaman utama → GET /api/plans, DELETE /api/plans/{id}
const plans = ref([])
const loading = ref(true)
const removing = ref(null)

async function load() {
  loading.value = true
  try {
    const { data } = await api.get('/plans')
    plans.value = data.data
  } catch (error) {
    if (error.response?.status !== 401) toast.error(errorMessage(error))
  } finally {
    loading.value = false
  }
}
onMounted(load)

async function remove(plan) {
  removing.value = plan.id
  try {
    await api.delete(`/plans/${plan.id}`)
    plans.value = plans.value.filter((p) => p.id !== plan.id)
    toast.success('Rencana dihapus.')
  } catch (error) {
    if (error.response?.status !== 401) toast.error(errorMessage(error))
  } finally {
    removing.value = null
  }
}
</script>

<template>
  <section class="plans" aria-labelledby="plans-title">
    <div class="plans-head">
      <h2 id="plans-title" class="hand">Rencana mampir</h2>
      <span class="badge" style="background: var(--yellow)">{{ plans.length }}/3</span>
    </div>

    <p v-if="loading" class="empty">Memuat…</p>
    <p v-else-if="!plans.length" class="empty hand">
      Belum ada rencana. Buka kafe <em>Mau dicoba</em>, lalu klik <strong>Rencanakan mampir</strong>.
    </p>

    <ul v-else class="plan-list">
      <li v-for="p in plans" :key="p.id" class="plan-item">
        <span class="dot" :style="{ background: COLORS[p.cafe.color] }" aria-hidden="true"></span>
        <div class="info">
          <span class="date">{{ formatDate(p.planned_on) }}</span>
          <RouterLink :to="{ name: 'detail', params: { id: p.cafe.id } }" class="hand name">{{ p.cafe.name }}</RouterLink>
          <span class="meta">{{ p.cafe.area }}<template v-if="p.note"> · {{ p.note }}</template></span>
        </div>
        <button class="icon-btn" :aria-label="`Hapus rencana ke ${p.cafe.name}`" :disabled="removing === p.id" @click="remove(p)">
          <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18" /></svg>
        </button>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.plans { display: flex; flex-direction: column; gap: 10px; }
.plans-head { display: flex; align-items: center; gap: 10px; }
.plans-head h2 { font-size: 30px; }
.empty { margin: 0; color: var(--muted); font-size: 18px; font-weight: 400; }
.plan-list { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 14px; }
.plan-item {
  display: flex; align-items: center; gap: 12px; background: var(--paper); border: var(--border);
  border-radius: 14px; box-shadow: var(--shadow); padding: 12px 14px;
}
.dot { width: 18px; height: 18px; border-radius: 50%; border: 2px solid var(--ink); flex-shrink: 0; }
.info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 2px; }
.date { font-size: 12px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--navy); }
.name { font-size: 22px; line-height: 1.1; color: var(--ink); text-decoration: none; }
.name:hover { text-decoration: underline; }
.meta { font-size: 13px; font-weight: 700; color: #3d3a45; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
</style>
