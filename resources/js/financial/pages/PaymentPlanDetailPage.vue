<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useApiClient } from '@/composables/useApi'

const router = useRouter()
const route = useRoute()
const { apiGet } = useApiClient()

const paymentPlanId = route.params.id

// State
const paymentPlan = ref(null)
const isLoading = ref(false)

// Load payment plan details
const loadPaymentPlanDetails = async () => {
  isLoading.value = true
  try {
    const result = await apiGet(`/admin/payment-plans/${paymentPlanId}`)
    if (result?.success) {
      paymentPlan.value = result.data
    }
  } catch (error) {
    console.error('Error loading payment plan details:', error)
  } finally {
    isLoading.value = false
  }
}

// Format currency
const formatCurrency = (value) => {
  if (!value) return '$0.00'
  return `$${parseFloat(value).toFixed(2)}`
}

// Status color resolver
const resolveScheduleStatusColor = (status) => {
  const colors = {
    paid: 'success',
    partial: 'warning',
    pending: 'info',
    overdue: 'error',
  }
  return colors[status] || 'default'
}

// Status text resolver
const resolveScheduleStatusText = (status) => {
  const texts = {
    paid: 'Оплачено',
    partial: 'Частично',
    pending: 'Ожидается',
    overdue: 'Просрочено',
  }
  return texts[status] || status
}

// Go back
const goBack = () => {
  router.push({ name: 'payment-plans' })
}

onMounted(() => {
  loadPaymentPlanDetails()
})
</script>

