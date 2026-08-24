<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useLocationStore } from '../stores/locationStore.js'
import { useToastStore } from '../stores/toastStore.js'
import client from '../api/client.js'
import Icon from './Icon.vue'

const emit = defineEmits(['change'])
const locationStore = useLocationStore()
const toastStore = useToastStore()

const root = ref(null)
const localCity = ref(locationStore.city)
const localRadius = ref(locationStore.radius)
const localAreaMode = ref(locationStore.areaMode)
const showDropdown = ref(false)
const showCitySuggestions = ref(false)
const manualLoading = ref(false)
const cityLoading = ref(false)
const citySuggestions = ref([])

let cityTimer = null
let radiusTimer = null
let cityRequestId = 0
let lastCityQuery = ''

const triggerText = computed(() => {
  const scope = locationStore.areaMode === 'city'
    ? 'Ganze Stadt'
    : `${locationStore.radius} km`
  return `${locationStore.city} · ${scope}`
})

const radiusHint = computed(() => {
  if (localRadius.value >= 100) return 'Weiter Umkreis'
  if (localRadius.value >= 50) return 'Größerer Bereich'
  return 'Nahbereich'
})

function emitChangeDebounced() {
  clearTimeout(radiusTimer)
  radiusTimer = setTimeout(() => emit('change'), 250)
}

function syncLocalState() {
  localCity.value = locationStore.city
  localRadius.value = locationStore.radius
  localAreaMode.value = locationStore.areaMode
}

function toggleDropdown() {
  syncLocalState()
  showDropdown.value = !showDropdown.value
  if (!showDropdown.value) showCitySuggestions.value = false
}

function closeDropdown() {
  showDropdown.value = false
  showCitySuggestions.value = false
}

function onOutsidePointerDown(event) {
  if (root.value && event.target instanceof Node && !root.value.contains(event.target)) {
    closeDropdown()
  }
}

function setAreaMode(mode) {
  localAreaMode.value = mode
  locationStore.setAreaMode(mode)
  emit('change')
}

function setRadius(value) {
  localAreaMode.value = 'radius'
  locationStore.setAreaMode('radius')
  locationStore.setRadius(value)
  localRadius.value = locationStore.radius
  emitChangeDebounced()
}

async function applyManualCity(cityName = localCity.value) {
  const value = cityName.trim()
  if (!value) return
  manualLoading.value = true
  try {
    await locationStore.setCityByName(value)
    localCity.value = locationStore.city
    toastStore.show(`Standort geändert auf ${locationStore.city}`)
    closeDropdown()
    emit('change')
  } catch (err) {
    toastStore.show('Stadt konnte nicht gefunden werden.')
    localCity.value = locationStore.city
  } finally {
    manualLoading.value = false
  }
}

function selectCity(suggestion) {
  if (!suggestion?.city) return
  const latitude = Number(suggestion.latitude)
  const longitude = Number(suggestion.longitude)
  localCity.value = suggestion.city

  if (Number.isFinite(latitude) && Number.isFinite(longitude)) {
    locationStore.setLocation(suggestion.city, latitude, longitude)
    toastStore.show(`Standort geändert auf ${locationStore.city}`)
    closeDropdown()
    emit('change')
    return
  }

  applyManualCity(suggestion.city)
}

function onCityInput() {
  clearTimeout(cityTimer)
  const query = localCity.value.trim()
  if (query.length < 2) {
    citySuggestions.value = []
    showCitySuggestions.value = false
    cityLoading.value = false
    return
  }

  cityLoading.value = true
  const requestId = ++cityRequestId
  cityTimer = setTimeout(async () => {
    if (query === lastCityQuery && citySuggestions.value.length) {
      showCitySuggestions.value = true
      cityLoading.value = false
      return
    }

    lastCityQuery = query
    try {
      const { data } = await client.get('/geocode/suggest/city', {
        params: { city: query }
      })
      if (requestId !== cityRequestId) return
      citySuggestions.value = data.suggestions || []
      showCitySuggestions.value = citySuggestions.value.length > 0
    } catch (err) {
      if (requestId === cityRequestId) {
        citySuggestions.value = []
        showCitySuggestions.value = false
      }
    } finally {
      if (requestId === cityRequestId) cityLoading.value = false
    }
  }, 300)
}

