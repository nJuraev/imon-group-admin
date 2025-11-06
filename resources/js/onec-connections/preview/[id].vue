<script setup>
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'
import { themeConfig } from '@themeConfig'

const route = useRoute('onec-connections-preview-id')
const { data: connectionData } = useApi(`/admin/onec-connections/${ Number(route.params.id) }`)
const connection = computed(() => connectionData.value)

// 👉 Test Connection
const testConnection = async () => {
  try {
    await $api(`/admin/onec-connections/${ route.params.id }/test`, {
      method: 'POST',
    })
    // Показать уведомление об успехе
  } catch (error) {
    // Показать уведомление об ошибке
  }
}

// 👉 Sync Connection
const isSyncing = ref(false)
const syncConnection = async () => {
  isSyncing.value = true
  try {
    // Показываем toast что синхронизация началась
    console.log('🔄 Синхронизация началась...')
    
    const result = await $api(`/admin/onec-connections/${ route.params.id }/sync`, {
      method: 'POST',
    })
    
    // Показать уведомление об успехе
    if (result.success) {
      console.log('✅ Синхронизация выполнена успешно!', result.message)
      console.log(`📊 Обработано проектов: ${result.projects_count || 'неизвестно'}`)
    }
  } catch (error) {
    // Показать уведомление об ошибке
    console.error('❌ Ошибка синхронизации:', error.response?.data?.message || error.message)
  } finally {
    isSyncing.value = false
  }
}

// 👉 Print Connection Info
const printConnectionInfo = () => {
  window.print()
}

// 👉 Connection Status
const getConnectionStatus = (isActive) => {
  return isActive ? 'Активное' : 'Неактивное'
}

const getConnectionStatusColor = (isActive) => {
  return isActive ? 'success' : 'error'
}
</script>

