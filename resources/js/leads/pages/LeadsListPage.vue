<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useApiClient } from '@/composables/useApi'

const router = useRouter()
const { apiGet, apiDelete, apiPost } = useApiClient()

// State
const leads = ref([])
const isLoading = ref(false)
const search = ref('')
const statusFilter = ref(null)
const sourceFilter = ref(null)
const interestTypeFilter = ref(null)
const showAvailable = ref(false)

// Pagination
const currentPage = ref(1)
const perPage = ref(15)
const totalPages = ref(1)
const totalItems = ref(0)

// Filters options
const statusOptions = [
  { value: 'new', title: 'Новая' },
  { value: 'in_progress', title: 'В обработке' },
  { value: 'on_hold', title: 'На паузе' },
  { value: 'qualified', title: 'Готов к продаже' },
  { value: 'sold', title: 'Продана' },
  { value: 'rejected', title: 'Отклонена' }
]

const sourceOptions = [
  { value: 'website', title: 'Сайт' },
  { value: 'phone', title: 'Телефон' },
  { value: 'email', title: 'Email' },
  { value: 'social_media', title: 'Соцсети' },
  { value: 'advertising', title: 'Реклама' },
  { value: 'referral', title: 'Рекомендация' }
]

const interestTypeOptions = [
  { value: 'apartment', title: 'Квартира' },
  { value: 'commercial', title: 'Коммерция' },
  { value: 'parking', title: 'Парковка' },
  { value: 'storage', title: 'Кладовая' },
  { value: 'penthouse', title: 'Пентхаус' }
]

// Table headers
const headers = [
  { title: 'ID', key: 'id', sortable: true, width: 80 },
  { title: 'Имя', key: 'name', sortable: true },
  { title: 'Телефон', key: 'phone', sortable: false, width: 150 },
  { title: 'Интерес', key: 'interest_type', sortable: true, width: 120 },
  { title: 'Статус', key: 'status', sortable: true, width: 150 },
  { title: 'Источник', key: 'source', sortable: true, width: 120 },
  { title: 'Менеджер', key: 'manager', sortable: false, width: 150 },
  { title: 'Дата', key: 'created_at', sortable: true, width: 120 },
  { title: 'Действия', key: 'actions', sortable: false, width: 150 }
]

// Load leads
const loadLeads = async () => {
  isLoading.value = true
  try {
    const params = {
      page: currentPage.value,
      per_page: perPage.value,
      show_available: showAvailable.value
    }

    if (search.value) params.search = search.value
    if (statusFilter.value) params.status = statusFilter.value
    if (sourceFilter.value) params.source = sourceFilter.value
    if (interestTypeFilter.value) params.interest_type = interestTypeFilter.value

    const result = await apiGet('/admin/leads', params)
    
    if (result?.success) {
      leads.value = result.data
      if (result.meta) {
        currentPage.value = result.meta.current_page
        totalPages.value = result.meta.last_page
        totalItems.value = result.meta.total
        perPage.value = result.meta.per_page
      }
    }
  } catch (error) {
    console.error('Error loading leads:', error)
  } finally {
    isLoading.value = false
  }
}

// Take lead in work
const takeInWork = async (item) => {
  try {
    const result = await apiPost(`/admin/leads/${item.id}/take-in-work`)
    if (result?.success) {
      alert(result.message)
      await loadLeads()
    }
  } catch (error) {
    console.error('Error taking lead in work:', error)
    const message = error.response?.data?.message || 'Не удалось взять заявку в работу'
    alert(message)
  }
}

// Put lead on hold
const putOnHold = async (item) => {
  try {
    const result = await apiPost(`/admin/leads/${item.id}/put-on-hold`)
    if (result?.success) {
      alert(result.message)
      await loadLeads()
    }
  } catch (error) {
    console.error('Error putting lead on hold:', error)
    alert('Не удалось перевести заявку на паузу')
  }
}

// Mark lead as qualified
const markQualified = async (item) => {
  if (!confirm(`Перевести заявку от "${item.name}" в статус "Готов к продаже"?`)) {
    return
  }

  try {
    const result = await apiPost(`/admin/leads/${item.id}/mark-qualified`)
    if (result?.success) {
      alert(result.message)
      await loadLeads()
    }
  } catch (error) {
    console.error('Error marking lead as qualified:', error)
    alert('Не удалось обновить статус заявки')
  }
}

// Mark lead as sold
const markSold = async (item) => {
  const clientId = prompt(`Введите ID клиента для оформления продажи заявки от "${item.name}":`)
  if (!clientId) {
    return
  }

  try {
    const result = await apiPost(`/admin/leads/${item.id}/mark-sold`, {
      client_id: parseInt(clientId)
    })
    if (result?.success) {
      alert(result.message)
      await loadLeads()
    }
  } catch (error) {
    console.error('Error marking lead as sold:', error)
    alert('Не удалось оформить продажу: ' + (error.response?.data?.message || error.message))
  }
}

// Delete lead
const deleteLead = async (item) => {
  if (!confirm(`Вы уверены, что хотите удалить заявку от "${item.name}"?`)) {
    return
  }

  try {
    const result = await apiDelete(`/admin/leads/${item.id}`)
    if (result?.success) {
      await loadLeads()
    }
  } catch (error) {
    console.error('Error deleting lead:', error)
    alert('Не удалось удалить заявку')
  }
}

// Navigate to create page
const createLead = () => {
  router.push('/leads/create')
}

// Navigate to edit page
const editLead = (item) => {
  router.push(`/leads/${item.id}/edit`)
}

// Get status chip color
const getStatusColor = (status) => {
  const colors = {
    new: 'info',
    in_progress: 'warning',
    on_hold: 'orange',
    qualified: 'purple',
    sold: 'success',
    rejected: 'error'
  }
  return colors[status] || 'default'
}

