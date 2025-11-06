<script setup>
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { useApiClient } from '@/composables/useApi'

const props = defineProps({
  modelValue: {
    type: Boolean,
    default: false,
  },
  property: {
    type: Object,
    default: null,
  },
  projectId: {
    type: Number,
    required: true,
  },
})

const emit = defineEmits(['update:modelValue', 'close', 'edit'])

const router = useRouter()

const loading = ref(false)
const propertyDetails = ref(null)
const { apiGet } = useApiClient()

// Computed properties
const isOpen = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

// Load full property details
const loadPropertyDetails = async () => {
  if (!props.property?.id) return

  loading.value = true
  try {
    const url = `/admin/projects/${props.projectId}/properties/${props.property.id}`
    console.log('🔍 Loading property details from:', url)
    console.log('🔍 Property ID:', props.property.id)
    console.log('🔍 Project ID:', props.projectId)
    
    const result = await apiGet(url)
    
    console.log('✅ Property details response:', result)
    
    // Handle response that might have { success, data } or just be the data directly
    if (result?.success && result.data) {
      propertyDetails.value = result.data
      console.log('✅ Property details loaded:', propertyDetails.value)
    } else if (result && result.success === false) {
      console.error('❌ API returned error:', result.message)
      propertyDetails.value = null
    } else if (result) {
      // If API returns data directly without success wrapper
      propertyDetails.value = result
      console.log('✅ Property details loaded (direct):', propertyDetails.value)
    } else {
      console.error('❌ No data received from API')
      propertyDetails.value = null
    }
  } catch (error) {
    console.error('❌ Error loading property details:', error)
    propertyDetails.value = null
  } finally {
    loading.value = false
  }
}

// Handle edit button click
const handleEdit = () => {
  if (propertyDetails.value?.id) {
    router.push({
      name: 'apartment-edit',
      params: {
        projectId: props.projectId,
        propertyId: propertyDetails.value.id
      }
    })
  }
}

// Handle modal close
const handleClose = () => {
  emit('update:modelValue', false)
  emit('close')
  propertyDetails.value = null
}

// Watch for modal open/close and property changes
watch(
  () => ({ isOpen: isOpen.value, property: props.property }),
  ({ isOpen: open, property }) => {
    if (open && property?.id) {
      loadPropertyDetails()
    } else {
      propertyDetails.value = null
    }
  },
  { deep: true }
)
</script>

<template>
  <VDialog
    v-model="isOpen"
    max-width="700px"
    @update:model-value="handleClose"
  >
    <VCard v-if="propertyDetails" class="apartment-modal">
      <!-- Header with Close Button -->
      <div class="modal-header-compact">
        <div>
          <h3 class="text-h5 mb-1">
            {{ propertyDetails.roomCountLabel || `Квартира ${propertyDetails.apartmentNumber}` }}
          </h3>
          <span class="text-body-2 text-medium-emphasis">
            {{ propertyDetails.blockName }} • {{ propertyDetails.floor }} этаж
          </span>
        </div>
        <VBtn
          icon
          variant="plain"
          size="small"
          @click="handleClose"
        >
          <VIcon icon="tabler-x" />
        </VBtn>
      </div>

      <!-- Photo Section -->
      <div class="photo-section">
        <VImg
          v-if="propertyDetails.layoutUrl"
          :src="propertyDetails.layoutUrl"
          aspect-ratio="1.5"
          cover
          class="layout-image"
        />
        <div v-else class="photo-placeholder">
          <VIcon icon="tabler-photo" size="64" />
          <p class="text-body-2 mt-2">Фото планировки</p>
        </div>
      </div>

      <!-- Main Content -->
      <VCardText class="pa-6">
        <!-- Status Badge -->
        <div class="mb-4">
          <VChip
            :color="propertyDetails.statusColor || 'secondary'"
            variant="tonal"
            size="large"
          >
            <VIcon
              :icon="getStatusIcon(propertyDetails.status)"
              start
              size="20"
            />
            {{ propertyDetails.statusLabel }}
          </VChip>
        </div>

        <!-- Main Info Grid - Compact -->
        <div class="info-grid mb-6">
          <div class="info-item">
            <div class="label">Площадь</div>
            <div class="value">{{ propertyDetails.area.toFixed(2) }} кв.м</div>
          </div>

          <div class="info-item">
            <div class="label">Цена</div>
            <div class="value">{{ formatPrice(propertyDetails.price) }}</div>
          </div>

          <div class="info-item">
            <div class="label">Цена за кв.м</div>
            <div class="value">{{ formatPrice(propertyDetails.pricePerSqm) }}</div>
          </div>

          <div v-if="propertyDetails.roomCount" class="info-item">
            <div class="label">Комнаты</div>
            <div class="value">{{ propertyDetails.roomCount }}</div>
          </div>
        </div>

        <!-- Additional Info - Compact List -->
        <div class="additional-info">
          <div v-if="propertyDetails.hasBalcony !== null" class="info-row">
            <span class="label">Балкон:</span>
            <span class="value">
              <VIcon
                :icon="propertyDetails.hasBalcony ? 'tabler-check' : 'tabler-x'"
                :color="propertyDetails.hasBalcony ? 'success' : 'error'"
                size="20"
              />
            </span>
          </div>

          <div v-if="propertyDetails.viewType" class="info-row">
            <span class="label">Вид:</span>
            <span class="value">{{ formatViewType(propertyDetails.viewType) }}</span>
          </div>

          <div v-if="propertyDetails.finishingStatus" class="info-row">
            <span class="label">Отделка:</span>
            <span class="value">{{ formatFinishingStatus(propertyDetails.finishingStatus) }}</span>
          </div>

          <div v-if="propertyDetails.ceilingHeight" class="info-row">
            <span class="label">Высота потолка:</span>
            <span class="value">{{ propertyDetails.ceilingHeight }} м</span>
          </div>
        </div>
      </VCardText>

      <!-- Footer Actions -->
      <VCardActions class="pa-6 pt-0">
        <VSpacer />
        <VBtn
          color="secondary"
          variant="outlined"
          @click="handleClose"
        >
          Закрыть
        </VBtn>
        <VBtn
          color="primary"
          prepend-icon="tabler-pencil"
          @click="handleEdit"
          :loading="loading"
        >
          Редактировать
        </VBtn>
      </VCardActions>
    </VCard>

    <!-- Loading state -->
    <VCard v-else class="d-flex align-center justify-center pa-8" style="min-height: 400px">
      <VProgressCircular indeterminate size="64" />
    </VCard>
  </VDialog>
