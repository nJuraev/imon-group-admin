<script setup>
import { ref, onMounted } from 'vue'
import { useApiClient } from '@/composables/useApi'

const props = defineProps({
  projectId: {
    type: Number,
    required: true,
  },
})

const { apiGet, apiRequest, apiDelete } = useApiClient()

// Local reactive copies
const local2d = ref(null)
const local3d = ref(null)
const isLoading = ref(true)

// File upload handling
const fileInput2d = ref(null)
const fileInput3d = ref(null)
const isUploading2d = ref(false)
const isUploading3d = ref(false)

// Open file dialogs
const openFileDialog2d = () => {
  fileInput2d.value?.click()
}

const openFileDialog3d = () => {
  fileInput3d.value?.click()
}

// Load genplan on mount
const loadGenplan = async () => {
  try {
    isLoading.value = true
    const response = await apiGet(`/admin/projects/${props.projectId}/genplan`)
    if (response.success) {
      local2d.value = response.data.genplan_2d
      local3d.value = response.data.genplan_3d
    }
  } catch (error) {
    console.error('Ошибка при загрузке генплана:', error)
  } finally {
    isLoading.value = false
  }
}

// Handle 2D genplan upload
const handleGenplan2dUpload = async (event) => {
  const file = event.target.files[0]
  if (!file) return

  // Validate file
  if (!file.type.startsWith('image/')) {
    alert('Файл должен быть изображением')
    return
  }

  if (file.size > 20 * 1024 * 1024) { // 20MB
    alert('Файл слишком большой (максимум 20MB)')
    return
  }

  isUploading2d.value = true

  try {
    const formData = new FormData()
    formData.append('genplan_2d', file)

    const response = await apiRequest(
      `/admin/projects/${props.projectId}/genplan/2d`,
      {
        method: 'POST',
        body: formData,
      }
    )

    if (response.success) {
      local2d.value = response.data
      console.log('2D генплан успешно загружен')
    }
  } catch (error) {
    console.error('Ошибка при загрузке 2D генплана:', error)
    alert('Ошибка при загрузке файла')
  } finally {
    isUploading2d.value = false
    // Reset file input
    if (fileInput2d.value) {
      fileInput2d.value.value = ''
    }
  }
}

// Handle 3D genplan upload
const handleGenplan3dUpload = async (event) => {
  const file = event.target.files[0]
  if (!file) return

  // Validate file
  if (!file.type.startsWith('image/')) {
    alert('Файл должен быть изображением')
    return
  }

  if (file.size > 20 * 1024 * 1024) { // 20MB
    alert('Файл слишком большой (максимум 20MB)')
    return
  }

  isUploading3d.value = true

  try {
    const formData = new FormData()
    formData.append('genplan_3d', file)

    const response = await apiRequest(
      `/admin/projects/${props.projectId}/genplan/3d`,
      {
        method: 'POST',
        body: formData,
      }
    )

    if (response.success) {
      local3d.value = response.data
      console.log('3D генплан успешно загружен')
    }
  } catch (error) {
    console.error('Ошибка при загрузке 3D генплана:', error)
    alert('Ошибка при загрузке файла')
  } finally {
    isUploading3d.value = false
    // Reset file input
    if (fileInput3d.value) {
      fileInput3d.value.value = ''
    }
  }
}

// Remove genplan
const removeGenplan2d = async () => {
  if (!local2d.value) return

  try {
    const response = await apiDelete(`/admin/projects/${props.projectId}/genplan/2d`)
    if (response.success) {
      local2d.value = null
      console.log('2D генплан удален')
    }
  } catch (error) {
    console.error('Ошибка при удалении 2D генплана:', error)
    alert('Ошибка при удалении файла')
  }
}

const removeGenplan3d = async () => {
  if (!local3d.value) return

  try {
    const response = await apiDelete(`/admin/projects/${props.projectId}/genplan/3d`)
    if (response.success) {
      local3d.value = null
      console.log('3D генплан удален')
    }
  } catch (error) {
    console.error('Ошибка при удалении 3D генплана:', error)
    alert('Ошибка при удалении файла')
  }
}

// Format file size
const formatFileSize = (bytes) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

onMounted(() => {
  loadGenplan()
})
</script>

