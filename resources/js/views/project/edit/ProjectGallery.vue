<script setup>
import { $api } from '@/utils/api'

const props = defineProps({
  projectId: {
    type: [Number, String],
    required: true,
  },
  photos: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['update:photos', 'photos-uploaded'])

// Local reactive copy
const localPhotos = ref([...props.photos])

// Snackbar for notifications
const snackbar = ref({
  show: false,
  message: '',
  color: 'error',
})

const showNotification = (message, color = 'error') => {
  snackbar.value = {
    show: true,
    message,
    color,
  }
}

// Watch for prop changes
watch(() => props.photos, (newPhotos) => {
  localPhotos.value = [...newPhotos]
}, { deep: true })

// Emit changes
const emitUpdate = () => {
  emit('update:photos', [...localPhotos.value])
}

// File upload handling
const fileInput = ref(null)
const isUploading = ref(false)
const uploadProgress = ref(0)

const openFileDialog = () => {
  fileInput.value?.click()
}

/**
 * Optimize image before upload
 * - Resize to reasonable dimensions (max 2560x1440)
 * - Keep original format (JPG/PNG) for compatibility
 * - Compress JPG with good quality (92%)
 * - This prevents 413 errors with large files
 */
const optimizeImage = async (file, maxWidth = 2560, maxHeight = 1440) => {
  return new Promise((resolve, reject) => {
    const img = new Image()
    const canvas = document.createElement('canvas')
    const ctx = canvas.getContext('2d')

    img.onload = () => {
      let { width, height } = img

      // Calculate new dimensions maintaining aspect ratio
      if (width > maxWidth || height > maxHeight) {
        const ratio = Math.min(maxWidth / width, maxHeight / height)
        width = Math.round(width * ratio)
        height = Math.round(height * ratio)
      }

      canvas.width = width
      canvas.height = height

      // Draw image with high quality
      ctx.imageSmoothingEnabled = true
      ctx.imageSmoothingQuality = 'high'
      ctx.drawImage(img, 0, 0, width, height)

      // Determine output format based on original file type
      const mimeType = file.type === 'image/png' ? 'image/png' : 'image/jpeg'
      const quality = mimeType === 'image/jpeg' ? 0.92 : 1.0 // PNG doesn't use quality param

      // Convert to blob keeping original format
      canvas.toBlob(
        (blob) => {
          if (!blob) {
            reject(new Error('Failed to optimize image'))
            return
          }

          // Create file from blob with original extension
          const extension = file.name.split('.').pop()
          const baseName = file.name.replace(/\.[^/.]+$/, '')
          const optimizedFile = new File(
            [blob],
            `${baseName}.${extension}`,
            { type: mimeType }
          )

          resolve(optimizedFile)
        },
        mimeType,
        quality
      )
    }

    img.onerror = () => reject(new Error('Failed to load image'))
    img.src = URL.createObjectURL(file)
  })
}

const handleFileUpload = async (event) => {
  const files = Array.from(event.target.files)
  if (!files.length) return

  isUploading.value = true
  uploadProgress.value = 0

  const errors = []
  const successCount = { value: 0 }
  const totalFiles = files.length

  try {
    for (let i = 0; i < files.length; i++) {
      const file = files[i]
      
      // Validate file type
      if (!file.type.startsWith('image/')) {
        errors.push(`${file.name}: не является изображением`)
        continue
      }

      // Validate file size (50MB limit)
      if (file.size > 50 * 1024 * 1024) {
        errors.push(`${file.name}: размер превышает 50MB`)
        continue
      }

      try {
        // Optimize image to prevent 413 errors with large files
        const optimizedFile = await optimizeImage(file)
        
        // Upload optimized file
        const formData = new FormData()
        formData.append('photo', optimizedFile)
        formData.append('alt', file.name.replace(/\.[^/.]+$/, ''))
        formData.append('order', localPhotos.value.length + successCount.value)

        const response = await $api(`/admin/projects/${props.projectId}/photos`, {
          method: 'POST',
          body: formData,
        })

        // Add to local photos
        localPhotos.value.push(response.data)
        successCount.value++

        // Update progress
        uploadProgress.value = Math.round(((i + 1) / totalFiles) * 100)
      } catch (uploadError) {
        console.error('Upload error:', uploadError)
        errors.push(`${file.name}: ошибка загрузки`)
      }
    }

    // Show results
    if (successCount.value > 0) {
      showNotification(
        `Успешно загружено ${successCount.value} из ${totalFiles} фото`,
        'success'
      )
      emitUpdate()
      emit('photos-uploaded', localPhotos.value)
    }

    if (errors.length > 0) {
      console.error('Upload errors:', errors)
      showNotification(
        errors.length === totalFiles
          ? 'Не удалось загрузить фотографии'
          : `Частичная загрузка: ${errors.length} ошибок`,
        errors.length === totalFiles ? 'error' : 'warning'
      )
    }
  } catch (error) {
    console.error('Ошибка при загрузке файлов:', error)
    showNotification('Произошла ошибка при загрузке файлов', 'error')
  } finally {
    isUploading.value = false
    uploadProgress.value = 0
    // Reset file input
    if (fileInput.value) {
      fileInput.value.value = ''
    }
  }
}

// Remove photo
const isDeleting = ref(false)

const removePhoto = async (photoId) => {
  const index = localPhotos.value.findIndex(photo => photo.id === photoId)
  if (index === -1) return

  if (!confirm('Вы уверены, что хотите удалить это фото?')) {
    return
  }

  isDeleting.value = true

  try {
    await $api(`/admin/projects/${props.projectId}/photos/${photoId}`, {
      method: 'DELETE',
    })
    
    localPhotos.value.splice(index, 1)
    emitUpdate()
    
    showNotification('Фото успешно удалено', 'success')
  } catch (error) {
    console.error('Delete error:', error)
    showNotification('Не удалось удалить фото', 'error')
  } finally {
    isDeleting.value = false
  }
}

// Update photo alt text
const isUpdating = ref(false)

const updatePhotoAlt = async (photoId, newAlt) => {
  const photo = localPhotos.value.find(p => p.id === photoId)
  if (!photo) return

  // Update locally immediately for better UX
  const oldAlt = photo.alt
  photo.alt = newAlt

  try {
    await $api(`/admin/projects/${props.projectId}/photos/${photoId}`, {
      method: 'PATCH',
      body: {
        alt: newAlt,
      },
    })
    
    emitUpdate()
  } catch (error) {
    console.error('Update error:', error)
    // Revert on error
    photo.alt = oldAlt
    showNotification('Не удалось обновить описание', 'error')
  }
}

// Drag and drop for reordering
const draggedIndex = ref(-1)
const isReordering = ref(false)

const handleDragStart = (index) => {
  draggedIndex.value = index
}

const handleDragOver = (event) => {
  event.preventDefault()
}

const handleDrop = async (index) => {
  event.preventDefault()
  
  if (draggedIndex.value === -1 || draggedIndex.value === index) {
    draggedIndex.value = -1
    return
  }

  isReordering.value = true

  try {
    const draggedPhoto = localPhotos.value[draggedIndex.value]
    
    // Update locally
    localPhotos.value.splice(draggedIndex.value, 1)
    localPhotos.value.splice(index, 0, draggedPhoto)

    // Prepare new order for all photos
    const newOrder = localPhotos.value.map((photo, idx) => ({
      id: photo.id,
      order: idx,
    }))

    // Send to server
    await $api(`/admin/projects/${props.projectId}/photos/reorder`, {
      method: 'POST',
      body: {
        photos: newOrder,
      },
    })

    emitUpdate()
    showNotification('Порядок фотографий обновлен', 'success')
  } catch (error) {
    console.error('Reorder error:', error)
    // Revert on error
    localPhotos.value = [...props.photos]
    showNotification('Не удалось изменить порядок', 'error')
  } finally {
    draggedIndex.value = -1
    isReordering.value = false
  }
}
</script>

<template>
  <VCard>
    <VCardText>
      <div class="d-flex align-center gap-3 mb-6">
        <VIcon
          icon="tabler-photo"
          size="24"
          color="primary"
        />
        <h5 class="text-h5">
          Галерея проекта
        </h5>
        <VChip
          size="small"
          color="primary"
          variant="tonal"
        >
          {{ localPhotos.length }} фото
        </VChip>
      </div>

      <!-- Upload Area -->
      <div class="mb-6">
        <VBtn
          color="primary"
          prepend-icon="tabler-upload"
          :loading="isUploading"
          :disabled="isReordering"
          @click="openFileDialog"
        >
          Загрузить фотографии
        </VBtn>
        
        <input
          ref="fileInput"
          type="file"
          multiple
          accept="image/*"
          style="display: none"
          @change="handleFileUpload"
        />
        
        <p class="text-body-2 text-medium-emphasis mt-2 mb-0">
          Поддерживаемые форматы: JPG, PNG, WebP, GIF. Максимальный размер: 50MB.<br>
          Большие изображения автоматически оптимизируются (макс. 2560x1440) перед загрузкой.
        </p>

        <!-- Upload Progress -->
        <VProgressLinear
          v-if="isUploading && uploadProgress > 0"
          :model-value="uploadProgress"
          color="primary"
          height="6"
          rounded
          class="mt-3"
        />
      </div>

      <!-- Photos Grid -->
      <div v-if="localPhotos.length > 0">
        <div class="text-body-2 text-medium-emphasis mb-4">
          Перетащите изображения для изменения порядка
        </div>

        <VRow>
          <VCol
            v-for="(photo, index) in localPhotos"
            :key="photo.id"
            cols="12"
            sm="6"
            md="4"
            lg="3"
          >
            <VCard
              class="photo-card"
              :class="{ 'photo-dragging': draggedIndex === index }"
              draggable="true"
              @dragstart="handleDragStart(index)"
              @dragover="handleDragOver"
              @drop="handleDrop(index)"
            >
              <!-- Photo Image -->
              <div class="photo-container">
                <VImg
                  :src="photo.url"
                  :alt="photo.alt"
                  aspect-ratio="16/9"
                  cover
                  class="photo-image"
                >
                  <!-- Loading state -->
                  <template #placeholder>
                    <div class="d-flex align-center justify-center fill-height">
                      <VProgressCircular
                        color="grey-lighten-4"
                        indeterminate
                      />
                    </div>
                  </template>
                </VImg>

                <!-- Overlay with actions -->
                <div class="photo-overlay">
                  <VBtn
                    icon
                    variant="tonal"
                    color="error"
                    size="small"
                    :loading="isDeleting"
                    @click="removePhoto(photo.id)"
                  >
                    <VIcon icon="tabler-trash" />
                  </VBtn>
                </div>

                <!-- Order number -->
                <VChip
                  size="x-small"
                  color="primary"
                  class="photo-order-badge"
                >
                  {{ index + 1 }}
                </VChip>
              </div>

              <!-- Photo Info -->
              <VCardText class="pa-3">
                <AppTextField
                  :model-value="photo.alt"
                  label="Описание"
                  placeholder="Описание изображения"
                  variant="outlined"
                  density="compact"
                  hide-details
                  @update:model-value="updatePhotoAlt(photo.id, $event)"
                />
              </VCardText>
            </VCard>
          </VCol>
        </VRow>
      </div>

      <!-- Empty State -->
      <div v-else class="text-center py-12">
        <VIcon
          icon="tabler-photo-off"
          size="64"
          color="grey-lighten-1"
          class="mb-4"
        />
        <h6 class="text-h6 mb-2">Нет загруженных фотографий</h6>
        <p class="text-body-2 text-medium-emphasis mb-4">
          Загрузите фотографии проекта для отображения на сайте
        </p>
        <VBtn
          color="primary"
          prepend-icon="tabler-upload"
          @click="openFileDialog"
        >
          Загрузить первое фото
        </VBtn>
      </div>

      <!-- Upload Instructions -->
      <VAlert
        v-if="localPhotos.length > 0"
        type="info"
        variant="tonal"
        class="mt-6"
      >
        <div class="text-body-2">
          <strong>Рекомендации:</strong><br>
          • Используйте высококачественные изображения<br>
          • Первое изображение будет использоваться как главное фото проекта<br>
          • Оптимальное соотношение сторон: 16:9 или 4:3<br>
          • Большие файлы (>2560x1440) автоматически уменьшаются для ускорения загрузки<br>
          • Оригинальный формат сохраняется (JPG/PNG)<br>
          • Миниатюры (300x300 WebP) и превью (800x600 WebP) создаются на сервере
        </div>
      </VAlert>

      <!-- Reordering indicator -->
      <VOverlay
        :model-value="isReordering"
        contained
        class="align-center justify-center"
      >
        <VProgressCircular
          indeterminate
          size="64"
          color="primary"
        />
        <div class="text-h6 mt-4">Сохранение порядка...</div>
      </VOverlay>
    </VCardText>

    <!-- Snackbar for notifications -->
    <VSnackbar
      v-model="snackbar.show"
      :color="snackbar.color"
      location="top right"
      :timeout="4000"
    >
      {{ snackbar.message }}
      <template #actions>
        <VBtn
          variant="text"
          @click="snackbar.show = false"
        >
          Закрыть
        </VBtn>
      </template>
    </VSnackbar>
  </VCard>
</template>

<style scoped>
.photo-card {
  transition: all 0.3s ease;
  cursor: grab;
}

.photo-card:active {
  cursor: grabbing;
}

.photo-dragging {
  opacity: 0.5;
  transform: rotate(5deg);
}

.photo-container {
  position: relative;
}

.photo-image {
  transition: transform 0.3s ease;
}

.photo-card:hover .photo-image {
  transform: scale(1.05);
}

.photo-overlay {
  position: absolute;
  top: 8px;
  right: 8px;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.photo-card:hover .photo-overlay {
  opacity: 1;
}

.photo-order-badge {
  position: absolute;
  bottom: 8px;
  left: 8px;
}
</style>
