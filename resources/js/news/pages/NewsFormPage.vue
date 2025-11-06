<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useApiClient } from '@/composables/useApi'
import TiptapEditor from '@/@core/components/TiptapEditor.vue'

const router = useRouter()
const route = useRoute()
const { apiGet, apiRequest } = useApiClient()

// Check if we're editing
const isEditMode = computed(() => !!route.params.id)
const newsId = computed(() => route.params.id)

// State
const isLoading = ref(false)
const isSaving = ref(false)
const featuredImagePreview = ref(null)
const featuredImageFile = ref(null)

// Form data
const formData = ref({
  title: '',
  slug: '',
  content: '',
  excerpt: '',
  category: 'company_news',
  is_featured: false,
  is_active: true,
  published_at: null
})

// Validation errors
const errors = ref({})

// Categories
const categories = [
  { value: 'company_news', title: 'Новости компании' },
  { value: 'promotions', title: 'Акции' },
  { value: 'events', title: 'События' }
]

// Auto-generate slug from title
watch(() => formData.value.title, (newTitle) => {
  if (!isEditMode.value || !formData.value.slug) {
    formData.value.slug = generateSlug(newTitle)
  }
})

// Generate slug
const generateSlug = (text) => {
  if (!text) return ''
  
  const translitMap = {
    'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'е': 'e', 'ё': 'yo', 'ж': 'zh',
    'з': 'z', 'и': 'i', 'й': 'y', 'к': 'k', 'л': 'l', 'м': 'm', 'н': 'n', 'о': 'o',
    'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'у': 'u', 'ф': 'f', 'х': 'h', 'ц': 'ts',
    'ч': 'ch', 'ш': 'sh', 'щ': 'sch', 'ъ': '', 'ы': 'y', 'ь': '', 'э': 'e', 'ю': 'yu',
    'я': 'ya', ' ': '-'
  }
  
  return text
    .toLowerCase()
    .split('')
    .map(char => translitMap[char] || char)
    .join('')
    .replace(/[^a-z0-9-]/g, '')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '')
}

// Load news for editing
const loadNews = async () => {
  if (!isEditMode.value) return

  isLoading.value = true
  try {
    const result = await apiGet(`/admin/news/${newsId.value}`)
    
    if (result?.success && result.data) {
      const data = result.data
      formData.value = {
        title: data.title,
        slug: data.slug,
        content: data.content,
        excerpt: data.excerpt || '',
        category: data.category,
        is_featured: data.is_featured,
        is_active: data.is_active,
        published_at: data.published_at ? new Date(data.published_at).toISOString().split('T')[0] : null
      }
      
      // Set featured image preview
      if (data.featured_image?.preview) {
        featuredImagePreview.value = data.featured_image.preview
      }
    }
  } catch (error) {
    console.error('Error loading news:', error)
    alert('Не удалось загрузить новость')
  } finally {
    isLoading.value = false
  }
}

// Handle image selection
const onImageSelected = (event) => {
  const file = event.target.files?.[0]
  if (!file) return

  featuredImageFile.value = file

  // Create preview
  const reader = new FileReader()
  reader.onload = (e) => {
    featuredImagePreview.value = e.target.result
  }
  reader.readAsDataURL(file)
}

// Remove image
const removeImage = () => {
  featuredImageFile.value = null
  featuredImagePreview.value = null
}

// Validate form
const validateForm = () => {
  errors.value = {}

  if (!formData.value.title) {
    errors.value.title = 'Название обязательно'
  }

  if (!formData.value.content) {
    errors.value.content = 'Содержание обязательно'
  }

  if (!formData.value.category) {
    errors.value.category = 'Категория обязательна'
  }

  return Object.keys(errors.value).length === 0
}

// Save news
const saveNews = async () => {
  if (!validateForm()) {
    return
  }

  isSaving.value = true
  try {
    const formDataToSend = new FormData()
    
    // Add text fields - convert values properly for FormData
    Object.keys(formData.value).forEach(key => {
      const value = formData.value[key]
      
      // Always add boolean fields
      if (typeof value === 'boolean') {
        formDataToSend.append(key, value ? '1' : '0')
        return
      }
      
      // Add other fields if they have values (empty strings are skipped for optional fields)
      if (value !== null && value !== undefined && value !== '') {
        formDataToSend.append(key, String(value))
      }
    })

    // Add image if selected
    if (featuredImageFile.value) {
      formDataToSend.append('featured_image', featuredImageFile.value)
    }

    const url = isEditMode.value 
      ? `/admin/news/${newsId.value}`
      : '/admin/news'

    // Log the FormData for debugging
    console.log('Sending FormData:')
    for (let [key, value] of formDataToSend.entries()) {
      console.log(`${key}:`, value)
    }

    // Use apiRequest like in ProjectGenplan.vue
    const result = await apiRequest(url, {
      method: 'POST',
      body: formDataToSend,
    })

    if (result?.success) {
      router.push('/news')
    } else if (result?.errors) {
      errors.value = result.errors
    }
  } catch (error) {
    console.error('Error saving news:', error)
    if (error.response?.data) {
      console.error('Error response:', error.response.data)
    }
    alert('Не удалось сохранить новость')
  } finally {
    isSaving.value = false
  }
}

