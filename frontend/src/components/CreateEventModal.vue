<script setup>
import { ref, onBeforeUnmount, onMounted } from 'vue'
import { useEventStore } from '../stores/eventStore.js'
import { useToastStore } from '../stores/toastStore.js'
import client from '../api/client.js'
import Icon from './Icon.vue'

const emit = defineEmits(['close', 'created'])
const eventStore = useEventStore()
const toast = useToastStore()

const submitting = ref(false)
const errors = ref({})

const form = ref({
  title: '',
  description: '',
  category_id: '',
  street: '',
  house_number: '',
  postal_code: '',
  city: '',
  address_note: '',
  max_participants: '',
  visibility: 'public',
  date: '',
  time: '',
  latitude: null,
  longitude: null,
})

const categories = ref([])

onMounted(async () => {
  document.addEventListener('pointerdown', handleAutocompleteOutside)

  try {
    const { data } = await client.get('/categories')
    categories.value = data.categories || []
  } catch (e) {
    console.warn('Kategorien konnten nicht geladen werden', e)
  }
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', handleAutocompleteOutside)
  clearTimeout(timerStreet)
  clearTimeout(timerHouseNumber)
  clearTimeout(timerPostalCode)
  clearTimeout(timerCity)
})

// ─────────────────────────────────────────────────────────────────────────
// Per-field autocomplete state
// ─────────────────────────────────────────────────────────────────────────

const streetSuggestions     = ref([])
const houseNumberSuggestions = ref([])
const postalCodeSuggestions = ref([])
const citySuggestions       = ref([])

const loadingStreet      = ref(false)
const loadingHouseNumber = ref(false)
const loadingPostalCode  = ref(false)
const loadingCity        = ref(false)

const showStreet      = ref(false)
const showHouseNumber = ref(false)
const showPostalCode  = ref(false)
const showCity        = ref(false)

let timerStreet = null
let timerHouseNumber = null
let timerPostalCode = null
let timerCity = null

// ─────────────────────────────────────────────────────────────────────────
// Field handlers
// ─────────────────────────────────────────────────────────────────────────

function onStreetInput() {
  form.value.latitude = null
  form.value.longitude = null
  clearTimeout(timerStreet)
  const val = (form.value.street || '').trim()
  if (val.length < 3) { streetSuggestions.value = []; showStreet.value = false; return }
  loadingStreet.value = true
  timerStreet = setTimeout(async () => {
    try {
      const { data } = await client.get('/geocode/suggest/street', {
        params: { street: val, city: form.value.city || '' }
      })
      streetSuggestions.value = data.suggestions || []
      showStreet.value = streetSuggestions.value.length > 0
    } catch (e) {
      console.warn(e)
    } finally {
      loadingStreet.value = false
    }
  }, 320)
}

function onHouseNumberInput() {
  form.value.latitude = null
  form.value.longitude = null
  clearTimeout(timerHouseNumber)
  const val = (form.value.house_number || '').trim()
  const street = (form.value.street || '').trim()
  if (!street || val.length < 1) { houseNumberSuggestions.value = []; showHouseNumber.value = false; return }
  loadingHouseNumber.value = true
  timerHouseNumber = setTimeout(async () => {
    try {
      const { data } = await client.get('/geocode/suggest/house-number', {
        params: { street: street, house_number: val, city: form.value.city || '' }
      })
      houseNumberSuggestions.value = data.suggestions || []
      showHouseNumber.value = houseNumberSuggestions.value.length > 0
    } catch (e) {
      console.warn(e)
    } finally {
      loadingHouseNumber.value = false
    }
  }, 320)
}

function onPostalCodeInput() {
  clearTimeout(timerPostalCode)
  const val = (form.value.postal_code || '').trim()
  if (val.length < 2) { postalCodeSuggestions.value = []; showPostalCode.value = false; return }
  loadingPostalCode.value = true
  timerPostalCode = setTimeout(async () => {
    try {
      const { data } = await client.get('/geocode/suggest/postal-code', {
        params: { postal_code: val, city: form.value.city || '' }
      })
      postalCodeSuggestions.value = data.suggestions || []
      showPostalCode.value = postalCodeSuggestions.value.length > 0
    } catch (e) {
      console.warn(e)
    } finally {
      loadingPostalCode.value = false
    }
  }, 320)
}

