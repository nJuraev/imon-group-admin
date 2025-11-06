<script setup>
import OneCConnectionEditable from '@/onec-connections/OneCConnectionEditable.vue'

const router = useRouter()

const connectionData = ref({
  project_code: '',
  project_name: '',
  base_url: '',
  user_login_field: '',
  user_password_field: '',
  timeout: 30,
  is_active: true,
})

const isSaving = ref(false)
const isTesting = ref(false)

// Snackbar для уведомлений
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

// Функция для показа уведомлений
const showNotification = (message, color = 'success') => {
  snackbarText.value = message
  snackbarColor.value = color
  snackbar.value = true
}

const saveConnection = async () => {
  isSaving.value = true
  try {
    // Подменяем поля для отправки на бэкенд
    const dataToSend = {
      ...connectionData.value,
      username: connectionData.value.user_login_field,
      password: connectionData.value.user_password_field,
    }
    delete dataToSend.user_login_field
    delete dataToSend.user_password_field
    
    await $api('/admin/onec-connections', {
      method: 'POST',
      body: dataToSend,
    })
    
    // Перенаправляем на список после успешного сохранения
    await router.push({ name: 'onec-connections-list' })
  } catch (error) {
    console.error('Ошибка при сохранении подключения:', error)
  } finally {
    isSaving.value = false
  }
}

const testConnection = async () => {
  isTesting.value = true
  try {
    // Подменяем поля для тестирования
    const dataToSend = {
      ...connectionData.value,
      username: connectionData.value.user_login_field,
      password: connectionData.value.user_password_field,
    }
    delete dataToSend.user_login_field
    delete dataToSend.user_password_field
    
    const result = await $api('/admin/onec-connections/test', {
      method: 'POST',
      body: dataToSend,
    })
    
    // Показать уведомление об успехе
    if (result.success) {
      showNotification(`Подключение успешно протестировано! Время ответа: ${result.response_time_ms}мс`, 'success')
    } else {
      showNotification('Не удалось подключиться к 1С', 'warning')
    }
  } catch (error) {
    // Показать уведомление об ошибке
    console.error('Ошибка тестирования подключения:', error.response?.data?.message || error.message)
    showNotification(`Ошибка тестирования: ${error.response?.data?.message || error.message}`, 'error')
  } finally {
    isTesting.value = false
  }
}
</script>

<template>
  <VRow>
    <!-- 👉 OneCConnectionEditable -->
    <VCol
      cols="12"
      md="9"
    >
      <OneCConnectionEditable
        v-model="connectionData"
      />
    </VCol>

    <!-- 👉 Right Column: Connection Actions -->
    <VCol
      cols="12"
      md="3"
    >
      <VCard class="mb-8">
        <VCardText>
          <!-- 👉 Test Connection -->
          <VBtn
            block
            prepend-icon="tabler-wifi"
            class="mb-4"
            :loading="isTesting"
            :disabled="isTesting"
            @click="testConnection"
          >
            {{ isTesting ? 'Тестирование...' : 'Тестировать подключение' }}
          </VBtn>

          <!-- 👉 Preview -->
          <VBtn
            block
            color="secondary"
            variant="tonal"
            class="mb-4"
            disabled
          >
            Предварительный просмотр
          </VBtn>

          <!-- 👉 Save -->
          <VBtn
            block
            color="primary"
            :loading="isSaving"
            @click="saveConnection"
          >
            Сохранить
          </VBtn>
        </VCardText>
      </VCard>

      <!-- 👉 Connection Settings -->
      <VCard>
        <VCardTitle class="text-h6">
          Настройки подключения
        </VCardTitle>
        <VCardText>
          <!-- 👉 Timeout -->
          <AppTextField
            v-model.number="connectionData.timeout"
            label="Таймаут (секунды)"
            type="number"
            min="5"
            max="300"
            class="mb-4"
          />

          <!-- 👉 Active Status -->
          <div class="d-flex align-center justify-space-between">
            <VLabel for="is-active">
              Активное подключение
            </VLabel>
            <div>
              <VSwitch
                id="is-active"
                v-model="connectionData.is_active"
              />
            </div>
          </div>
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