async function useGPS() {
  try {
    await locationStore.useCurrentLocation()
    syncLocalState()
    toastStore.show('Standort erfolgreich per GPS aktualisiert! 📍')
    closeDropdown()
    emit('change')
  } catch (err) {
    let msg = 'Standortzugriff fehlgeschlagen.'
    if (err.code === 1) {
      msg = 'Standortzugriff verweigert. Bitte erlaube die Ortung in deinem Browser.'
    } else if (err.code === 2) {
      msg = 'Standort konnte nicht ermittelt werden.'
    } else if (err.code === 3) {
      msg = 'Timeout bei der Standortbestimmung.'
    }
    toastStore.show(msg)
  }
}

watch(() => locationStore.city, (newVal) => {
  localCity.value = newVal
})

watch(() => locationStore.radius, (newVal) => {
  localRadius.value = newVal
})

watch(() => locationStore.areaMode, (newVal) => {
  localAreaMode.value = newVal
})

onMounted(() => {
  document.addEventListener('pointerdown', onOutsidePointerDown)
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onOutsidePointerDown)
  clearTimeout(cityTimer)
  clearTimeout(radiusTimer)
})
</script>

<template>
  <div ref="root" class="loc-picker">
    <button class="loc-trigger" type="button" @click="toggleDropdown">
      <Icon name="pin" :size="15" />
      <span class="loc-text">{{ triggerText }}</span>
      <Icon name="chevron" :size="14" class="arrow" :class="{ open: showDropdown }" />
    </button>

    <div v-if="showDropdown" class="loc-dropdown card">
      <div class="dropdown-section">
        <label class="label">Stadt eingeben</label>
        <div class="city-input ac-wrap">
          <input
            v-model="localCity"
            type="text"
            placeholder="z.B. Bochum, München"
            autocomplete="off"
            @input="onCityInput"
            @focus="showCitySuggestions = citySuggestions.length > 0"
            @blur="setTimeout(() => showCitySuggestions = false, 160)"
            @keydown.enter.prevent="applyManualCity()"
          >
          <button class="btn btn-primary btn-sm" :disabled="manualLoading" @click="applyManualCity()">
            <span v-if="manualLoading" class="spinner-small"></span>
            <span v-else>Ok</span>
          </button>
          <span v-if="cityLoading" class="city-spinner"></span>

          <ul v-if="showCitySuggestions && citySuggestions.length" class="city-suggestions">
            <li
              v-for="suggestion in citySuggestions"
              :key="`${suggestion.city}-${suggestion.latitude}-${suggestion.longitude}`"
              @mousedown.prevent="selectCity(suggestion)"
            >
              <strong>{{ suggestion.city }}</strong>
              <span v-if="suggestion.postal_code">{{ suggestion.postal_code }}</span>
            </li>
          </ul>
        </div>
      </div>

      <div class="dropdown-section border-top">
        <button class="btn btn-ghost btn-block btn-gps" :disabled="locationStore.loading" @click="useGPS">
          <Icon name="sparkles" :size="15" />
          <span>{{ locationStore.loading ? 'Ortung läuft...' : 'Aktuellen Standort nutzen' }}</span>
        </button>
      </div>

      <div class="dropdown-section border-top">
        <label class="label">Suchbereich</label>
        <div class="mode-toggle">
          <button type="button" :class="{ on: localAreaMode === 'radius' }" @click="setAreaMode('radius')">
            Umkreis
          </button>
          <button type="button" :class="{ on: localAreaMode === 'city' }" @click="setAreaMode('city')">
            Ganze Stadt
          </button>
        </div>
      </div>

      <div v-if="localAreaMode === 'radius'" class="dropdown-section">
        <div class="radius-header">
          <label class="label">Radius</label>
          <span class="radius-val">{{ localRadius }} km · {{ radiusHint }}</span>
        </div>
        <input
          :value="localRadius"
          type="range"
          min="5"
          max="250"
          step="5"
          class="radius-slider"
          @input="setRadius($event.target.value)"
        >
        <div class="radius-presets">
          <button type="button" @click="setRadius(25)">25</button>
          <button type="button" @click="setRadius(50)">50</button>
          <button type="button" @click="setRadius(100)">100</button>
          <button type="button" @click="setRadius(250)">250 km</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.loc-picker {
  position: relative;
  display: inline-block;
  z-index: 100;
}

