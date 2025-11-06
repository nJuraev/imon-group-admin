<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useApiClient } from '@/composables/useApi'

const router = useRouter()
const { apiGet } = useApiClient()

// State
const paymentPlans = ref([])
const isLoading = ref(false)
const search = ref('')
const selectedProject = ref(null)
const selectedStatus = ref(null)

// Pagination
const page = ref(1)
const itemsPerPage = ref(25)
const totalItems = ref(0)

// Table headers
const headers = [
  { title: 'Клиент', key: 'client.full_name', sortable: true },
  { title: 'Проект', key: 'project.title', sortable: false },
  { title: 'Апартамент', key: 'property', sortable: false },
  { title: 'Итоговая сумма', key: 'final_price', sortable: true },
  { title: 'Оплачено', key: 'total_paid', sortable: true },
  { title: 'Осталось', key: 'remaining_balance', sortable: true },
  { title: 'Планируемое окончание', key: 'expected_end_date', sortable: true },
  { title: 'Действия', key: 'actions', sortable: false },
]

// Load payment plans
const loadPaymentPlans = async () => {
  isLoading.value = true
  try {
    const params = {
      page: page.value,
      per_page: itemsPerPage.value,
      search: search.value || undefined,
      project_id: selectedProject.value || undefined,
      status: selectedStatus.value || undefined,
    }

    const result = await apiGet('/admin/payment-plans', params)
    if (result?.success) {
      paymentPlans.value = result.data.data
      totalItems.value = result.data.total
    }
  } catch (error) {
    console.log(error.message)
    console.error('Error loading payment plans:', error)
  } finally {
    isLoading.value = false
  }
}

// View payment plan details
const viewPaymentPlanDetails = (paymentPlan) => {
  router.push({ name: 'payment-plan-detail', params: { id: paymentPlan.id } })
}

// Format currency
const formatCurrency = (value) => {
  if (!value) return '$0.00'
  return `$${parseFloat(value).toFixed(2)}`
}

// Format property info
const formatProperty = (property) => {
  if (!property) return '-'
  const parts = [property.external_id]
  if (property.floor) parts.push(`${property.floor} эт.`)
  parts.push(`${property.area} м²`)
  return parts.join(', ')
}

// Status color resolver
const resolveStatusColor = (status) => {
  const statusColors = {
    pending: 'warning',
    active: 'info',
    completed: 'success',
    cancelled: 'error',
  }
  return statusColors[status] || 'default'
}

// Watch for filter changes
const applyFilters = () => {
  page.value = 1
  loadPaymentPlans()
}

onMounted(() => {
  loadPaymentPlans()
})
</script>

<template>
  <div>
    <!-- Page Header -->
    <div class="mb-6">
      <h4 class="text-h4 mb-2">
        Клиенты с рассрочкой
      </h4>
      <p class="text-body-1 text-medium-emphasis">
        Управление продажами с планами рассрочки
      </p>
    </div>

    <!-- Filters -->
    <VCard class="mb-6">
      <VCardText>
        <VRow>
          <VCol
            cols="12"
            md="4"
          >
            <VTextField
              v-model="search"
              placeholder="Поиск по клиенту..."
              prepend-inner-icon="tabler-search"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
          <VCol
            cols="12"
            md="3"
          >
            <VSelect
              v-model="selectedStatus"
              label="Статус"
              :items="[
                { title: 'Все статусы', value: null },
                { title: 'В ожидании', value: 'pending' },
                { title: 'Активный', value: 'active' },
                { title: 'Завершен', value: 'completed' },
                { title: 'Отменен', value: 'cancelled' },
              ]"
              clearable
              @update:model-value="applyFilters"
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- Sales Table -->
    <VCard>
      <VDataTableServer
        v-model:page="page"
        v-model:items-per-page="itemsPerPage"
        :headers="headers"
        :items="paymentPlans"
        :items-length="totalItems"
        :loading="isLoading"
        class="text-no-wrap"
        @update:options="loadPaymentPlans"
      >
        <!-- Client -->
        <template #item.client.full_name="{ item }">
          <span class="font-weight-medium">{{ item.client.full_name }}</span>
        </template>

        <!-- Property -->
        <template #item.property="{ item }">
          {{ formatProperty(item.property) }}
        </template>

        <!-- Final price -->
        <template #item.final_price="{ item }">
          <span class="font-weight-medium">
            {{ formatCurrency(item.final_price) }}
          </span>
        </template>

        <!-- Total paid -->
        <template #item.total_paid="{ item }">
          <span class="text-success">
            {{ formatCurrency(item.total_paid) }}
          </span>
        </template>

        <!-- Remaining balance -->
        <template #item.remaining_balance="{ item }">
          <span
            :class="item.remaining_balance > 0 ? 'text-warning' : 'text-success'"
          >
            {{ formatCurrency(item.remaining_balance) }}
          </span>
        </template>

        <!-- Expected end date -->
        <template #item.expected_end_date="{ item }">
          {{ item.expected_end_date }}
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <VBtn
            icon
            size="small"
            variant="text"
            color="primary"
            @click="viewPaymentPlanDetails(item)"
          >
            <VIcon
              size="22"
              icon="tabler-eye"
            />
            <VTooltip
              activator="parent"
              location="top"
            >
              Просмотр деталей
            </VTooltip>
          </VBtn>
        </template>

        <!-- No data -->
        <template #no-data>
          <div class="text-center py-8">
            <VIcon
              icon="tabler-file-off"
              size="48"
              class="mb-4 text-medium-emphasis"
            />
            <p class="text-body-1 text-medium-emphasis mb-2">
              Планы рассрочки не найдены
            </p>
            <p class="text-body-2 text-medium-emphasis">
              Попробуйте изменить параметры поиска
            </p>
          </div>
        </template>
      </VDataTableServer>
    </VCard>
  </div>
</template>

