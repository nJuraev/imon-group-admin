<script setup>
import SalesOfficeEditable from '@/sales-offices/SalesOfficeEditable.vue'

const router = useRouter()
const officeData = ref({
  name: '',
  address: '',
  phone: '',
  email: '',
  coordinates: null,
  is_main: false,
  working_hours: null,
})

const isSaving = ref(false)
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

const showNotification = (message, color = 'success') => {
  snackbarText.value = message
  snackbarColor.value = color
  snackbar.value = true
}

const saveOffice = async () => {
  if (!officeData.value.name || !officeData.value.address) {
    showNotification('Заполните обязательные поля (Название и Адрес)', 'warning')
    return
  }

  isSaving.value = true
  try {
    const response = await $api('/admin/sales-offices', {
      method: 'POST',
      body: officeData.value,
    })

    showNotification('Офис успешно создан', 'success')
    await router.push({ name: 'sales-offices-list' })
  } catch (error) {
    console.error('Ошибка при создании офиса:', error)
    showNotification(`Ошибка создания: ${error.response?.data?.message || error.message}`, 'error')
  } finally {
    isSaving.value = false
  }
}

definePage({
  meta: {
    action: 'create',
    subject: 'Sales_offices',
  },
})
</script>

<template>
  <VRow>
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
            Создать офис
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
          Подсказка
        </VCardTitle>
        <VCardText>
          <p class="text-sm mb-2">
            <strong>Обязательные поля:</strong>
          </p>
          <ul class="text-sm mb-0 pl-4">
            <li>Название офиса</li>
            <li>Адрес</li>
          </ul>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>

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