.loc-trigger {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background: var(--card);
  backdrop-filter: blur(8px);
  padding: 8px 15px;
  border-radius: var(--radius-pill);
  border: 1px solid var(--line);
  font-size: 13.5px;
  font-weight: 600;
  color: var(--green);
  cursor: pointer;
  box-shadow: var(--shadow-xs);
  transition: background 0.2s, border-color 0.2s;
}
.loc-trigger:hover {
  background: var(--green-tint);
  border-color: var(--green-tint2);
}

.loc-text {
  max-width: 230px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.arrow {
  transition: transform 0.2s ease;
}
.arrow.open {
  transform: rotate(90deg);
}

.loc-dropdown {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  width: min(340px, calc(100vw - 32px));
  padding: 16px;
  background: var(--card);
  border: 1px solid var(--line);
  box-shadow: var(--shadow-md);
  z-index: 110;
  color: var(--ink);
}

.dropdown-section {
  padding: 8px 0;
}
.dropdown-section:first-child {
  padding-top: 0;
}
.dropdown-section:last-child {
  padding-bottom: 0;
}

.border-top {
  border-top: 1px solid var(--line-2);
  margin-top: 8px;
  padding-top: 12px;
}

.city-input {
  display: flex;
  gap: 8px;
  margin-top: 6px;
  position: relative;
}

.city-input input {
  flex: 1;
  border: 1px solid var(--line);
  border-radius: var(--radius);
  padding: 0 34px 0 12px;
  height: 38px;
  min-width: 0;
  font-size: 14px;
  outline: none;
  color: var(--ink);
  background: #fff;
  caret-color: var(--ink);
}

.city-input input::placeholder {
  color: var(--muted);
  opacity: 1;
}

.city-input input:focus {
  border-color: var(--green-500);
}

.city-spinner {
  position: absolute;
  right: 58px;
  top: 11px;
  width: 14px;
  height: 14px;
  border: 2px solid rgba(0, 0, 0, .1);
  border-top-color: var(--green);
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

.city-suggestions {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 54px;
  max-height: 190px;
  overflow-y: auto;
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  box-shadow: var(--shadow-md);
  list-style: none;
  padding: 0;
  margin: 0;
  z-index: 130;
}
.city-suggestions li {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 12px;
  cursor: pointer;
  border-bottom: 1px solid var(--line-2);
}
.city-suggestions li:last-child {
  border-bottom: none;
}
.city-suggestions li:hover {
  background: var(--sand);
}
.city-suggestions strong {
  font-size: 14px;
  color: var(--ink);
}
.city-suggestions span {
  font-size: 12px;
  color: var(--muted);
}

.btn-gps {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  height: 38px;
  font-size: 13.5px;
}

.mode-toggle {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 4px;
  background: var(--sand);
  padding: 4px;
  border-radius: var(--radius);
  margin-top: 8px;
}
.mode-toggle button {
  height: 34px;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: var(--muted);
  cursor: pointer;
  font-size: 13px;
  font-weight: 700;
}
.mode-toggle button.on {
  background: var(--card);
  color: var(--green);
  box-shadow: var(--shadow-xs);
}

.radius-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}
.radius-val {
  font-size: 13.5px;
  font-weight: 600;
  color: var(--green-600);
  white-space: nowrap;
}

.radius-slider {
  width: 100%;
  margin-top: 8px;
  accent-color: var(--green);
  cursor: pointer;
}

.radius-presets {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 6px;
  margin-top: 8px;
}
.radius-presets button {
  height: 30px;
  border: 1px solid var(--line);
  border-radius: 9px;
  background: var(--card);
  color: var(--ink-2);
  cursor: pointer;
  font-size: 12.5px;
  font-weight: 700;
}
.radius-presets button:hover {
  background: var(--green-tint);
  border-color: var(--green-tint2);
  color: var(--green);
}

.spinner-small {
  display: inline-block;
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  border-top-color: #fff;
  animation: spin 0.8s ease-in-out infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}
</style>
