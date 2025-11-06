<script setup>
import OneCConnectionEditable from '@/onec-connections/OneCConnectionEditable.vue'

const route = useRoute()
const router = useRouter()
const connectionData = ref()
const isSaving = ref(false)
const isTesting = ref(false)
const isSyncing = ref(false)
const isLoading = ref(true)
const error = ref(null)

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

// Функция загрузки данных
const loadConnectionData = async () => {
  try {
    isLoading.value = true
    error.value = null
    
    // Используем прямой API вызов
    const response = await $api(`/admin/onec-connections/${ route.params.id }`)
    
    console.log('API Response:', response) // Для отладки
    
    if (response && response.id) {
      connectionData.value = {
        project_code: response.project_code,
        project_name: response.project_name,
        base_url: response.base_url,
        user_login_field: response.username,
        user_password_field: '', // Не показываем пароль при редактировании
        timeout: response.timeout,
        is_active: response.is_active,
      }
    } else {
      error.value = 'Подключение не найдено'
    }
  } catch (err) {
    console.error('Ошибка загрузки подключения:', err)
    error.value = `Ошибка загрузки: ${err.response?.data?.message || err.message}`
  } finally {
    isLoading.value = false
  }
}

// Загружаем данные при монтировании компонента
onMounted(() => {
  loadConnectionData()
})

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
    
    await $api(`/admin/onec-connections/${ route.params.id }`, {
      method: 'PUT',
      body: dataToSend,
    })
    
    // Перенаправляем на список после успешного сохранения
    router.push({ name: 'onec-connections-list' })
  } catch (error) {
    console.error('Ошибка при сохранении подключения:', error)
  } finally {
    isSaving.value = false
  }
}

const testConnection = async () => {
  console.log('🧪 Test Connection button clicked!') // Debug log
  isTesting.value = true
  try {
    console.log('🔍 Connection data:', connectionData.value) // Debug log
    
    // Подменяем поля для тестирования
    const dataToSend = {
      ...connectionData.value,
      username: connectionData.value.user_login_field,
      password: connectionData.value.user_password_field,
    }
    delete dataToSend.user_login_field
    delete dataToSend.user_password_field
    
    console.log('📤 Sending test data:', dataToSend) // Debug log
    
    const result = await $api(`/admin/onec-connections/${ route.params.id }/test`, {
      method: 'POST',
      body: dataToSend,
    })
    
    console.log('📥 Test result:', result) // Debug log
    
    // Показать уведомление об успехе
    if (result.success) {
      showNotification(`Подключение успешно протестировано! Время ответа: ${result.response_time_ms}мс`, 'success')
    } else {
      showNotification('Не удалось подключиться к 1С', 'warning')
    }
  } catch (error) {
    // Показать уведомление об ошибке
    console.error('Ошибка тестирования подключения:', error)
    showNotification(`Ошибка тестирования: ${error.response?.data?.message || error.message}`, 'error')
  } finally {
    isTesting.value = false
  }
}

const syncConnection = async () => {
  console.log('🔄 Sync Connection button clicked!') // Debug log
  isSyncing.value = true
  try {
    // Показываем toast что синхронизация началась
    showNotification('Синхронизация началась...', 'info')
    console.log('🔄 Синхронизация началась...')
    console.log('📤 Sending sync request to:', `/admin/onec-connections/${ route.params.id }/sync`) // Debug log
    
    const result = await $api(`/admin/onec-connections/${ route.params.id }/sync`, {
      method: 'POST',
    })
    
    console.log('📥 Sync result:', result) // Debug log
    
    // Показать уведомление об успехе
    if (result.success) {
      showNotification(`Синхронизация выполнена успешно! Обработано проектов: ${result.projects_count || 0}`, 'success')
      console.log('✅ Синхронизация выполнена успешно!', result.message)
      console.log(`📊 Обработано проектов: ${result.projects_count || 'неизвестно'}`)
    } else {
      showNotification('Синхронизация завершилась с предупреждениями', 'warning')
    }
  } catch (error) {
    // Показать уведомление об ошибке
    console.error('❌ Ошибка синхронизации:', error)
    console.error('Error details:', error.response || error.message) // More debug info
    showNotification(`Ошибка синхронизации: ${error.response?.data?.message || error.message}`, 'error')
  } finally {
    isSyncing.value = false
  }
}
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
          Загрузка данных подключения...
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
      :to="{ name: 'onec-connections-list' }"
    >
      Вернуться к списку
    </VBtn>
  </section>

  <!-- Основной контент -->
  <VRow v-else-if="connectionData">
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

          <div class="d-flex flex-wrap gap-4">
            <!-- 👉  Preview button -->
            <VBtn
              color="secondary"
              variant="tonal"
              class="flex-grow-1"
              :to="{ name: 'onec-connections-preview-id', params: { id: route.params.id } }"
            >
              Предварительный просмотр
            </VBtn>

            <!-- 👉 Save button -->
            <VBtn
              color="primary"
              :loading="isSaving"
              class="flex-grow-1"
              @click="saveConnection"
            >
              Сохранить
            </VBtn>
          </div>

          <!-- 👉 Sync Connection trigger button -->
          <VBtn
            block
            color="success"
            prepend-icon="tabler-refresh"
            class="mt-4"
            :loading="isSyncing"
            :disabled="isSyncing"
            @click="syncConnection"
          >
            {{ isSyncing ? 'Синхронизация...' : 'Синхронизировать' }}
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

  <!-- Резервный блок -->
  <section v-else>
    <VAlert
      type="warning"
      variant="tonal"
    >
      Данные подключения недоступны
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
