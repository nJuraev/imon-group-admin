<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useApiClient } from '@/composables/useApi'

const route = useRoute()
const router = useRouter()
const { apiGet, apiPut, apiPost, apiDelete } = useApiClient()

const projectId = computed(() => parseInt(route.params.projectId))
const propertyId = computed(() => parseInt(route.params.propertyId))

const loading = ref(false)
const saving = ref(false)
const property = ref(null)
const apartmentDetail = ref(null)
const client = ref(null)

// Form data
const form = ref({
  area: 0,
  floor: null,
  price_per_sqm: 0,
  status: 'available',
  room_count: 1,
  apartment_number: '',
  has_balcony: false,
  view_type: null,
  finishing_status: null,
  entrance_number: null,
  ceiling_height: null,
})

// Media
const layoutFiles = ref([])
const designFiles = ref([])
const uploadingLayout = ref(false)
const uploadingDesign = ref(false)

// Load property data
const loadProperty = async () => {
  loading.value = true
  try {
    const url = `/admin/projects/${projectId.value}/properties/${propertyId.value}`
    const result = await apiGet(url)
    
    if (result?.data) {
      property.value = result.data
      apartmentDetail.value = result.data.propertyable
      client.value = result.data.client
      
      // Fill form
      form.value = {
        area: property.value.area,
        floor: property.value.floor,
        price_per_sqm: property.value.pricePerSqm,
        status: property.value.status,
        room_count: apartmentDetail.value?.roomCount || 1,
        apartment_number: apartmentDetail.value?.apartmentNumber || '',
        has_balcony: apartmentDetail.value?.hasBalcony || false,
        view_type: apartmentDetail.value?.viewType || null,
        finishing_status: apartmentDetail.value?.finishingStatus || null,
        entrance_number: apartmentDetail.value?.entranceNumber || null,
        ceiling_height: apartmentDetail.value?.ceilingHeight || null,
      }
      
      // Load media
      await loadMedia()
    }
  } catch (error) {
    console.error('Error loading property:', error)
  } finally {
    loading.value = false
  }
}

// Load media files
const loadMedia = async () => {
  try {
    const url = `/admin/projects/${projectId.value}/properties/${propertyId.value}/media`
    const result = await apiGet(url)
    
    if (result?.data) {
      layoutFiles.value = result.data.layout || []
      designFiles.value = result.data.design || []
    }
  } catch (error) {
    console.error('Error loading media:', error)
  }
}

// Save changes
const saveChanges = async () => {
  saving.value = true
  try {
    const url = `/admin/projects/${projectId.value}/properties/${propertyId.value}`
    await apiPut(url, form.value)
    
    router.push({
      name: 'project-view-id',
      params: { id: projectId.value }
    })
  } catch (error) {
    console.error('Error saving property:', error)
  } finally {
    saving.value = false
  }
}

// Media collection constants (matching backend Property model)
const MEDIA_COLLECTION_LAYOUT = 'layout'
const MEDIA_COLLECTION_INTERIOR_PHOTO = 'interior_photo'

// Upload layout
const handleLayoutUpload = async (event) => {
  const files = event.target.files
  if (!files || !files.length) return
  
  uploadingLayout.value = true
  try {
    const formData = new FormData()
    formData.append('layout', files[0])
    formData.append('collection', MEDIA_COLLECTION_LAYOUT)
    
    const url = `/admin/projects/${projectId.value}/properties/${propertyId.value}/media`
    
    // Use apiRequest for FormData
    const { apiRequest } = useApiClient()
    await apiRequest(url, {
      method: 'POST',
      body: formData,
    })
    
    await loadMedia()
  } catch (error) {
    console.error('Error uploading layout:', error)
  } finally {
    uploadingLayout.value = false
  }
}

// Upload design images
const handleDesignUpload = async (event) => {
  const files = event.target.files
  if (!files || !files.length) return
  
  uploadingDesign.value = true
  try {
    const formData = new FormData()
    Array.from(files).forEach(file => {
      formData.append('interior_photos[]', file)
    })
    formData.append('collection', MEDIA_COLLECTION_INTERIOR_PHOTO)
    
    const url = `/admin/projects/${projectId.value}/properties/${propertyId.value}/media`
    
    // Use apiRequest for FormData
    const { apiRequest } = useApiClient()
    await apiRequest(url, {
      method: 'POST',
      body: formData,
    })
    
    await loadMedia()
  } catch (error) {
    console.error('Error uploading design images:', error)
  } finally {
    uploadingDesign.value = false
  }
}

