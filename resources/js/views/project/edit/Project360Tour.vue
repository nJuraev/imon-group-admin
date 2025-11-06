<script setup>

import { useApiClient } from '@/composables/useApi'

const props = defineProps({
  projectId: {
    type: Number,
    required: true,
  },
  tourFiles: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['update:tour-files', 'tour-imported'])

// Local reactive copy
const localTourFiles = ref([...props.tourFiles])

// Watch for prop changes
watch(() => props.tourFiles, (newFiles) => {
  localTourFiles.value = [...newFiles]
}, { deep: true })

// Emit changes
const emitUpdate = () => {
  emit('update:tour-files', [...localTourFiles.value])
}

// File upload handling
const fileInput = ref(null)
const isUploading = ref(false)

// Marzipano tour configuration
const tourConfig = {
  value: 'marzipano',
  title: 'Marzipano тур',
  description: 'Архив с файлами, созданными в Marzipano Tool',
  accept: '.zip',
  icon: 'tabler-360-view',
  color: 'primary',
}

// Open file dialog
const openFileDialog = () => {
  fileInput.value?.click()
}

// Handle file upload
const handleFileUpload = async (event) => {
  const files = Array.from(event.target.files)
  if (!files.length) return

  isUploading.value = true

  try {
    for (const file of files) {
      // Validate file type
      const acceptedTypes = tourConfig.accept.split(',')
      const fileExtension = '.' + file.name.split('.').pop().toLowerCase()
      
      if (!acceptedTypes.some(type => type.trim() === fileExtension)) {
        console.error(`Неподдерживаемый тип файла для ${tourConfig.title}: ${fileExtension}`)
        continue
      }

      if (file.size > 512 * 1024 * 1024) { // 512MB
        console.error('Файл слишком большой (максимум 512MB)')
        continue
      }

      // Create temporary file object while uploading
      const tempFileId = Date.now() + Math.random()
      const tempTourFile = {
        id: tempFileId,
        name: file.name,
        size: file.size,
        type: tourConfig.value,
        url: URL.createObjectURL(file),
        isNew: true,
        uploadedAt: new Date().toISOString(),
        status: 'processing',
      }

      localTourFiles.value.push(tempTourFile)
      emitUpdate()

      // Upload to server using apiRequest for FormData
      try {
        const formData = new FormData()
        formData.append('tour_file', file)
        formData.append('project_id', props.projectId)

        const { apiRequest } = useApiClient()

        const response = await apiRequest(
          `/admin/projects/${props.projectId}/virtual-tours/import`,
          {
            method: 'POST',
            body: formData,
          }
        )

        // Check if response has success flag or is error
        if (!response || response.success === false) {
          throw new Error(response?.message || 'Unknown error from server')
        }

        // Update file object with success data
        const fileIndex = localTourFiles.value.findIndex(f => f.id === tempFileId)
        if (fileIndex !== -1) {
          localTourFiles.value[fileIndex] = {
            id: response.data.tour_id,
            name: response.data.tour_name,
            size: file.size,
            type: tourConfig.value,
            url: `/storage/${response.data.tour_path}/index.html`,
            isNew: false,
            uploadedAt: new Date().toISOString(),
            status: 'ready',
            tourId: response.data.tour_id,
            scenesCount: response.data.scenes_count,
          }
          
          // Make first tour active by default
          if (localTourFiles.value.length === 1) {
            localTourFiles.value[fileIndex].isActive = true
          }
          
          emitUpdate()
          emit('tour-imported', response.data)
        }
      } catch (error) {
        console.error('Ошибка при загрузке:', error.message || error)
        
        // Update file with error status
        const fileIndex = localTourFiles.value.findIndex(f => f.id === tempFileId)
        if (fileIndex !== -1) {
          localTourFiles.value[fileIndex].status = 'error'
          localTourFiles.value[fileIndex].error = error.message || 'Ошибка при загрузке'
          emitUpdate()
        }
      }
    }
  } catch (error) {
    console.error('Ошибка при загрузке файлов 360° тура:', error)
  } finally {
    isUploading.value = false
    // Reset file input
    if (fileInput.value) {
      fileInput.value.value = ''
    }
  }
}

// Remove tour file
const removeTourFile = (fileId) => {
  const index = localTourFiles.value.findIndex(file => file.id === fileId)
  if (index !== -1) {
    const file = localTourFiles.value[index]
    
    // Revoke object URL if it's a local file
    if (file.isNew && file.url.startsWith('blob:')) {
      URL.revokeObjectURL(file.url)
    }
    
    localTourFiles.value.splice(index, 1)
    emitUpdate()
  }
}

// Set tour as active
const setActiveTour = (fileId) => {
  localTourFiles.value.forEach(file => {
    file.isActive = file.id === fileId
  })
  emitUpdate()
}

// Format file size
const formatFileSize = (bytes) => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

// Get status info
const getStatusInfo = (status) => {
  const statusMap = {
    processing: { color: 'warning', text: 'Обработка', icon: 'tabler-loader' },
    ready: { color: 'success', text: 'Готов', icon: 'tabler-check' },
    error: { color: 'error', text: 'Ошибка', icon: 'tabler-alert-circle' },
  }
  return statusMap[status] || statusMap.processing
}

// Active tour
const activeTour = computed(() => 
  localTourFiles.value.find(file => file.isActive)
)

// Clean up object URLs on unmount
onBeforeUnmount(() => {
  localTourFiles.value.forEach(file => {
    if (file.isNew && file.url.startsWith('blob:')) {
      URL.revokeObjectURL(file.url)
    }
  })
})
</script>

<template>
  <VCard>
    <VCardText>
      <div class="d-flex align-center gap-3 mb-6">
        <VIcon
          icon="tabler-360"
          size="24"
          color="primary"
        />
        <h5 class="text-h5">
          360° виртуальный тур
        </h5>
        <VChip
          v-if="localTourFiles.length > 0"
          size="small"
          color="primary"
          variant="tonal"
        >
          {{ localTourFiles.length }} файлов
        </VChip>
      </div>

      <p class="text-body-2 text-medium-emphasis mb-6">
        Загрузите архив с файлами 360° тура, созданного в Marzipano Tool. 
        Этот инструмент позволяет создавать интерактивные панорамные туры с высоким качеством.
      </p>

      <!-- Upload Section -->
      <div class="mb-6">
        <div class="d-flex align-center justify-space-between mb-4">
          <h6 class="text-h6">Загрузка файлов</h6>
          
          <VBtn
            color="primary"
            :prepend-icon="tourConfig.icon"
            :loading="isUploading"
            @click="openFileDialog"
          >
            Загрузить {{ tourConfig.title }}
          </VBtn>
        </div>

        <input
          ref="fileInput"
          type="file"
          :accept="tourConfig.accept"
          multiple
          style="display: none"
          @change="handleFileUpload"
        />

        <VAlert
          type="info"
          variant="tonal"
        >
          <div class="text-body-2">
            <strong>{{ tourConfig.title }}:</strong> {{ tourConfig.description }}<br>
            Поддерживаемые форматы: {{ tourConfig.accept }}<br>
            Максимальный размер файла: 512MB
          </div>
        </VAlert>
      </div>

      <!-- Tour Files List -->
      <div v-if="localTourFiles.length > 0" class="mb-6">
        <h6 class="text-h6 mb-4">Загруженные туры</h6>

        <VRow>
          <VCol
            v-for="tourFile in localTourFiles"
            :key="tourFile.id"
            cols="12"
            md="6"
          >
            <VCard
              variant="outlined"
              :class="{ 'tour-active': tourFile.isActive }"
              class="tour-file-card"
            >
              <VCardText>
                <div class="d-flex align-center gap-3 mb-3">
                  <VAvatar
                    size="40"
                    :color="tourConfig.color"
                    variant="tonal"
                  >
                    <VIcon
                      :icon="tourConfig.icon"
                      size="20"
                    />
                  </VAvatar>

                  <div class="flex-grow-1">
                    <h6 class="text-h6 mb-1">{{ tourFile.name }}</h6>
                    <div class="d-flex align-center gap-2">
                      <VChip
                        size="x-small"
                        :color="tourConfig.color"
                        variant="tonal"
                      >
                        {{ tourConfig.title }}
                      </VChip>
                      
                      <VChip
                        size="x-small"
                        :color="getStatusInfo(tourFile.status).color"
                        variant="tonal"
                      >
                        <VIcon
                          start
                          :icon="getStatusInfo(tourFile.status).icon"
                          size="12"
                        />
                        {{ getStatusInfo(tourFile.status).text }}
                      </VChip>
                    </div>
                  </div>

                  <VBtn
                    icon
                    variant="text"
                    color="error"
                    size="small"
                    @click="removeTourFile(tourFile.id)"
                  >
                    <VIcon icon="tabler-trash" />
                  </VBtn>
                </div>

                <div class="d-flex align-center justify-space-between mb-3">
                  <div class="text-body-2">
                    <div>Размер: {{ formatFileSize(tourFile.size) }}</div>
                    <div class="text-caption text-medium-emphasis">
                      Загружен: {{ new Date(tourFile.uploadedAt).toLocaleDateString('ru-RU') }}
                    </div>
                  </div>

                  <VBtn
                    v-if="!tourFile.isActive && tourFile.status === 'ready'"
                    size="small"
                    color="primary"
                    variant="tonal"
                    @click="setActiveTour(tourFile.id)"
                  >
                    Сделать активным
                  </VBtn>
                  
                  <VChip
                    v-else-if="tourFile.isActive"
                    size="small"
                    color="success"
                  >
                    <VIcon start icon="tabler-star" size="14" />
                    Активный тур
                  </VChip>
                </div>

                <!-- Error message -->
                <div v-if="tourFile.status === 'error'" class="mb-3">
                  <VAlert
                    type="error"
                    variant="tonal"
                    density="compact"
                  >
                    <div class="text-caption">
                      {{ tourFile.error }}
                    </div>
                  </VAlert>
                </div>

                <!-- Tour Preview (if ready) -->
                <div v-if="tourFile.status === 'ready'" class="tour-preview">
                  <VDivider class="mb-3" />
                  
                  <div class="d-flex align-center gap-2 mb-2">
                    <VIcon icon="tabler-eye" size="16" />
                    <span class="text-body-2 font-weight-medium">
                      Предварительный просмотр ({{ tourFile.scenesCount }} сцен)
                    </span>
                  </div>
                  
                  <VCard
                    variant="outlined"
                    class="preview-placeholder"
                  >
                    <VCardText class="text-center pa-6">
                      <VIcon
                        icon="tabler-360-view"
                        size="48"
                        color="primary"
                        class="mb-2"
                      />
                      <p class="text-body-2 text-medium-emphasis">
                        360° тур готов к просмотру
                      </p>
                    </VCardText>
                  </VCard>
                </div>
              </VCardText>
            </VCard>
          </VCol>
        </VRow>
      </div>

      <!-- Empty State -->
      <div v-else class="text-center py-12">
        <VIcon
          icon="tabler-360-off"
          size="64"
          color="grey-lighten-1"
          class="mb-4"
        />
        <h6 class="text-h6 mb-2">360° тур не загружен</h6>
        <p class="text-body-2 text-medium-emphasis mb-4">
          Загрузите файлы виртуального тура для интерактивного просмотра проекта
        </p>
        <VBtn
          color="primary"
          prepend-icon="tabler-upload"
          @click="openFileDialog"
        >
          Загрузить первый тур
        </VBtn>
      </div>

      <!-- Active Tour Preview -->
      <div v-if="activeTour" class="mb-6">
        <VDivider class="mb-4" />
        
        <h6 class="text-h6 mb-3">Активный 360° тур на сайте</h6>
        
        <VCard variant="outlined">
          <VCardText>
            <div class="d-flex align-center justify-space-between mb-4">
              <div class="d-flex align-center gap-3">
                <VAvatar
                  size="40"
                  :color="tourConfig.color"
                  variant="tonal"
                >
                  <VIcon
                    :icon="tourConfig.icon"
                    size="20"
                  />
                </VAvatar>
                
                <div>
                  <h6 class="text-h6">{{ activeTour.name }}</h6>
                  <span class="text-body-2 text-medium-emphasis">
                    {{ tourConfig.title }}
                  </span>
                </div>
              </div>

              <VChip
                color="success"
                variant="tonal"
              >
                <VIcon start icon="tabler-star" size="14" />
                Активный
              </VChip>
            </div>

            <!-- Simulated 360 viewer -->
            <div class="simulated-360-viewer">
              <div class="d-flex align-center justify-center">
                <VIcon
                  icon="tabler-360-view"
                  size="64"
                  color="primary"
                  class="mb-3"
                />
              </div>
              <p class="text-center text-body-2 text-medium-emphasis">
                Здесь будет отображаться 360° тур на странице проекта
              </p>
            </div>
          </VCardText>
        </VCard>
      </div>

      <!-- Instructions -->
      <VAlert
        type="info"
        variant="tonal"
        class="mt-6"
      >
        <div class="text-body-2">
          <strong>Инструкция по созданию 360° тура с Marzipano:</strong><br>
          1. Создайте панорамные изображения в формате equirectangular (360° фото)<br>
          2. Откройте Marzipano Tool и загрузите ваши панорамы<br>
          3. Настройте тур: добавьте точки перехода, информационные метки<br>
          4. Экспортируйте готовый проект в ZIP архив<br>
          5. Загрузите архив через форму выше<br>
          6. Активируйте тур для отображения на сайте
        </div>
      </VAlert>

      <!-- Marzipano Tool Link -->
      <VAlert
        type="success"
        variant="tonal"
        class="mt-4"
      >
        <div class="d-flex align-center gap-2">
          <VIcon icon="tabler-external-link" size="16" />
          <div class="text-body-2">
            <strong>Marzipano Tool:</strong> 
            <a 
              href="https://www.marzipano.net/tool/" 
              target="_blank" 
              class="text-decoration-none"
            >
              www.marzipano.net/tool/
            </a> - Бесплатный веб-инструмент для создания интерактивных 360° туров (не требует установки)
          </div>
        </div>
      </VAlert>
    </VCardText>
  </VCard>
</template>

<style scoped>
.tour-file-card {
  transition: all 0.3s ease;
}

.tour-active {
  border-color: rgb(var(--v-theme-success)) !important;
  border-width: 2px !important;
  background-color: rgba(var(--v-theme-success), 0.05);
}

.preview-placeholder {
  background-color: rgba(var(--v-theme-surface-variant), 0.5);
}

.simulated-360-viewer {
  min-height: 200px;
  background: linear-gradient(135deg, 
    rgba(var(--v-theme-primary), 0.1) 0%, 
    rgba(var(--v-theme-secondary), 0.1) 100%);
  border-radius: 8px;
  padding: 2rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}
</style>
