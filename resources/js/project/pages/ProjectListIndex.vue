<script setup>
const searchQuery = ref('')
const selectedQuarter = ref(null)

// Data table options
const itemsPerPage = ref(10)
const page = ref(1)
const sortBy = ref('')
const orderBy = ref('')

const updateOptions = options => {
  sortBy.value = options.sortBy[0]?.key
  orderBy.value = options.sortBy[0]?.order
}


// 👉 headers
const headers = [
  {
    title: '#',
    key: 'id',
  },
  {
    title: 'Статус',
    key: 'status',
    sortable: false,
  },
  {
    title: 'Название проекта',
    key: 'name',
  },
  {
    title: 'Статистика квартир',
    key: 'apartments',
    sortable: false,
  },
  {
    title: 'Квартал сдачи',
    key: 'deliveryQuarter',
  },
  {
    title: 'Бюджет',
    key: 'budget',
  },
  {
    title: 'Действия',
    key: 'actions',
    sortable: false,
  },
]

// 👉 Получаем статистику проектов
const {
  data: statisticsData,
  execute: fetchStatistics,
} = useApi('/admin/projects/statistics')

// Формируем данные для виджетов на основе статистики
const widgetDataComputed = computed(() => [
  {
    title: 'Всего проектов',
    value: statisticsData.value?.total || 0,
    icon: 'tabler-building-skyscraper',
  },
  {
    title: 'В работе',
    value: statisticsData.value?.in_progress || 0,
    icon: 'tabler-tools',
  },
  {
    title: 'Завершенные',
    value: statisticsData.value?.completed || 0,
    icon: 'tabler-check',
  },
  {
    title: 'Планирование',
    value: statisticsData.value?.planning || 0,
    icon: 'tabler-calendar',
  },
])

const {
  data: projectData,
  execute: fetchProjects,
} = useApi(
  createUrl('/admin/projects', {
    query: {
      q: searchQuery,
      quarter: selectedQuarter,
      itemsPerPage,
      page,
      sortBy,
      orderBy,
    },
  })
)

const projects = computed(() => {
  return projectData.value?.projects || []
})
const totalProjects = computed(() => {
  return projectData.value?.totalProjects || 0
})

// 👉 Methods for refreshing data
const refetchData = () => {
  fetchStatistics()
}

// Watch for reactive data changes (только статистика, проекты обновляются автоматически через useApi)
watch([searchQuery, selectedQuarter, itemsPerPage, page, sortBy, orderBy], refetchData)

// 👉 Project status variant resolver (синхронизировано с ProjectStatus enum)
const resolveProjectStatusVariantAndIcon = status => {
  if (status === 'В работе')
    return {
      variant: 'warning',
      icon: 'tabler-tools',
    }
  if (status === 'Завершен')
    return {
      variant: 'success',
      icon: 'tabler-check',
    }
  if (status === 'Планирование')
    return {
      variant: 'info',
      icon: 'tabler-calendar',
    }
  if (status === 'Приостановлен')
    return {
      variant: 'error',
      icon: 'tabler-pause',
    }
  if (status === 'Отменен')
    return {
      variant: 'secondary',
      icon: 'tabler-x',
    }
  
  return {
    variant: 'secondary',
    icon: 'tabler-help',
  }
}

// 👉 Generate quarters for the filter dynamically
const generateQuarters = () => {
  const quarters = []
  const currentYear = new Date().getFullYear()
  
  for (let year = currentYear; year <= currentYear + 3; year++) {
    for (let quarter = 1; quarter <= 4; quarter++) {
      quarters.push(`${quarter} квартал ${year}`)
    }
  }
  
  return quarters
}

const quarterOptions = generateQuarters()
</script>

