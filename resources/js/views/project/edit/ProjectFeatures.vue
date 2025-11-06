<script setup>
import { useApiClient } from '@/composables/useApi'
import { useRoute } from 'vue-router'

const route = useRoute()
const projectId = route.params.id

const props = defineProps({
  features: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['update:features'])

// Local reactive copy
const localFeatures = ref([...props.features])
const isLoading = ref(false)
const isSaving = ref(false)

// Watch for prop changes
watch(() => props.features, (newFeatures) => {
  localFeatures.value = [...newFeatures]
}, { deep: true })

// Emit changes
const emitUpdate = () => {
  emit('update:features', [...localFeatures.value])
}

// Load features from API
const { apiGet, apiPost, apiDelete } = useApiClient()

const loadFeatures = async () => {
  try {
    isLoading.value = true
    const result = await apiGet(`/admin/projects/${projectId}/features`)
    
    if (result?.success && result.data) {
      localFeatures.value = result.data
      emitUpdate()
    }
  } catch (error) {
    console.error('Error loading features:', error)
  } finally {
    isLoading.value = false
  }
}

// Load on mount
onMounted(() => {
  loadFeatures()
})

// Available feature categories
const featureCategories = [
  { value: 'parking', title: 'Паркинг', icon: 'tabler-car', color: 'primary' },
  { value: 'security', title: 'Безопасность', icon: 'tabler-shield-check', color: 'success' },
  { value: 'comfort', title: 'Комфорт', icon: 'tabler-home', color: 'info' },
  { value: 'recreation', title: 'Отдых', icon: 'tabler-playground', color: 'warning' },
  { value: 'infrastructure', title: 'Инфраструктура', icon: 'tabler-building-store', color: 'secondary' },
  { value: 'ecology', title: 'Экология', icon: 'tabler-leaf', color: 'success' },
  { value: 'technology', title: 'Технологии', icon: 'tabler-wifi', color: 'primary' },
  { value: 'other', title: 'Прочее', icon: 'tabler-dots', color: 'default' },
]

// Available icons for features
const featureIcons = [
  // Buildings / Property
  'tabler-building', 'tabler-building-store', 'tabler-building-bank', 'tabler-home',
  // Transport / Parking
  'tabler-car', 'tabler-parking', 'tabler-bus', 'tabler-train', 'tabler-bike',
  // Security / Tech
  'tabler-shield-check', 'tabler-camera', 'tabler-wifi', 'tabler-fire-extinguisher',
  // Comfort / Amenities
  'tabler-elevator', 'tabler-door', 'tabler-air-conditioning', 'tabler-solar-panel', 'tabler-swimming-pool', 'tabler-coffee',
  // Nature / Health / Education / Shopping
  'tabler-trees', 'tabler-leaf', 'tabler-medical-cross', 'tabler-school', 'tabler-shopping-cart', 'tabler-shopping-bag',
  // Sports / Recreation
  'tabler-dumbbell', 'tabler-playground',
]

// Single add form state
const newFeature = ref({
  name: '',
  description: '',
  icon: 'tabler-star',
  category: 'comfort',
  is_featured: false,
})

const resetNewFeature = () => {
  newFeature.value = {
    name: '',
    description: '',
    icon: 'tabler-star',
    category: 'comfort',
    is_featured: false,
  }
}

const submitNewFeature = async () => {
  const name = (newFeature.value.name || '').trim()
  if (!name) return

  try {
    isSaving.value = true

    const payload = {
      name,
      description: (newFeature.value.description || '').trim(),
      icon: newFeature.value.icon,
      category: newFeature.value.category,
      is_featured: !!newFeature.value.is_featured,
    }

    const result = await apiPost(`/admin/projects/${projectId}/features`, payload)
    
    if (result?.success) {
      // Reload features list from server
      await loadFeatures()
      resetNewFeature()
    }
  } catch (error) {
    console.error('Error creating feature:', error)
    alert('Ошибка при создании особенности')
  } finally {
    isSaving.value = false
  }
}

// Remove feature
const removeFeature = async (featureId) => {
  if (!confirm('Удалить эту особенность?')) return

  try {
    const result = await apiDelete(`/admin/projects/${projectId}/features/${featureId}`)
    
    if (result?.success) {
      // Remove from local list
      const index = localFeatures.value.findIndex(feature => feature.id === featureId)
      if (index !== -1) {
        localFeatures.value.splice(index, 1)
        emitUpdate()
      }
    }
  } catch (error) {
    console.error('Error deleting feature:', error)
    alert('Ошибка при удалении особенности')
  }
}

// Get category info
const getCategoryInfo = (categoryValue) => {
  return featureCategories.find(cat => cat.value === categoryValue) || featureCategories[0]
}

const sortedFeatures = computed(() => [...localFeatures.value])
</script>

<template>
  <VCard>
    <VCardText>
      <VRow>
        <!-- Left: Single form -->
    <VCol cols="12" md="6">
          <VCard variant="tonal">
            <VCardText>
              <div class="d-flex align-center gap-3 mb-4">
                <VIcon icon="tabler-star" size="24" color="primary" />
                <h5 class="text-h5">Добавить особенность</h5>
              </div>

              <VRow>
                <VCol cols="12">
                  <AppTextField
                    v-model="newFeature.name"
                    label="Название особенности"
                    placeholder="Подземный паркинг"
                    variant="outlined"
                    density="compact"
                  />
                </VCol>

                <VCol cols="12">
                  <AppTextField
                    v-model="newFeature.description"
                    label="Описание"
                    placeholder="Охраняемый подземный паркинг на 200 машиномест"
                    variant="outlined"
                    density="compact"
                  />
                </VCol>

                <VCol cols="12" md="6">
                  <AppSelect
                    v-model="newFeature.category"
                    label="Категория"
                    :items="featureCategories"
                    variant="outlined"
                    density="compact"
                  />
                </VCol>

                <VCol cols="12" md="6">
                  <AppSelect
                    v-model="newFeature.icon"
                    label="Иконка"
                    :items="featureIcons.map(icon => ({ value: icon, title: icon }))"
                    variant="outlined"
                    density="compact"
                  >
                    <template #selection="{ item }">
                      <div class="d-flex align-center gap-2">
                        <VIcon :icon="item.value" size="16" />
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
                  </AppSelect>
                </VCol>

                <VCol cols="12" md="6">
                  <VCheckbox
                    v-model="newFeature.is_featured"
                    label="Рекомендуемая"
                    hide-details
                    density="compact"
                  />
                </VCol>

                <VCol cols="12">
                  <div class="d-flex gap-3">
                    <VBtn 
                      color="primary" 
                      prepend-icon="tabler-plus" 
                      :loading="isSaving"
                      :disabled="isSaving"
                      @click="submitNewFeature"
                    >
                      Добавить
                    </VBtn>
                    <VBtn 
                      variant="tonal" 
                      color="secondary" 
                      :disabled="isSaving"
                      @click="resetNewFeature"
                    >
                      Очистить
                    </VBtn>
                  </div>
                </VCol>
              </VRow>
            </VCardText>
          </VCard>
        </VCol>

        <!-- Right: List/Table -->
        <VCol cols="12" md="6">
          <VCard>
            <VCardText>
              <div class="d-flex align-center justify-space-between mb-4">
                <div class="d-flex align-center gap-3">
                  <VIcon icon="tabler-list" color="primary" size="20" />
                  <h6 class="text-h6">Список особенностей</h6>
                  <VChip size="x-small" color="primary" variant="tonal">
                    {{ localFeatures.length }}
                  </VChip>
                </div>
              </div>

              <div v-if="isLoading" class="text-center py-8">
                <VProgressCircular indeterminate color="primary" />
                <div class="text-body-2 text-medium-emphasis mt-2">Загрузка...</div>
              </div>

              <div v-else-if="sortedFeatures.length === 0" class="text-center py-8">
                <VIcon icon="tabler-star-off" size="48" color="grey-lighten-1" class="mb-2" />
                <div class="text-body-2 text-medium-emphasis">Пока нет добавленных особенностей</div>
              </div>

              <div v-else>
                <VTable density="comfortable">
                  <thead>
                    <tr>
                      <th style="width: 56px;">Иконка</th>
                      <th>Название</th>
                      <th>Категория</th>
                      <th>Рекомендуемая</th>
                      <th style="width: 72px;">Действия</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="feature in sortedFeatures" :key="feature.id">
                      <td>
                        <VIcon :icon="feature.icon" />
                      </td>
                      <td>
                        <div class="text-body-2">{{ feature.name }}</div>
                      </td>
                      <td>
                        <VChip size="x-small" :color="getCategoryInfo(feature.category).color" variant="tonal">
                          {{ getCategoryInfo(feature.category).title }}
                        </VChip>
                      </td>
                      <td>
                        <VChip size="x-small" :color="feature.is_featured ? 'warning' : 'default'" variant="tonal">
                          {{ feature.is_featured ? 'Да' : 'Нет' }}
                        </VChip>
                      </td>
                      <td>
                        <VBtn icon variant="text" color="error" size="small" @click="removeFeature(feature.id)">
                          <VIcon icon="tabler-trash" />
                        </VBtn>
                      </td>
                    </tr>
                  </tbody>
                </VTable>
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>
    </VCardText>
  </VCard>
</template>

<style scoped>
.v-card:hover {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
}
</style>