<template>
  <section v-if="connection">
    <VRow>
      <VCol
        cols="12"
        md="9"
      >
        <VCard class="connection-preview-wrapper pa-6 pa-sm-12">
          <!-- SECTION Header -->
          <div class="connection-header-preview d-flex flex-wrap justify-space-between flex-column flex-sm-row print-row bg-var-theme-background gap-6 rounded pa-6 mb-6">
            <!-- 👉 Left Content -->
            <div>
              <div class="d-flex align-center app-logo mb-6">
                <!-- 👉 Logo -->
                <VNodeRenderer :nodes="themeConfig.app.logo" />

                <!-- 👉 Title -->
                <h6 class="app-logo-title">
                  {{ themeConfig.app.title }}
                </h6>
              </div>

              <!-- 👉 Address -->
              <h6 class="text-h6 font-weight-regular">
                Подключение к 1С
              </h6>
              <h6 class="text-h6 font-weight-regular">
                Управление проектами
              </h6>
            </div>

            <!-- 👉 Right Content -->
            <div>
              <!-- 👉 Connection ID -->
              <h6 class="font-weight-medium text-lg mb-6">
                Подключение #{{ connection.id }}
              </h6>

              <!-- 👉 Status -->
              <h6 class="text-h6 font-weight-regular mb-2">
                <span>Статус: </span>
                <VChip
                  :color="getConnectionStatusColor(connection.is_active)"
                  size="small"
                  variant="tonal"
                >
                  {{ getConnectionStatus(connection.is_active) }}
                </VChip>
              </h6>

              <!-- 👉 Last Connection -->
              <h6 class="text-h6 font-weight-regular">
                <span>Последнее подключение: </span>
                <span>{{ connection.last_successful_connection ? new Date(connection.last_successful_connection).toLocaleString('ru-RU') : 'Никогда' }}</span>
              </h6>
            </div>
          </div>
          <!-- !SECTION -->

          <!-- 👉 Connection Details -->
          <VRow class="print-row mb-6">
            <VCol class="text-no-wrap">
              <h6 class="text-h6 mb-4">
                Информация о подключении:
              </h6>

              <table class="w-100">
                <tbody>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      Код проекта:
                    </td>
                    <td>
                      <VChip
                        color="primary"
                        variant="tonal"
                        size="small"
                      >
                        {{ connection.project_code }}
                      </VChip>
                    </td>
                  </tr>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      Название проекта:
                    </td>
                    <td>
                      {{ connection.project_name }}
                    </td>
                  </tr>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      URL:
                    </td>
                    <td>
                      {{ connection.base_url }}
                    </td>
                  </tr>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      Пользователь:
                    </td>
                    <td>
                      {{ connection.username }}
                    </td>
                  </tr>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      Таймаут:
                    </td>
                    <td>
                      {{ connection.timeout }} секунд
                    </td>
                  </tr>
                </tbody>
              </table>
            </VCol>

            <VCol class="text-no-wrap">
              <h6 class="text-h6 mb-4">
                Статистика:
              </h6>
              <table>
                <tbody>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      Статус:
                    </td>
                    <td>
                      <VChip
                        :color="getConnectionStatusColor(connection.is_active)"
                        size="small"
                        variant="tonal"
                      >
                        {{ getConnectionStatus(connection.is_active) }}
                      </VChip>
                    </td>
                  </tr>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      Создано:
                    </td>
                    <td>
                      {{ new Date(connection.created_at).toLocaleDateString('ru-RU') }}
                    </td>
                  </tr>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      Обновлено:
                    </td>
                    <td>
                      {{ new Date(connection.updated_at).toLocaleDateString('ru-RU') }}
                    </td>
                  </tr>
                  <tr>
                    <td class="pe-4 font-weight-medium">
                      Последнее подключение:
                    </td>
                    <td>
                      {{ connection.last_successful_connection ? new Date(connection.last_successful_connection).toLocaleString('ru-RU') : 'Никогда' }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </VCol>
          </VRow>

          <VDivider class="my-6 border-dashed" />

          <p class="mb-0">
            <span class="text-high-emphasis font-weight-medium me-1">
              Примечание:
            </span>
            <span>Это подключение используется для синхронизации данных между системой управления проектами и 1С. Убедитесь, что настройки подключения корректны и сервер 1С доступен.</span>
          </p>
        </VCard>
      </VCol>

      <VCol
        cols="12"
        md="3"
        class="d-print-none"
      >
        <VCard>
          <VCardText>
            <!-- 👉 Test Connection Trigger button -->
            <VBtn
              block
              prepend-icon="tabler-wifi"
              class="mb-4"
              @click="testConnection"
            >
              Тестировать подключение
            </VBtn>

            <VBtn
              block
              color="secondary"
              variant="tonal"
              class="mb-4"
              @click="printConnectionInfo"
            >
              Печать
            </VBtn>

            <div class="d-flex flex-wrap gap-4">
              <VBtn
                variant="tonal"
                color="secondary"
                class="flex-grow-1"
                @click="printConnectionInfo"
              >
                Печать
              </VBtn>

              <VBtn
                color="secondary"
                variant="tonal"
                class="mb-4 flex-grow-1"
                :to="{ name: 'onec-connections-edit-id', params: { id: route.params.id } }"
              >
                Редактировать
              </VBtn>
            </div>

            <!-- 👉 Sync Connection trigger button  -->
            <VBtn
              block
              prepend-icon="tabler-refresh"
              color="success"
              :loading="isSyncing"
              :disabled="isSyncing"
              @click="syncConnection"
            >
              {{ isSyncing ? 'Синхронизация...' : 'Синхронизировать' }}
            </VBtn>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>
  </section>
  <section v-else>
    <VAlert
      type="error"
      variant="tonal"
    >
      Подключение с ID {{ route.params.id }} не найдено!
    </VAlert>
  </section>
</template>

<style lang="scss">
.connection-preview-table {
  --v-table-header-color: var(--v-theme-surface);

  &.v-table .v-table__wrapper table thead tr th {
    border-block-end: 1px solid rgba(var(--v-border-color), var(--v-border-opacity)) !important;
  }
}

@media print {
  .v-theme--dark {
    --v-theme-surface: 255, 255, 255;
    --v-theme-on-surface: 47, 43, 61;
    --v-theme-on-background: 47, 43, 61;
  }

  body {
    background: none !important;
  }

  .connection-header-preview,
  .connection-preview-wrapper {
    padding: 0 !important;
  }

  .product-buy-now {
    display: none;
  }

  .v-navigation-drawer,
  .layout-vertical-nav,
  .app-customizer-toggler,
  .layout-footer,
  .layout-navbar,
  .layout-navbar-and-nav-container {
    display: none;
  }

  .v-card {
    box-shadow: none !important;

    .print-row {
      flex-direction: row !important;
    }
  }

  .layout-content-wrapper {
    padding-inline-start: 0 !important;
  }

  .v-table__wrapper {
    overflow: hidden !important;
  }

  .vue-devtools__anchor {
    display: none;
  }
}
</style>
