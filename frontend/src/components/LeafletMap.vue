<script setup>
import { onMounted, onBeforeUnmount, markRaw, watch } from 'vue'
import { useRouter } from 'vue-router'
import L from 'leaflet'
import { useToastStore } from '../stores/toastStore.js'
import { useLocationStore } from '../stores/locationStore.js'

const props = defineProps({
  events: { type: Array, required: true },
  userLat: { type: Number, default: null },
  userLng: { type: Number, default: null }
})

const toast = useToastStore()
const locationStore = useLocationStore()
const router = useRouter()
const emit = defineEmits(['located'])
let map = null
let markerGroup = null
let userMarker = null

// Expose click handler to window for Leaflet HTML popups
onMounted(() => {
  window.openEventDetails = (id) => {
    // Navigate to events tab and highlight/scroll to the event (or just navigate)
    router.push({ name: 'events' })
    toast.show('Öffne Event-Details...')
  }
})

function icon(txt, gold) { 
  const displayTxt = txt.length > 18 ? txt.substring(0, 15) + '...' : txt
  return L.divIcon({ 
    className: '', 
    html: '<div class="lmap-pin' + (gold ? ' gold' : '') + '">' + displayTxt + '</div>', 
    iconAnchor: [40, 30] 
  }) 
}

function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;')
}

function build() {
  const c = document.getElementById('mapContainer')
  if (!c) return
  
  c.style.height = Math.max(window.innerHeight - 320, 360) + 'px'
  
  // If user location is not set, center on Germany zoomed out
  const startLat = props.userLat !== null ? props.userLat : 51.1657
  const startLng = props.userLng !== null ? props.userLng : 10.4515
  const startZoom = props.userLat !== null ? 13 : 6
  
  map = markRaw(L.map('mapContainer', { zoomControl: true }).setView([startLat, startLng], startZoom))
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { 
    attribution: '© OpenStreetMap', 
    maxZoom: 19 
  }).addTo(map)
  
  markerGroup = L.layerGroup().addTo(map)
  
  updateMarkers()
  
  setTimeout(() => map && map.invalidateSize(), 120)
}

function updateMarkers() {
  if (!map || !markerGroup) return
  
  markerGroup.clearLayers()

  props.events.forEach(e => {
    if (e.latitude !== null && e.latitude !== undefined && e.longitude !== null && e.longitude !== undefined) {
      const isGold = e.visibility === 'private'
      const title = escapeHtml(e.title)
      const address = escapeHtml(e.address)
      const category = escapeHtml(e.category?.name || 'Allgemein')
      const time = escapeHtml(e.time || '')
      
      const marker = L.marker([e.latitude, e.longitude], { 
        icon: icon(e.category?.name || e.title, isGold) 
      })
      
      const popupHtml = `
        <div style="font-family: 'Plus Jakarta Sans', sans-serif; padding: 4px; min-width: 160px;">
          <b style="font-size: 14px; color: #3f6b43; display: block; margin-bottom: 2px;">${title}</b>
          <span style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #c98a3c; display: block; margin-bottom: 6px;">
            ${category} ${e.visibility === 'private' ? 'Privat' : ''}
          </span>
          <div style="font-size: 12px; color: #7b857a; margin-bottom: 8px; line-height: 1.4;">
            ${address}<br>
            ${time} Uhr
          </div>
          <button 
            style="width: 100%; border: none; background: #3f6b43; color: white; padding: 6px 10px; border-radius: 8px; font-size: 12px; font-weight: bold; cursor: pointer; transition: background 0.2s;"
            onclick="window.openEventDetails(${e.id})"
          >
            Details anzeigen
          </button>
        </div>
      `
      marker.bindPopup(popupHtml)
      markerGroup.addLayer(marker)
    }
  })

  // Update or create user location marker
  if (props.userLat !== null && props.userLng !== null) {
    if (userMarker) {
      userMarker.setLatLng([props.userLat, props.userLng])
    } else {
      userMarker = L.marker([props.userLat, props.userLng], {
        icon: L.divIcon({ 
          className: '', 
          html: '<div class="lmap-me-container"><div class="lmap-me-dot"></div><div class="lmap-me-ring"></div></div>',
          iconAnchor: [10, 10]
        })
      }).addTo(map).bindPopup('Dein gewählter Standort')
    }
    
    // Pan to user location
    map.panTo([props.userLat, props.userLng])
  } else {
    if (userMarker) {
      map.removeLayer(userMarker)
      userMarker = null
    }
  }
}

function fly(lat, lng) { 
  if (map && lat !== null && lat !== undefined && lng !== null && lng !== undefined) {
    map.flyTo([lat, lng], 15, { duration: 1.2 })
  }
}

async function locate() {
  if (!map) return
  try {
    const pos = await locationStore.useCurrentLocation()
    map.flyTo([pos.lat, pos.lng], 15, { duration: 1.2 })
    toast.show('Standort per GPS gefunden')
    emit('located')
  } catch (e) {
    toast.show('Standortzugriff blockiert oder fehlgeschlagen')
  }
}

watch(() => props.events, updateMarkers, { deep: true })
watch([() => props.userLat, () => props.userLng], () => {
  if (map && props.userLat !== null && props.userLng !== null) {
    map.setView([props.userLat, props.userLng], 13)
    updateMarkers()
  }
})

onMounted(build)
onBeforeUnmount(() => { 
  if (map) { 
    map.remove()
    map = null 
  } 
  delete window.openEventDetails
})

defineExpose({ fly, locate })
</script>

<template>
  <div class="map-wrap">
    <div id="mapContainer"></div>
  </div>
</template>

<style>
/* Leaflet custom map markers styling (Must be un-scoped to apply to Leaflet divIcon) */
.lmap-me-container {
  position: relative;
  width: 20px;
  height: 20px;
}
.lmap-me-dot {
  width: 12px;
  height: 12px;
  background-color: var(--green);
  border: 2px solid #fff;
  border-radius: 50%;
  box-shadow: 0 0 4px rgba(0,0,0,0.4);
  position: absolute;
  top: 4px;
  left: 4px;
  z-index: 10;
}
.lmap-me-ring {
  border: 3px solid var(--green);
  border-radius: 50%;
  height: 26px;
  width: 26px;
  position: absolute;
  top: -3px;
  left: -3px;
  animation: mapPulse 1.8s ease-out infinite;
  opacity: 0;
}
@keyframes mapPulse {
  0% { transform: scale(0.4); opacity: 0; }
  25% { opacity: 0.6; }
  100% { transform: scale(1.3); opacity: 0; }
}
</style>