function onCityInput() {
  clearTimeout(timerCity)
  const val = (form.value.city || '').trim()
  if (val.length < 2) { citySuggestions.value = []; showCity.value = false; return }
  loadingCity.value = true
  timerCity = setTimeout(async () => {
    try {
      const { data } = await client.get('/geocode/suggest/city', {
        params: { city: val }
      })
      citySuggestions.value = data.suggestions || []
      showCity.value = citySuggestions.value.length > 0
    } catch (e) {
      console.warn(e)
    } finally {
      loadingCity.value = false
    }
  }, 320)
}

// ─────────────────────────────────────────────────────────────────────────
// Select handlers
// ─────────────────────────────────────────────────────────────────────────

function selectStreet(sug) {
  form.value.street      = sug.street      || form.value.street
  if (sug.postal_code) form.value.postal_code = sug.postal_code
  if (sug.city)        form.value.city        = sug.city
  if (sug.latitude)    form.value.latitude    = sug.latitude
  if (sug.longitude)   form.value.longitude   = sug.longitude
  showStreet.value = false
  streetSuggestions.value = []
  if (errors.value.street) delete errors.value.street
}

function selectHouseNumber(sug) {
  form.value.house_number = sug.house_number || form.value.house_number
  if (sug.street)      form.value.street      = sug.street      || form.value.street
  if (sug.postal_code) form.value.postal_code = sug.postal_code || form.value.postal_code
  if (sug.city)        form.value.city        = sug.city        || form.value.city
  if (sug.latitude)    form.value.latitude    = sug.latitude
  if (sug.longitude)   form.value.longitude   = sug.longitude
  showHouseNumber.value = false
  houseNumberSuggestions.value = []
  if (errors.value.house_number) delete errors.value.house_number
}

function selectPostalCode(sug) {
  form.value.postal_code = sug.postal_code || form.value.postal_code
  if (sug.city)      form.value.city      = sug.city      || form.value.city
  if (sug.latitude)  form.value.latitude  = sug.latitude
  if (sug.longitude) form.value.longitude = sug.longitude
  showPostalCode.value = false
  postalCodeSuggestions.value = []
  if (errors.value.postal_code) delete errors.value.postal_code
}

function selectCity(sug) {
  form.value.city        = sug.city        || form.value.city
  if (sug.postal_code) form.value.postal_code = sug.postal_code || form.value.postal_code
  if (sug.latitude)    form.value.latitude    = sug.latitude
  if (sug.longitude)   form.value.longitude   = sug.longitude
  showCity.value = false
  citySuggestions.value = []
  if (errors.value.city) delete errors.value.city
}

function closeDropdowns() {
  showStreet.value = false
  showHouseNumber.value = false
  showPostalCode.value = false
  showCity.value = false
}

function handleAutocompleteOutside(event) {
  if (!event.target?.closest?.('.ac-wrap')) {
    closeDropdowns()
  }
}

function validate() {
  errors.value = {}
  if (!form.value.title.trim())        errors.value.title        = 'Titel ist erforderlich'
  if (!form.value.category_id)         errors.value.category_id  = 'Kategorie ist erforderlich'
  if (!form.value.date)                errors.value.date         = 'Datum ist erforderlich'
  if (!form.value.time)                errors.value.time         = 'Uhrzeit ist erforderlich'
  if (!form.value.street.trim())       errors.value.street       = 'Straße ist erforderlich'
  if (!form.value.house_number.trim()) errors.value.house_number = 'Hausnummer ist erforderlich'
  if (!form.value.postal_code.trim())  errors.value.postal_code  = 'PLZ ist erforderlich'
  if (!form.value.city.trim())         errors.value.city         = 'Stadt ist erforderlich'
  return Object.keys(errors.value).length === 0
}