// Delete media
const deleteMedia = async (mediaId, collection) => {
  try {
    const url = `/admin/projects/${projectId.value}/properties/${propertyId.value}/media/${mediaId}`
    await apiDelete(url)
    
    if (collection === 'layout') {
      layoutFiles.value = layoutFiles.value.filter(f => f.id !== mediaId)
    } else {
      designFiles.value = designFiles.value.filter(f => f.id !== mediaId)
    }
  } catch (error) {
    console.error('Error deleting media:', error)
  }
}

// Status options
const statusOptions = [
  { value: 'available', title: 'Доступна', color: 'success' },
  { value: 'reserved', title: 'Зарезервирована', color: 'warning' },
  { value: 'sold', title: 'Продана', color: 'error' },
]

// View type options
const viewTypeOptions = [
  { value: 'street', title: 'На улицу' },
  { value: 'park', title: 'На парк' },
  { value: 'courtyard', title: 'Во двор' },
  { value: 'lake', title: 'На озеро' },
  { value: 'river', title: 'На реку' },
]

// Finishing status options
const finishingOptions = [
  { value: 'rough', title: 'Черновая отделка' },
  { value: 'basic', title: 'Стандартная отделка' },
  { value: 'premium', title: 'Премиум отделка' },
  { value: 'luxury', title: 'Люкс отделка' },
]

// Computed
const totalPrice = computed(() => {
  return form.value.area * form.value.price_per_sqm
})

const isReservedOrSold = computed(() => {
  return ['reserved', 'sold'].includes(form.value.status)
})

const currentStatusColor = computed(() => {
  return statusOptions.find(s => s.value === form.value.status)?.color || 'secondary'
})

const currentStatusTitle = computed(() => {
  return statusOptions.find(s => s.value === form.value.status)?.title || form.value.status
})

onMounted(() => {
  loadProperty()
})
</script>

