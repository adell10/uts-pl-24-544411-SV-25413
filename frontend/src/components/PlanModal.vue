<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { api, errorMessage, fieldErrors } from '../lib/api'
import { toast } from '../lib/toast'
import { todayISO } from '../lib/cafe'

// Modal "Rencanakan mampir" untuk satu kafe wishlist → POST /api/plans
const props = defineProps({ cafe: { type: Object, required: true } })
const emit = defineEmits(['saved', 'close'])

const form = reactive({ planned_on: todayISO(), note: '' })
const errors = ref({})
const saving = ref(false)
const dateInput = ref(null)

async function submit() {
  errors.value = {}
  saving.value = true
  try {
    const { data } = await api.post('/plans', {
      cafe_id: props.cafe.id,
      planned_on: form.planned_on,
      note: form.note.trim() || null,
    })
    toast.success('Rencana mampir tersimpan!')
    emit('saved', data.data)
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = fieldErrors(error)
    } else if (error.response?.status !== 401) {
      toast.error(errorMessage(error))
    }
  } finally {
    saving.value = false
  }
}

const onKey = (e) => { if (e.key === 'Escape' && !saving.value) emit('close') }
onMounted(() => { dateInput.value?.focus(); window.addEventListener('keydown', onKey) })
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <div class="overlay" @click.self="!saving && emit('close')">
    <form class="card modal plan" role="dialog" aria-modal="true" aria-labelledby="plan-title" novalidate @submit.prevent="submit">
      <span class="tape" style="left: 50px" aria-hidden="true"></span>
      <div class="modal-head">
        <h2 id="plan-title" class="hand" style="font-size: 32px">Rencanakan mampir</h2>
        <button type="button" class="icon-btn" aria-label="Tutup" @click="emit('close')">
          <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18" /></svg>
        </button>
      </div>

      <p class="for">Ke <strong>{{ cafe.name }}</strong> · {{ cafe.area }}</p>

      <div v-if="errors.cafe_id" class="field has-error">
        <span class="error-text">{{ errors.cafe_id }}</span>
      </div>

      <div class="field" :class="{ 'has-error': errors.planned_on }">
        <label for="p-date">Tanggal</label>
        <input id="p-date" ref="dateInput" v-model="form.planned_on" type="date" :min="todayISO()" />
        <span v-if="errors.planned_on" class="error-text">{{ errors.planned_on }}</span>
      </div>

      <div class="field" :class="{ 'has-error': errors.note }">
        <label for="p-note">Catatan <span class="opt">(opsional)</span></label>
        <input id="p-note" v-model="form.note" maxlength="100" placeholder="mis. Nugas bareng" />
        <span v-if="errors.note" class="error-text">{{ errors.note }}</span>
      </div>

      <p class="hint">Maksimal 3 rencana yang belum lewat, satu rencana per tanggal.</p>

      <div class="modal-actions">
        <button type="button" class="btn" :disabled="saving" @click="emit('close')">Batal</button>
        <button type="submit" class="btn btn-primary" :disabled="saving">{{ saving ? 'Menyimpan…' : 'Simpan rencana' }}</button>
      </div>
    </form>
  </div>
</template>

<style scoped>
.plan { max-width: 480px; }
.for { margin: 0; font-size: 15px; }
.hint { margin: 0; font-size: 13px; color: var(--muted); }
</style>
