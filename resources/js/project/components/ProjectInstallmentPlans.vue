<script setup>
import { ref, onMounted, computed } from 'vue'
import { useApiClient } from '@/composables/useApi'

const props = defineProps({
  projectId: {
    type: [Number, String],
    required: true,
  },
})

const { apiGet, apiPost, apiPut, apiDelete } = useApiClient()

// State
const plans = ref([])
const isLoading = ref(false)
const isDialogOpen = ref(false)
const isEditMode = ref(false)
const currentPlan = ref(null)

// Form data
const formData = ref({
  name: '',
  down_payment_percent: 0,
  price_per_sqm: 0,
  duration_months: 0,
  is_active: true,
  min_area: null,
  description: '',
})

// Table headers
const headers = [
  { title: 'Название', key: 'name', sortable: true },
  { title: 'Первый взнос (%)', key: 'down_payment_percent', sortable: true },
  { title: 'Цена за кв.м. ($)', key: 'price_per_sqm', sortable: true },
  { title: 'Срок (мес.)', key: 'duration_months', sortable: true },
  { title: 'Мин. площадь', key: 'min_area', sortable: false },
  { title: 'Статус', key: 'is_active', sortable: true },
  { title: 'Действия', key: 'actions', sortable: false },
]

// Load plans
const loadPlans = async () => {
  isLoading.value = true
  try {
    const result = await apiGet(`/admin/projects/${props.projectId}/installment-plans`)
    if (result?.success) {
      plans.value = result.data
    }
  } catch (error) {
    console.error('Error loading installment plans:', error)
  } finally {
    isLoading.value = false
  }
}

// Open dialog for creating new plan
const openCreateDialog = () => {
  isEditMode.value = false
  currentPlan.value = null
  formData.value = {
    name: '',
    down_payment_percent: 0,
    price_per_sqm: 0,
    duration_months: 0,
    is_active: true,
    min_area: null,
    description: '',
  }
  isDialogOpen.value = true
}

// Open dialog for editing plan
const openEditDialog = (plan) => {
  isEditMode.value = true
  currentPlan.value = plan
  formData.value = {
    name: plan.name,
    down_payment_percent: plan.down_payment_percent,
    price_per_sqm: plan.price_per_sqm,
    duration_months: plan.duration_months,
    is_active: plan.is_active,
    min_area: plan.min_area,
    description: plan.description || '',
  }
  isDialogOpen.value = true
}

// Save plan (create or update)
const savePlan = async () => {
  try {
    if (isEditMode.value && currentPlan.value) {
      // Update existing plan
      const result = await apiPut(
        `/admin/projects/${props.projectId}/installment-plans/${currentPlan.value.id}`,
        formData.value
      )
      if (result?.success) {
        await loadPlans()
        isDialogOpen.value = false
      }
    } else {
      // Create new plan
      const result = await apiPost(
        `/admin/projects/${props.projectId}/installment-plans`,
        formData.value
      )
      if (result?.success) {
        await loadPlans()
        isDialogOpen.value = false
      }
    }
  } catch (error) {
    console.error('Error saving plan:', error)
  }
}

// Delete plan
const deletePlan = async (plan) => {
  if (!confirm(`Вы уверены, что хотите удалить план "${plan.name}"?`)) {
    return
  }

  try {
    const result = await apiDelete(
      `/admin/projects/${props.projectId}/installment-plans/${plan.id}`
    )
    if (result?.success) {
      await loadPlans()
    }
  } catch (error) {
    console.error('Error deleting plan:', error)
    if (error.response?.data?.message) {
      alert(error.response.data.message)
    }
  }
}

// Toggle plan active status
const toggleActive = async (plan) => {
  try {
    await apiPut(
      `/admin/projects/${props.projectId}/installment-plans/${plan.id}`,
      { is_active: !plan.is_active }
    )
    await loadPlans()
  } catch (error) {
    console.error('Error toggling plan status:', error)
  }
}

// Format currency
const formatCurrency = (value) => {
  if (!value) return '-'
  return `$${parseFloat(value).toFixed(2)}`
}

// Format area
const formatArea = (value) => {
  if (!value) return '-'
  return `${parseFloat(value).toFixed(2)} м²`
}

onMounted(() => {
  loadPlans()
})
</script>

