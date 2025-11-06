<script setup>
import ProjectPreview from '@/views/project/ProjectPreview.vue'
import { useApiClient } from '@/composables/useApi'
import { useRouter, useRoute } from 'vue-router'

// Route parameter
const route = useRoute()
const router = useRouter()
const projectId = parseInt(route.params.id)

// Reactive data
const projectData = ref({
  project: {},
  features: [],
  infrastructure: [],
})

const isLoading = ref(true)
const printLoading = ref(false)

// Fetch project data
const fetchProject = async () => {
  try {
    isLoading.value = true
    
    // Fetch project data from API
    const { apiGet } = useApiClient()
    const response = await apiGet(`/admin/projects/${projectId}`)
    
    // Structure response data appropriately
    projectData.value = {
      project: response || {},
      features: [],
      infrastructure: [],
    }
    
    // Load features and infrastructure separately
    await loadFeatures()
    await loadInfrastructure()
  } catch (error) {
    console.error('Error fetching project:', error)
    // Handle error (show notification, redirect, etc.)
  } finally {
    isLoading.value = false
  }
}

// Load features
const loadFeatures = async () => {
  try {
    const { apiGet } = useApiClient()
    const result = await apiGet(`/admin/projects/${projectId}/features`)
    
    if (result?.success) {
      projectData.value.features = result.data || []
    }
  } catch (error) {
    console.error('Error loading features:', error)
    projectData.value.features = []
  }
}

// Load infrastructure
const loadInfrastructure = async () => {
  try {
    const { apiGet } = useApiClient()
    const result = await apiGet(`/admin/projects/${projectId}/infrastructure`)
    
    if (result?.success) {
      projectData.value.infrastructure = result.data || []
    }
  } catch (error) {
    console.error('Error loading infrastructure:', error)
    projectData.value.infrastructure = []
  }
}

// Load data on mount
onMounted(() => {
  fetchProject()
})

// Print project
const printProject = () => {
  printLoading.value = true
  
  setTimeout(() => {
    window.print()
    printLoading.value = false
  }, 500)
}

// Navigate to edit
const editProject = () => {
  router.push({ name: 'project-edit-id', params: { id: projectId } })
}

// Navigate back to list
const backToList = () => {
  router.push({ name: 'project-list' })
}

// Download project (placeholder)
const downloadProject = () => {
  console.log('Download project functionality would be implemented here')
  // TODO: Implement download functionality
}

// Send project (placeholder)
const sendProject = () => {
  console.log('Send project functionality would be implemented here')
  // TODO: Implement send functionality
}

// Duplicate project (placeholder)
const duplicateProject = () => {
  console.log('Duplicate project functionality would be implemented here')
  // TODO: Implement duplicate functionality
}
</script>

<template>
  <!-- Loading state -->
  <div v-if="isLoading" class="d-flex justify-center align-center" style="min-height: 400px;">
    <VRow class="w-100">
      <VCol cols="12" md="9">
        <VCard class="mb-4">
          <VCardText>
            <VSkeletonLoader type="heading, text@3" />
          </VCardText>
        </VCard>
        <VCard>
          <VCardText>
            <VSkeletonLoader type="list-item@5" />
          </VCardText>
        </VCard>
      </VCol>

      <VCol cols="12" md="3">
        <VCard class="mb-4">
          <VCardText>
            <VSkeletonLoader type="button@2" />
          </VCardText>
        </VCard>
        <VCard>
          <VCardText>
            <VSkeletonLoader type="text@4" />
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>

  <!-- Project preview -->
  <VRow v-else>
    <!-- 👉 ProjectPreview -->
    <VCol
      cols="12"
      md="9"
    >
      <ProjectPreview :data="projectData" />
    </VCol>

    <!-- 👉 Right Column: Project Actions -->
    <VCol
      cols="12"
      md="3"
    >
      <VCard class="mb-4">
        <VCardText>
          <VBtn
            block
            class="mb-2"
            @click="editProject"
          >
            <VIcon
              start
              icon="tabler-pencil"
            />
            Редактировать
          </VBtn>

          <VBtn
            block
            color="secondary"
            variant="tonal"
            class="mb-2"
            :loading="printLoading"
            @click="printProject"
          >
            <VIcon
              start
              icon="tabler-printer"
            />
            Печать
          </VBtn>

          <VBtn
            block
            color="success"
            variant="tonal"
            class="mb-2"
            @click="downloadProject"
          >
            <VIcon
              start
              icon="tabler-download"
            />
            Скачать PDF
          </VBtn>

          <VBtn
            block
            color="info"
            variant="tonal"
            class="mb-2"
            @click="sendProject"
          >
            <VIcon
              start
              icon="tabler-send"
            />
            Отправить
          </VBtn>

          <VBtn
            block
            color="warning"
            variant="tonal"
            class="mb-2"
            @click="duplicateProject"
          >
            <VIcon
              start
              icon="tabler-copy"
            />
            Дублировать
          </VBtn>

          <VDivider class="my-4" />

          <VBtn
            block
            color="default"
            variant="tonal"
            @click="backToList"
          >
            <VIcon
              start
              icon="tabler-arrow-left"
            />
            К списку проектов
          </VBtn>
        </VCardText>
      </VCard>

      <!-- 👉 Project Info -->
      <VCard>
        <VCardText>
          <h6 class="text-h6 mb-4">
            Информация о проекте
          </h6>

          <VList class="card-list">
            <VListItem>
              <template #prepend>
                <VIcon icon="tabler-hash" />
              </template>

              <VListItemTitle>ID проекта</VListItemTitle>
              <template #append>
                <span class="text-high-emphasis">#{{ projectData.project.id }}</span>
              </template>
            </VListItem>

            <VListItem>
              <template #prepend>
                <VIcon icon="tabler-calendar" />
              </template>

              <VListItemTitle>Статус</VListItemTitle>
              <template #append>
                <VChip
                  size="small"
                  :color="projectData.project.status === 'in_progress' ? 'warning' : 'success'"
                  variant="tonal"
                >
                  {{ projectData.project.status === 'in_progress' ? 'В работе' : 'Завершен' }}
                </VChip>
              </template>
            </VListItem>

            <VListItem>
              <template #prepend>
                <VIcon icon="tabler-building" />
              </template>

              <VListItemTitle>Класс</VListItemTitle>
              <template #append>
                <span class="text-high-emphasis">Комфорт+</span>
              </template>
            </VListItem>

            <VListItem>
              <template #prepend>
                <VIcon icon="tabler-home" />
              </template>

              <VListItemTitle>Квартир</VListItemTitle>
              <template #append>
                <span class="text-high-emphasis">{{ projectData.project.apartments_count }}</span>
              </template>
            </VListItem>

            <VListItem>
              <template #prepend>
                <VIcon icon="tabler-currency-dollar" />
              </template>

              <VListItemTitle>Бюджет</VListItemTitle>
              <template #append>
                <span class="text-high-emphasis">{{ (projectData.project.budget / 1000000).toFixed(0) }} млн ₽</span>
              </template>
            </VListItem>

            <VListItem>
              <template #prepend>
                <VIcon icon="tabler-clock" />
              </template>

              <VListItemTitle>Сдача</VListItemTitle>
              <template #append>
                <span class="text-high-emphasis">{{ projectData.project.delivery_quarter }}</span>
              </template>
            </VListItem>
          </VList>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style lang="scss">
@media print {
  .layout-page-content,
  .layout-content-wrapper {
    padding: 0 !important;
  }
}
</style>
