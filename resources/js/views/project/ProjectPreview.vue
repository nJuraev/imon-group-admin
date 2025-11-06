<script setup>
const props = defineProps({
  data: {
    type: Object,
    required: true,
  },
})

const project = computed(() => props.data.project)
const features = computed(() => props.data.features || [])
const infrastructure = computed(() => props.data.infrastructure || [])

// Get featured features
const featuredFeatures = computed(() => 
  features.value.filter(f => f.is_featured).sort((a, b) => a.sort_order - b.sort_order)
)

// Format price
const formatPrice = (price) => {
  if (!price) return 'Не указана'
  
  if (price >= 1000000) {
    return `${(price / 1000000).toFixed(1)} млн с.`
  }
  
  if (price >= 1000) {
    return `${(price / 1000).toFixed(0)} тыс с.`
  }
  
  return `${price.toLocaleString('ru-RU')} с.`
}

// Get status info
const getStatusInfo = (status) => {
  const statusMap = {
    planning: { text: 'Планирование', color: 'info', icon: 'tabler-calendar' },
    in_progress: { text: 'В работе', color: 'warning', icon: 'tabler-tools' },
    on_hold: { text: 'Приостановлен', color: 'error', icon: 'tabler-pause' },
    completed: { text: 'Завершен', color: 'success', icon: 'tabler-check' },
    cancelled: { text: 'Отменен', color: 'secondary', icon: 'tabler-x' },
  }
  
  return statusMap[status] || statusMap.planning
}

// Get class type label
const getClassTypeLabel = (classType) => {
  const classMap = {
    economy: 'Эконом',
    comfort: 'Комфорт', 
    comfort_plus: 'Комфорт+',
    business: 'Бизнес',
    premium: 'Премиум',
  }
  
  return classMap[classType] || 'Не указан'
}

// Get building type label
const getBuildingTypeLabel = (buildingType) => {
  const buildingMap = {
    panel: 'Панельный',
    brick: 'Кирпичный',
    monolith: 'Монолитный',
    frame: 'Каркасный',
  }
  
  return buildingMap[buildingType] || 'Не указан'
}

// Get infrastructure category icon
const getInfraIcon = (category) => {
  const iconMap = {
    transport: 'tabler-bus',
    education: 'tabler-school',
    healthcare: 'tabler-medical-cross',
    shopping: 'tabler-shopping-cart',
    entertainment: 'tabler-mask',
    sport: 'tabler-ball-football',
    nature: 'tabler-tree',
    service: 'tabler-tools',
    government: 'tabler-building-bank',
    other: 'tabler-dots',
  }
  return iconMap[category] || 'tabler-map-pin'
}

// Format distance
const formatDistance = (meters) => {
  if (meters < 1000) {
    return `${meters} м`
  }
  return `${(meters / 1000).toFixed(1)} км`
}

// Group infrastructure by category
const groupedInfrastructure = computed(() => {
  const grouped = {}
  infrastructure.value.forEach(item => {
    if (!grouped[item.category]) {
      grouped[item.category] = []
    }
    grouped[item.category].push(item)
  })
  return grouped
})

// Get category titles
const getCategoryTitle = (category) => {
  const categoryMap = {
    transport: 'Транспорт',
    education: 'Образование', 
    healthcare: 'Здравоохранение',
    shopping: 'Торговля',
    entertainment: 'Развлечения',
    sport: 'Спорт',
    nature: 'Природа',
    service: 'Услуги',
    government: 'Государственные учреждения',
    other: 'Прочее',
  }
  return categoryMap[category] || category
}

const statusInfo = computed(() => getStatusInfo(project.value.status))
</script>

