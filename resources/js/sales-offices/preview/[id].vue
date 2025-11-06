<script setup>
const route = useRoute()
const officeData = ref()
const isLoading = ref(true)
const error = ref(null)
const mapError = ref('')
const GOOGLE_MAPS_MAP_ID = import.meta.env.VITE_GOOGLE_MAPS_MAP_ID || ''

let mapInstance = null
let googleMapsLoadingPromise = null

const loadOfficeData = async () => {
  try {
    isLoading.value = true
    error.value = null

    const response = await $api(`/admin/sales-offices/${route.params.id}`)

    if (response && response.id) {
      officeData.value = response
    } else {
      error.value = 'Офис не найден'
    }
  } catch (err) {
    console.error('Ошибка загрузки офиса:', err)
    error.value = `Ошибка загрузки: ${err.response?.data?.message || err.message}`
  } finally {
    isLoading.value = false
  }
}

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
  try {
    await loadGoogleMaps()

    const container = document.getElementById('preview-map')
    if (!container) return

    mapInstance = new window.google.maps.Map(container, {
      center: {
        lat: officeData.value.coordinates.lat,
        lng: officeData.value.coordinates.lng,
      },
      zoom: 15,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: false,
      mapId: GOOGLE_MAPS_MAP_ID || undefined,
    })

    new window.google.maps.Marker({
      position: {
        lat: officeData.value.coordinates.lat,
        lng: officeData.value.coordinates.lng,
      },
      map: mapInstance,
      title: officeData.value.name,
    })

    mapError.value = ''
  } catch (err) {
    mapError.value = err.message || 'Ошибка загрузки карты'
    console.error('Map error:', err)
  }
}

onMounted(() => {
  loadOfficeData()
})

watch(
  () => officeData.value,
  (newVal) => {
    if (newVal && newVal.coordinates && newVal.coordinates.lat && newVal.coordinates.lng) {
      nextTick(() => {
        initMap()
      })
    }
  },
  { deep: true }
)

definePage({
  meta: {
    action: 'view',
    subject: 'Sales_offices',
  },
})
</script>

<template>
  <!-- Индикатор загрузки -->
  <section v-if="isLoading">
    <VCard>
      <VCardText class="text-center py-16">
        <VProgressCircular
          indeterminate
          color="primary"
          size="48"
        />
        <div class="text-h6 mt-4">
          Загрузка данных офиса...
        </div>
      </VCardText>
    </VCard>
  </section>

  <!-- Ошибка загрузки -->
  <section v-else-if="error">
    <VAlert
      type="error"
      variant="tonal"
      class="mb-6"
    >
      <VAlertTitle>Ошибка загрузки</VAlertTitle>
      {{ error }}
    </VAlert>
    <VBtn
      color="primary"
      :to="{ name: 'sales-offices-list' }"
    >
      Вернуться к списку
    </VBtn>
  </section>

  <!-- Основной контент -->
  <VRow v-else-if="officeData">
    <VCol cols="12">
      <VCard>
        <VCardTitle class="text-h5">
          {{ officeData.name }}
        </VCardTitle>
        <VDivider />
        <VCardText>
          <VRow>
            <!-- Основная информация -->
            <VCol cols="12" md="6">
              <h6 class="text-h6 mb-4">Основная информация</h6>
              <div class="mb-4">
                <p class="text-caption text-medium-emphasis mb-1">Адрес</p>
                <p class="text-body-2">{{ officeData.address }}</p>
              </div>
              <div class="mb-4">
                <p class="text-caption text-medium-emphasis mb-1">Телефон</p>
                <p class="text-body-2">{{ officeData.phone || 'Не указан' }}</p>
              </div>
              <div class="mb-4">
                <p class="text-caption text-medium-emphasis mb-1">Email</p>
                <p class="text-body-2">{{ officeData.email || 'Не указан' }}</p>
              </div>
            </VCol>

            <!-- Дополнительная информация -->
            <VCol cols="12" md="6">
              <h6 class="text-h6 mb-4">Информация об офисе</h6>
              <div class="mb-4">
                <p class="text-caption text-medium-emphasis mb-1">Статус</p>
                <VChip
                  :color="officeData.is_main ? 'success' : 'info'"
                  variant="tonal"
                  size="small"
                >
                  {{ officeData.is_main ? 'Главный офис' : 'Филиал' }}
                </VChip>
              </div>
            </VCol>

            <!-- Координаты -->
            <VCol cols="12" v-if="officeData.coordinates">
              <h6 class="text-h6 mb-4">Местоположение</h6>
              <p class="text-sm mb-2">
                <strong>Широта:</strong> {{ officeData.coordinates.lat }}
              </p>
              <p class="text-sm mb-4">
                <strong>Долгота:</strong> {{ officeData.coordinates.lng }}
              </p>
              <div
                id="preview-map"
                style="height: 300px; border-radius: 4px; border: 1px solid rgba(0, 0, 0, 0.12);"
              />
              <p v-if="mapError" class="text-error text-sm mt-2">{{ mapError }}</p>
            </VCol>

            <!-- Режим работы -->
            <VCol cols="12" v-if="officeData.working_hours && Object.keys(officeData.working_hours).length">
              <h6 class="text-h6 mb-4">Режим работы</h6>
              <VTable>
                <thead>
                  <tr>
                    <th>День</th>
                    <th>Время</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(time, day) in officeData.working_hours" :key="day">
                    <td class="font-weight-medium capitalize">{{ day }}</td>
                    <td>{{ time }}</td>
                  </tr>
                </tbody>
              </VTable>
            </VCol>

            <!-- Системная информация -->
            <VCol cols="12">
              <VDivider class="my-4" />
              <h6 class="text-h6 mb-4">Системная информация</h6>
              <VRow>
                <VCol cols="12" md="6">
                  <p class="text-caption text-medium-emphasis mb-1">Дата создания</p>
                  <p class="text-body-2">{{ new Date(officeData.created_at).toLocaleString('ru-RU') }}</p>
                </VCol>
                <VCol cols="12" md="6">
                  <p class="text-caption text-medium-emphasis mb-1">Последнее обновление</p>
                  <p class="text-body-2">{{ new Date(officeData.updated_at).toLocaleString('ru-RU') }}</p>
                </VCol>
              </VRow>
            </VCol>
          </VRow>
        </VCardText>
      </VCard>

      <!-- Действия -->
      <div class="d-flex gap-4 mt-6">
        <VBtn
          color="primary"
          :to="{ name: 'sales-offices-edit-id', params: { id: officeData.id } }"
        >
          Редактировать
        </VBtn>
        <VBtn
          color="secondary"
          variant="tonal"
          :to="{ name: 'sales-offices-list' }"
        >
          Вернуться к списку
        </VBtn>
      </div>
    </VCol>
  </VRow>

  <!-- Резервный блок -->
  <section v-else>
    <VAlert
      type="warning"
      variant="tonal"
    >
      Данные офиса недоступны
    </VAlert>
  </section>
</template>