<template>
  <section v-if="projects">
    <!-- 👉 Project Widgets -->
    <VCard class="mb-6">
      <VCardText class="px-3">
        <VRow>
          <template
            v-for="(data, id) in widgetDataComputed"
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
                  ? id !== widgetDataComputed.length - 1 ? 'border-b pb-4' : ''
                  : $vuetify.display.sm
                    ? id < (widgetDataComputed.length / 2) ? 'border-b pb-4' : ''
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
              v-if="$vuetify.display.mdAndUp ? id !== widgetDataComputed.length - 1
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

    <VCard id="project-list">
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
          <!-- 👉 Sync projects from 1C -->
          <VBtn
            prepend-icon="tabler-cloud-download"
            color="primary"
            variant="elevated"
            @click="() => console.log('Sync projects from 1C')"
          >
            Синхронизировать с 1С
          </VBtn>
        </div>

        <div class="d-flex align-center flex-wrap gap-4">
          <!-- 👉 Search  -->
          <div class="project-list-filter">
            <AppTextField
              v-model="searchQuery"
              placeholder="Поиск проекта"
              prepend-inner-icon="tabler-search"
              clearable
              clear-icon="tabler-x"
            />
          </div>

          <!-- 👉 Select delivery quarter -->
          <div class="project-list-filter">
            <AppSelect
              v-model="selectedQuarter"
              placeholder="Квартал сдачи"
              clearable
              clear-icon="tabler-x"
              single-line
              :items="quarterOptions"
            />
          </div>
        </div>
      </VCardText>
      <VDivider />

      <!-- SECTION Datatable -->
      <VDataTableServer
        v-model:items-per-page="itemsPerPage"
        v-model:page="page"
        :items-length="totalProjects"
        :headers="headers"
        :items="projects"
        item-value="id"
        class="text-no-wrap"
        @update:options="updateOptions"
      >
        <!-- id -->
        <template #item.id="{ item }">
          <RouterLink :to="{ name: 'project-view-id', params: { id: item.id } }">
            #{{ item.id }}
          </RouterLink>
        </template>

        <!-- status -->
        <template #item.status="{ item }">
          <VTooltip>
            <template #activator="{ props }">
              <VAvatar
                :size="28"
                v-bind="props"
                :color="resolveProjectStatusVariantAndIcon(item.status).variant"
                variant="tonal"
              >
                <VIcon
                  :size="16"
                  :icon="resolveProjectStatusVariantAndIcon(item.status).icon"
                />
              </VAvatar>
            </template>
            <p class="mb-0">
              {{ item.status }}
            </p>
            <p class="mb-0">
              Квартир: {{ (item.sold || 0) + (item.reserved || 0) + (item.free || 0) }}
            </p>
            <p class="mb-0">
              Продано: {{ item.sold || 0 }} | Свободно: {{ item.free || 0 }}
            </p>
          </VTooltip>
        </template>

        <!-- name -->
        <template #item.name="{ item }">
          <div class="d-flex align-center">
            <VAvatar
              size="34"
              :color="resolveProjectStatusVariantAndIcon(item.status).variant"
              variant="tonal"
              class="me-3"
            >
              <VIcon
                :icon="'tabler-building-skyscraper'"
                size="20"
              />
            </VAvatar>
            <div class="d-flex flex-column">
              <RouterLink
                :to="{ name: 'project-view-id', params: { id: item.id } }"
                class="text-link font-weight-medium"
              >
                {{ item.name }}
              </RouterLink>
              <span v-if="item.description" class="text-sm text-medium-emphasis">{{ item.description.substring(0, 30) }}...</span>
            </div>
          </div>
        </template>

        <!-- Apartments Statistics -->
        <template #item.apartments="{ item }">
          <div class="d-flex align-center gap-2">
            <div class="d-flex flex-column text-center">
              <span class="text-success text-sm font-weight-medium">{{ item.sold || 0 }}</span>
              <span class="text-xs text-medium-emphasis">Продано</span>
            </div>
            <VDivider vertical class="mx-2" />
            <div class="d-flex flex-column text-center">
              <span class="text-warning text-sm font-weight-medium">{{ item.reserved || 0 }}</span>
              <span class="text-xs text-medium-emphasis">Резерв</span>
            </div>
            <VDivider vertical class="mx-2" />
            <div class="d-flex flex-column text-center">
              <span class="text-info text-sm font-weight-medium">{{ item.free || 0 }}</span>
              <span class="text-xs text-medium-emphasis">Свободно</span>
            </div>
          </div>
        </template>

        <!-- Delivery Quarter -->
        <template #item.deliveryQuarter="{ item }">
          <VChip
            color="primary"
            variant="tonal"
            size="small"
          >
            {{ item.deliveryQuarter }}
          </VChip>
        </template>

        <!-- Budget -->
        <template #item.budget="{ item }">
          <span class="text-base font-weight-medium">
            {{ item.budget }}
          </span>
        </template>

        <!-- Actions -->
        <template #item.actions="{ item }">
          <div class="d-flex align-center gap-1">
            <!-- View -->
            <IconBtn :to="{ name: 'project-view-id', params: { id: item.id } }">
              <VIcon icon="tabler-eye" />
              <VTooltip
                activator="parent"
                location="top"
              >
                Просмотр
              </VTooltip>
            </IconBtn>
            
            <!-- Edit -->
            <IconBtn :to="{ name: 'project-edit-id', params: { id: item.id } }">
              <VIcon icon="tabler-edit" />
              <VTooltip
                activator="parent"
                location="top"
              >
                Редактировать
              </VTooltip>
            </IconBtn>
          </div>
        </template>

        <!-- pagination -->
        <template #bottom>
          <TablePagination
            v-model:page="page"
            :items-per-page="itemsPerPage"
            :total-items="totalProjects"
          />
        </template>
      </VDataTableServer>
    <!-- !SECTION -->
    </VCard>
  </section>
  <section v-else>
    <VCard>
      <VCardTitle>Проекты не найдены</VCardTitle>
    </VCard>
  </section>
</template>

<style lang="scss">
#project-list {
  .project-list-actions {
    inline-size: 8rem;
  }

  .project-list-filter {
    inline-size: 12rem;
  }
}
</style>