<template>
  <VCard class="pa-6 pa-sm-12 project-preview">
    <!-- SECTION Header -->
    <div class="d-flex flex-wrap justify-space-between flex-column flex-sm-row print-row">
      <!-- 👉 Left Content -->
      <div class="ma-sm-4 ma-0">
        <div class="d-flex align-center mb-6">
          <!-- 👉 Logo -->
          <VNodeRenderer
            :nodes="themeConfig.app.logo"
            class="me-3"
          />

          <!-- 👉 Title -->
          <div>
            <h6 class="text-h6 font-weight-bold">
              Проект #{{ project.id }}
            </h6>
            <span>Система управления проектами</span>
          </div>
        </div>
      </div>

      <!-- 👉 Right Content -->
      <div class="d-flex flex-column gap-2">
        <!-- 👉 Project Status -->
        <div class="d-flex align-start align-sm-center gap-x-4 font-weight-medium text-lg flex-column flex-sm-row">
          <span
            class="text-high-emphasis text-sm-end"
            style="inline-size: 5.625rem;"
          >Статус:</span>
          <VChip
            :color="statusInfo.color"
            variant="tonal"
            size="small"
          >
            <VIcon
              start
              :icon="statusInfo.icon"
              size="16"
            />
            {{ statusInfo.text }}
          </VChip>
        </div>

        <!-- 👉 Creation Date -->
        <div class="d-flex gap-x-4 align-start align-sm-center flex-column flex-sm-row">
          <span
            class="text-high-emphasis text-sm-end"
            style="inline-size: 5.625rem;"
          >Начат:</span>
          <span style="inline-size: 9.5rem;">
            {{ project.start_date ? new Date(project.start_date).toLocaleDateString('ru-RU') : 'Не указана' }}
          </span>
        </div>

        <!-- 👉 Planned End Date -->
        <div class="d-flex gap-x-4 align-start align-sm-center flex-column flex-sm-row">
          <span
            class="text-high-emphasis text-sm-end"
            style="inline-size: 5.625rem;"
          >Сдача:</span>
          <span style="min-inline-size: 9.5rem;">
            {{ project.delivery_quarter || 'Не указана' }}
          </span>
        </div>
      </div>
    </div>
    <!-- !SECTION -->

    <!-- SECTION Project Details -->
    <VRow class="mt-6">
      <!-- 👉 Project Info -->
      <VCol
        cols="12"
        md="8"
      >
        <VCard
          flat
          border
          class="mb-6"
        >
          <VCardText>
            <h4 class="text-h4 mb-4">
              {{ project.title }}
            </h4>
            
            <p class="text-body-1 mb-4">
              {{ project.description }}
            </p>

            <VRow class="mt-6">
              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <div class="d-flex align-center gap-3 mb-3">
                  <VIcon 
                    icon="tabler-map-pin"
                    color="primary"
                  />
                  <div>
                    <h6 class="text-h6">Адрес</h6>
                    <span class="text-body-2">{{ project.address || 'Не указан' }}</span>
                  </div>
                </div>
              </VCol>

              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <div class="d-flex align-center gap-3 mb-3">
                  <VIcon 
                    icon="tabler-building"
                    color="primary"
                  />
                  <div>
                    <h6 class="text-h6">Класс</h6>
                    <span class="text-body-2">{{ getClassTypeLabel(project.class_type) }}</span>
                  </div>
                </div>
              </VCol>

              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <div class="d-flex align-center gap-3 mb-3">
                  <VIcon 
                    icon="tabler-home"
                    color="primary"
                  />
                  <div>
                    <h6 class="text-h6">Тип здания</h6>
                    <span class="text-body-2">{{ getBuildingTypeLabel(project.building_type) }}</span>
                  </div>
                </div>
              </VCol>

              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <div class="d-flex align-center gap-3 mb-3">
                  <VIcon 
                    icon="tabler-door"
                    color="primary"
                  />
                  <div>
                    <h6 class="text-h6">Квартир</h6>
                    <span class="text-body-2">{{ project.apartments_count || 0 }}</span>
                  </div>
                </div>
              </VCol>

              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <div class="d-flex align-center gap-3 mb-3">
                  <VIcon 
                    icon="tabler-ruler-3"
                    color="primary"
                  />
                  <div>
                    <h6 class="text-h6">Высота потолков</h6>
                    <span class="text-body-2">{{ project.ceiling_height ? `${project.ceiling_height} м` : 'Не указана' }}</span>
                  </div>
                </div>
              </VCol>

              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <div class="d-flex align-center gap-3 mb-3">
                  <VIcon 
                    icon="tabler-currency-dollar"
                    color="primary"
                  />
                  <div>
                    <h6 class="text-h6">Цена от</h6>
                    <span class="text-body-2">{{ project.price_from ? `${project.price_from.toLocaleString('ru-RU')} с./м²` : 'Не указана' }}</span>
                  </div>
                </div>
              </VCol>
            </VRow>
          </VCardText>
        </VCard>
      </VCol>

      <!-- 👉 Financial Info -->
      <VCol
        cols="12"
        md="4"
      >
        <VCard
          flat
          border
          class="mb-6"
        >
          <VCardText>
            <h6 class="text-h6 mb-4">
              Финансовая информация
            </h6>

            <div class="d-flex justify-space-between mb-3">
              <span>Общий бюджет:</span>
              <span class="font-weight-medium">{{ formatPrice(project.budget) }}</span>
            </div>

            <div class="d-flex justify-space-between mb-3">
              <span>Цена от:</span>
              <span class="font-weight-medium">{{ project.price_from ? `${project.price_from.toLocaleString('ru-RU')} с./м²` : 'Не указана' }}</span>
            </div>

            <div class="d-flex justify-space-between">
              <span>Квартал сдачи:</span>
              <span class="font-weight-medium">{{ project.delivery_quarter || 'Не указан' }}</span>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- SECTION Client and Manager Info -->
    <VRow>
      <VCol
        cols="12"
        md="6"
      >
        <VCard
          flat
          border
          class="mb-6"
        >
          <VCardText>
            <h6 class="text-h6 mb-4">
              Заказчик
            </h6>

            <div class="d-flex align-center gap-3 mb-4">
              <VAvatar
                size="40"
                color="primary"
                variant="tonal"
              >
                <span>{{ project.client?.name?.charAt(0) || 'Z' }}</span>
              </VAvatar>
              <div>
                <h6 class="text-h6 mb-1">
                  {{ project.client?.name || 'Не указан' }}
                </h6>
                <span class="text-body-2 text-medium-emphasis">Застройщик</span>
              </div>
            </div>

            <div class="mb-2">
              <strong>Контактное лицо:</strong> {{ project.client?.contact_person || 'Не указано' }}
            </div>
            <div class="mb-2">
              <strong>Телефон:</strong> {{ project.client?.phone || 'Не указан' }}
            </div>
            <div class="mb-2">
              <strong>Email:</strong> {{ project.client?.email || 'Не указан' }}
            </div>
            <div>
              <strong>Адрес:</strong> {{ project.client?.address || 'Не указан' }}
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <VCard
          flat
          border
          class="mb-6"
        >
          <VCardText>
            <h6 class="text-h6 mb-4">
              Менеджер проекта
            </h6>

            <div class="d-flex align-center gap-3 mb-4">
              <VAvatar
                size="40"
                color="success"
                variant="tonal"
              >
                <span>{{ project.manager?.name?.charAt(0) || 'M' }}</span>
              </VAvatar>
              <div>
                <h6 class="text-h6 mb-1">
                  {{ project.manager?.name || 'Не указан' }}
                </h6>
                <span class="text-body-2 text-medium-emphasis">{{ project.manager?.position || 'Менеджер проектов' }}</span>
              </div>
            </div>

            <div class="mb-2">
              <strong>Телефон:</strong> {{ project.manager?.phone || 'Не указан' }}
            </div>
            <div>
              <strong>Email:</strong> {{ project.manager?.email || 'Не указан' }}
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- SECTION Features -->
    <VCard
      v-if="featuredFeatures.length > 0"
      flat
      border
      class="mb-6"
    >
      <VCardText>
        <h6 class="text-h6 mb-4">
          Ключевые характеристики
        </h6>

        <VRow>
          <VCol
            v-for="feature in featuredFeatures"
            :key="feature.name"
            cols="12"
            sm="6"
            md="4"
          >
            <div class="d-flex align-center gap-3 mb-3">
              <VIcon
                :icon="feature.icon || 'tabler-star'"
                color="warning"
                size="24"
              />
              <div>
                <h6 class="text-h6 mb-1">
                  {{ feature.name }}
                  <span v-if="feature.value" class="text-primary"> ({{ feature.value }})</span>
                </h6>
                <span class="text-body-2 text-medium-emphasis">{{ feature.description }}</span>
              </div>
            </div>
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <!-- SECTION Infrastructure -->
    <VCard
      v-if="infrastructure.length > 0"
      flat
      border
      class="mb-6"
    >
      <VCardText>
        <h6 class="text-h6 mb-4">
          Инфраструктура района
        </h6>

        <div
          v-for="(items, category) in groupedInfrastructure"
          :key="category"
          class="mb-6"
        >
          <h6 class="text-h6 mb-3 text-primary">
            <VIcon
              :icon="getInfraIcon(category)"
              class="me-2"
            />
            {{ getCategoryTitle(category) }}
          </h6>

          <VRow>
            <VCol
              v-for="item in items"
              :key="item.name"
              cols="12"
              md="6"
            >
              <VCard
                flat
                border
                class="pa-4"
              >
                <div class="d-flex align-start gap-3">
                  <VAvatar
                    size="36"
                    :color="category === 'transport' ? 'info' : category === 'education' ? 'success' : category === 'healthcare' ? 'error' : 'primary'"
                    variant="tonal"
                  >
                    <VIcon
                      :icon="getInfraIcon(category)"
                      size="20"
                    />
                  </VAvatar>
                  <div class="flex-grow-1">
                    <h6 class="text-h6 mb-1">
                      {{ item.name }}
                    </h6>
                    <div class="d-flex align-center gap-2 mb-2">
                      <VChip
                        size="x-small"
                        color="primary"
                        variant="tonal"
                      >
                        {{ formatDistance(item.distance_meters) }}
                      </VChip>
                    </div>
                    <p class="text-body-2 text-medium-emphasis mb-2">
                      {{ item.description }}
                    </p>
                    <div
                      v-if="item.working_hours"
                      class="text-caption text-medium-emphasis"
                    >
                      <VIcon
                        icon="tabler-clock"
                        size="12"
                        class="me-1"
                      />
                      {{ item.working_hours }}
                    </div>
                  </div>
                </div>
              </VCard>
            </VCol>
          </VRow>
        </div>
      </VCardText>
    </VCard>

    <!-- SECTION All Features -->
    <VCard
      v-if="features.length > featuredFeatures.length"
      flat
      border
    >
      <VCardText>
        <h6 class="text-h6 mb-4">
          Все характеристики проекта
        </h6>

        <VList class="card-list">
          <VListItem
            v-for="feature in features"
            :key="feature.name"
          >
            <template #prepend>
              <VIcon
                :icon="feature.icon || 'tabler-check'"
                :color="feature.is_featured ? 'warning' : 'default'"
              />
            </template>

            <VListItemTitle class="text-wrap">
              {{ feature.name }}
              <VChip
                v-if="feature.is_featured"
                size="x-small"
                color="warning"
                variant="tonal"
                class="ms-2"
              >
                Рекомендуемая
              </VChip>
            </VListItemTitle>
            
            <VListItemSubtitle class="text-wrap">
              {{ feature.description }}
            </VListItemSubtitle>

            <template v-if="feature.value" #append>
              <span class="text-high-emphasis">{{ feature.value }}</span>
            </template>
          </VListItem>
        </VList>
      </VCardText>
    </VCard>
  </VCard>
</template>

<style lang="scss">
.project-preview {
  .v-list-item {
    min-height: auto !important;
    padding-block: 0.75rem;
  }
}

@media print {
  .project-preview {
    box-shadow: none !important;
    border: 1px solid #e0e0e0 !important;
  }
  
  .v-card {
    box-shadow: none !important;
    border: 1px solid #e0e0e0 !important;
  }
  
  .v-chip {
    border: 1px solid !important;
  }
}
</style>
