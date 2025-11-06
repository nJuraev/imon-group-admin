<script setup>
import { ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { useApiClient } from '@/composables/useApi'

const props = defineProps({
  projectId: {
    type: [String, Number],
    required: true,
  },
  projectCoordinates: {
    type: Object,
    default: () => ({ lat: null, lng: null }),
  },
  objects: {
    type: Array,
    default: () => [],
  },
  googleMapsApiKey: {
    type: String,
    default: '',
  },
  googleMapId: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['update:objects'])

// Local state
const localObjects = ref([])
const newObjectName = ref('')
const newObjectIcon = ref('tabler-map-pin')
const newObjectDistance = ref('')
const mapError = ref('')
const isLoading = ref(false)

// Icon options (Tabler)
const iconOptions = [
  'tabler-building',
  'tabler-building-bank',
  'tabler-building-store',
  'tabler-school',
  'tabler-medical-cross',
  'tabler-bus',
  'tabler-train',
  'tabler-car',
  'tabler-bike',
  'tabler-parking',
  'tabler-tree',
  'tabler-trees',
  'tabler-shopping-cart',
  'tabler-shopping-bag',
  'tabler-coffee',
]

// Map refs
const mapEl = ref(null)
let mapInstance = null
let markers = []
let pendingMarker = null
let googleMapsLoadingPromise = null
let projectMarker = null

// Sync props -> local
onMounted(() => {
  localObjects.value = Array.isArray(props.objects) ? [...props.objects] : []
  loadInfrastructureObjects()
})

watch(
  () => props.objects,
  (val) => {
    localObjects.value = Array.isArray(val) ? [...val] : []
    redrawMarkers()
  },
  { deep: true }
)

function loadGoogleMaps(apiKey) {
  if (window.google && window.google.maps) return Promise.resolve()
  if (googleMapsLoadingPromise) return googleMapsLoadingPromise

  googleMapsLoadingPromise = new Promise((resolve, reject) => {
    const script = document.createElement('script')
    const key = apiKey || import.meta.env?.VITE_GOOGLE_MAPS_API_KEY || ''
    if (!key) {
      reject(new Error('Google Maps API key is missing'))
      return
    }
    script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(key)}&language=ru&libraries=marker`
    script.async = true
    script.defer = true
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('Failed to load Google Maps'))
    document.head.appendChild(script)
  })

  return googleMapsLoadingPromise
}

// Map setup
onMounted(async () => {
  try {
    await loadGoogleMaps(props.googleMapsApiKey)

    const centerLat = Number(props.projectCoordinates?.lat) || 55.751244
    const centerLng = Number(props.projectCoordinates?.lng) || 37.618423

    mapInstance = new window.google.maps.Map(mapEl.value, {
      center: { lat: centerLat, lng: centerLng },
      zoom: 14,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: false,
      // Advanced Markers require a valid vector mapId
      mapId: props.googleMapId || undefined,
    })

    // Disabled placing markers by click per current stage

    drawProjectMarker()
    redrawMarkers()
  } catch (err) {
    mapError.value = err?.message || 'Не удалось загрузить Google Maps'
  }
})

onBeforeUnmount(() => {
  markers.forEach(m => m.setMap(null))
  markers = []
  if (pendingMarker) {
    pendingMarker.setMap(null)
    pendingMarker = null
  }
  if (projectMarker) {
    projectMarker.setMap(null)
    projectMarker = null
  }
  mapInstance = null
})

function getMarkerIcon(iconName) {
  const colorByIcon = {
    'tabler-school': '#1e88e5',
    'tabler-bus': '#8e24aa',
    'tabler-medical-cross': '#e53935',
    'tabler-shopping-cart': '#fb8c00',
    'tabler-shopping-bag': '#fb8c00',
    'tabler-tree': '#43a047',
    'tabler-trees': '#2e7d32',
    'tabler-building': '#546e7a',
    'tabler-building-bank': '#546e7a',
    'tabler-building-store': '#546e7a',
    'tabler-coffee': '#6d4c41',
    'tabler-cup': '#6d4c41',
    'tabler-train': '#3949ab',
    'tabler-car': '#3949ab',
    'tabler-bicycle': '#00897b',
    'tabler-parking': '#5e35b1',
    'tabler-map-pin': '#1976d2',
  }
  const color = colorByIcon[iconName] || null
  if (!color) return undefined
  return {
    path: window.google.maps.SymbolPath.CIRCLE,
    fillColor: color,
    fillOpacity: 1,
    strokeColor: '#ffffff',
    strokeWeight: 1,
    scale: 8,
  }
}

function buildFontIconContent(iconName, background = '#1976d2') {
  if (!(window.google && window.google.maps && window.google.maps.marker)) return undefined
  // Custom pin: circle + small bottom pointer triangle, no inner white glyph
  const wrapper = document.createElement('div')
  wrapper.style.position = 'relative'
  wrapper.style.width = '34px'
  wrapper.style.height = '46px'

  const circle = document.createElement('div')
  circle.style.position = 'absolute'
  circle.style.left = '50%'
  circle.style.top = '0'
  circle.style.transform = 'translateX(-50%)'
  circle.style.width = '30px'
  circle.style.height = '30px'
  circle.style.borderRadius = '50%'
  circle.style.background = background
  circle.style.border = '2px solid #ffffff'
  circle.style.boxShadow = '0 2px 6px rgba(0,0,0,0.25)'
  wrapper.appendChild(circle)

  const pointer = document.createElement('div')
  pointer.style.position = 'absolute'
  pointer.style.left = '50%'
  pointer.style.top = '28px'
  pointer.style.transform = 'translateX(-50%)'
  pointer.style.width = '0'
  pointer.style.height = '0'
  pointer.style.borderLeft = '8px solid transparent'
  pointer.style.borderRight = '8px solid transparent'
  pointer.style.borderTop = `12px solid ${background}`
  wrapper.appendChild(pointer)

  const i = document.createElement('i')
  i.className = iconName
  i.style.position = 'absolute'
  i.style.left = '50%'
  i.style.top = '16px'
  i.style.transform = 'translate(-50%, -50%)'
  i.style.color = '#ffffff'
  i.style.fontSize = '20px'
  i.style.lineHeight = '1'
  wrapper.appendChild(i)

  return wrapper
}

async function loadInfrastructureObjects() {
  try {
    isLoading.value = true
    const { apiGet } = useApiClient()
    const response = await apiGet(`/admin/projects/${props.projectId}/infrastructure`)
    
    if (response?.success && Array.isArray(response.data)) {
      localObjects.value = response.data
      emit('update:objects', response.data)
      redrawMarkers()
    }
  } catch (error) {
    console.error('Error loading infrastructure objects:', error)
    mapError.value = 'Не удалось загрузить объекты инфраструктуры'
  } finally {
    isLoading.value = false
  }
}

function redrawMarkers() {
  if (!mapInstance) return
  markers.forEach(m => m.setMap(null))
  markers = []
  ;(localObjects.value || []).forEach((obj) => {
    // Note: Drawing markers even without coordinates for now
    // If needed later, can add coordinates via Google Places API
    let marker
    if (window.google && window.google.maps && window.google.maps.marker) {
      const content = buildFontIconContent(obj.icon || 'tabler-map-pin')
      marker = new window.google.maps.marker.AdvancedMarkerElement({
        position: { lat: Number(obj.lat) || 55.751244, lng: Number(obj.lng) || 37.618423 },
        map: mapInstance,
        title: obj.name || 'Без названия',
        content,
      })
    } else {
      marker = new window.google.maps.Marker({
        position: { lat: Number(obj.lat) || 55.751244, lng: Number(obj.lng) || 37.618423 },
        map: mapInstance,
        title: obj.name || 'Без названия',
        icon: getMarkerIcon(obj.icon || 'tabler-map-pin'),
      })
    }
    markers.push(marker)
  })
}

function addObject() {
  if (!newObjectName.value.trim()) return
  const distanceVal = newObjectDistance.value !== '' ? parseInt(newObjectDistance.value) : null
  
  // Call API to create infrastructure object
  createInfrastructure({
    name: newObjectName.value.trim(),
    icon: newObjectIcon.value,
    distance_meters: Number.isFinite(distanceVal) ? distanceVal : null,
  })

  // reset form
  newObjectName.value = ''
  newObjectDistance.value = ''
  // keep icon selection as-is for faster input
  if (pendingMarker) {
    pendingMarker.setMap(null)
    pendingMarker = null
  }
}

async function createInfrastructure(data) {
  try {
    const { apiPost } = useApiClient()
    const response = await apiPost(`/admin/projects/${props.projectId}/infrastructure`, data)
    
    if (response?.success) {
      // Reload all objects from API to get complete data
      await loadInfrastructureObjects()
    }
  } catch (error) {
    console.error('Error creating infrastructure:', error)
    mapError.value = 'Ошибка при создании объекта инфраструктуры'
  }
}

function removeObject(index) {
  const obj = localObjects.value[index]
  if (!obj) return
  
  // Call API to delete if object has ID (from DB)
  if (obj.id) {
    deleteInfrastructure(obj.id)
  } else {
    // Just remove from local list if it's a new unsaved object
    localObjects.value.splice(index, 1)
    localObjects.value = [...localObjects.value]
    redrawMarkers()
  }
}

async function deleteInfrastructure(infrastructureId) {
  try {
    const { apiDelete } = useApiClient()
    const response = await apiDelete(`/admin/projects/${props.projectId}/infrastructure/${infrastructureId}`)
    
    if (response?.success) {
      // Reload all objects from API
      await loadInfrastructureObjects()
    }
  } catch (error) {
    console.error('Error deleting infrastructure:', error)
    mapError.value = 'Ошибка при удалении объекта инфраструктуры'
  }
}

function focusObject(index) {
  const obj = localObjects.value[index]
  if (!obj || !mapInstance) return
  // No coordinates now – do nothing
}

function escapeHtml(str) {
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;')
}

function drawProjectMarker() {
  if (!mapInstance) return
  const lat = Number(props.projectCoordinates?.lat)
  const lng = Number(props.projectCoordinates?.lng)
  if (!lat || !lng) return

  if (projectMarker) {
    projectMarker.setMap(null)
    projectMarker = null
  }

  // Always use standard marker with themed circular icon (tabler-building)
  if (window.google && window.google.maps && window.google.maps.marker) {
    const content = buildFontIconContent('tabler-building', '#f7d084')
    projectMarker = new window.google.maps.marker.AdvancedMarkerElement({
      position: { lat, lng },
      map: mapInstance,
      title: 'Проект',
      content,
      zIndex: 999,
    })
  } else {
    projectMarker = new window.google.maps.Marker({
      position: { lat, lng },
      map: mapInstance,
      title: 'Проект',
      icon: getMarkerIcon('tabler-building'),
      zIndex: 999,
    })
  }
}

watch(() => props.projectCoordinates, () => {
  const lat = Number(props.projectCoordinates?.lat)
  const lng = Number(props.projectCoordinates?.lng)
  if (mapInstance && lat && lng) {
    mapInstance.setCenter({ lat, lng })
    drawProjectMarker()
  }
}, { deep: true })


</script>

<template>
  <VCard>
    <VCardText>
      <div class="d-flex align-center gap-3 mb-6">
        <VIcon icon="tabler-map-pin" size="24" color="primary" />
        <h5 class="text-h5">Объекты рядом с проектом</h5>
      </div>

      <!-- Map -->
      <div class="mb-6">
        <div ref="mapEl" class="nearby-map" />
      </div>

      <!-- Error message -->
      <VAlert
        v-if="mapError"
        type="error"
        variant="tonal"
        class="mb-6"
      >
        {{ mapError }}
      </VAlert>

      <!-- Simple form: name + icon -->
      <div class="mb-6">
        <VRow class="align-end">
          <VCol cols="12" md="6">
            <AppTextField
              v-model="newObjectName"
              label="Название объекта"
              placeholder="Например, Гимназия №9"
              variant="outlined"
            />
          </VCol>
          <VCol cols="12" md="3">
            <AppTextField
              v-model="newObjectDistance"
              label="Расстояние, м"
              type="number"
              variant="outlined"
              min="0"
            />
          </VCol>
          <VCol cols="12" md="4">
            <VSelect
              v-model="newObjectIcon"
              :items="iconOptions"
              label="Иконка"
              variant="outlined"
              :item-title="(i) => i"
              :item-value="(i) => i"
            >
              <template #selection="{ item }">
                <div class="d-flex align-center gap-2">
                  <VIcon :icon="item.value" />
                  <span class="text-caption">{{ item.value }}</span>
                </div>
              </template>
              <template #item="{ item, props }">
                <VListItem v-bind="props">
                  <template #prepend>
                    <VIcon :icon="item.value" />
                  </template>
                </VListItem>
              </template>
            </VSelect>
          </VCol>
          <VCol cols="12" md="2" class="d-flex">
            <VBtn
              block
              color="primary"
              :disabled="!newObjectName"
              @click="addObject"
            >
              <VIcon start icon="tabler-plus" />
              Добавить
            </VBtn>
          </VCol>
        </VRow>
        
      </div>

      <!-- Saved objects list -->
      <div>
        <h6 class="text-h6 mb-3">Сохраненные объекты</h6>
        <VAlert v-if="!localObjects.length" type="info" variant="tonal" class="mb-3">
          Пока нет объектов. Выберите точку на карте, заполните поля и нажмите "Добавить".
        </VAlert>

        <VList v-else lines="one">
          <VListItem
            v-for="(obj, index) in localObjects"
            :key="index"
            class="py-2"
          >
            <template #prepend>
              <VAvatar size="32" variant="tonal">
                <VIcon :icon="obj.icon || 'tabler-map-pin'" />
              </VAvatar>
            </template>
            <VListItemTitle>{{ obj.name }}</VListItemTitle>
            <VListItemSubtitle>
              <span v-if="obj.distance_meters != null">~ {{ obj.distance_meters }} м</span>
            </VListItemSubtitle>
            <template #append>
              <div class="d-flex gap-1">
                <VBtn size="small" color="error" variant="text" @click="removeObject(index)">
                  <VIcon icon="tabler-trash" />
                </VBtn>
              </div>
            </template>
          </VListItem>
        </VList>
      </div>
    </VCardText>
  </VCard>
</template>

<style scoped>
.nearby-map {
  width: 100%;
  height: 420px;
  border-radius: 8px;
  overflow: hidden;
}

.custom-div-icon .marker-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  background-color: rgb(var(--v-theme-primary));
  color: #fff;
  border-radius: 50%;
  box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}
</style>
