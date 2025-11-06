<script setup>
const searchQuery = ref('')
const selectedStatus = ref(null)
const selectedRows = ref([])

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

// Data table options
const itemsPerPage = ref(10)
const page = ref(1)
const sortBy = ref()
const orderBy = ref()

const updateOptions = options => {
  sortBy.value = options.sortBy[0]?.key
  orderBy.value = options.sortBy[0]?.order
}

const widgetData = ref([
  {
    title: 'Всего подключений',
    value: 0,
    icon: 'tabler-database',
  },
  {
    title: 'Активные',
    value: 0,
    icon: 'tabler-check-circle',
  },
  {
    title: 'Неактивные',
    value: 0,
    icon: 'tabler-x-circle',
  },
  {
    title: 'Последняя синхронизация',
    value: 'Никогда',
    icon: 'tabler-clock',
  },
])

// 👉 headers
const headers = [
  {
    title: 'ID',
    key: 'id',
  },
  {
    title: 'Статус',
    key: 'is_active',
    sortable: false,
  },
  {
    title: 'Код проекта',
    key: 'project_code',
  },
  {
    title: 'Название проекта',
    key: 'project_name',
  },
  {
    title: 'URL',
    key: 'base_url',
  },
  {
    title: 'Пользователь',
    key: 'username',
  },
  {
    title: 'Последнее подключение',
    key: 'last_successful_connection',
  },
  {
    title: 'Действия',
    key: 'actions',
    sortable: false,
  },
]

const {
  data: connectionsData,
  execute: fetchConnections,
} = useApi(createUrl('/admin/onec-connections', {
  query: {
    q: searchQuery,
    status: selectedStatus,
    itemsPerPage,
    page,
    sortBy,
    orderBy,
  },
}))

const connections = computed(() => connectionsData.value?.connections || [])
const totalConnections = computed(() => connectionsData.value?.totalConnections || 0)

// Обновляем виджеты на основе данных
watch(connections, (newConnections) => {
  if (newConnections) {
    const active = newConnections.filter(conn => conn.is_active).length
    const inactive = newConnections.filter(conn => !conn.is_active).length
    const lastSync = newConnections.length > 0 
      ? newConnections
          .filter(conn => conn.last_successful_connection)
          .sort((a, b) => new Date(b.last_successful_connection) - new Date(a.last_successful_connection))[0]?.last_successful_connection
      : null

    widgetData.value = [
      {
        title: 'Всего подключений',
        value: newConnections.length,
        icon: 'tabler-database',
      },
      {
        title: 'Активные',
        value: active,
        icon: 'tabler-check-circle',
      },
      {
        title: 'Неактивные',
        value: inactive,
        icon: 'tabler-x-circle',
      },
      {
        title: 'Последняя синхронизация',
        value: lastSync ? new Date(lastSync).toLocaleDateString('ru-RU') : 'Никогда',
        icon: 'tabler-clock',
      },
    ]
  }
}, { immediate: true })

// 👉 Connection status variant resolver
const resolveConnectionStatusVariantAndIcon = isActive => {
  if (isActive)
    return {
      variant: 'success',
      icon: 'tabler-check',
    }
  
  return {
    variant: 'error',
    icon: 'tabler-x',
  }
}

const computedMoreList = computed(() => {
  return paramId => [
    {
      title: 'Тестировать подключение',
      value: 'test',
      prependIcon: 'tabler-wifi',
      onClick: () => testConnection(paramId),
    },
    {
      title: 'Синхронизировать',
      value: 'sync',
      prependIcon: 'tabler-refresh',
      onClick: () => syncConnection(paramId),
    },
  ]
})

const deleteConnection = async id => {
  await $api(`/admin/onec-connections/${ id }`, { method: 'DELETE' })

  // Delete from selectedRows
  const index = selectedRows.value.findIndex(row => row === id)
  if (index !== -1)
    selectedRows.value.splice(index, 1)

  // Refetch Connections
  fetchConnections()
}