// Get status label
const getStatusLabel = (status) => {
  const option = statusOptions.find(s => s.value === status)
  return option ? option.title : status
}

// Get interest type label
const getInterestTypeLabel = (type) => {
  const option = interestTypeOptions.find(t => t.value === type)
  return option ? option.title : type
}

// Get source label
const getSourceLabel = (source) => {
  const option = sourceOptions.find(s => s.value === source)
  return option ? option.title : source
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

// Apply filters
const applyFilters = () => {
  currentPage.value = 1
  loadLeads()
}

// Clear filters
const clearFilters = () => {
  search.value = ''
  statusFilter.value = null
  sourceFilter.value = null
  interestTypeFilter.value = null
  showAvailable.value = false
  applyFilters()
}

// Toggle available leads
const toggleAvailableLeads = () => {
  showAvailable.value = !showAvailable.value
  applyFilters()
}

// Initialize
onMounted(() => {
  loadLeads()
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h1 class="text-h4 mb-1">Заявки (Лиды)</h1>
        <p class="text-body-1 text-medium-emphasis">
          {{ showAvailable ? 'Доступные для взятия в работу заявки' : 'Управление заявками от потенциальных клиентов' }}
        </p>
      </div>
      <div class="d-flex gap-2">
        <VBtn
          :color="showAvailable ? 'success' : 'secondary'"
          :variant="showAvailable ? 'elevated' : 'outlined'"
          prepend-icon="mdi-inbox-arrow-down"
          @click="toggleAvailableLeads"
        >
          {{ showAvailable ? 'Мои заявки' : 'Доступные заявки' }}
        </VBtn>
        <VBtn
          color="primary"
          prepend-icon="mdi-plus"
          @click="createLead"
        >
          Создать заявку
        </VBtn>
      </div>
    </div>

    <!-- Filters -->
    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol cols="12" md="3">
            <VTextField
              v-model="search"
              label="Поиск"
              placeholder="Имя, телефон, email..."
              prepend-inner-icon="mdi-magnify"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="statusFilter"
              label="Статус"
              :items="statusOptions"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="sourceFilter"
              label="Источник"
              :items="sourceOptions"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
          <VCol cols="12" md="3">
            <VSelect
              v-model="interestTypeFilter"
              label="Тип интереса"
              :items="interestTypeOptions"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
        </VRow>
        <VRow v-if="search || statusFilter || sourceFilter || interestTypeFilter">
          <VCol cols="12">
            <VBtn
              variant="text"
              color="secondary"
              prepend-icon="mdi-filter-off"
              @click="clearFilters"
            >
              Очистить фильтры
            </VBtn>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Table -->
    <VCard>
      <VDataTableServer
        v-model:page="currentPage"
        v-model:items-per-page="perPage"
        :headers="headers"
        :items="leads"
        :items-length="totalItems"
        :loading="isLoading"
        loading-text="Загрузка заявок..."
        no-data-text="Заявки не найдены"
        @update:options="loadLeads"
      >
        <!-- Interest Type -->
        <template #item.interest_type="{ item }">
          <VChip size="small" color="primary" variant="tonal">
            {{ getInterestTypeLabel(item.interest_type) }}
          </VChip>
        </template>

        <!-- Status -->
        <template #item.status="{ item }">
          <VChip
            size="small"
            :color="getStatusColor(item.status)"
          >
            {{ getStatusLabel(item.status) }}
          </VChip>
        </template>

        <!-- Source -->
        <template #item.source="{ item }">
          {{ getSourceLabel(item.source) }}
        </template>

        <!-- Manager -->
        <template #item.manager="{ item }">
          <span v-if="item.manager">
            {{ item.manager.name }}
          </span>
          <span v-else class="text-medium-emphasis">
            Не назначен
          </span>
        </template>

        <!-- Created At -->
        <template #item.created_at="{ item }">
          {{ formatDate(item.created_at) }}
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <div class="d-flex gap-1">
            <!-- Взять в работу (только для новых заявок без менеджера) -->
            <VBtn
              v-if="item.status === 'new' && !item.manager_id"
              icon="mdi-hand-back-right"
              size="small"
              variant="text"
              color="success"
              title="Взять в работу"
              @click="takeInWork(item)"
            />
            
            <!-- На паузу (только для своих заявок в работе) -->
            <VBtn
              v-if="item.status === 'in_progress' && item.manager_id"
              icon="mdi-pause"
              size="small"
              variant="text"
              color="orange"
              title="На паузу"
              @click="putOnHold(item)"
            />

            <!-- Готов к продаже (для заявок в работе или на паузе) -->
            <VBtn
              v-if="['in_progress', 'on_hold'].includes(item.status)"
              icon="mdi-check-circle"
              size="small"
              variant="text"
              color="purple"
              title="Готов к продаже"
              @click="markQualified(item)"
            />

            <!-- Оформить продажу (для готовых к продаже) -->
            <VBtn
              v-if="item.status === 'qualified'"
              icon="mdi-currency-usd"
              size="small"
              variant="text"
              color="success"
              title="Оформить продажу"
              @click="markSold(item)"
            />
            
            <!-- Редактировать -->
            <VBtn
              icon="mdi-pencil"
              size="small"
              variant="text"
              color="primary"
              title="Редактировать"
              @click="editLead(item)"
            />
            
            <!-- Удалить -->
            <VBtn
              icon="mdi-delete"
              size="small"
              variant="text"
              color="error"
              title="Удалить"
              @click="deleteLead(item)"
            />
          </div>
        </template>
      </VDataTableServer>
    </VCard>
  </div>
</template>



