<script setup>
import { $api } from '@/utils/api'
import { useRoute } from 'vue-router'

const props = defineProps({
  oneCData: {
    type: Object,
    required: true,
  },
  siteData: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['update:siteData', 'saved'])

const route = useRoute()
const projectId = route.params.id

// Local reactive copy of site data
const localSiteData = ref({ ...props.siteData })
const isSaving = ref(false)
const saveError = ref(null)
const saveSuccess = ref(false)

// Watch for prop changes
watch(() => props.siteData, (newData) => {
  localSiteData.value = { ...newData }
}, { deep: true })

// Save data to backend
const saveData = async () => {
  try {
    isSaving.value = true
    saveError.value = null
    saveSuccess.value = false

    // Prepare data for API
    const dataToSave = {
      description: localSiteData.value.description,
      address: localSiteData.value.address,
      delivery_quarter: localSiteData.value.delivery_quarter,
      price_from: localSiteData.value.price_from ? parseFloat(localSiteData.value.price_from) : null,
      budget: localSiteData.value.budget ? parseFloat(localSiteData.value.budget) : null,
      class_type: localSiteData.value.class_type,
      building_type: localSiteData.value.building_type,
      ceiling_height: localSiteData.value.ceiling_height ? parseFloat(localSiteData.value.ceiling_height) : null,
      apartments_count: localSiteData.value.apartments_count ? parseInt(localSiteData.value.apartments_count) : null,
      start_date: localSiteData.value.start_date,
      planned_end_date: localSiteData.value.planned_end_date,
      location_coordinates: {
        lat: localSiteData.value.location_coordinates?.lat ? parseFloat(localSiteData.value.location_coordinates.lat) : null,
        lng: localSiteData.value.location_coordinates?.lng ? parseFloat(localSiteData.value.location_coordinates.lng) : null,
      },
      city_id: localSiteData.value.city_id ? parseInt(localSiteData.value.city_id) : null,
    }

    // Call API
    const response = await $api(`/admin/projects/${projectId}`, {
      method: 'PUT',
      body: dataToSave,
    })

    if (response.success) {
      saveSuccess.value = true
      emit('saved', response)
      
      // Hide success message after 3 seconds
      setTimeout(() => {
        saveSuccess.value = false
      }, 3000)
    } else {
      saveError.value = response.message || 'Ошибка при сохранении данных'
    }
  } catch (error) {
    console.error('Error saving project data:', error)
    saveError.value = error.data?.message || error.message || 'Произошла ошибка при сохранении данных'
  } finally {
    isSaving.value = false
  }
}

 // 👉 Options data

const cities = ref([])

// Load cities from API
const loadCities = async () => {
  try {
    const response = await $api('/admin/cities')
    if (response.cities) {
      cities.value = response.cities
    }
  } catch (error) {
    console.error('Error loading cities:', error)
    // Fallback to static list
    cities.value = [
      { value: 1, title: 'Худжанд' },
      { value: 2, title: 'Душанбе' },
      { value: 3, title: 'Бохтар' },
      { value: 4, title: 'Куляб' },
      { value: 5, title: 'Истаравшан' },
    ]
  }
}

// Load cities on mount
onMounted(() => {
  loadCities()
})

const classTypes = [
  { value: 'economy', title: 'Эконом' },
  { value: 'comfort', title: 'Комфорт' },
  { value: 'comfort_plus', title: 'Комфорт+' },
  { value: 'business', title: 'Бизнес' },
  { value: 'premium', title: 'Премиум' },
]

const buildingTypes = [
  { value: 'panel', title: 'Панельный' },
  { value: 'brick', title: 'Кирпичный' },
  { value: 'monolith', title: 'Монолитный' },
  { value: 'frame', title: 'Каркасный' },
]

// Generate quarters for the next 4 years
const generateQuarters = () => {
  const quarters = []
  const currentYear = new Date().getFullYear()
  
  for (let year = currentYear; year <= currentYear + 4; year++) {
    for (let quarter = 1; quarter <= 4; quarter++) {
      quarters.push(`${quarter} квартал ${year}`)
    }
  }
  
  return quarters
}

const quarterOptions = generateQuarters()

// Format last sync date
const formatSyncDate = (dateString) => {
  if (!dateString) return 'Не синхронизировано'
  return new Date(dateString).toLocaleString('ru-RU')
}

// Calculate total apartments
const totalApartments = computed(() => {
  const { sold, reserved, free } = props.oneCData
  return sold + reserved + free
})
</script>

<template>
  <VRow>
    <!-- 📊 Data from 1C (Read-only) -->
    <VCol cols="12" md="6">
      <VCard>
        <VCardText>
          <div class="d-flex align-center gap-3 mb-4">
            <VIcon
              icon="tabler-building-skyscraper"
              size="24"
              color="primary"
            />
            <h5 class="text-h5">
              Данные из 1С
            </h5>
            <VChip
              size="small"
              color="info"
              variant="tonal"
            >
              Только чтение
            </VChip>
          </div>

          <!-- Project Title -->
          <div class="mb-4">
            <div class="d-flex align-center gap-3 mb-3">
              <VAvatar
                v-if="oneCData.logo"
                size="40"
                :image="oneCData.logo"
              />
              <VAvatar
                v-else
                size="40"
                color="primary"
                variant="tonal"
              >
                <VIcon icon="tabler-building" />
              </VAvatar>
              
              <div>
                <h6 class="text-h6 mb-1">
                  {{ oneCData.title }}
                </h6>
                <span class="text-body-2 text-medium-emphasis">
                  ID: {{ oneCData.externalId }}
                </span>
              </div>
            </div>
          </div>

          <!-- Apartment Statistics -->
          <div class="mb-4">
            <h6 class="text-h6 mb-3">Статистика квартир</h6>
            
            <VRow>
              <VCol cols="6" sm="3">
                <div class="text-center">
                  <div class="text-h6 text-success">{{ oneCData.sold }}</div>
                  <div class="text-caption text-medium-emphasis">Продано</div>
                </div>
              </VCol>
              <VCol cols="6" sm="3">
                <div class="text-center">
                  <div class="text-h6 text-warning">{{ oneCData.reserved }}</div>
                  <div class="text-caption text-medium-emphasis">В резерве</div>
                </div>
              </VCol>
              <VCol cols="6" sm="3">
                <div class="text-center">
                  <div class="text-h6 text-info">{{ oneCData.free }}</div>
                  <div class="text-caption text-medium-emphasis">Свободно</div>
                </div>
              </VCol>
              <VCol cols="6" sm="3">
                <div class="text-center">
                  <div class="text-h6 text-primary">{{ totalApartments }}</div>
                  <div class="text-caption text-medium-emphasis">Всего</div>
                </div>
              </VCol>
            </VRow>

            <!-- Progress bar -->
            <VProgressLinear
              :model-value="(oneCData.sold / totalApartments) * 100"
              color="success"
              class="mt-3"
              height="8"
              rounded
            />
            <div class="text-caption text-medium-emphasis text-center mt-1">
              Продано: {{ Math.round((oneCData.sold / totalApartments) * 100) }}%
            </div>
          </div>

          <!-- Sync Info -->
          <VAlert
            type="info"
            variant="tonal"
            class="mb-0"
          >
            <div class="text-body-2">
              <strong>Последняя синхронизация:</strong><br>
              {{ formatSyncDate(oneCData.syncedAt) }}
            </div>
          </VAlert>
        </VCardText>
      </VCard>
    </VCol>

    <!-- ✏️ Editable Site Data -->
    <VCol cols="12" md="6">
      <VCard>
        <VCardText>
          <div class="d-flex align-center justify-space-between mb-4">
            <div class="d-flex align-center gap-3">
              <VIcon
                icon="tabler-edit"
                size="24"
                color="success"
              />
              <h5 class="text-h5">
                Данные для сайта
              </h5>
              <VChip
                size="small"
                color="success"
                variant="tonal"
              >
                Редактируемые
              </VChip>
            </div>
            
            <VBtn
              color="success"
              :loading="isSaving"
              :disabled="isSaving"
              @click="saveData"
            >
              <VIcon
                icon="tabler-device-floppy"
                start
              />
              Сохранить
            </VBtn>
          </div>

          <!-- Success Alert -->
          <VAlert
            v-if="saveSuccess"
            type="success"
            variant="tonal"
            class="mb-4"
            closable
          >
            Данные успешно сохранены!
          </VAlert>

          <!-- Error Alert -->
          <VAlert
            v-if="saveError"
            type="error"
            variant="tonal"
            class="mb-4"
            closable
            @click:close="saveError = null"
          >
            {{ saveError }}
          </VAlert>

          <VForm>
            <!-- Description -->
            <AppTextarea
              v-model="localSiteData.description"
              label="Описание проекта"
              placeholder="Современный жилой комплекс в центре города..."
              rows="3"
              class="mb-4"
            />

            <!-- Address -->
            <AppTextField
              v-model="localSiteData.address"
              label="Полный адрес"
              placeholder="г. Худжанд, ул. Исмоили Сомони, 10"
              class="mb-4"
            />

            <!-- Delivery Quarter -->
            <AppSelect
              v-model="localSiteData.delivery_quarter"
              label="Квартал сдачи"
              :items="quarterOptions"
              class="mb-4"
            />

            <!-- Price and Budget -->
            <VRow>
              <VCol cols="6">
                <AppTextField
                  v-model="localSiteData.price_from"
                  label="Цена от (TJS/м²)"
                  type="number"
                  placeholder="8500"
                />
              </VCol>
              <VCol cols="6">
                <AppTextField
                  v-model="localSiteData.budget"
                  label="Бюджет проекта (TJS)"
                  type="number"
                  placeholder="150000000"
                />
              </VCol>
            </VRow>

            <!-- Building Details -->
            <VRow>
              <VCol cols="6">
                <AppSelect
                  v-model="localSiteData.class_type"
                  label="Класс недвижимости"
                  :items="classTypes"
                />
              </VCol>
              <VCol cols="6">
                <AppSelect
                  v-model="localSiteData.building_type"
                  label="Тип здания"
                  :items="buildingTypes"
                />
              </VCol>
            </VRow>

            <!-- Technical Details -->
            <VRow>
              <VCol cols="6">
                <AppTextField
                  v-model="localSiteData.ceiling_height"
                  label="Высота потолков (м)"
                  type="number"
                  step="0.1"
                  placeholder="3.2"
                />
              </VCol>
              <VCol cols="6">
                <AppTextField
                  v-model="localSiteData.apartments_count"
                  label="Количество квартир"
                  type="number"
                  placeholder="120"
                />
              </VCol>
            </VRow>

            <!-- Project Dates -->
            <VRow>
              <VCol cols="6">
                <AppDateTimePicker
                  v-model="localSiteData.start_date"
                  label="Дата начала"
                  placeholder="YYYY-MM-DD"
                />
              </VCol>
              <VCol cols="6">
                <AppDateTimePicker
                  v-model="localSiteData.planned_end_date"
                  label="Плановая дата окончания"
                  placeholder="YYYY-MM-DD"
                />
              </VCol>
            </VRow>

            <!-- Coordinates -->
            <h6 class="text-h6 mb-3 mt-4">Координаты местоположения</h6>
            <VRow>
              <VCol cols="6">
                <AppTextField
                  v-model="localSiteData.location_coordinates.lat"
                  label="Широта"
                  type="number"
                  step="any"
                  placeholder="40.28"
                />
              </VCol>
              <VCol cols="6">
                <AppTextField
                  v-model="localSiteData.location_coordinates.lng"
                  label="Долгота"
                  type="number"
                  step="any"
                  placeholder="69.62"
                />
              </VCol>
            </VRow>

             <!-- City Selection -->
             <h6 class="text-h6 mb-3 mt-4">Местоположение</h6>
             <VRow>
               <VCol cols="12" md="6">
                 <AppSelect
                   v-model="localSiteData.city_id"
                   label="Город"
                   :items="cities"
                 />
               </VCol>
             </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
.v-progress-linear {
  border-radius: 8px;
}
</style>