const testConnection = async id => {
  const isTestingRef = ref(false)
  try {
    isTestingRef.value = true
    // Показываем индикатор загрузки
    const result = await $api(`/admin/onec-connections/${ id }/test`, { method: 'POST' })
    
    // Показать уведомление об успехе
    if (result.success) {
      showNotification(`Подключение успешно протестировано! Время ответа: ${result.response_time_ms}мс`, 'success')
    } else {
      showNotification('Не удалось подключиться к 1С', 'warning')
    }
  } catch (error) {
    // Показать уведомление об ошибке
    console.error('Ошибка тестирования подключения:', error.response?.data?.message)
    showNotification(`Ошибка тестирования: ${error.response?.data?.message || error.message}`, 'error')
  } finally {
    isTestingRef.value = false
  }
}

const syncConnection = async id => {
  const isSyncingRef = ref(false)
  try {
    isSyncingRef.value = true
    // Показываем toast что синхронизация началась
    showNotification(`Синхронизация подключения ID=${id} началась...`, 'info')
    console.log(`🔄 Синхронизация подключения ID=${id} началась...`)
    
    const result = await $api(`/admin/onec-connections/${ id }/sync`, { method: 'POST' })
    
    // Показать уведомление об успехе
    if (result.success) {
      showNotification(`Синхронизация выполнена успешно! Обработано проектов: ${result.projects_count || 0}`, 'success')
      console.log(`✅ Синхронизация подключения ID=${id} выполнена успешно!`, result.message)
      console.log(`📊 Обработано проектов: ${result.projects_count || 'неизвестно'}`)
    } else {
      showNotification('Синхронизация завершилась с предупреждениями', 'warning')
    }
    
    // Обновляем список подключений
    fetchConnections()
  } catch (error) {
    // Показать уведомление об ошибке
    console.error(`❌ Ошибка синхронизации подключения ID=${id}:`, error.response?.data?.message || error.message)
    showNotification(`Ошибка синхронизации: ${error.response?.data?.message || error.message}`, 'error')
  } finally {
    isSyncingRef.value = false
  }
}
</script>

