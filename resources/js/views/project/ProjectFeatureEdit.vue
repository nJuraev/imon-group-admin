<!-- eslint-disable vue/no-mutating-props -->
<script setup>
const props = defineProps({
  id: {
    type: Number,
    required: true,
  },
  data: {
    type: Object,
    required: true,
    default: () => ({
      name: 'Новая характеристика',
      description: 'Описание характеристики',
      is_featured: false,
      sort_order: 1,
    }),
  },
})

const emit = defineEmits([
  'removeFeature',
])

const localFeatureData = ref(structuredClone(toRaw(props.data)))

const removeFeature = () => {
  emit('removeFeature', props.id)
}

// Иконки для характеристик
const featureIcons = [
  // Buildings / Property
  'tabler-building', 'tabler-building-store', 'tabler-building-bank', 'tabler-home',
  // Transport / Parking
  'tabler-car', 'tabler-parking', 'tabler-bus', 'tabler-train', 'tabler-bike',
  // Security / Tech
  'tabler-shield-check', 'tabler-camera', 'tabler-wifi', 'tabler-fire-extinguisher',
  // Comfort / Amenities
  'tabler-elevator', 'tabler-door', 'tabler-air-conditioning', 'tabler-solar-panel', 'tabler-swimming-pool', 'tabler-coffee',
  // Nature / Health / Education / Shopping
  'tabler-trees', 'tabler-leaf', 'tabler-medical-cross', 'tabler-school', 'tabler-shopping-cart', 'tabler-shopping-bag',
  // Sports / Recreation
  'tabler-dumbbell', 'tabler-playground',
]
</script>

<template>
  <VCard
    flat
    border
  >
    <VCardText>
      <VRow>
        <!-- Name -->
        <VCol
          cols="12"
          md="4"
        >
          <AppTextField
            v-model="localFeatureData.name"
            label="Название"
            placeholder="Подземный паркинг"
          />
        </VCol>

        <!-- Description -->
        <VCol
          cols="12"
          md="6"
        >
          <AppTextField
            v-model="localFeatureData.description"
            label="Описание"
            placeholder="Охраняемый подземный паркинг на 200 машиномест"
          />
        </VCol>

        <!-- Actions -->
        <VCol
          cols="12"
          md="2"
          class="d-flex align-center"
        >
          <div class="d-flex gap-2">
            <!-- Is Featured -->
            <VTooltip location="top">
              <template #activator="{ props: tooltipProps }">
                <VCheckbox
                  v-model="localFeatureData.is_featured"
                  v-bind="tooltipProps"
                  hide-details
                />
              </template>
              <span>Рекомендуемая</span>
            </VTooltip>

            <!-- Remove -->
            <VBtn
              size="small"
              color="error"
              variant="tonal"
              @click="removeFeature"
            >
              <VIcon icon="tabler-x" />
            </VBtn>
          </div>
        </VCol>

        <!-- Sort Order -->
        <VCol
          cols="12"
          md="3"
        >
          <AppTextField
            v-model="localFeatureData.sort_order"
            label="Порядок сортировки"
            type="number"
            min="1"
          />
        </VCol>

        <!-- Icon -->
        <VCol
          cols="12"
          md="3"
        >
          <AppSelect
            v-model="localFeatureData.icon"
            label="Иконка"
            :items="featureIcons.map(icon => ({ value: icon, title: icon }))"
            clearable
          >
            <template #selection="{ item }">
              <div class="d-flex align-center gap-2">
                <VIcon
                  v-if="item.value"
                  :icon="item.value"
                  size="20"
                />
                <span>{{ item.value }}</span>
              </div>
            </template>
            <template #item="{ item, props: itemProps }">
              <VListItem v-bind="itemProps">
                <template #prepend>
                  <VIcon
                    :icon="item.value"
                    size="20"
                  />
                </template>
              </VListItem>
            </template>
          </AppSelect>
        </VCol>

        <!-- Category -->
        <VCol
          cols="12"
          md="3"
        >
          <AppSelect
            v-model="localFeatureData.category"
            label="Категория"
            :items="[
              { value: 'comfort', title: 'Комфорт' },
              { value: 'security', title: 'Безопасность' },
              { value: 'infrastructure', title: 'Инфраструктура' },
              { value: 'parking', title: 'Паркинг' },
              { value: 'recreation', title: 'Отдых' },
              { value: 'other', title: 'Прочее' },
            ]"
          />
        </VCol>

        
      </VRow>
    </VCardText>
  </VCard>
</template>

<style scoped>
.v-card {
  margin-bottom: 1rem;
}
</style>
