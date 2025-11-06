<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
  visible: {
    type: Boolean,
    required: true,
  },
  permissions: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['update:visible', 'create'])

// Форма данных
const formData = ref({
  name: '',
  permissions: [],
})

// Состояние формы
const isLoading = ref(false)
const formValid = ref(false)

// Правила валидации
const nameRules = [
  v => !!v || 'Название роли обязательно',
  v => v.length >= 3 || 'Название должно содержать минимум 3 символа',
  v => /^[a-z_]+$/.test(v) || 'Только строчные буквы и подчеркивания',
]

// Сброс формы при закрытии диалога
watch(() => props.visible, (newVal) => {
  if (!newVal) {
    formData.value = {
      name: '',
      permissions: [],
    }
  }
})

// Обработчики событий
const handleClose = () => {
  emit('update:visible', false)
}

const handleSubmit = async () => {
  if (!formValid.value) return

  isLoading.value = true
  try {
    await emit('create', formData.value)
  } finally {
    isLoading.value = false
  }
}

// Проверка, выбраны ли все разрешения для категории
const isCategoryFullySelected = (category) => {
  if (!category.permissions) return false
  return category.permissions.every(permission => 
    formData.value.permissions.includes(permission.name)
  )
}

// Проверка, частично ли выбраны разрешения для категории
const isCategoryPartiallySelected = (category) => {
  if (!category.permissions) return false
  const selectedInCategory = category.permissions.filter(permission => 
    formData.value.permissions.includes(permission.name)
  )
  return selectedInCategory.length > 0 && selectedInCategory.length < category.permissions.length
}

// Переключение всех разрешений в категории
const toggleCategoryPermissions = (category) => {
  const isFullySelected = isCategoryFullySelected(category)
  
  if (isFullySelected) {
    // Убираем все разрешения этой категории
    formData.value.permissions = formData.value.permissions.filter(
      permission => !category.permissions.some(p => p.name === permission)
    )
  } else {
    // Добавляем все разрешения этой категории
    const categoryPermissions = category.permissions.map(p => p.name)
    formData.value.permissions = [
      ...formData.value.permissions.filter(
        permission => !category.permissions.some(p => p.name === permission)
      ),
      ...categoryPermissions,
    ]
  }
}

// Получение отображаемого имени категории
const getCategoryDisplayName = (subject) => {
  const displayNames = {
    'users': 'Пользователи',
    'projects': 'Проекты',
    'applications': 'Заявки',
    'finances': 'Финансы',
    'clients': 'Клиенты',
    'news': 'Новости',
    'sales_offices': 'Офис продаж',
    'directories': 'Справочники',
    'tasks': 'Задачи',
    'materials': 'Материалы',
    'estimates': 'Сметы',
    'onec_connections': 'Подключения 1С',
    'roles': 'Роли и разрешения',
    'settings': 'Настройки',
    'integrations': 'Интеграции',
    'cameras': 'Камеры',
  }
  return displayNames[subject] || subject
}
</script>

<template>
  <VDialog
    :model-value="visible"
    max-width="900"
    @update:model-value="handleClose"
  >
    <VCard>
      <VCardTitle class="pa-6">
        <div class="d-flex align-center justify-space-between">
          <div>
            <h4 class="text-h4 mb-1">
              Создать новую роль
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              Укажите название роли и назначьте ей разрешения
            </p>
          </div>
          <VBtn
            variant="text"
            icon="tabler-x"
            @click="handleClose"
          />
        </div>
      </VCardTitle>

      <VCardText class="pa-6 pt-0">
        <VForm 
          v-model="formValid"
          @submit.prevent="handleSubmit"
        >
          <!-- Название роли -->
          <VTextField
            v-model="formData.name"
            label="Название роли"
            placeholder="Например: manager"
            :rules="nameRules"
            class="mb-6"
            hint="Только строчные буквы и подчеркивания"
            persistent-hint
          />

          <!-- Разрешения -->
          <div class="mb-6">
            <h5 class="text-h6 mb-4">
              Разрешения роли
            </h5>

            <VExpansionPanels 
              v-if="permissions.length > 0"
              multiple
            >
              <VExpansionPanel
                v-for="category in permissions"
                :key="category.subject"
                :title="getCategoryDisplayName(category.subject)"
              >
                <template #text>
                  <!-- Чекбокс для выбора всей категории -->
                  <div class="mb-4">
                    <VCheckbox
                      :model-value="isCategoryFullySelected(category)"
                      :indeterminate="isCategoryPartiallySelected(category)"
                      :label="`Выбрать все разрешения для ${getCategoryDisplayName(category.subject).toLowerCase()}`"
                      @update:model-value="toggleCategoryPermissions(category)"
                    />
                  </div>

                  <!-- Индивидуальные разрешения -->
                  <VRow>
                    <VCol
                      v-for="permission in category.permissions"
                      :key="permission.id"
                      cols="12"
                      sm="6"
                      md="4"
                    >
                      <VCheckbox
                        v-model="formData.permissions"
                        :label="permission.display_name"
                        :value="permission.name"
                        density="compact"
                      />
                    </VCol>
                  </VRow>
                </template>
              </VExpansionPanel>
            </VExpansionPanels>

            <div
              v-else
              class="text-center py-8 text-medium-emphasis"
            >
              <VIcon
                size="48"
                icon="tabler-shield-off"
                class="mb-4"
              />
              <p>Разрешения не загружены</p>
            </div>
          </div>
        </VForm>
      </VCardText>

      <VCardActions class="pa-6">
        <VSpacer />
        <VBtn
          variant="outlined"
          @click="handleClose"
        >
          Отмена
        </VBtn>
        <VBtn
          color="primary"
          :loading="isLoading"
          :disabled="!formValid"
          @click="handleSubmit"
        >
          Создать роль
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
