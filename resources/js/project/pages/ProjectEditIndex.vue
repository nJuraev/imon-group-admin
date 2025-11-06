<script setup>
import { useRoute, useRouter } from 'vue-router'
import { useApiClient } from '@/composables/useApi'
import ProjectBasicInfo from '@/views/project/edit/ProjectBasicInfo.vue'
import ProjectGallery from '@/views/project/edit/ProjectGallery.vue'
import ProjectFeatures from '@/views/project/edit/ProjectFeatures.vue'
import ProjectGenplan from '@/views/project/edit/ProjectGenplan.vue'
import ProjectNearbyObjects from '@/views/project/edit/ProjectNearbyObjects.vue'
import Project360Tour from '@/views/project/edit/Project360Tour.vue'

const route = useRoute()
const router = useRouter()
const projectId = route.params.id
const GOOGLE_MAPS_MAP_ID = import.meta.env.VITE_GOOGLE_MAPS_MAP_ID || ''

// Loading states
const isLoading = ref(false)

// Project data structure
const projectData = ref({
  oneCData: {
    title: '',
    externalId: '',
    sold: 0,
    reserved: 0,
    free: 0,
    logo: null,
    syncedAt: null,
  },
  siteData: {
    description: '',
    address: '',
    delivery_quarter: '',
    price_from: '',
    budget: '',
    class_type: '',
    building_type: '',
    ceiling_height: '',
    apartments_count: '',
    start_date: '',
    planned_end_date: '',
    location_coordinates: {
      lat: '',
      lng: '',
    },
    city_id: '',
  },
  gallery: [],
  genplan: null,
  nearbyObjects: [],
  tour360: null,
})

// Load project data
const loadProject = async () => {
  try {
    isLoading.value = true
    
    // Используем useApiClient для запросов с автоматическими токенами
    const { apiGet } = useApiClient()
    const data = await apiGet(`/admin/projects/${projectId}`)
    
    if (data) {
      // Map API data to component structure
      projectData.value = {
        oneCData: {
          title: data.name || '',
          externalId: data.externalId || '',
          sold: data.sold || 0,
          reserved: data.reserved || 0,
          free: data.free || 0,
          logo: data.logo || null,
          syncedAt: data.syncedAt || null,
        },
        siteData: {
          description: data.description || '',
          address: data.address || '',
          delivery_quarter: data.deliveryQuarter || '',
          price_from: data.price_from || '',
          budget: data.budget || '',
          class_type: data.class_type || '',
          building_type: data.building_type || '',
          ceiling_height: data.ceiling_height || '',
          apartments_count: data.apartments_count || '',
          start_date: data.start_date || '',
          planned_end_date: data.planned_end_date || '',
          location_coordinates: {
            lat: data.lat || '',
            lng: data.lng || '',
          },
          city_id: data.city_id || '',
        },
        gallery: [],
        genplan: data.genplan || null,
        nearbyObjects: data.nearbyObjects || [],
        tour360: data.tour360 || null,
      }
      
      // Load gallery photos separately
      await loadGallery()
      await loadTour() // Load virtual tour separately
    }
  } catch (error) {
    console.error('Error loading project:', error)
  } finally {
    isLoading.value = false
  }
}

// Load gallery photos
const loadGallery = async () => {
  try {
    const { apiGet } = useApiClient()
    const result = await apiGet(`/admin/projects/${projectId}/photos`)
    
    if (result?.success) {
      projectData.value.gallery = result.data || []
    }
  } catch (error) {
    console.error('Error loading gallery:', error)
    projectData.value.gallery = []
  }
}

// Load virtual tour
const loadTour = async () => {
  try {
    const { apiGet } = useApiClient()
    const result = await apiGet(`/admin/projects/${projectId}/virtual-tours`)
    
    if (result?.success && result.data) {
      // Map tour data to tourFiles format
      projectData.value.tour360 = {
        tourFiles: [{
          id: result.data.id,
          name: result.data.tour_name,
          path: result.data.tour_path,
          scenesCount: result.data.scenes_count,
          isActive: true,
          status: 'ready',
        }],
      }
    }
  } catch (error) {
    console.error('Error loading tour:', error)
    projectData.value.tour360 = null
  }
}

// Load infrastructure objects
const loadInfrastructure = async () => {
  try {
    const { apiGet } = useApiClient()
    const result = await apiGet(`/admin/projects/${projectId}/infrastructure`)
    
    if (result?.success) {
      projectData.value.nearbyObjects = result.data || []
    }
  } catch (error) {
    console.error('Error loading infrastructure:', error)
    projectData.value.nearbyObjects = []
  }
}

// Handle successful save
const handleSaved = (response) => {
  console.log('Project data saved successfully:', response)
  // Optionally reload project data to get fresh data from backend
  // loadProject()
}

// Cancel editing
const cancelEdit = () => {
  router.push({ name: 'apps-projects' })
}

// Load project data on component mount
onMounted(() => {
  loadProject()
  loadInfrastructure()
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex align-center justify-space-between mb-6">
      <div>
        <h2 class="text-h4 mb-2">
          Редактирование проекта
        </h2>
        <p class="text-body-1 text-medium-emphasis">
          ID проекта: #{{ projectId }}
        </p>
      </div>
      
      <div class="d-flex gap-3">
        <VBtn
          variant="outlined"
          color="secondary"
          @click="cancelEdit"
        >
          <VIcon
            icon="tabler-arrow-left"
            start
          />
          Назад к списку
        </VBtn>
      </div>
    </div>

    <!-- Loading state -->
    <VCard v-if="isLoading">
      <VCardText class="text-center py-8">
        <VProgressCircular
          indeterminate
          color="primary"
          size="64"
        />
        <p class="mt-4 text-body-1">
          Загрузка данных проекта...
        </p>
      </VCardText>
    </VCard>

    <!-- Edit blocks -->
    <div v-else class="space-y-6">
      <!-- 1. Project Basic Info -->
      <ProjectBasicInfo
        :one-c-data="projectData.oneCData"
        :site-data="projectData.siteData"
        @saved="handleSaved"
      />

      <!-- 2. Gallery -->
      <ProjectGallery
        :project-id="projectId"
        :photos="projectData.gallery"
        @update:photos="(data) => projectData.gallery = data"
        @photos-uploaded="(data) => projectData.gallery = data"
      />

      <!-- 3. Project Features -->
      <ProjectFeatures />

      <!-- 4. Genplan Upload -->
      <ProjectGenplan
        :project-id="projectId"
      />

      <!-- 5. Nearby Objects -->
      <ProjectNearbyObjects
        :project-id="projectId"
        :project-coordinates="projectData.siteData.location_coordinates"
        :objects="projectData.nearbyObjects || []"
        :google-map-id="GOOGLE_MAPS_MAP_ID"
      />

      <!-- 6. 360 Live Tour -->
      <Project360Tour
        :project-id="projectId"
        :tour-files="projectData.tour360?.tourFiles || []"
        @update:tour-files="(data) => projectData.tour360 = data"
        @tour-imported="(data) => {
          // Update tour360 with imported tour data
          projectData.tour360 = {
            tourFiles: [{
              id: data.tour_id,
              name: data.tour_name,
              path: data.tour_path,
              scenesCount: data.scenes_count,
              isActive: true,
              status: 'ready',
            }],
          }
        }"
      />
    </div>
  </div>
</template>

<style lang="scss" scoped>
.space-y-6 > * + * {
  margin-top: 1.5rem;
}

.v-card {
  box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.1);
}
</style>