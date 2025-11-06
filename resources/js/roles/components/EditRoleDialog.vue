<script setup>
import { ref, watch, computed } from 'vue'

const props = defineProps({
  visible: {
    type: Boolean,
    required: true,
  },
  role: {
    type: Object,
    default: null,
  },
  permissions: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['update:visible', 'update'])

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

// Заполнение формы данными роли
watch(() => props.role, (newRole) => {
  if (newRole) {
    formData.value = {
      name: newRole.name,
      permissions: [...(newRole.permissions || [])],
    }
  }
})

// Сброс формы при закрытии диалога
watch(() => props.visible, (newVal) => {
  if (!newVal) {
    formData.value = {
      name: '',
      permissions: [],
    }
  }
})

// Вычисляемые свойства
const dialogTitle = computed(() => {
  return props.role ? `Редактировать роль: ${props.role.name}` : 'Редактировать роль'
})

// Обработчики событий
const handleClose = () => {
  emit('update:visible', false)
}

const handleSubmit = async () => {
  if (!formValid.value || !props.role) return

  isLoading.value = true
  try {
    await emit('update', formData.value)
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

// Проверка, можно ли удалить роль
const canDeleteRole = computed(() => {
  return props.role && props.role.users_count === 0
})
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
              {{ dialogTitle }}
            </h4>
            <p class="text-body-2 text-medium-emphasis mb-0">
              Измените название роли или её разрешения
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
          <!-- Информация о пользователях -->
          <VAlert
            v-if="role && role.users_count > 0"
            type="info"
            variant="tonal"
            class="mb-6"
          >
            <template #prepend>
              <VIcon icon="tabler-users" />
            </template>
            К этой роли привязано {{ role.users_count }} пользователей
          </VAlert>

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
        <!-- Предупреждение о невозможности удаления -->
        <VAlert
          v-if="role && !canDeleteRole"
          type="warning"
          variant="tonal"
          density="compact"
          class="flex-grow-1 me-4"
        >
          Нельзя удалить роль с привязанными пользователями
        </VAlert>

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
          Обновить роль
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