<template>
  <div>
    <!-- Header with Add button -->
    <div class="d-flex justify-space-between align-center mb-6">
      <div>
        <h5 class="text-h5 mb-1">
          Условия рассрочки
        </h5>
        <p class="text-body-2 text-medium-emphasis mb-0">
          Управление планами рассрочки для проекта
        </p>
      </div>
      <VBtn
        color="primary"
        prepend-icon="tabler-plus"
        @click="openCreateDialog"
      >
        Добавить план
      </VBtn>
    </div>

    <!-- Plans Table -->
    <VCard>
      <VDataTable
        :headers="headers"
        :items="plans"
        :loading="isLoading"
        :items-per-page="10"
        class="text-no-wrap"
      >
        <!-- Name -->
        <template #item.name="{ item }">
          <div class="d-flex flex-column">
            <span class="font-weight-medium">{{ item.name }}</span>
            <span
              v-if="item.description"
              class="text-caption text-medium-emphasis"
            >
              {{ item.description }}
            </span>
          </div>
        </template>

        <!-- Down payment percent -->
        <template #item.down_payment_percent="{ item }">
          <VChip
            size="small"
            :color="item.down_payment_percent === 0 ? 'success' : 'primary'"
          >
            {{ item.down_payment_percent }}%
          </VChip>
        </template>

        <!-- Price per sqm -->
        <template #item.price_per_sqm="{ item }">
          <span class="font-weight-medium">
            {{ formatCurrency(item.price_per_sqm) }}
          </span>
        </template>

        <!-- Duration -->
        <template #item.duration_months="{ item }">
          {{ item.duration_months }} мес.
        </template>

        <!-- Min area -->
        <template #item.min_area="{ item }">
          {{ formatArea(item.min_area) }}
        </template>

        <!-- Status -->
        <template #item.is_active="{ item }">
          <VChip
            :color="item.is_active ? 'success' : 'error'"
            size="small"
          >
            {{ item.is_active ? 'Активен' : 'Неактивен' }}
          </VChip>
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <div class="d-flex gap-2">
            <VBtn
              icon
              size="small"
              variant="text"
              color="default"
              @click="openEditDialog(item)"
            >
              <VIcon
                size="22"
                icon="tabler-edit"
              />
            </VBtn>
            <VBtn
              icon
              size="small"
              variant="text"
              :color="item.is_active ? 'warning' : 'success'"
              @click="toggleActive(item)"
            >
              <VIcon
                size="22"
                :icon="item.is_active ? 'tabler-eye-off' : 'tabler-eye'"
              />
            </VBtn>
            <VBtn
              icon
              size="small"
              variant="text"
              color="error"
              @click="deletePlan(item)"
            >
              <VIcon
                size="22"
                icon="tabler-trash"
              />
            </VBtn>
          </div>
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
              Создайте первый план рассрочки для этого проекта
            </p>
          </div>
        </template>
      </VDataTable>
    </VCard>

    <!-- Create/Edit Dialog -->
    <VDialog
      v-model="isDialogOpen"
      max-width="600"
    >
      <VCard>
        <VCardTitle class="d-flex justify-space-between align-center">
          <span>{{ isEditMode ? 'Редактировать план' : 'Новый план рассрочки' }}</span>
          <VBtn
            icon
            size="small"
            variant="text"
            @click="isDialogOpen = false"
          >
            <VIcon icon="tabler-x" />
          </VBtn>
        </VCardTitle>

        <VCardText>
          <VForm @submit.prevent="savePlan">
            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model="formData.name"
                  label="Название плана"
                  placeholder="Например: Без взноса, 30% взнос"
                  required
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model.number="formData.down_payment_percent"
                  label="Первоначальный взнос (%)"
                  type="number"
                  min="0"
                  max="100"
                  step="0.01"
                  required
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model.number="formData.price_per_sqm"
                  label="Цена за кв.м. ($)"
                  type="number"
                  min="0"
                  step="0.01"
                  required
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model.number="formData.duration_months"
                  label="Срок рассрочки (месяцы)"
                  type="number"
                  min="0"
                  required
                />
              </VCol>

              <VCol
                cols="12"
                md="6"
              >
                <VTextField
                  v-model.number="formData.min_area"
                  label="Минимальная площадь (м²)"
                  type="number"
                  min="0"
                  step="0.01"
                  placeholder="Не ограничено"
                />
              </VCol>

              <VCol cols="12">
                <VTextarea
                  v-model="formData.description"
                  label="Описание"
                  placeholder="Дополнительная информация о плане"
                  rows="3"
                />
              </VCol>

              <VCol cols="12">
                <VCheckbox
                  v-model="formData.is_active"
                  label="Активный план"
                />
              </VCol>
            </VRow>
          </VForm>
        </VCardText>

        <VCardActions>
          <VSpacer />
          <VBtn
            color="default"
            variant="outlined"
            @click="isDialogOpen = false"
          >
            Отмена
          </VBtn>
          <VBtn
            color="primary"
            @click="savePlan"
          >
            {{ isEditMode ? 'Сохранить' : 'Создать' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

