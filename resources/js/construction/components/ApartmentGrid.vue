<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import ApartmentCell from './ApartmentCell.vue'
import ApartmentModal from './ApartmentModal.vue'

const props = defineProps({
  projectId: {
    type: Number,
    required: true,
  },
  blocks: {
    type: Array,
    default: () => [],
  },
})

const loading = ref(false)
const selectedBlock = ref(null)
const selectedProperty = ref(null)
const showModal = ref(false)

// Get blocks list
const blocksList = computed(() => props.blocks)

// Get current block data
const currentBlockData = computed(() => {
  if (!selectedBlock.value) return null
  return props.blocks.find(b => b.id === selectedBlock.value)
})

// Watch for blocks prop changes and set initial selection
watch(() => props.blocks, (newBlocks) => {
  if (newBlocks && newBlocks.length > 0 && !selectedBlock.value) {
    selectedBlock.value = newBlocks[0].id
  }
}, { immediate: true })

// Load properties for specific block
const loadProperties = async (blockId = null) => {
  // Blocks are now passed from parent, no need to load them here
  // Just update selection
  if (blockId) {
    loading.value = true
    // Simulate a small delay for UX
    await new Promise(resolve => setTimeout(resolve, 300))
    selectedBlock.value = blockId
    loading.value = false
  }
}

// Handle apartment click
const handleApartmentClick = (property) => {
  selectedProperty.value = property
  showModal.value = true
}

// Handle modal close
const handleModalClose = () => {
  showModal.value = false
  selectedProperty.value = null
}

// Initialize
onMounted(() => {
  if (props.blocks && props.blocks.length > 0 && !selectedBlock.value) {
    selectedBlock.value = props.blocks[0].id
  }
})
</script>

<template>
  <div class="apartment-grid">
    <!-- Block Filter -->
    <div class="block-filter mb-6">
      <VSelect
        v-model="selectedBlock"
        :items="blocksList"
        item-title="name"
        item-value="id"
        label="Выберите блок"
        prepend-icon="tabler-building-skyscraper"
        @update:model-value="loadProperties"
        :disabled="loading"
        class="max-w-xs"
      />
    </div>

    <!-- Loading State -->
    <VProgressLinear
      v-if="loading"
      indeterminate
      class="mb-4"
    />

    <!-- Block Data -->
    <div v-if="currentBlockData && !loading" class="block-data">
      <!-- Block Header -->
      <div class="mb-6">
        <h4 class="text-h4 mb-2">{{ currentBlockData.name }}</h4>
        
        <!-- Statistics -->
        <div class="d-flex gap-4 flex-wrap">
          <VChip
            color="success"
            variant="tonal"
            prepend-icon="tabler-check-circle"
          >
            Доступно: {{ currentBlockData.statistics.available }}
          </VChip>
          
          <VChip
            color="warning"
            variant="tonal"
            prepend-icon="tabler-alert-circle"
          >
            Забронировано: {{ currentBlockData.statistics.reserved }}
          </VChip>
          
          <VChip
            color="error"
            variant="tonal"
            prepend-icon="tabler-x-circle"
          >
            Продано: {{ currentBlockData.statistics.sold }}
          </VChip>
          
          <VChip
            color="info"
            variant="tonal"
            prepend-icon="tabler-building"
          >
            Всего: {{ currentBlockData.statistics.total }}
          </VChip>
        </div>
      </div>

      <!-- Floors Grid -->
      <div v-if="currentBlockData.floors.length > 0" class="floors-container">
        <!-- Header Row -->
        <div class="floor-row header-row">
          <div class="floor-label">
            <span class="floor-header-text">Этаж</span>
          </div>
          <div class="apartments-row-header">
            <span class="apartments-header-text">Квартиры</span>
          </div>
        </div>

        <!-- Divider -->
        <VDivider />

        <!-- Floors -->
        <div
          v-for="(floorGroup, index) in currentBlockData.floors"
          :key="`floor-${floorGroup.floor}`"
          class="floor-row-wrapper"
        >
          <div class="floor-row">
            <!-- Floor Number (Left Side) -->
            <div class="floor-label">
              <span class="floor-number">
                {{ floorGroup.floor || 'B' }}
              </span>
            </div>

            <!-- Apartments Row -->
            <div class="apartments-row">
              <div
                v-for="apartment in floorGroup.apartments"
                :key="`apt-${apartment.id}`"
                class="apartment-wrapper"
              >
                <ApartmentCell
                  :apartment="apartment"
                  @click="handleApartmentClick(apartment)"
                />
              </div>
            </div>
          </div>

          <!-- Divider between floors (except last) -->
          <VDivider v-if="index < currentBlockData.floors.length - 1" class="mt-3" />
        </div>
      </div>
    </div>

    <!-- Loading Skeleton -->
    <div v-else-if="loading" class="block-data">
      <!-- Block Header Skeleton -->
      <div class="mb-6">
        <VSkeletonLoader type="heading" class="mb-4" />
        <div class="d-flex gap-4 flex-wrap mb-6">
          <VSkeletonLoader type="chip" width="150" />
          <VSkeletonLoader type="chip" width="150" />
          <VSkeletonLoader type="chip" width="150" />
          <VSkeletonLoader type="chip" width="150" />
        </div>
      </div>

      <!-- Floors Skeleton -->
      <div class="mb-6">
        <VSkeletonLoader type="text" class="mb-4" width="120" />
        <div class="d-flex gap-3 flex-wrap">
          <VSkeletonLoader type="card" width="140" height="160" />
          <VSkeletonLoader type="card" width="140" height="160" />
          <VSkeletonLoader type="card" width="140" height="160" />
          <VSkeletonLoader type="card" width="140" height="160" />
          <VSkeletonLoader type="card" width="140" height="160" />
        </div>
      </div>

      <div class="mb-6">
        <VSkeletonLoader type="text" class="mb-4" width="120" />
        <div class="d-flex gap-3 flex-wrap">
          <VSkeletonLoader type="card" width="140" height="160" />
          <VSkeletonLoader type="card" width="140" height="160" />
          <VSkeletonLoader type="card" width="140" height="160" />
          <VSkeletonLoader type="card" width="140" height="160" />
          <VSkeletonLoader type="card" width="140" height="160" />
        </div>
      </div>
    </div>

    <!-- No Data -->
    <VCard v-else class="text-center pa-8">
      <VCardText>
        <p class="text-body-1 text-medium-emphasis mb-4">
          Нет данных о квартирах для выбранного блока
        </p>
        <VBtn
          color="primary"
          prepend-icon="tabler-reload"
          @click="loadProperties"
        >
          Обновить
        </VBtn>
      </VCardText>
    </VCard>

    <!-- Apartment Modal -->
    <ApartmentModal
      v-model="showModal"
      :property="selectedProperty"
      :project-id="projectId"
      @close="handleModalClose"
    />
  </div>