<template>
  <div class="apartment-edit-page">
    <!-- Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h2 class="text-h4 mb-2">
          Редактирование квартиры
        </h2>
        <VBreadcrumbs
          :items="[
            { title: 'Проекты', to: '/projects' },
            { title: property?.projectName || 'Проект', to: `/project/view/${projectId}` },
            { title: 'Редактирование квартиры' },
          ]"
          density="compact"
        />
      </div>
      <div class="d-flex gap-3">
        <VBtn
          variant="outlined"
          :to="`/project/view/${projectId}`"
        >
          Отмена
        </VBtn>
        <VBtn
          color="primary"
          :loading="saving"
          @click="saveChanges"
        >
          Сохранить
        </VBtn>
      </div>
    </div>

    <VRow v-if="loading">
      <VCol cols="12">
        <VCard>
          <VCardText class="d-flex align-center justify-center pa-12">
            <VProgressCircular indeterminate size="64" />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <VRow v-else>
      <!-- Main Info Card -->
      <VCol cols="12">
        <VCard>
          <VCardTitle class="d-flex align-center justify-space-between">
            <span>Основная информация</span>
            <VChip
              :color="currentStatusColor"
              variant="tonal"
            >
              {{ currentStatusTitle }}
            </VChip>
          </VCardTitle>
          
          <VCardText>
            <!-- Client Info (if reserved or sold) -->
            <VAlert
              v-if="isReservedOrSold && client"
              type="info"
              variant="tonal"
              class="mb-6"
            >
              <div class="d-flex align-center gap-3">
                <VAvatar color="primary" size="48">
                  <VIcon icon="tabler-user" />
                </VAvatar>
                <div>
                  <div class="text-subtitle-1 font-weight-medium">
                    {{ client.fullName }}
                  </div>
                  <div class="text-body-2 text-medium-emphasis">
                    {{ client.phone }} • {{ client.email }}
                  </div>
                </div>
              </div>
            </VAlert>

            <VRow>
              <!-- Property Info -->
              <VCol cols="12" md="6">
                <VTextField
                  v-model="form.apartment_number"
                  label="Номер квартиры"
                  placeholder="Например: 42"
                />
              </VCol>

              <VCol cols="12" md="6">
                <VSelect
                  v-model.number="form.room_count"
                  label="Количество комнат"
                  :items="[1, 2, 3, 4, 5]"
                />
              </VCol>

              <VCol cols="12" md="6">
                <VTextField
                  v-model.number="form.area"
                  label="Площадь (кв.м)"
                  type="number"
                  step="0.01"
                />
              </VCol>

              <VCol cols="12" md="6">
                <VTextField
                  v-model.number="form.floor"
                  label="Этаж"
                  type="number"
                />
              </VCol>

              <VCol cols="12" md="6">
                <VTextField
                  v-model.number="form.price_per_sqm"
                  label="Цена за кв.м (₽)"
                  type="number"
                  step="0.01"
                />
              </VCol>

              <VCol cols="12" md="6">
                <VTextField
                  :model-value="totalPrice.toLocaleString('ru-RU')"
                  label="Общая стоимость (₽)"
                  readonly
                  suffix="₽"
                />
              </VCol>

              <VCol cols="12" md="6">
                <VSelect
                  v-model="form.status"
                  label="Статус"
                  :items="statusOptions"
                  item-title="title"
                  item-value="value"
                />
              </VCol>

              <VCol cols="12" md="6">
                <VTextField
                  v-model.number="form.entrance_number"
                  label="Номер подъезда"
                  type="number"
                />
              </VCol>

              <!-- Additional Details -->
              <VCol cols="12" md="6">
                <VSelect
                  v-model="form.view_type"
                  label="Вид из окна"
                  :items="viewTypeOptions"
                  item-title="title"
                  item-value="value"
                  clearable
                />
              </VCol>

              <VCol cols="12" md="6">
                <VSelect
                  v-model="form.finishing_status"
                  label="Тип отделки"
                  :items="finishingOptions"
                  item-title="title"
                  item-value="value"
                  clearable
                />
              </VCol>

              <VCol cols="12" md="6">
                <VTextField
                  v-model.number="form.ceiling_height"
                  label="Высота потолка (м)"
                  type="number"
                  step="0.1"
                />
              </VCol>

              <VCol cols="12" md="6">
                <VCheckbox
                  v-model="form.has_balcony"
                  label="Наличие балкона"
                />
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Layout/Plan Card -->
      <VCol cols="12" md="6">
        <VCard>
          <VCardTitle>План/Макет квартиры</VCardTitle>
          <VCardText>
            <!-- Upload Area -->
            <VFileInput
              label="Загрузить план"
              accept="image/*"
              prepend-icon="tabler-upload"
              :loading="uploadingLayout"
              @change="handleLayoutUpload"
            />

            <!-- Current Layout -->
            <div v-if="layoutFiles.length" class="mt-4">
              <div class="text-subtitle-2 mb-2">Текущий план:</div>
              <div
                v-for="file in layoutFiles"
                :key="file.id"
                class="media-item"
              >
                <VImg
                  :src="file.url"
                  aspect-ratio="1"
                  cover
                  class="rounded"
                />
                <VBtn
                  icon="tabler-trash"
                  size="small"
                  color="error"
                  variant="text"
                  class="delete-btn"
                  @click="deleteMedia(file.id, 'layout')"
                />
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Design Images Card -->
      <VCol cols="12" md="6">
        <VCard>
          <VCardTitle>Изображения дизайна</VCardTitle>
          <VCardText>
            <!-- Upload Area -->
            <VFileInput
              label="Загрузить изображения"
              accept="image/*"
              multiple
              prepend-icon="tabler-upload"
              :loading="uploadingDesign"
              @change="handleDesignUpload"
            />

            <!-- Current Images -->
            <div v-if="designFiles.length" class="mt-4">
              <div class="text-subtitle-2 mb-2">
                Загруженные изображения ({{ designFiles.length }}):
              </div>
              <div class="design-grid">
                <div
                  v-for="file in designFiles"
                  :key="file.id"
                  class="media-item"
                >
                  <VImg
                    :src="file.url"
                    aspect-ratio="1"
                    cover
                    class="rounded"
                  />
                  <VBtn
                    icon="tabler-trash"
                    size="small"
                    color="error"
                    variant="text"
                    class="delete-btn"
                    @click="deleteMedia(file.id, 'design')"
                  />
                </div>
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>
</template>

<style lang="scss" scoped>
.apartment-edit-page {
  padding: 1.5rem;
}

.media-item {
  position: relative;
  
  .delete-btn {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(255, 255, 255, 0.9);
  }
}

.design-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 1rem;
}
</style>

