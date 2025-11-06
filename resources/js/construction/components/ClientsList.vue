<script setup>
import { ref, onMounted, computed } from 'vue'
import { useApiClient } from '@/composables/useApi'

const props = defineProps({
  projectId: {
    type: Number,
    required: true,
  },
})

const { apiGet } = useApiClient()
const isLoading = ref(false)
const sales = ref([])
const searchQuery = ref('')

// Load sales/clients data
const loadSales = async () => {
  try {
    isLoading.value = true
    const result = await apiGet(`/admin/projects/${props.projectId}/sales`)
    
    if (result?.success && result.data) {
      sales.value = result.data
    } else if (Array.isArray(result)) {
      sales.value = result
    } else {
      sales.value = []
    }
  } catch (error) {
    console.error('Error loading sales:', error)
    sales.value = []
  } finally {
    isLoading.value = false
  }
}

// Filter sales by search query
const filteredSales = computed(() => {
  if (!searchQuery.value) return sales.value
  
  const query = searchQuery.value.toLowerCase()
  return sales.value.filter(sale => 
    sale.client?.name?.toLowerCase().includes(query) ||
    sale.client?.phone?.includes(query) ||
    sale.client?.email?.toLowerCase().includes(query) ||
    sale.property?.name?.toLowerCase().includes(query)
  )
})

// Get status color
const getStatusColor = (status) => {
  const statusMap = {
    'pending': 'warning',
    'booked': 'info',
    'purchased': 'success',
    'completed': 'success',
    'cancelled': 'error',
  }
  return statusMap[status] || 'default'
}

// Get status label
const getStatusLabel = (status) => {
  const labels = {
    'pending': 'В ожидании',
    'booked': 'Забронирована',
    'purchased': 'Куплена',
    'completed': 'Завершена',
    'cancelled': 'Отменена',
  }
  return labels[status] || status
}

onMounted(() => {
  loadSales()
})
</script>

<template>
  <div class="clients-list">
    <!-- Loading State -->
    <div v-if="isLoading" class="d-flex justify-center align-center" style="min-height: 300px;">
      <VProgressCircular indeterminate />
    </div>

    <!-- Content -->
    <div v-else>
      <!-- Search Bar -->
      <VRow class="mb-6">
        <VCol cols="12">
          <VTextField
            v-model="searchQuery"
            placeholder="Поиск по имени, телефону, email или квартире..."
            prepend-inner-icon="tabler-search"
            variant="outlined"
            density="compact"
            clearable
          />
        </VCol>
      </VRow>

      <!-- Empty State -->
      <VCard v-if="filteredSales.length === 0" class="text-center py-12">
        <VCardText>
          <VIcon icon="tabler-inbox" size="48" class="mb-3 d-block text-medium-emphasis" />
          <p class="text-medium-emphasis mb-0">
            {{ searchQuery ? 'Клиенты не найдены' : 'Нет данных о клиентах' }}
          </p>
        </VCardText>
      </VCard>

      <!-- Clients Table -->
      <VCard v-else>
        <VTable class="clients-table">
          <thead>
            <tr>
              <th class="text-left">Клиент</th>
              <th class="text-left">Контакты</th>
              <th class="text-left">Квартира</th>
              <th class="text-center">Статус</th>
              <th class="text-right">Сумма</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="sale in filteredSales" :key="sale.id">
              <!-- Client Name -->
              <td class="py-3">
                <div class="d-flex align-center gap-2">
                  <VAvatar size="32" color="primary" variant="tonal">
                    <span class="text-h6">{{ sale.client?.name?.charAt(0)?.toUpperCase() }}</span>
                  </VAvatar>
                  <div>
                    <p class="font-weight-medium mb-0">{{ sale.client?.name || 'N/A' }}</p>
                    <p class="text-body-2 text-medium-emphasis mb-0">
                      #{{ sale.id }}
                    </p>
                  </div>
                </div>
              </td>

              <!-- Contacts -->
              <td class="py-3">
                <div class="text-body-2">
                  <p v-if="sale.client?.phone" class="mb-1">
                    <VIcon icon="tabler-phone" size="16" class="me-1" />
                    {{ sale.client.phone }}
                  </p>
                  <p v-if="sale.client?.email" class="mb-0">
                    <VIcon icon="tabler-mail" size="16" class="me-1" />
                    {{ sale.client.email }}
                  </p>
                </div>
              </td>

              <!-- Property -->
              <td class="py-3">
                <VChip
                  size="small"
                  variant="outlined"
                  :color="sale.property ? 'primary' : 'default'"
                >
                  {{ sale.property?.name || 'Не указана' }}
                </VChip>
              </td>

              <!-- Status -->
              <td class="py-3 text-center">
                <VChip
                  size="small"
                  :color="getStatusColor(sale.status)"
                  variant="tonal"
                >
                  {{ getStatusLabel(sale.status) }}
                </VChip>
              </td>

              <!-- Price -->
              <td class="py-3 text-right">
                <p class="font-weight-medium mb-0">
                  {{ sale.final_price ? `${(sale.final_price / 1000000).toFixed(2)} млн ₽` : 'N/A' }}
                </p>
              </td>
            </tr>
          </tbody>
        </VTable>
      </VCard>

      <!-- Summary Stats -->
      <VRow class="mt-6">
        <VCol cols="12" sm="6" md="3">
          <VCard>
            <VCardText>
              <div class="text-center">
                <div class="text-h4 mb-1">{{ sales.length }}</div>
                <p class="text-body-2 text-medium-emphasis mb-0">Всего сделок</p>
              </div>
            </VCardText>
          </VCard>
        </VCol>

        <VCol cols="12" sm="6" md="3">
          <VCard>
            <VCardText>
              <div class="text-center">
                <div class="text-h4 mb-1 text-success">
                  {{ sales.filter(s => s.status === 'completed').length }}
                </div>
                <p class="text-body-2 text-medium-emphasis mb-0">Завершено</p>
              </div>
            </VCardText>
          </VCard>
        </VCol>

        <VCol cols="12" sm="6" md="3">
          <VCard>
            <VCardText>
              <div class="text-center">
                <div class="text-h4 mb-1 text-info">
                  {{ sales.filter(s => s.status === 'booked').length }}
                </div>
                <p class="text-body-2 text-medium-emphasis mb-0">Забронировано</p>
              </div>
            </VCardText>
          </VCard>
        </VCol>

        <VCol cols="12" sm="6" md="3">
          <VCard>
            <VCardText>
              <div class="text-center">
                <div class="text-h4 mb-1">
                  {{ (sales.reduce((sum, s) => sum + (s.final_price || 0), 0) / 1000000).toFixed(2) }}
                </div>
                <p class="text-body-2 text-medium-emphasis mb-0">млн ₽ сумма</p>
              </div>
            </VCardText>
          </VCard>
        </VCol>
      </VRow>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.clients-list {
  .clients-table {
    tbody tr {
      transition: background-color 0.2s;
      
      &:hover {
        background-color: rgba(var(--v-theme-primary), 0.05);
      }
    }
  }
}
</style>