// Cancel and go back
const cancel = () => {
  router.push('/news')
}

// Initialize
onMounted(() => {
  if (isEditMode.value) {
    loadNews()
  }
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h1 class="text-h4 mb-1">
          {{ isEditMode ? 'Редактировать новость' : 'Создать новость' }}
        </h1>
        <p class="text-body-1 text-medium-emphasis">
          Заполните форму для {{ isEditMode ? 'обновления' : 'создания' }} новости
        </p>
      </div>
    </div>

    <!-- Loading -->
    <VProgressLinear
      v-if="isLoading"
      indeterminate
      color="primary"
      class="mb-4"
    />

    <!-- Form -->
    <VCard v-if="!isLoading">
      <VCardText>
        <VForm @submit.prevent="saveNews">
          <VRow>
            <!-- Title -->
            <VCol cols="12">
              <VTextField
                v-model="formData.title"
                label="Название новости"
                placeholder="Введите название новости"
                :error-messages="errors.title"
                required
              />
            </VCol>

            <!-- Slug -->
            <VCol cols="12">
              <VTextField
                v-model="formData.slug"
                label="URL-slug"
                placeholder="url-slug-novosti"
                hint="Автоматически генерируется из названия"
                persistent-hint
                :error-messages="errors.slug"
              />
            </VCol>

            <!-- Category -->
            <VCol cols="12" md="6">
              <VSelect
                v-model="formData.category"
                label="Категория"
                :items="categories"
                item-title="title"
                item-value="value"
                :error-messages="errors.category"
                required
              />
            </VCol>

            <!-- Published At -->
            <VCol cols="12" md="6">
              <VTextField
                v-model="formData.published_at"
                label="Дата публикации"
                type="date"
                :error-messages="errors.published_at"
              />
            </VCol>

            <!-- Excerpt -->
            <VCol cols="12">
              <VTextarea
                v-model="formData.excerpt"
                label="Краткое описание"
                placeholder="Краткое описание новости"
                rows="3"
                :error-messages="errors.excerpt"
              />
            </VCol>

            <!-- Content -->
            <VCol cols="12">
              <div class="mb-2">
                <label class="text-body-1 font-weight-medium">
                  Содержание новости <span class="text-error">*</span>
                </label>
              </div>
              <VCard
                variant="outlined"
                :class="{ 'border-error': errors.content }"
              >
                <TiptapEditor
                  v-model="formData.content"
                  placeholder="Введите текст новости..."
                />
              </VCard>
              <div
                v-if="errors.content"
                class="text-error text-caption mt-1"
              >
                {{ errors.content }}
              </div>
            </VCol>

            <!-- Featured Image -->
            <VCol cols="12">
              <div class="mb-2">
                <label class="text-body-1 font-weight-medium">
                  Главное изображение
                </label>
              </div>

              <!-- Image Preview -->
              <div v-if="featuredImagePreview" class="mb-4">
                <VCard variant="outlined" class="d-inline-block">
                  <VImg
                    :src="featuredImagePreview"
                    width="300"
                    height="200"
                    cover
                  />
                  <VCardActions>
                    <VBtn
                      size="small"
                      color="error"
                      variant="text"
                      @click="removeImage"
                    >
                      <VIcon icon="tabler-trash" class="me-1" />
                      Удалить
                    </VBtn>
                  </VCardActions>
                </VCard>
              </div>

              <!-- File Input -->
              <VFileInput
                label="Выберите изображение"
                accept="image/jpeg,image/png,image/jpg,image/webp"
                prepend-icon="tabler-photo"
                :error-messages="errors.featured_image"
                @change="onImageSelected"
              />
              <div class="text-caption text-medium-emphasis">
                Рекомендуемый размер: 1200x800px. Максимальный размер: 5MB
              </div>
            </VCol>

            <!-- Switches -->
            <VCol cols="12" md="6">
              <VSwitch
                v-model="formData.is_active"
                label="Активна"
                color="success"
                hide-details
              />
            </VCol>

            <VCol cols="12" md="6">
              <VSwitch
                v-model="formData.is_featured"
                label="Рекомендуемая"
                color="primary"
                hide-details
              />
            </VCol>
          </VRow>

          <!-- Actions -->
          <VDivider class="my-6" />

          <div class="d-flex gap-4">
            <VBtn
              color="primary"
              type="submit"
              :loading="isSaving"
              :disabled="isSaving"
            >
              <VIcon icon="tabler-check" class="me-1" />
              {{ isEditMode ? 'Сохранить изменения' : 'Создать новость' }}
            </VBtn>
            <VBtn
              variant="outlined"
              @click="cancel"
              :disabled="isSaving"
            >
              <VIcon icon="tabler-x" class="me-1" />
              Отмена
            </VBtn>
          </div>
        </VForm>
      </VCardText>
    </VCard>
  </div>
</template>