</template>

<script>
export default {
  methods: {
    getStatusIcon() {
      const iconMap = {
        available: 'tabler-check-circle',
        reserved: 'tabler-alert-circle',
        sold: 'tabler-lock',
      }
      return iconMap[arguments[0]] || 'tabler-help-circle'
    },
    formatPrice(price) {
      return new Intl.NumberFormat('ru-RU', {
        style: 'currency',
        currency: 'RUB',
        minimumFractionDigits: 0,
      }).format(price)
    },
    formatViewType(type) {
      const viewTypeMap = {
        street: 'На улицу',
        park: 'На парк',
        courtyard: 'Во двор',
        lake: 'На озеро',
        river: 'На реку',
      }
      return viewTypeMap[type] || type
    },
    formatFinishingStatus(status) {
      const finishingMap = {
        rough: 'Черновая отделка',
        basic: 'Стандартная отделка',
        premium: 'Премиум отделка',
        luxury: 'Люкс отделка',
      }
      return finishingMap[status] || status
    },
  },
}
</script>

<style lang="scss" scoped>
.apartment-modal {
  display: flex;
  flex-direction: column;
  
  :deep(.v-card__text) {
    flex: 1;
  }
}

// Compact header
.modal-header-compact {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.5rem 1.5rem 1rem;
  border-bottom: 1px solid rgba(var(--v-theme-on-background), 0.12);
  
  h3 {
    margin: 0;
    font-weight: 600;
    color: rgb(var(--v-theme-on-background));
  }
}

// Photo section
.photo-section {
  background: linear-gradient(135deg, rgba(var(--v-theme-primary), 0.1) 0%, rgba(var(--v-theme-primary), 0.05) 100%);
  min-height: 200px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-bottom: 1px solid rgba(var(--v-theme-on-background), 0.12);
  
  .photo-placeholder {
    text-align: center;
    color: rgba(var(--v-theme-on-background), 0.5);
    
    p {
      margin: 0;
    }
  }
}

// Info grid - 2 columns, compact
.info-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1.25rem;
  
  @media (max-width: 480px) {
    grid-template-columns: 1fr;
    gap: 1rem;
  }
}

.info-item {
  .label {
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: rgba(var(--v-theme-on-background), 0.6);
    margin-bottom: 0.5rem;
    display: block;
  }

  .value {
    font-size: 1.1rem;
    font-weight: 600;
    color: rgb(var(--v-theme-on-background));
  }
}

// Additional info - compact list
.additional-info {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.info-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.65rem 0;
  border-bottom: 1px solid rgba(var(--v-theme-on-background), 0.08);
  
  &:last-child {
    border-bottom: none;
  }
  
  .label {
    font-size: 0.9rem;
    font-weight: 500;
    color: rgba(var(--v-theme-on-background), 0.7);
  }

  .value {
    font-weight: 500;
    color: rgb(var(--v-theme-on-background));
    text-align: right;
  }
}

// Loading skeleton
:deep(.v-card__text) {
  display: flex;
  flex-direction: column;
}

@media (max-width: 600px) {
  .apartment-modal {
    max-width: calc(100vw - 32px);
  }
  
  .modal-header-compact {
    padding: 1rem 1rem 0.75rem;
    gap: 0.5rem;
    
    h3 {
      font-size: 1.1rem;
    }
  }
  
  .photo-section {
    min-height: 150px;
  }
}
</style>