async function submit() {
  if (!validate()) return
  submitting.value = true
  try {
    const payload = {
      title:          form.value.title,
      description:    form.value.description || undefined,
      category_id:    form.value.category_id,
      street:         form.value.street,
      house_number:   form.value.house_number,
      postal_code:    form.value.postal_code,
      city:           form.value.city,
      address_note:   form.value.address_note || undefined,
      visibility:      form.value.visibility,
      date:           form.value.date,
      time:           form.value.time,
      latitude:       form.value.latitude,
      longitude:      form.value.longitude,
    }
    if (form.value.max_participants) {
      payload.max_participants = parseInt(form.value.max_participants)
    }

    const data = await eventStore.createEvent(payload)
    toast.show('Event erfolgreich erstellt! 🎉')
    emit('created', data.event)
    emit('close')
  } catch (e) {
    if (e.response?.data?.errors) {
      errors.value = {}
      for (const [key, msgs] of Object.entries(e.response.data.errors)) {
        errors.value[key] = msgs[0]
      }
      if (errors.value.limit) toast.show(errors.value.limit)
    } else {
      toast.show(e.response?.data?.message || 'Event konnte nicht erstellt werden.')
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="modal-overlay" @click.self="$emit('close')">
    <div class="modal">
      <div class="modal-head">
        <h2>Event erstellen</h2>
        <button class="modal-close" @click="$emit('close')"><Icon name="close" :size="20" /></button>
      </div>

      <div class="modal-body">
        <div v-if="errors.limit" style="background: #fff5f5; color: #dc3545; padding: 12px 16px; border-radius: var(--radius); margin-bottom: 20px; font-size: 13.5px; line-height: 1.4; border: 1px solid #f8d7da; font-weight: 500;">
          {{ errors.limit }}
        </div>

        <!-- Titel -->
        <div class="form-group">
          <label class="label">Titel *</label>
          <div class="field" :class="{ error: errors.title }">
            <input v-model="form.title" type="text" placeholder="z.B. Yoga im Park">
          </div>
          <span v-if="errors.title" class="field-error">{{ errors.title }}</span>
        </div>

        <!-- Beschreibung -->
        <div class="form-group">
          <label class="label">Beschreibung</label>
          <textarea v-model="form.description" class="textarea" placeholder="Was erwartet die Teilnehmer?" rows="3"></textarea>
        </div>

        <!-- Kategorie -->
        <div class="form-group">
          <label class="label">Kategorie *</label>
          <div class="field" :class="{ error: errors.category_id }">
            <select v-model="form.category_id" style="flex:1;border:none;outline:none;background:none;font-size:15px;color:var(--ink);cursor:pointer">
              <option value="" disabled selected>Kategorie auswählen...</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                {{ cat.name }}
              </option>
            </select>
          </div>
          <span v-if="errors.category_id" class="field-error">{{ errors.category_id }}</span>
        </div>

        <!-- Sichtbarkeit -->
        <div class="form-group">
          <label class="label">Sichtbarkeit</label>
          <div class="visibility-toggle">
            <button
              type="button"
              :class="{ on: form.visibility === 'public' }"
              @click="form.visibility = 'public'"
            >
              <Icon name="users" :size="15" />
              <span>Öffentlich</span>
            </button>
            <button
              type="button"
              :class="{ on: form.visibility === 'private' }"
              @click="form.visibility = 'private'"
            >
              <Icon name="lock" :size="15" />
              <span>Privat</span>
            </button>
          </div>
        </div>

        <!-- Straße + Hausnummer -->
        <div class="form-row">
          <!-- Straße -->
          <div class="form-group ac-wrap" style="flex: 2">
            <label class="label">Straße *</label>
            <div class="field" :class="{ error: errors.street }">
              <Icon name="pin" :size="17" class="ic" />
              <input
                v-model="form.street"
                type="text"
                placeholder="z.B. Universitätsstraße"
                autocomplete="off"
                @input="onStreetInput"
                @focus="showStreet = streetSuggestions.length > 0"
                @blur="setTimeout(() => showStreet = false, 180)"
              >
              <span v-if="loadingStreet" class="input-spinner"></span>
            </div>
            <span v-if="errors.street" class="field-error">{{ errors.street }}</span>
            <ul v-if="showStreet && streetSuggestions.length" class="sug-list">
              <li
                v-for="(sug, i) in streetSuggestions"
                :key="i"
                class="sug-item"
                @mousedown.prevent="selectStreet(sug)"
              >
                <div class="sug-title">{{ sug.street }}</div>
                <div v-if="sug.city" class="sug-sub">{{ sug.postal_code }} {{ sug.city }}</div>
              </li>
            </ul>
          </div>

          <!-- Hausnummer -->
          <div class="form-group ac-wrap" style="flex: 1">
            <label class="label">Nr. *</label>
            <div class="field" :class="{ error: errors.house_number }">
              <input
                v-model="form.house_number"
                type="text"
                placeholder="Nr."
                autocomplete="off"
                @input="onHouseNumberInput"
                @focus="showHouseNumber = houseNumberSuggestions.length > 0"
                @blur="setTimeout(() => showHouseNumber = false, 180)"
              >
              <span v-if="loadingHouseNumber" class="input-spinner"></span>
            </div>
            <span v-if="errors.house_number" class="field-error">{{ errors.house_number }}</span>
            <ul v-if="showHouseNumber && houseNumberSuggestions.length" class="sug-list">
              <li
                v-for="(sug, i) in houseNumberSuggestions"
                :key="i"
                class="sug-item"
                @mousedown.prevent="selectHouseNumber(sug)"
              >
                <div class="sug-title">{{ sug.house_number }}</div>
                <div v-if="sug.street" class="sug-sub">{{ sug.street }}, {{ sug.city }}</div>
              </li>
            </ul>
          </div>
        </div>

        <!-- PLZ + Stadt -->
        <div class="form-row">
          <!-- PLZ -->
          <div class="form-group ac-wrap" style="flex: 1">
            <label class="label">PLZ *</label>
            <div class="field" :class="{ error: errors.postal_code }">
              <input
                v-model="form.postal_code"
                type="text"
                placeholder="PLZ"
                autocomplete="off"
                @input="onPostalCodeInput"
                @focus="showPostalCode = postalCodeSuggestions.length > 0"
                @blur="setTimeout(() => showPostalCode = false, 180)"
              >
              <span v-if="loadingPostalCode" class="input-spinner"></span>
            </div>
            <span v-if="errors.postal_code" class="field-error">{{ errors.postal_code }}</span>
            <ul v-if="showPostalCode && postalCodeSuggestions.length" class="sug-list">
              <li
                v-for="(sug, i) in postalCodeSuggestions"
                :key="i"
                class="sug-item"
                @mousedown.prevent="selectPostalCode(sug)"
              >
                <div class="sug-title">{{ sug.postal_code }}</div>
                <div v-if="sug.city" class="sug-sub">{{ sug.city }}</div>
              </li>
            </ul>
          </div>

          <!-- Stadt -->
          <div class="form-group ac-wrap" style="flex: 2">
            <label class="label">Stadt *</label>
            <div class="field" :class="{ error: errors.city }">
              <input
                v-model="form.city"
                type="text"
                placeholder="z.B. Bochum"
                autocomplete="off"
                @input="onCityInput"
                @focus="showCity = citySuggestions.length > 0"
                @blur="setTimeout(() => showCity = false, 180)"
              >
              <span v-if="loadingCity" class="input-spinner"></span>
            </div>
            <span v-if="errors.city" class="field-error">{{ errors.city }}</span>
            <ul v-if="showCity && citySuggestions.length" class="sug-list">
              <li
                v-for="(sug, i) in citySuggestions"
                :key="i"
                class="sug-item"
                @mousedown.prevent="selectCity(sug)"
              >
                <div class="sug-title">{{ sug.city }}</div>
                <div v-if="sug.postal_code" class="sug-sub">{{ sug.postal_code }}</div>
              </li>
            </ul>
          </div>
        </div>

        <!-- Mitgliederkapazität -->
        <div class="form-group">
          <label class="label">Mitgliederkapazität</label>
          <div class="field">
            <input v-model="form.max_participants" type="number" min="2" placeholder="Unbegrenzt">
          </div>
        </div>

        <!-- Datum & Uhrzeit -->
        <div class="form-row">
          <div class="form-group" style="flex:1">
            <label class="label">Datum *</label>
            <div class="field" :class="{ error: errors.date }">
              <input v-model="form.date" type="date" :min="new Date().toISOString().split('T')[0]">
            </div>
            <span v-if="errors.date" class="field-error">{{ errors.date }}</span>
          </div>
          <div class="form-group" style="flex:1">
            <label class="label">Uhrzeit *</label>
            <div class="field" :class="{ error: errors.time }">
              <input v-model="form.time" type="time">
            </div>
            <span v-if="errors.time" class="field-error">{{ errors.time }}</span>
          </div>
        </div>

        <!-- Hinweis -->
        <div class="form-group">
          <label class="label">Hinweis (optional)</label>
          <div class="field">
            <input v-model="form.address_note" type="text" placeholder="z.B. Neben dem großen Spielplatz">
          </div>
        </div>

      </div>

      <div class="modal-foot">
        <button class="btn btn-ghost" @click="$emit('close')">Abbrechen</button>
        <button class="btn btn-primary" :disabled="submitting" @click="submit">
          <template v-if="submitting"><span class="btn-spinner"></span> Erstellen...</template>
          <template v-else><Icon name="plus" :size="17" /> Event erstellen</template>
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.modal-overlay {
  position: fixed; inset: 0; z-index: 300;
  background: rgba(0,0,0,.45); backdrop-filter: blur(4px);
  display: flex; align-items: center; justify-content: center;
  padding: 20px;
}
.modal {
  background: var(--card); border-radius: var(--radius-xl);
  box-shadow: var(--shadow-lg); width: 100%; max-width: 560px;
  max-height: 90vh; display: flex; flex-direction: column;
}
.modal-head {
  display: flex; align-items: center; justify-content: space-between;
  padding: 24px 28px 0;
}
.modal-head h2 { font-size: 22px; font-weight: 700; letter-spacing: -.02em; }
.modal-close {
  width: 38px; height: 38px; border-radius: 11px; border: 1px solid var(--line);
  background: var(--card); display: flex; align-items: center; justify-content: center;
  cursor: pointer; color: var(--muted);
}
.modal-close:hover { background: var(--sand); }
.modal-body { padding: 20px 28px; overflow-y: auto; flex: 1; }
.modal-foot {
  display: flex; gap: 12px; justify-content: flex-end;
  padding: 16px 28px; border-top: 1px solid var(--line);
}
.form-group { margin-bottom: 16px; position: relative; }
.form-row { display: flex; gap: 14px; }
.field.error { border-color: var(--danger); }
.field-error { font-size: 12px; color: var(--danger); margin-top: 4px; display: block; }
.textarea {
  width: 100%; border: 1px solid var(--line); border-radius: var(--radius);
  padding: 14px 16px; font-size: 15px; background: var(--card); resize: vertical;
  outline: none; transition: .18s var(--ease);
}
.textarea:focus { border-color: var(--green-500); box-shadow: 0 0 0 4px var(--green-tint); }

.visibility-toggle {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  background: var(--sand);
  border-radius: var(--radius);
  padding: 5px;
}
.visibility-toggle button {
  height: 38px;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  font-size: 13.5px;
  font-weight: 700;
}
.visibility-toggle button.on {
  background: var(--card);
  color: var(--green);
  box-shadow: var(--shadow-xs);
}

/* Autocomplete */
.ac-wrap { position: relative; }
.sug-list {
  position: absolute; top: calc(100% + 4px); left: 0; width: 100%;
  max-height: 200px; overflow-y: auto; z-index: 1000;
  background: var(--card); border: 1px solid var(--line);
  border-radius: var(--radius); box-shadow: var(--shadow-md);
  list-style: none; padding: 0; margin: 0;
}
.sug-item {
  padding: 10px 16px; cursor: pointer;
  border-bottom: 1px solid var(--line-2); transition: background-color 0.15s;
}
.sug-item:last-child { border-bottom: none; }
.sug-item:hover { background-color: var(--sand); }
.sug-title { font-size: 14.5px; font-weight: 600; color: var(--ink); }
.sug-sub { font-size: 12px; color: var(--muted); margin-top: 2px; }

.input-spinner {
  display: inline-block; width: 16px; height: 16px;
  border: 2px solid rgba(0,0,0,.1); border-top-color: var(--green);
  border-radius: 50%; animation: spin .6s linear infinite; margin-right: 12px; flex-shrink: 0;
}
.btn-spinner {
  display: inline-block; width: 16px; height: 16px;
  border: 2px solid rgba(255,255,255,.3); border-top-color: #fff;
  border-radius: 50%; animation: spin .6s linear infinite;
}

@keyframes spin { to { transform: rotate(360deg); } }
</style>
