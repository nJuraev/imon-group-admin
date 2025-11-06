<script setup>
import { ref, onMounted } from 'vue'
import { useApiClient } from '@/composables/useApi'
import RoleCard from '@/roles/components/RoleCard.vue'
import CreateRoleDialog from '@/roles/components/CreateRoleDialog.vue'
import EditRoleDialog from '@/roles/components/EditRoleDialog.vue'

// Права доступа для управления ролями
definePage({
  meta: {
    action: 'view',
    subject: 'Roles',
  },
})

const { apiGet, apiPost, apiPut, apiDelete } = useApiClient()

// Состояние компонента
const roles = ref([])
const permissions = ref([])
const loading = ref(false)
const isCreateDialogOpen = ref(false)
const isEditDialogOpen = ref(false)
const editingRole = ref(null)

// Получить роли с сервера
const fetchRoles = async () => {
  loading.value = true
  try {
    console.log('🔄 Запрос ролей к API...')
    const response = await apiGet('/admin/roles')
    console.log('✅ Получены роли:', response)
    roles.value = response.data || []
  } catch (error) {
    console.error('❌ Ошибка при получении ролей:', error)
    // TODO: Показать уведомление об ошибке
  } finally {
    loading.value = false
  }
}

// Получить разрешения с сервера
const fetchPermissions = async () => {
  try {
    console.log('🔄 Запрос разрешений к API...')
    const response = await apiGet('/admin/permissions')
    console.log('✅ Получены разрешения:', response)
    permissions.value = response.data || []
  } catch (error) {
    console.error('❌ Ошибка при получении разрешений:', error)
  }
}

// Создать новую роль
const handleCreateRole = async (roleData) => {
  try {
    await apiPost('/admin/roles', roleData)
    await fetchRoles() // Обновляем список ролей
    isCreateDialogOpen.value = false
    // TODO: Показать уведомление об успехе
  } catch (error) {
    console.error('Ошибка при создании роли:', error)
    // TODO: Показать уведомление об ошибке
  }
}

// Редактировать роль
const handleEditRole = (role) => {
  editingRole.value = role
  isEditDialogOpen.value = true
}

// Обновить роль
const handleUpdateRole = async (roleData) => {
  try {
    await apiPut(`/admin/roles/${editingRole.value.id}`, roleData)
    await fetchRoles() // Обновляем список ролей
    isEditDialogOpen.value = false
    editingRole.value = null
    // TODO: Показать уведомление об успехе
  } catch (error) {
    console.error('Ошибка при обновлении роли:', error)
    // TODO: Показать уведомление об ошибке
  }
}

// Удалить роль
const handleDeleteRole = async (roleId) => {
  if (confirm('Вы уверены, что хотите удалить эту роль?')) {
    try {
      await apiDelete(`/admin/roles/${roleId}`)
      await fetchRoles() // Обновляем список ролей
      // TODO: Показать уведомление об успехе
    } catch (error) {
      console.error('Ошибка при удалении роли:', error)
      // TODO: Показать уведомление об ошибке
    }
  }
}

// Загрузка данных при монтировании компонента
onMounted(() => {
  fetchRoles()
  fetchPermissions()
})
</script>

<template>
  <VContainer fluid>
    <!-- Заголовок страницы -->
    <VRow>
      <VCol cols="12">
        <div class="d-flex justify-space-between align-center mb-6">
          <div>
            <h2 class="text-h4 mb-1">
              Роли и доступы
            </h2>
            <p class="text-body-1 text-medium-emphasis mb-0">
              Управление ролями пользователей и назначение им разрешений
            </p>
          </div>
          <VBtn
            color="primary"
            @click="isCreateDialogOpen = true"
          >
            <VIcon 
              start
              icon="tabler-plus" 
            />
            Создать роль
          </VBtn>
        </div>
      </VCol>
    </VRow>

    <!-- Карточки ролей -->
    <VRow>
      <VCol cols="12">
        <!-- Индикатор загрузки -->
        <div
          v-if="loading"
          class="text-center py-12"
        >
          <VProgressCircular 
            indeterminate
            size="48"
            color="primary"
          />
          <p class="text-body-1 mt-4">
            Загрузка ролей...
          </p>
        </div>

        <!-- Сетка ролей -->
        <VRow v-else>
          <!-- Отладочная информация -->
          <VCol cols="12">
            <VAlert
              type="info"
              variant="tonal"
              class="mb-4"
            >
              <strong>Debug:</strong> Загружено {{ roles.length }} ролей, {{ permissions.length }} разрешений
            </VAlert>
          </VCol>

          <VCol
            v-for="role in roles"
            :key="role.id"
            cols="12"
            sm="6"
            lg="4"
          >
            <RoleCard
              :role="role"
              @edit="handleEditRole"
              @delete="handleDeleteRole"
            />
          </VCol>

          <!-- Показываем сообщение если нет данных -->
          <VCol 
            v-if="roles.length === 0"
            cols="12"
            class="text-center py-12"
          >
            <VIcon
              size="64"
              icon="tabler-shield-off"
              class="text-disabled mb-4"
            />
            <h4 class="text-h5 mb-2">Роли не найдены</h4>
            <p class="text-body-1 text-medium-emphasis mb-4">
              В системе пока нет созданных ролей
            </p>
            <VBtn
              color="primary"
              @click="isCreateDialogOpen = true"
            >
              Создать первую роль
            </VBtn>
          </VCol>
        </VRow>
      </VCol>
    </VRow>

    <!-- Диалог создания роли -->
    <CreateRoleDialog
      v-model:visible="isCreateDialogOpen"
      :permissions="permissions"
      @create="handleCreateRole"
    />

    <!-- Диалог редактирования роли -->
    <EditRoleDialog
      v-model:visible="isEditDialogOpen"
      :role="editingRole"
      :permissions="permissions"
      @update="handleUpdateRole"
    />
  </VContainer>
</template>
