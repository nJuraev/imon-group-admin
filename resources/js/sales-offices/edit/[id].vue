<script setup>
import SalesOfficeEditable from '@/sales-offices/SalesOfficeEditable.vue'

const route = useRoute()
const router = useRouter()
const officeData = ref()
const isSaving = ref(false)
const isLoading = ref(true)
const error = ref(null)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const showNotification = (message, color = 'success') => {
  snackbarText.value = message
  snackbarColor.value = color
  snackbar.value = true
}

const loadOfficeData = async () => {
  try {
    isLoading.value = true
    error.value = null

    const response = await $api(`/admin/sales-offices/${route.params.id}`)

    if (response && response.id) {
      officeData.value = response
    } else {
      error.value = 'Офис не найден'
    }
  } catch (err) {
    console.error('Ошибка загрузки офиса:', err)
    error.value = `Ошибка загрузки: ${err.response?.data?.message || err.message}`
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  loadOfficeData()
})

const saveOffice = async () => {
  if (!officeData.value.name || !officeData.value.address) {
    showNotification('Заполните обязательные поля (Название и Адрес)', 'warning')
    return
  }

  isSaving.value = true
  try {
    await $api(`/admin/sales-offices/${route.params.id}`, {
      method: 'PUT',
      body: officeData.value,
    })

    showNotification('Офис успешно обновлен', 'success')
    router.push({ name: 'sales-offices-list' })
  } catch (error) {
    console.error('Ошибка при сохранении офиса:', error)
    showNotification(`Ошибка сохранения: ${error.response?.data?.message || error.message}`, 'error')
  } finally {
    isSaving.value = false
  }
}

definePage({
  meta: {
    action: 'update',
    subject: 'Sales_offices',
  },
})
</script>

<template>
  <!-- Индикатор загрузки -->
  <section v-if="isLoading">
    <VCard>
      <VCardText class="text-center py-16">
        <VProgressCircular
          indeterminate
          color="primary"
          size="48"
        />
        <div class="text-h6 mt-4">
          Загрузка данных офиса...
        </div>
      </VCardText>
    </VCard>
  </section>

  <!-- Ошибка загрузки -->
  <section v-else-if="error">
    <VAlert
      type="error"
      variant="tonal"
      class="mb-6"
    >
      <VAlertTitle>Ошибка загрузки</VAlertTitle>
      {{ error }}
    </VAlert>
    <VBtn
      color="primary"
      :to="{ name: 'sales-offices-list' }"
    >
      Вернуться к списку
    </VBtn>
  </section>

  <!-- Основной контент -->
  <VRow v-else-if="officeData">
    <!-- 👉 Office Editable -->
    <VCol
      cols="12"
      md="9"
    >
      <SalesOfficeEditable
        v-model="officeData"
      />
    </VCol>

    <!-- 👉 Right Column: Office Actions -->
    <VCol
      cols="12"
      md="3"
    >
      <VCard class="mb-8">
        <VCardText>
          <!-- 👉 Save -->
          <VBtn
            block
            color="primary"
            :loading="isSaving"
            @click="saveOffice"
          >
            Сохранить
          </VBtn>

          <!-- 👉 Cancel -->
          <VBtn
            block
            color="secondary"
            variant="tonal"
            class="mt-4"
            :to="{ name: 'sales-offices-list' }"
          >
            Отмена
          </VBtn>
        </VCardText>
      </VCard>

      <!-- 👉 Info Card -->
      <VCard>
        <VCardTitle class="text-h6">
          Информация
        </VCardTitle>
        <VCardText>
          <p class="text-sm mb-3">
            <strong>ID:</strong> {{ officeData.id }}
          </p>
          <p class="text-sm mb-3">
            <strong>Создан:</strong> {{ new Date(officeData.created_at).toLocaleString('ru-RU') }}
          </p>
          <p class="text-sm mb-0">
            <strong>Обновлен:</strong> {{ new Date(officeData.updated_at).toLocaleString('ru-RU') }}
          </p>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>

  <!-- Резервный блок -->
  <section v-else>
    <VAlert
      type="warning"
      variant="tonal"
    >
      Данные офиса недоступны
    </VAlert>
  </section>

  <!-- Snackbar для уведомлений -->
  <VSnackbar
    v-model="snackbar"
    :color="snackbarColor"
    location="top end"
    :timeout="4000"
  >
    {{ snackbarText }}
  </VSnackbar>
</template>
