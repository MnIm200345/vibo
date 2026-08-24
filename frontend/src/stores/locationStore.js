import { defineStore } from 'pinia'
import { ref } from 'vue'
import client from '../api/client.js'

export const useLocationStore = defineStore('location', () => {
  const city = ref(localStorage.getItem('vibo_city') || 'Standort wählen')
  
  const savedLat = localStorage.getItem('vibo_lat')
  const savedLng = localStorage.getItem('vibo_lng')
  
  const lat = ref(savedLat && savedLat !== 'null' ? parseFloat(savedLat) : null)
  const lng = ref(savedLng && savedLng !== 'null' ? parseFloat(savedLng) : null)
  
  const DEFAULT_RADIUS = 15
  const MAX_RADIUS = 250
  const PLACEHOLDER_CITIES = ['Standort wählen', 'Standort wÃ¤hlen', 'Mein Standort']

  function normalizeRadius(value) {
    const parsed = Number.parseInt(value, 10)
    if (!Number.isFinite(parsed)) return DEFAULT_RADIUS
    return Math.min(MAX_RADIUS, Math.max(5, parsed))
  }

  const radius = ref(normalizeRadius(localStorage.getItem('vibo_radius')))
  const areaMode = ref(localStorage.getItem('vibo_area_mode') === 'city' ? 'city' : 'radius')
  const loading = ref(false)

  function setLocation(newCity, newLat, newLng) {
    city.value = newCity
    lat.value = newLat
    lng.value = newLng
    localStorage.setItem('vibo_city', newCity)
    localStorage.setItem('vibo_lat', newLat !== null ? newLat.toString() : null)
    localStorage.setItem('vibo_lng', newLng !== null ? newLng.toString() : null)
  }

  function setRadius(newRadius) {
    const safeRadius = normalizeRadius(newRadius)
    radius.value = safeRadius
    localStorage.setItem('vibo_radius', safeRadius.toString())
  }

  function setAreaMode(newMode) {
    areaMode.value = newMode === 'city' ? 'city' : 'radius'
    localStorage.setItem('vibo_area_mode', areaMode.value)
  }

  function eventQueryParams() {
    const params = {}
    const hasCoords = Number.isFinite(lat.value) && Number.isFinite(lng.value)
    const hasCity = city.value && !PLACEHOLDER_CITIES.includes(city.value)

    if (areaMode.value === 'city' && hasCity) {
      params.area = 'city'
      params.city = city.value
      if (hasCoords) {
        params.lat = lat.value
        params.lng = lng.value
      }
      return params
    }

    if (hasCoords) {
      params.area = 'radius'
      params.lat = lat.value
      params.lng = lng.value
      params.radius = radius.value
    }

    return params
  }

  async function useCurrentLocation() {
    if (!navigator.geolocation) {
      throw new Error('Geolokalisierung wird von deinem Browser nicht unterstützt.')
    }

    loading.value = true
    return new Promise((resolve, reject) => {
      navigator.geolocation.getCurrentPosition(
        async (position) => {
          const latitude = position.coords.latitude
          const longitude = position.coords.longitude
          
          try {
            const { data } = await client.get('/geocode/reverse', {
              params: { lat: latitude, lng: longitude }
            })
            const cityName = data.city || 'Mein Standort'
            setLocation(cityName, latitude, longitude)
            resolve({ city: cityName, lat: latitude, lng: longitude })
          } catch (e) {
            setLocation('Mein Standort', latitude, longitude)
            resolve({ city: 'Mein Standort', lat: latitude, lng: longitude })
          } finally {
            loading.value = false
          }
        },
        (err) => {
          loading.value = false
          reject(err)
        }
      )
    })
  }

  async function setCityByName(cityName) {
    if (!cityName.trim()) return
    loading.value = true
    try {
      const { data } = await client.get('/geocode/city', {
        params: { city: cityName }
      })
      const latitude = Number(data.latitude)
      const longitude = Number(data.longitude)
      const resolvedCity = data.city || cityName
      setLocation(resolvedCity, latitude, longitude)
      return { city: resolvedCity, lat: latitude, lng: longitude }
    } finally {
      loading.value = false
    }
  }

  return {
    city, lat, lng, radius, areaMode, loading,
    setLocation, setRadius, setAreaMode, eventQueryParams, useCurrentLocation, setCityByName
  }
})
