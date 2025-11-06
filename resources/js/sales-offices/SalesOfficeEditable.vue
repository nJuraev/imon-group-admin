<template>
  <VCard>
    <VCardTitle class="text-h6">
      {{ modelValue.id ? 'Редактирование офиса продаж' : 'Новый офис продаж' }}
    </VCardTitle>
    <VDivider />
    <VCardText>
      <VRow>
        <!-- Основная информация -->
        <VCol cols="12">
          <h5 class="text-h5 mb-4">Основная информация</h5>
        </VCol>

        <!-- Название офиса -->
        <VCol cols="12" md="6">
          <AppTextField
            :model-value="modelValue.name"
            label="Название офиса *"
            placeholder="Введите название офиса"
            @update:model-value="updateField('name', $event)"
          />
        </VCol>

        <!-- Адрес -->
        <VCol cols="12" md="6">
          <AppTextField
            :model-value="modelValue.address"
            label="Адрес *"
            placeholder="Введите адрес"
            @update:model-value="updateField('address', $event)"
          />
        </VCol>

        <!-- Телефон -->
        <VCol cols="12" md="6">
          <AppTextField
            :model-value="modelValue.phone"
            label="Телефон"
            placeholder="+992 (92) 222-22-22"
            @update:model-value="updateField('phone', $event)"
          />
        </VCol>

        <!-- Email -->
        <VCol cols="12" md="6">
          <AppTextField
            :model-value="modelValue.email"
            label="Email"
            type="email"
            placeholder="office@example.com"
            @update:model-value="updateField('email', $event)"
          />
        </VCol>
        <!-- Главный офис -->
        <VCol cols="12" md="6">
          <div class="d-flex align-center justify-space-between">
            <VLabel for="is-main">
              Главный офис?
            </VLabel>
            <VSwitch
              id="is-main"
              :model-value="modelValue.is_main"
              @update:model-value="updateField('is_main', $event)"
            />
          </div>
        </VCol>
        <!-- Координаты -->
        <VCol cols="12">
          <h5 class="text-h5 mb-4 mt-4">Местоположение на карте</h5>
        </VCol>

        <VCol cols="12">
          <SalesOfficeMap
            :coordinates="modelValue.coordinates"
            :map-id="GOOGLE_MAPS_MAP_ID"
            @update:coordinates="updateField('coordinates', $event)"
          />
        </VCol>

        <!-- Вспомогательная информация -->
        <VCol cols="12">
          <h5 class="text-h5 mb-4 mt-4">Дополнительная информация</h5>
        </VCol>
      
        <!-- Режим работы -->
        <VCol cols="12">
          <h5 class="text-h5 mb-4 mt-4">Режим работы</h5>
        </VCol>

        <VCol cols="12">
          <WorkingHoursEditor
            :model-value="modelValue.working_hours"
            @update:model-value="updateField('working_hours', $event)"
          />
        </VCol>
      </VRow>
    </VCardText>
  </VCard>
</template>

<script setup>
import SalesOfficeMap from './components/SalesOfficeMap.vue'
import WorkingHoursEditor from './components/WorkingHoursEditor.vue'

const GOOGLE_MAPS_MAP_ID = import.meta.env.VITE_GOOGLE_MAPS_MAP_ID || ''

const props = defineProps({
  modelValue: {
    type: Object,
    required: true,
    default: () => ({
      name: '',
      address: '',
      phone: '',
      email: '',
      coordinates: null,
      is_main: false,
      working_hours: null,
    }),
  },
})

const emit = defineEmits(['update:modelValue'])

const updateField = (field, value) => {
  emit('update:modelValue', {
    ...props.modelValue,
    [field]: value,
  })
}
</script>
