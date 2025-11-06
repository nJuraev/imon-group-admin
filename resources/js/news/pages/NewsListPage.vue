<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useApiClient } from '@/composables/useApi'

const router = useRouter()
const { apiGet, apiDelete } = useApiClient()

// State
const news = ref([])
const isLoading = ref(false)
const search = ref('')
const categoryFilter = ref(null)
const statusFilter = ref(null)

// Pagination
const currentPage = ref(1)
const perPage = ref(15)
const totalPages = ref(1)
const totalItems = ref(0)

// Categories
const categories = [
  { value: 'company_news', title: 'Новости компании' },
  { value: 'promotions', title: 'Акции' },
  { value: 'events', title: 'События' }
]

// Status options
const statusOptions = [
  { value: true, title: 'Активные' },
  { value: false, title: 'Неактивные' }
]

// Table headers
const headers = [
  { title: 'Изображение', key: 'featured_image', sortable: false, width: 100 },
  { title: 'Название', key: 'title', sortable: true },
  { title: 'Категория', key: 'category', sortable: true, width: 150 },
  { title: 'Статус', key: 'is_active', sortable: true, width: 120 },
  { title: 'Просмотры', key: 'views_count', sortable: true, width: 120 },
  { title: 'Дата публикации', key: 'published_at', sortable: true, width: 150 },
  { title: 'Действия', key: 'actions', sortable: false, width: 150 }
]

// Load news
const loadNews = async () => {
  isLoading.value = true
  try {
    const params = {
      page: currentPage.value,
      per_page: perPage.value
    }

    if (search.value) {
      params.search = search.value
    }
    if (categoryFilter.value) {
      params.category = categoryFilter.value
    }
    if (statusFilter.value !== null) {
      params.is_active = statusFilter.value
    }

    const result = await apiGet('/admin/news', params)
    
    if (result?.success) {
      news.value = result.data
      if (result.meta) {
        currentPage.value = result.meta.current_page
        totalPages.value = result.meta.last_page
        totalItems.value = result.meta.total
        perPage.value = result.meta.per_page
      }
    }
  } catch (error) {
    console.error('Error loading news:', error)
  } finally {
    isLoading.value = false
  }
}

// Delete news
const deleteNews = async (item) => {
  if (!confirm(`Вы уверены, что хотите удалить новость "${item.title}"?`)) {
    return
  }

  try {
    const result = await apiDelete(`/admin/news/${item.id}`)
    if (result?.success) {
      await loadNews()
    }
  } catch (error) {
    console.error('Error deleting news:', error)
    alert('Не удалось удалить новость')
  }
}

// Navigate to create page
const createNews = () => {
  router.push('/news/create')
}

// Navigate to edit page
const editNews = (item) => {
  router.push(`/news/${item.id}/edit`)
}

// Get category name
const getCategoryName = (category) => {
  const cat = categories.find(c => c.value === category)
  return cat ? cat.title : category
}

// Get status chip color
const getStatusColor = (isActive) => {
  return isActive ? 'success' : 'error'
}

// Format date
const formatDate = (dateString) => {
  if (!dateString) return '-'
  const date = new Date(dateString)
  return date.toLocaleDateString('ru-RU', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric'
  })
}

// Watch filters
const applyFilters = () => {
  currentPage.value = 1
  loadNews()
}

// Initialize
onMounted(() => {
  loadNews()
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h1 class="text-h4 mb-1">Новости</h1>
        <p class="text-body-1 text-medium-emphasis">
          Управление новостями компании
        </p>
      </div>
      <VBtn
        color="primary"
        prepend-icon="tabler-plus"
        @click="createNews"
      >
        Создать новость
      </VBtn>
    </div>

    <!-- Filters -->
    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="4">
            <VTextField
              v-model="search"
              label="Поиск по названию"
              placeholder="Введите название новости"
              prepend-inner-icon="tabler-search"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
          <VCol cols="12" md="4">
            <VSelect
              v-model="categoryFilter"
              label="Категория"
              :items="categories"
              item-title="title"
              item-value="value"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
          <VCol cols="12" md="4">
            <VSelect
              v-model="statusFilter"
              label="Статус"
              :items="statusOptions"
              item-title="title"
              item-value="value"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Data Table -->
    <VCard>
      <VDataTable
        :headers="headers"
        :items="news"
        :loading="isLoading"
        :items-per-page="perPage"
        hide-default-footer
      >
        <!-- Featured Image -->
        <template #item.featured_image="{ item }">
          <div class="py-2">
            <VImg
              v-if="item.featured_image?.thumb"
              :src="item.featured_image.thumb"
              width="60"
              height="60"
              cover
              class="rounded"
            />
            <VIcon
              v-else
              icon="tabler-photo"
              size="40"
              color="grey-lighten-2"
            />
          </div>
        </template>

        <!-- Title -->
        <template #item.title="{ item }">
          <div class="py-2">
            <div class="font-weight-medium">{{ item.title }}</div>
            <div
              v-if="item.excerpt"
              class="text-caption text-medium-emphasis text-truncate"
              style="max-width: 300px;"
            >
              {{ item.excerpt }}
            </div>
          </div>
        </template>

        <!-- Category -->
        <template #item.category="{ item }">
          <VChip
            size="small"
            color="primary"
            variant="tonal"
          >
            {{ getCategoryName(item.category) }}
          </VChip>
        </template>

        <!-- Status -->
        <template #item.is_active="{ item }">
          <VChip
            size="small"
            :color="getStatusColor(item.is_active)"
            variant="tonal"
          >
            {{ item.is_active ? 'Активна' : 'Неактивна' }}
          </VChip>
        </template>

        <!-- Views Count -->
        <template #item.views_count="{ item }">
          <div class="d-flex align-center">
            <VIcon
              icon="tabler-eye"
              size="18"
              class="me-1"
            />
            {{ item.views_count }}
          </div>
        </template>

        <!-- Published At -->
        <template #item.published_at="{ item }">
          {{ formatDate(item.published_at) }}
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <div class="d-flex gap-1">
            <VBtn
              icon
              size="small"
              variant="text"
              color="primary"
              @click="editNews(item)"
            >
              <VIcon icon="tabler-edit" />
              <VTooltip activator="parent" location="top">
                Редактировать
              </VTooltip>
            </VBtn>
            <VBtn
              icon
              size="small"
              variant="text"
              color="error"
              @click="deleteNews(item)"
            >
              <VIcon icon="tabler-trash" />
              <VTooltip activator="parent" location="top">
                Удалить
              </VTooltip>
            </VBtn>
          </div>
        </template>
      </VDataTable>

      <!-- Pagination -->
      <VDivider />
      <VCardText class="d-flex justify-space-between align-center flex-wrap">
        <div class="text-body-2">
          Показано {{ news.length }} из {{ totalItems }} записей
        </div>
        <VPagination
          v-model="currentPage"
          :length="totalPages"
          :total-visible="7"
          @update:model-value="loadNews"
        />
      </VCardText>
    </VCard>
  </div>
</template>

