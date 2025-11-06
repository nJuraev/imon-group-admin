<template>
  <VCard>
    <VCardText>
      <div class="d-flex align-center justify-space-between mb-4">
        <div>
          <p class="mb-2">
            <strong>Широта:</strong> {{ displayCoordinates.lat || 'Не установлено' }}
          </p>
          <p class="mb-0">
            <strong>Долгота:</strong> {{ displayCoordinates.lng || 'Не установлено' }}
          </p>
        </div>
        <VBtn
          size="small"
          color="error"
          variant="tonal"
          prepend-icon="tabler-x"
          @click="clearCoordinates"
          v-if="displayCoordinates.lat && displayCoordinates.lng"
        >
          Очистить
        </VBtn>
      </div>

      <div
        :id="mapId"
        style="height: 400px; border-radius: 4px; overflow: hidden; border: 1px solid rgba(0, 0, 0, 0.12);"
      />

      <div v-if="mapError" class="mt-4 text-error text-sm">
        {{ mapError }}
      </div>

      <div class="mt-4 pa-3" style="border-radius: 4px;">
        <p class="mb-2 text-caption font-weight-medium">Инструкция:</p>
        <ul class="mb-0 text-caption">
          <li>Нажмите на карту, чтобы установить координаты офиса</li>
          <li>Перетаскивайте маркер для изменения положения</li>
          <li>Используйте колесико мыши для масштабирования</li>
        </ul>
      </div>
    </VCardText>
  </VCard>
</template>

<script setup>
const props = defineProps({
  coordinates: {
    type: Object,
    default: null,
  },
  mapId: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['update:coordinates'])

let mapInstance = null
let marker = null
let googleMapsLoadingPromise = null
const mapError = ref('')

const displayCoordinates = computed(() => {
  if (props.coordinates && typeof props.coordinates === 'object') {
    return {
      lat: props.coordinates.lat || props.coordinates.latitude,
      lng: props.coordinates.lng || props.coordinates.longitude,
    }
  }
  return { lat: null, lng: null }
})

const loadGoogleMaps = () => {
  if (window.google && window.google.maps) return Promise.resolve()
  if (googleMapsLoadingPromise) return googleMapsLoadingPromise

  googleMapsLoadingPromise = new Promise((resolve, reject) => {
    const script = document.createElement('script')
    const apiKey = import.meta.env?.VITE_GOOGLE_MAPS_API_KEY || ''
    if (!apiKey) {
      reject(new Error('Google Maps API key is missing'))
      return
    }
    script.src = `https://maps.googleapis.com/maps/api/js?key=${encodeURIComponent(apiKey)}&language=ru`
    script.async = true
    script.defer = true
    script.onload = () => resolve()
    script.onerror = () => reject(new Error('Failed to load Google Maps'))
    document.head.appendChild(script)
  })

  return googleMapsLoadingPromise
}

const initMap = async () => {
  if (mapInstance) return

  try {
    await loadGoogleMaps()

    const container = document.getElementById(props.mapId)
    if (!container) return

    // Начальные координаты (Москва)
    const initialLat = displayCoordinates.value.lat || 40.285146
    const initialLng = displayCoordinates.value.lng || 69.618732

    mapInstance = new window.google.maps.Map(container, {
      center: { lat: initialLat, lng: initialLng },
      zoom: 13,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: false,
      mapId: props.mapId || undefined,
    })

    // Если координаты уже установлены, добавляем маркер
    if (displayCoordinates.value.lat && displayCoordinates.value.lng) {
      addMarker(displayCoordinates.value.lat, displayCoordinates.value.lng)
    }

    // Обработчик клика на карту
    mapInstance.addListener('click', (e) => {
      addMarker(e.latLng.lat(), e.latLng.lng())
      emit('update:coordinates', {
        lat: Math.round(e.latLng.lat() * 1000000) / 1000000,
        lng: Math.round(e.latLng.lng() * 1000000) / 1000000,
      })
    })

    mapError.value = ''
  } catch (err) {
    mapError.value = err.message || 'Ошибка загрузки карты'
    console.error('Map initialization error:', err)
  }
}

const addMarker = (lat, lng) => {
  if (marker) {
    marker.setMap(null)
  }

  marker = new window.google.maps.Marker({
    position: { lat, lng },
    map: mapInstance,
    draggable: true,
    title: 'Местоположение офиса',
  })

  // Обработчик перетаскивания маркера
  marker.addListener('dragend', () => {
    const latlng = marker.getPosition()
    emit('update:coordinates', {
      lat: Math.round(latlng.lat() * 1000000) / 1000000,
      lng: Math.round(latlng.lng() * 1000000) / 1000000,
    })
  })

  // Центрируем карту на маркер
  mapInstance.setCenter({ lat, lng })
  mapInstance.setZoom(15)
}

const clearCoordinates = () => {
  if (marker) {
    marker.setMap(null)
    marker = null
  }
  emit('update:coordinates', null)
}

// Инициализируем карту при монтировании компонента
onMounted(() => {
  nextTick(() => {
    initMap()
  })
})

// Обновляем маркер если координаты изменились извне
watch(
  () => props.coordinates,
  (newCoords) => {
    if (mapInstance && newCoords && newCoords.lat && newCoords.lng) {
      addMarker(newCoords.lat, newCoords.lng)
    }
  },
  { deep: true }
)

// Убираем маркер при размонтировании
onBeforeUnmount(() => {
  if (marker) {
    marker.setMap(null)
    marker = null
  }
  mapInstance = null
})
</script>

<style scoped>
#sales-office-map {
  border-radius: 4px;
}
</style>
