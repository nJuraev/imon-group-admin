<script setup>
import { ref, computed } from 'vue'
import { onMounted } from 'vue'
import ApartmentGrid from '../../construction/components/ApartmentGrid.vue'
import ClientsList from '../../construction/components/ClientsList.vue'
import ProjectInstallmentPlans from '../components/ProjectInstallmentPlans.vue'
import { useApiClient } from '@/composables/useApi'

const route = useRoute('project-view-id')
const projectId = route.params.id

// Loading states
const isLoading = ref(true)
const projectData = ref(null)
const blocks = ref([])

// API client
const { apiGet } = useApiClient()

// Load project data
const loadProject = async () => {
  try {
    const result = await apiGet(`/admin/projects/${projectId}`)
    if (result) {
      projectData.value = result
    }
  } catch (error) {
    console.error('Error loading project:', error)
    projectData.value = null
  }
}

// Load blocks/sections data
const loadBlocks = async () => {
  try {
    // Use the correct endpoint that returns blocks with properties grouped by floors
    const result = await apiGet(`/admin/projects/${projectId}/properties`)
    
    console.log('Blocks loaded:', result) // Debug log
    
    if (result?.success && result.data) {
      blocks.value = result.data
      console.log('Blocks set:', blocks.value) // Debug log
    } else if (result?.data && Array.isArray(result.data)) {
      // If the API returns data directly without success wrapper
      blocks.value = result.data
      console.log('Blocks set (direct):', blocks.value) // Debug log
    }
  } catch (error) {
    console.error('Error loading blocks:', error)
    blocks.value = []
  }
}

// Initialize data loading
onMounted(async () => {
  try {
    await loadProject()
    await loadBlocks()
  } finally {
    isLoading.value = false
  }
})

// Tab management
const activeTab = ref('apartments')

// Project status variant resolver (синхронизировано с ProjectStatus enum)
const resolveProjectStatusVariantAndIcon = status => {
  if (status === 'В работе')
    return {
      variant: 'warning',
      icon: 'tabler-tools',
      color: 'warning'
    }
  if (status === 'Завершен')
    return {
      variant: 'success', 
      icon: 'tabler-check',
      color: 'success'
    }
  if (status === 'Планирование')
    return {
      variant: 'info',
      icon: 'tabler-calendar',
      color: 'info'
    }
  if (status === 'Приостановлен')
    return {
      variant: 'error',
      icon: 'tabler-pause', 
      color: 'error'
    }
  if (status === 'Отменен')
    return {
      variant: 'secondary',
      icon: 'tabler-x',
      color: 'secondary'
    }
  
  return {
    variant: 'secondary',
    icon: 'tabler-help',
    color: 'secondary'
  }
}

// Progress calculation
const projectProgress = computed(() => {
  if (!projectData.value) return 0
  
  const status = projectData.value.status
  switch (status) {
    case 'Планирование': return 10
    case 'В работе': return 60
    case 'Приостановлен': return 40
    case 'Завершен': return 100
    case 'Отменен': return 0
    default: return 0
  }
})

const progressColor = computed(() => {
  const progress = projectProgress.value
  if (progress >= 100) return 'success'
  if (progress >= 75) return 'info'
  if (progress >= 50) return 'warning'
  return 'error'
})
</script>

