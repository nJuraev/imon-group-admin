<script setup>
const searchQuery = ref('')
const selectedStatus = ref(null)
const selectedRows = ref([])
const snackbar = ref(false)
const snackbarText = ref('')
const snackbarColor = ref('success')

// Data table options
const itemsPerPage = ref(10)
const page = ref(1)
const sortBy = ref()
const orderBy = ref()

const updateOptions = options => {
  sortBy.value = options.sortBy[0]?.key
  orderBy.value = options.sortBy[0]?.order
}

const showNotification = (message, color = 'success') => {
  snackbarText.value = message
  snackbarColor.value = color
  snackbar.value = true
}

const widgetData = ref([
  {
    title: 'Всего офисов',
    value: 0,
    icon: 'tabler-building-store',
  },
  {
    title: 'Главных офисов',
    value: 0,
    icon: 'tabler-crown',
  },
])

// 👉 headers
const headers = [
  {
    title: 'ID',
    key: 'id',
  },
  {
    title: 'Название',
    key: 'name',
  },
  {
    title: 'Адрес',
    key: 'address',
  },
  {
    title: 'Телефон',
    key: 'phone',
  },
  {
    title: 'Статус',
    key: 'is_main',
    sortable: false,
  },
  {
    title: 'Действия',
    key: 'actions',
    sortable: false,
  },
]

const {
  data: officesData,
  execute: fetchOffices,
} = useApi(createUrl('/admin/sales-offices', {
  query: {
    q: searchQuery,
    is_main: selectedStatus,
    itemsPerPage,
    page,
    sortBy,
    orderBy,
  },
}))

const offices = computed(() => officesData.value?.data || [])
const totalOffices = computed(() => officesData.value?.total || 0)

// Обновляем виджеты
watch(offices, (newOffices) => {
  if (newOffices) {
    const mainCount = newOffices.filter(office => office.is_main).length

    widgetData.value = [
      {
        title: 'Всего офисов',
        value: totalOffices.value,
        icon: 'tabler-building-store',
      },
      {
        title: 'Главных офисов',
        value: mainCount,
        icon: 'tabler-crown',
      },
    ]
  }
}, { immediate: true })

const deleteOffice = async id => {
  try {
    await $api(`/admin/sales-offices/${id}`, { method: 'DELETE' })
    showNotification('Офис успешно удален', 'success')
    fetchOffices()
  } catch (error) {
    console.error('Ошибка удаления:', error)
    showNotification(`Ошибка удаления: ${error.response?.data?.message || error.message}`, 'error')
  }
}

definePage({
  meta: {
    action: 'view',
    subject: 'Sales_offices',
  },
})
</script>

<template>
  <section v-if="offices">
    <!-- 👉 Office Widgets -->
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
              md="4"
              class="px-6"
            >
              <div class="d-flex justify-space-between align-center">
                <div class="d-flex flex-column">
                  <h4 class="text-h4">
                    {{ data.value }}
                  </h4>
                  <span class="text-body-1">{{ data.title }}</span>
                </div>

                <VAvatar
                  variant="tonal"
                  rounded
                  size="42"
                >
                  <VIcon
                    :icon="data.icon"
                    size="26"
                  />
                </VAvatar>
              </div>
            </VCol>
            <VDivider
              v-if="id !== widgetData.length - 1"
              vertical
              inset
            />
          </template>
        </VRow>
      </VCardText>
    </VCard>

    <VCard id="offices-list">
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
          <!-- 👉 Create office -->
          <VBtn
            prepend-icon="tabler-plus"
            :to="{ name: 'sales-offices-add' }"
          >
            Добавить офис
          </VBtn>
        </div>

        <div class="d-flex align-center flex-wrap gap-4">
          <!-- 👉 Search  -->
          <div class="offices-list-filter">
            <AppTextField
              v-model="searchQuery"
              placeholder="Поиск по названию"
            />
          </div>

          <!-- 👉 Select status -->
          <div class="offices-list-filter">
            <AppSelect
              v-model="selectedStatus"
              placeholder="Тип офиса"
              clearable
              clear-icon="tabler-x"
              single-line
              :items="[
                { value: true, title: 'Главные офисы' },
                { value: false, title: 'Филиалы' }
              ]"
            />
          </div>
        </div>
      </VCardText>
      <VDivider />

      <!-- Data table -->
      <VDataTableServer
        v-model:model-value="selectedRows"
        v-model:items-per-page="itemsPerPage"
        v-model:page="page"
        show-select
        :items-length="totalOffices"
        :headers="headers"
        :items="offices"
        item-value="id"
        class="text-no-wrap"
        @update:options="updateOptions"
      >
        <!-- id -->
        <template #item.id="{ item }">
          <RouterLink :to="{ name: 'sales-offices-preview-id', params: { id: item.id } }">
            #{{ item.id }}
          </RouterLink>
        </template>

        <!-- name -->
        <template #item.name="{ item }">
          <div class="d-flex flex-column">
            <span class="text-base font-weight-medium">{{ item.name }}</span>
          </div>
        </template>

        <!-- address -->
        <template #item.address="{ item }">
          <span class="text-sm">{{ item.address }}</span>
        </template>

        <!-- phone -->
        <template #item.phone="{ item }">
          <span class="text-sm">{{ item.phone || '-' }}</span>
        </template>

        <!-- is_main -->
        <template #item.is_main="{ item }">
          <VChip
            :color="item.is_main ? 'success' : 'info'"
            variant="tonal"
            size="small"
          >
            {{ item.is_main ? 'Главный' : 'Филиал' }}
          </VChip>
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <IconBtn :to="{ name: 'sales-offices-edit-id', params: { id: item.id } }">
            <VIcon icon="tabler-pencil" />
          </IconBtn>

          <IconBtn :to="{ name: 'sales-offices-preview-id', params: { id: item.id } }">
            <VIcon icon="tabler-eye" />
          </IconBtn>

          <IconBtn @click="deleteOffice(item.id)">
            <VIcon icon="tabler-trash" />
          </IconBtn>
        </template>

        <!-- pagination -->
        <template #bottom>
          <TablePagination
            v-model:page="page"
            :items-per-page="itemsPerPage"
            :total-items="totalOffices"
          />
        </template>
      </VDataTableServer>
    </VCard>
  </section>
  <section v-else>
    <VCard>
      <VCardTitle>Офисы продаж не найдены</VCardTitle>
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
#offices-list {
  .offices-list-filter {
    inline-size: 12rem;
  }
}
</style>