</template>

<style lang="scss" scoped>
.apartment-grid {
  padding: 0;
}

.block-filter {
  :deep(.v-select) {
    max-width: 300px;
  }
}

.block-data {
  // Floors container - vertical stack
  .floors-container {
    display: flex;
    flex-direction: column;
    gap: 0;
  }

  // Header row
  .header-row {
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    align-items: center;
    
    .floor-header-text {
      font-size: 0.875rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: rgba(var(--v-theme-on-background), 0.6);
      text-align: center;
    }
    
    .apartments-row-header {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      
      .apartments-header-text {
        font-size: 0.875rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: rgba(var(--v-theme-on-background), 0.6);
      }
    }
  }

  // Floor row wrapper (with divider)
  .floor-row-wrapper {
    display: flex;
    flex-direction: column;
    padding: 1rem 0;
  }

  // Floor row - horizontal layout
  .floor-row {
    display: flex;
    gap: 1rem;
    align-items: center;
    justify-content: flex-start;
  }

  // Floor label (left side)
  .floor-label {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 60px;
    height: auto;
    
    .floor-number {
      font-size: 1.25rem;
      font-weight: 700;
      color: rgb(var(--v-theme-primary));
      line-height: 1;
      text-align: center;
      min-width: 50px;
    }
  }

  // Apartments row - horizontal scroll friendly
  .apartments-row {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 0.75rem;
    flex: 1;
    width: 100%;
    place-items: center;
    
    @media (max-width: 1024px) {
      grid-template-columns: repeat(auto-fill, minmax(90px, 1fr));
      gap: 0.6rem;
    }
    
    @media (max-width: 768px) {
      grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
      gap: 0.5rem;
    }
    
    @media (max-width: 480px) {
      grid-template-columns: repeat(auto-fill, minmax(70px, 1fr));
      gap: 0.4rem;
    }
  }

  // Apartment wrapper
  .apartment-wrapper {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 100%;
    min-height: 100px;
  }
}

// Responsive adjustments
@media (max-width: 640px) {
  .block-data {
    .floor-row {
      gap: 0.75rem;
    }
    
    .floor-label {
      min-width: 50px;
      
      .floor-number {
        font-size: 1rem;
      }
    }
  }
}
</style>