<template>
  <section v-if="projectData">
    <!-- Top Row: Detail Card + Budget + Developer -->
    <VRow class="mb-6">
      <!-- Left: Project Details Card -->
      <VCol cols="12" md="7" lg="8">
        <VCard>
          <VCardText>
            <div class="d-flex align-center justify-space-between flex-wrap mb-6">
              <div>
                <div class="d-flex align-center gap-3 mb-2">
                  <VAvatar
                    size="48"
                    :color="resolveProjectStatusVariantAndIcon(projectData.status).color"
                    variant="tonal"
                  >
                    <VIcon
                      :icon="'tabler-building-skyscraper'"
                      size="28"
                    />
                  </VAvatar>
                  <div>
                    <h4 class="text-h4 mb-1">
                      {{ projectData.name }}
                    </h4>
                    <span class="text-body-1 text-medium-emphasis">
                      ID проекта: #{{ projectData.id }}
                    </span>
                  </div>
                </div>
                
                <VChip
                  :color="resolveProjectStatusVariantAndIcon(projectData.status).color"
                  variant="tonal"
                  size="small"
                  class="mb-4"
                >
                  <VIcon
                    :icon="resolveProjectStatusVariantAndIcon(projectData.status).icon"
                    size="16"
                    start
                  />
                  {{ projectData.status }}
                </VChip>
              </div>

              <div class="text-end">
                <VBtn
                  color="primary"
                  variant="elevated"
                  prepend-icon="tabler-pencil"
                  :to="{ name: 'project-edit-id', params: { id: projectData.id } }"
                >
                  Редактировать
                </VBtn>
              </div>
            </div>

            <!-- Project Progress -->
            <div class="mb-6">
              <div class="d-flex align-center justify-space-between mb-2">
                <h6 class="text-h6">Прогресс проекта</h6>
                <span class="text-body-2">{{ projectProgress }}%</span>
              </div>
              <VProgressLinear
                :model-value="projectProgress"
                :color="progressColor"
                height="8"
                rounded
              />
            </div>

            <!-- Project Info Grid -->
            <VRow>
              <VCol cols="12" sm="6">
                <div class="mb-4">
                  <h6 class="text-h6 mb-2">Описание проекта</h6>
                  <p class="text-body-2 text-medium-emphasis">
                    {{ projectData.description || 'Описание не указано' }}
                  </p>
                </div>
              </VCol>
              
              <VCol cols="12" sm="6">
                <div class="mb-4">
                  <h6 class="text-h6 mb-2">Тип проекта</h6>
                  <VChip
                    color="primary"
                    variant="outlined"
                    size="small"
                  >
                    {{ projectData.type || 'Не указан' }}
                  </VChip>
                </div>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Right: Budget and Developer Info -->
      <VCol cols="12" md="5" lg="4">
        <!-- Budget Info -->
        <VCard class="mb-4">
          <VCardText>
            <h6 class="text-h6 mb-4">
              <VIcon icon="tabler-info-circle" class="me-2" />
              Бюджет
            </h6>

            <div class="text-body-2">
              <div class="d-flex justify-space-between mb-2">
                <span class="text-medium-emphasis">Сумма:</span>
                <span class="font-weight-medium">{{ projectData.budget }}</span>
              </div>
              
              <div class="d-flex justify-space-between mb-2">
                <span class="text-medium-emphasis">Квартал сдачи:</span>
                <VChip
                  color="primary"
                  variant="tonal"
                  size="x-small"
                >
                  {{ projectData.deliveryQuarter }}
                </VChip>
              </div>

              <div class="d-flex justify-space-between mb-2">
                <span class="text-medium-emphasis">Дата создания:</span>
                <span>{{ projectData.createdDate }}</span>
              </div>

              <div class="d-flex justify-space-between">
                <span class="text-medium-emphasis">Обновлено:</span>
                <span>{{ projectData.updatedDate }}</span>
              </div>
            </div>
          </VCardText>
        </VCard>

        <!-- Developer Info -->
        <VCard>
          <VCardText>
            <h6 class="text-h6 mb-4">
              <VIcon icon="tabler-building" class="me-2" />
              Застройщик
            </h6>

            <div class="d-flex align-center">
              <VAvatar
                size="48"
                color="primary"
                variant="tonal"
                class="me-3"
              >
                <span>{{ avatarText(projectData.developer || 'ImonGroup') }}</span>
              </VAvatar>
              <div>
                <h6 class="text-h6 mb-1">{{ projectData.developer || 'ImonGroup' }}</h6>
                <span class="text-body-2 text-medium-emphasis">
                  Застройщик
                </span>
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- Bottom Row: Apartments (Full Width) -->
    <VCard>
      <!-- Tab Headers -->
      <VTabs
        v-model="activeTab"
        class="v-tabs-pill"
      >
        <VTab
          value="apartments"
          prepend-icon="tabler-layout-grid"
        >
          Квартиры
        </VTab>
        <VTab
          value="clients"
          prepend-icon="tabler-users"
        >
          Клиенты
        </VTab>
        <VTab
          value="timeline"
          prepend-icon="tabler-timeline"
        >
          Временная шкала
        </VTab>
        <VTab
          value="description"
          prepend-icon="tabler-file-text"
        >
          Описание
        </VTab>
        <VTab
          value="installment-plans"
          prepend-icon="tabler-calendar-dollar"
        >
          Условия рассрочки
        </VTab>
      </VTabs>

      <!-- Tab Content -->
      <VWindow
        v-model="activeTab"
        class="mt-6"
      >
        <!-- Apartments Tab -->
        <VWindowItem value="apartments">
          <VCardText class="pa-6">
            <ApartmentGrid :project-id="projectData.id" :blocks="blocks" />
          </VCardText>
        </VWindowItem>

        <!-- Clients Tab -->
        <VWindowItem value="clients">
          <VCardText class="pa-6">
            <ClientsList :project-id="projectData.id" />
          </VCardText>
        </VWindowItem>

        <!-- Timeline Tab -->
        <VWindowItem value="timeline">
          <VCardText>
            <h5 class="text-h5 mb-4">
              <VIcon icon="tabler-timeline" class="me-2" />
              Временная шкала проекта
            </h5>
            
            <VTimeline
              side="end"
              align="start" 
              truncate-line="start"
              density="compact"
            >
              <VTimelineItem
                :dot-color="projectData.startDate ? 'success' : 'warning'"
                size="small"
              >
                <div class="d-flex align-center justify-space-between">
                  <div>
                    <h6 class="text-h6 mb-1">Начало проекта</h6>
                    <span class="text-body-2 text-medium-emphasis">
                      {{ projectData.startDate || 'Не определена' }}
                    </span>
                  </div>
                </div>
              </VTimelineItem>

              <VTimelineItem
                :dot-color="projectData.deliveryQuarter ? 'info' : 'warning'"
                size="small"
              >
                <div class="d-flex align-center justify-space-between">
                  <div>
                    <h6 class="text-h6 mb-1">Плановая сдача</h6>
                    <span class="text-body-2 text-medium-emphasis">
                      {{ projectData.deliveryQuarter || 'Не определен' }}
                    </span>
                  </div>
                </div>
              </VTimelineItem>

              <VTimelineItem
                :dot-color="projectData.status === 'Завершен' ? 'success' : 'secondary'"
                size="small"
              >
                <div class="d-flex align-center justify-space-between">
                  <div>
                    <h6 class="text-h6 mb-1">Завершение проекта</h6>
                    <span class="text-body-2 text-medium-emphasis">
                      {{ projectData.completedDate || 'В процессе' }}
                    </span>
                  </div>
                </div>
              </VTimelineItem>
            </VTimeline>
          </VCardText>
        </VWindowItem>

        <!-- Description Tab -->
        <VWindowItem value="description">
          <VCardText>
            <h5 class="text-h5 mb-4">О проекте</h5>
            <p class="text-body-1 mb-4">
              {{ projectData.description || 'Описание проекта не указано' }}
            </p>
          </VCardText>
        </VWindowItem>

        <!-- Installment Plans Tab -->
        <VWindowItem value="installment-plans">
          <VCardText class="pa-6">
            <ProjectInstallmentPlans :project-id="projectData.id" />
          </VCardText>
        </VWindowItem>
      </VWindow>
    </VCard>
  </section>
  
  <section v-else-if="isLoading">
    <!-- Loading Skeleton -->
    <VRow class="mb-6">
      <!-- Left: Detail Card Skeleton -->
      <VCol cols="12" md="7" lg="8">
        <VCard>
          <VCardText>
            <div class="d-flex align-center justify-space-between flex-wrap mb-6">
              <div class="flex-grow-1">
                <div class="d-flex align-center gap-3 mb-2">
                  <VSkeletonLoader type="avatar" width="48" height="48" />
                  <div class="flex-grow-1">
                    <VSkeletonLoader type="text" width="40%" />
                    <VSkeletonLoader type="text" width="30%" class="mt-2" />
                  </div>
                </div>
              </div>
              <VSkeletonLoader type="button" width="120" height="36" />
            </div>
            
            <VSkeletonLoader type="text" class="mb-6" />
            <VSkeletonLoader type="text@2" />
          </VCardText>
        </VCard>
      </VCol>

      <!-- Right: Budget and Developer Skeleton -->
      <VCol cols="12" md="5" lg="4">
        <VCard class="mb-4">
          <VCardText>
            <VSkeletonLoader type="text" class="mb-4" />
            <VSkeletonLoader type="text@3" />
          </VCardText>
        </VCard>
        
        <VCard>
          <VCardText>
            <VSkeletonLoader type="list-item@2" />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- Full Width Apartments Section Skeleton -->
    <VCard>
      <VSkeletonLoader type="list-item@5" />
    </VCard>
  </section>

  <section v-else>
    <!-- Error State -->
    <VCard>
      <VCardTitle>Проект не найден</VCardTitle>
    </VCard>
  </section>
</template>

<style lang="scss" scoped>
.project-view {
  .v-timeline-item {
    padding-bottom: 1.5rem;
  }
}
</style>