<template>
  <div v-if="!isLoading && paymentPlan">
    <!-- Header -->
    <div class="d-flex align-center mb-6">
      <VBtn
        icon
        variant="text"
        color="default"
        class="me-3"
        @click="goBack"
      >
        <VIcon icon="tabler-arrow-left" />
      </VBtn>
      <div>
        <h4 class="text-h4 mb-1">
          Договор #{{ paymentPlan.contract_number }}
        </h4>
        <p class="text-body-2 text-medium-emphasis mb-0">
          Детальная информация о плане рассрочки
        </p>
      </div>
    </div>

    <VRow>
      <!-- Left Column: Client & Property Info -->
      <VCol
        cols="12"
        md="8"
      >
        <!-- Client Information -->
        <VCard class="mb-6">
          <VCardTitle>
            <VIcon
              icon="tabler-user"
              class="me-2"
            />
            Информация о клиенте
          </VCardTitle>
          <VCardText>
            <VRow>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    ФИО клиента
                  </p>
                  <p class="text-body-1 font-weight-medium">
                    {{ paymentPlan.client.full_name }}
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Телефон
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.client.phone }}
                  </p>
                </div>
              </VCol>
              <VCol
                v-if="paymentPlan.client.email"
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Email
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.client.email }}
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Менеджер
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.manager.name }}
                  </p>
                </div>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>

        <!-- Property Information -->
        <VCard class="mb-6">
          <VCardTitle>
            <VIcon
              icon="tabler-building"
              class="me-2"
            />
            Информация о квартире
          </VCardTitle>
          <VCardText>
            <VRow>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Проект
                  </p>
                  <p class="text-body-1 font-weight-medium">
                    {{ paymentPlan.project.title }}
                  </p>
                  <p
                    v-if="paymentPlan.project.address"
                    class="text-caption text-medium-emphasis"
                  >
                    {{ paymentPlan.project.address }}
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Тип недвижимости
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.property.type }}
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="4"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Площадь
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.property.area }} м²
                  </p>
                </div>
              </VCol>
              <VCol
                v-if="paymentPlan.property.floor"
                cols="12"
                md="4"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Этаж
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.property.floor }}
                  </p>
                </div>
              </VCol>
              <VCol
                v-if="paymentPlan.property.block"
                cols="12"
                md="4"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Блок
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.property.block }}
                  </p>
                </div>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>

        <!-- Payment Plan Details -->
        <VCard class="mb-6">
          <VCardTitle>
            <VIcon
              icon="tabler-calendar-dollar"
              class="me-2"
            />
            План рассрочки клиента
          </VCardTitle>
          <VCardText>
            <VRow>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Шаблон плана
                  </p>
                  <p class="text-body-1 font-weight-medium">
                    {{ paymentPlan.payment_plan.template_name }}
                  </p>
                  <p
                    v-if="paymentPlan.payment_plan.description"
                    class="text-caption text-medium-emphasis"
                  >
                    {{ paymentPlan.payment_plan.description }}
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Срок рассрочки
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.payment_plan.duration_months }} месяцев
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Дата начала
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.payment_plan.start_date }}
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="6"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Ожидаемая дата окончания
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.payment_plan.expected_end_date }}
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="4"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Первоначальный взнос
                  </p>
                  <p class="text-body-1">
                    {{ paymentPlan.payment_plan.down_payment_percent }}%
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="4"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Цена за кв.м.
                  </p>
                  <p class="text-body-1">
                    {{ formatCurrency(paymentPlan.payment_plan.price_per_sqm) }}
                  </p>
                </div>
              </VCol>
              <VCol
                cols="12"
                md="4"
              >
                <div class="mb-4">
                  <p class="text-caption text-medium-emphasis mb-1">
                    Ежемесячный платеж
                  </p>
                  <p class="text-body-1 font-weight-medium">
                    {{ formatCurrency(paymentPlan.payment_plan.monthly_payment_amount) }}
                  </p>
                </div>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>

        <!-- Payment Schedule -->
        <VCard>
          <VCardTitle>
            <VIcon
              icon="tabler-calendar-event"
              class="me-2"
            />
            График платежей
          </VCardTitle>
          <VCardText>
            <VDataTable
              :headers="[
                { title: '№', key: 'payment_number' },
                { title: 'Дата планируемая', key: 'scheduled_date' },
                { title: 'Дата крайняя', key: 'due_date' },
                { title: 'Тип', key: 'payment_type' },
                { title: 'Сумма к оплате', key: 'scheduled_amount' },
                { title: 'Оплачено', key: 'paid_amount' },
                { title: 'Остаток', key: 'remaining_amount' },
                { title: 'Просрочка (дни)', key: 'overdue_days' },
                { title: 'Статус', key: 'status' },
              ]"
              :items="paymentPlan.payment_schedules"
              :items-per-page="-1"
              class="text-no-wrap"
            >
              <!-- Payment number -->
              <template #item.payment_number="{ item }">
                <span class="font-weight-medium">{{ item.payment_number }}</span>
              </template>

              <!-- Scheduled date -->
              <template #item.scheduled_date="{ item }">
                {{ item.scheduled_date }}
              </template>

              <!-- Due date -->
              <template #item.due_date="{ item }">
                {{ item.due_date }}
              </template>

              <!-- Payment type -->
              <template #item.payment_type="{ item }">
                <VChip
                  :color="item.payment_type === 'down_payment' ? 'primary' : 'default'"
                  size="small"
                  variant="tonal"
                >
                  {{ item.payment_type === 'down_payment' ? 'Первый взнос' : 'Ежемесячный' }}
                </VChip>
              </template>

              <!-- Scheduled amount -->
              <template #item.scheduled_amount="{ item }">
                <span class="font-weight-medium">
                  {{ formatCurrency(item.scheduled_amount) }}
                </span>
              </template>

              <!-- Paid amount -->
              <template #item.paid_amount="{ item }">
                <span :class="item.paid_amount >= item.scheduled_amount ? 'text-success' : 'text-warning'">
                  {{ formatCurrency(item.paid_amount) }}
                </span>
              </template>

              <!-- Remaining amount -->
              <template #item.remaining_amount="{ item }">
                <span
                  :class="{
                    'text-success': item.remaining_amount === 0,
                    'text-warning': item.remaining_amount > 0,
                  }"
                >
                  {{ formatCurrency(item.remaining_amount) }}
                </span>
              </template>

              <!-- Overdue days -->
              <template #item.overdue_days="{ item }">
                <span
                  v-if="item.overdue_days > 0"
                  class="text-error font-weight-medium"
                >
                  {{ item.overdue_days }}
                </span>
                <span v-else>-</span>
              </template>

              <!-- Status -->
              <template #item.status="{ item }">
                <VChip
                  :color="resolveScheduleStatusColor(item.status)"
                  size="small"
                >
                  {{ resolveScheduleStatusText(item.status) }}
                </VChip>
              </template>
            </VDataTable>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Right Column: Statistics -->
      <VCol
        cols="12"
        md="4"
      >
        <!-- Payment Statistics -->
        <VCard class="mb-6">
          <VCardTitle>Статистика платежей</VCardTitle>
          <VCardText>
            <!-- Total Price -->
            <div class="mb-6">
              <p class="text-caption text-medium-emphasis mb-1">
                Общая стоимость
              </p>
              <h4 class="text-h4">
                {{ formatCurrency(paymentPlan.final_price) }}
              </h4>
            </div>

            <!-- Progress -->
            <div class="mb-6">
              <div class="d-flex justify-space-between mb-2">
                <span class="text-body-2">Прогресс оплаты</span>
                <span class="text-body-2 font-weight-medium">
                  {{ paymentPlan.statistics.payment_progress }}%
                </span>
              </div>
              <VProgressLinear
                :model-value="paymentPlan.statistics.payment_progress"
                :color="paymentPlan.statistics.payment_progress === 100 ? 'success' : 'primary'"
                height="8"
                rounded
              />
            </div>

            <!-- Paid Amount -->
            <div class="mb-4">
              <p class="text-caption text-medium-emphasis mb-1">
                Оплачено
              </p>
              <p class="text-h6 text-success">
                {{ formatCurrency(paymentPlan.statistics.total_paid) }}
              </p>
            </div>

            <!-- Remaining Balance -->
            <div class="mb-4">
              <p class="text-caption text-medium-emphasis mb-1">
                Остаток к оплате
              </p>
              <p
                class="text-h6"
                :class="paymentPlan.statistics.remaining_balance > 0 ? 'text-warning' : 'text-success'"
              >
                {{ formatCurrency(paymentPlan.statistics.remaining_balance) }}
              </p>
            </div>

            <VDivider class="my-4" />

            <!-- Down Payment -->
            <div class="mb-4">
              <p class="text-caption text-medium-emphasis mb-1">
                Первоначальный взнос
              </p>
              <p class="text-body-1">
                {{ formatCurrency(paymentPlan.statistics.down_payment_amount) }}
              </p>
            </div>

            <!-- Financed Amount -->
            <div class="mb-4">
              <p class="text-caption text-medium-emphasis mb-1">
                Сумма в рассрочку
              </p>
              <p class="text-body-1">
                {{ formatCurrency(paymentPlan.statistics.financed_amount) }}
              </p>
            </div>

            <!-- Penalties -->
            <div
              v-if="paymentPlan.statistics.has_overdue_payments"
              class="mb-4"
            >
              <p class="text-caption text-medium-emphasis mb-1">
                Пени за просрочку
              </p>
              <p class="text-body-1 text-error">
                {{ formatCurrency(paymentPlan.statistics.total_penalties) }}
              </p>
            </div>
          </VCardText>
        </VCard>

        <!-- Sale Information -->
        <VCard>
          <VCardTitle>Информация о продаже</VCardTitle>
          <VCardText>
            <div class="mb-4">
              <p class="text-caption text-medium-emphasis mb-1">
                Дата продажи
              </p>
              <p class="text-body-1">
                {{ paymentPlan.sale_date }}
              </p>
            </div>

            <div
              v-if="paymentPlan.contract_signed_at"
              class="mb-4"
            >
              <p class="text-caption text-medium-emphasis mb-1">
                Дата подписания договора
              </p>
              <p class="text-body-1">
                {{ paymentPlan.contract_signed_at }}
              </p>
            </div>

            <div
              v-if="paymentPlan.expected_completion_date"
              class="mb-4"
            >
              <p class="text-caption text-medium-emphasis mb-1">
                Ожидаемая дата завершения
              </p>
              <p class="text-body-1">
                {{ paymentPlan.expected_completion_date }}
              </p>
            </div>

            <div class="mb-4">
              <p class="text-caption text-medium-emphasis mb-1">
                Статус
              </p>
              <VChip
                :color="paymentPlan.status === 'completed' ? 'success' : 'info'"
                size="small"
              >
                {{ paymentPlan.status }}
              </VChip>
            </div>

            <div
              v-if="paymentPlan.notes"
              class="mb-4"
            >
              <p class="text-caption text-medium-emphasis mb-1">
                Примечания
              </p>
              <p class="text-body-2">
                {{ paymentPlan.notes }}
              </p>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </div>

  <!-- Loading State -->
  <div
    v-else-if="isLoading"
    class="text-center py-12"
  >
    <VProgressCircular
      indeterminate
      color="primary"
      size="64"
    />
  </div>

  <!-- Error State -->
  <VCard v-else>
    <VCardText class="text-center py-12">
      <VIcon
        icon="tabler-alert-circle"
        size="64"
        class="mb-4 text-error"
      />
      <h5 class="text-h5 mb-2">
        Продажа не найдена
      </h5>
      <p class="text-body-2 text-medium-emphasis mb-4">
        Не удалось загрузить информацию о продаже
      </p>
      <VBtn
        color="primary"
        @click="goBack"
      >
        Вернуться к списку
      </VBtn>
    </VCardText>
  </VCard>
</template>