<template>
  <VCard>
    <VCardText>
      <div class="d-flex align-center gap-3 mb-6">
        <VIcon
          icon="tabler-map"
          size="24"
          color="primary"
        />
        <h5 class="text-h5">
          Генеральный план проекта
        </h5>
      </div>

      <p class="text-body-2 text-medium-emphasis mb-6">
        Загрузите 2D и 3D версии генерального плана проекта. Эти изображения будут использоваться 
        для интерактивного переключения на странице проекта.
      </p>

      <VProgressLinear v-if="isLoading" indeterminate class="mb-6" />

      <VRow v-if="!isLoading">
        <!-- 2D Genplan -->
        <VCol cols="12" md="6">
          <VCard variant="outlined">
            <VCardText>
              <div class="d-flex align-center gap-3 mb-4">
                <VIcon
                  icon="tabler-photo"
                  size="20"
                  color="primary"
                />
                <h6 class="text-h6">2D Генплан</h6>
              </div>

              <!-- Current 2D genplan preview -->
              <div v-if="local2d" class="mb-4">
                <VImg
                  :src="local2d.url"
                  :alt="local2d.file_name"
                  aspect-ratio="16/9"
                  cover
                  class="rounded mb-3"
                >
                  <template #placeholder>
                    <div class="d-flex align-center justify-center fill-height">
                      <VProgressCircular
                        color="grey-lighten-4"
                        indeterminate
                      />
                    </div>
                  </template>
                </VImg>

                <div class="d-flex align-center justify-space-between">
                  <div>
                    <div class="text-body-2 font-weight-medium">{{ local2d.file_name }}</div>
                    <div class="text-caption text-medium-emphasis">
                      {{ formatFileSize(local2d.size) }}
                    </div>
                  </div>

                  <VBtn
                    icon
                    variant="text"
                    color="error"
                    size="small"
                    @click="removeGenplan2d"
                  >
                    <VIcon icon="tabler-trash" />
                  </VBtn>
                </div>
              </div>

              <!-- No 2D genplan -->
              <div v-else class="text-center py-8 mb-4">
                <VIcon
                  icon="tabler-photo-off"
                  size="48"
                  color="grey-lighten-1"
                  class="mb-3"
                />
                <p class="text-body-2 text-medium-emphasis">2D генплан не загружен</p>
              </div>

              <VBtn
                block
                :color="local2d ? 'secondary' : 'primary'"
                :variant="local2d ? 'tonal' : undefined"
                :prepend-icon="local2d ? 'tabler-refresh' : 'tabler-upload'"
                :loading="isUploading2d"
                @click="openFileDialog2d"
              >
                {{ local2d ? 'Заменить 2D генплан' : 'Загрузить 2D генплан' }}
              </VBtn>

              <input
                ref="fileInput2d"
                type="file"
                accept="image/*"
                style="display: none"
                @change="handleGenplan2dUpload"
              />
            </VCardText>
          </VCard>
        </VCol>

        <!-- 3D Genplan -->
        <VCol cols="12" md="6">
          <VCard variant="outlined">
            <VCardText>
              <div class="d-flex align-center gap-3 mb-4">
                <VIcon
                  icon="tabler-3d-cube-sphere"
                  size="20"
                  color="secondary"
                />
                <h6 class="text-h6">3D Генплан</h6>
              </div>

              <!-- Current 3D genplan preview -->
              <div v-if="local3d" class="mb-4">
                <VImg
                  :src="local3d.url"
                  :alt="local3d.file_name"
                  aspect-ratio="16/9"
                  cover
                  class="rounded mb-3"
                >
                  <template #placeholder>
                    <div class="d-flex align-center justify-center fill-height">
                      <VProgressCircular
                        color="grey-lighten-4"
                        indeterminate
                      />
                    </div>
                  </template>
                </VImg>

                <div class="d-flex align-center justify-space-between">
                  <div>
                    <div class="text-body-2 font-weight-medium">{{ local3d.file_name }}</div>
                    <div class="text-caption text-medium-emphasis">
                      {{ formatFileSize(local3d.size) }}
                    </div>
                  </div>

                  <VBtn
                    icon
                    variant="text"
                    color="error"
                    size="small"
                    @click="removeGenplan3d"
                  >
                    <VIcon icon="tabler-trash" />
                  </VBtn>
                </div>
              </div>

              <!-- No 3D genplan -->
              <div v-else class="text-center py-8 mb-4">
                <VIcon
                  icon="tabler-3d-cube-sphere-off"
                  size="48"
                  color="grey-lighten-1"
                  class="mb-3"
                />
                <p class="text-body-2 text-medium-emphasis">3D генплан не загружен</p>
              </div>

              <VBtn
                block
                :color="local3d ? 'secondary' : 'primary'"
                :variant="local3d ? 'tonal' : undefined"
                :prepend-icon="local3d ? 'tabler-refresh' : 'tabler-upload'"
                :loading="isUploading3d"
                @click="openFileDialog3d"
              >
                {{ local3d ? 'Заменить 3D генплан' : 'Загрузить 3D генплан' }}
              </VBtn>

              <input
                ref="fileInput3d"
                type="file"
                accept="image/*"
                style="display: none"
                @change="handleGenplan3dUpload"
              />
            </VCardText>
          </VCard>
        </VCol>
      </VRow>

      <!-- Instructions -->
      <VAlert
        type="info"
        variant="tonal"
        class="mt-6"
      >
        <div class="text-body-2">
          <strong>Рекомендации по генплану:</strong><br>
          • Используйте высококачественные изображения (минимум 1920x1080)<br>
          • Оптимальное соотношение сторон: 16:9<br>
          • Максимальный размер файла: 20MB<br>
          • Поддерживаемые форматы: JPG, PNG, SVG<br>
          • На странице проекта пользователи смогут переключаться между 2D и 3D видом
        </div>
      </VAlert>
    </VCardText>
  </VCard>
</template>

<style scoped>
.v-img {
  border-radius: 8px;
}

.v-btn-toggle {
  border-radius: 8px;
}
</style>