<template>
  <section v-if="connections">
    <!-- 👉 Connection Widgets -->
    <VCard class="mb-6">
      <VCardText class="px-3">
        <VRow>
          <template
            v-for="(data, id) in widgetData"
            :key="id"
          >
            <VCol
              cols="12"
              sm="6"
              md="3"
              class="px-6"
            >
              <div
                class="d-flex justify-space-between align-center"
                :class="$vuetify.display.xs
                  ? id !== widgetData.length - 1 ? 'border-b pb-4' : ''
                  : $vuetify.display.sm
                    ? id < (widgetData.length / 2) ? 'border-b pb-4' : ''
                    : ''"
              >
                <div class="d-flex flex-column">
                  <h4 class="text-h4">
                    {{ data.value }}
                  </h4>
                  <span class="text-body-1 text-capitalize">{{ data.title }}</span>
                </div>

                <VAvatar
                  variant="tonal"
                  rounded
                  size="42"
                >
                  <VIcon
                    :icon="data.icon"
                    size="26"
                    color="high-emphasis"
                  />
                </VAvatar>
              </div>
            </VCol>
            <VDivider
              v-if="$vuetify.display.mdAndUp ? id !== widgetData.length - 1
                : $vuetify.display.smAndUp ? id % 2 === 0
                  : false"
              vertical
              inset
              length="60"
            />
          </template>
        </VRow>
      </VCardText>
    </VCard>

    <VCard id="connections-list">
      <VCardText class="d-flex justify-space-between align-center flex-wrap gap-4">
        <div class="d-flex gap-4 align-center flex-wrap">
          <div class="d-flex align-center gap-2">
            <span>Показать</span>
            <AppSelect
              :model-value="itemsPerPage"
              :items="[
                { value: 10, title: '10' },
                { value: 25, title: '25' },
                { value: 50, title: '50' },
                { value: 100, title: '100' },
                { value: -1, title: 'Все' },
              ]"
              style="inline-size: 5.5rem;"
              @update:model-value="itemsPerPage = parseInt($event, 10)"
            />
          </div>
          <!-- 👉 Create connection -->
          <VBtn
            prepend-icon="tabler-plus"
            :to="{ name: 'onec-connections-add' }"
          >
            Добавить подключение
          </VBtn>
        </div>

        <div class="d-flex align-center flex-wrap gap-4">
          <!-- 👉 Search  -->
          <div class="connections-list-filter">
            <AppTextField
              v-model="searchQuery"
              placeholder="Поиск подключений"
            />
          </div>

          <!-- 👉 Select status -->
          <div class="connections-list-filter">
            <AppSelect
              v-model="selectedStatus"
              placeholder="Статус подключения"
              clearable
              clear-icon="tabler-x"
              single-line
              :items="[
                { value: true, title: 'Активные' },
                { value: false, title: 'Неактивные' }
              ]"
            />
          </div>
        </div>
      </VCardText>
      <VDivider />

      <!-- SECTION Datatable -->
      <VDataTableServer
        v-model:model-value="selectedRows"
        v-model:items-per-page="itemsPerPage"
        v-model:page="page"
        show-select
        :items-length="totalConnections"
        :headers="headers"
        :items="connections"
        item-value="id"
        class="text-no-wrap"
        @update:options="updateOptions"
      >
        <!-- id -->
        <template #item.id="{ item }">
          <RouterLink :to="{ name: 'onec-connections-preview-id', params: { id: item.id } }">
            #{{ item.id }}
          </RouterLink>
        </template>

        <!-- status -->
        <template #item.is_active="{ item }">
          <VTooltip>
            <template #activator="{ props }">
              <VAvatar
                :size="28"
                v-bind="props"
                :color="resolveConnectionStatusVariantAndIcon(item.is_active).variant"
                variant="tonal"
              >
                <VIcon
                  :size="16"
                  :icon="resolveConnectionStatusVariantAndIcon(item.is_active).icon"
                />
              </VAvatar>
            </template>
            <p class="mb-0">
              {{ item.is_active ? 'Активное' : 'Неактивное' }}
            </p>
            <p class="mb-0">
              Таймаут: {{ item.timeout }}с
            </p>
          </VTooltip>
        </template>

        <!-- project_code -->
        <template #item.project_code="{ item }">
          <VChip
            color="primary"
            variant="tonal"
            size="small"
          >
            {{ item.project_code }}
          </VChip>
        </template>

        <!-- project_name -->
        <template #item.project_name="{ item }">
          <div class="d-flex flex-column">
            <span class="text-base font-weight-medium">{{ item.project_name }}</span>
          </div>
        </template>

        <!-- base_url -->
        <template #item.base_url="{ item }">
          <span class="text-sm text-medium-emphasis">{{ item.base_url }}</span>
        </template>

        <!-- username -->
        <template #item.username="{ item }">
          <span class="text-sm">{{ item.username }}</span>
        </template>

        <!-- last_successful_connection -->
        <template #item.last_successful_connection="{ item }">
          <span class="text-sm">
            {{ item.last_successful_connection ? new Date(item.last_successful_connection).toLocaleString('ru-RU') : 'Никогда' }}
          </span>
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <IconBtn :to="{ name: 'onec-connections-edit-id', params: { id: item.id } }">
            <VIcon icon="tabler-pencil" />
          </IconBtn>

          <IconBtn :to="{ name: 'onec-connections-preview-id', params: { id: item.id } }">
            <VIcon icon="tabler-eye" />
          </IconBtn>

          <IconBtn @click="deleteConnection(item.id)">
            <VIcon icon="tabler-trash" />
          </IconBtn>

          <MoreBtn
            :menu-list="computedMoreList(item.id)"
            item-props
            color="undefined"
          />
        </template>

        <!-- pagination -->
        <template #bottom>
          <TablePagination
            v-model:page="page"
            :items-per-page="itemsPerPage"
            :total-items="totalConnections"
          />
        </template>
      </VDataTableServer>
    <!-- !SECTION -->
    </VCard>
  </section>
  <section v-else>
    <VCard>
      <VCardTitle>Подключения не найдены</VCardTitle>
    </VCard>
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

<style lang="scss">
#connections-list {
  .connections-list-actions {
    inline-size: 8rem;
  }

  .connections-list-filter {
    inline-size: 12rem;
  }
}
</style>
