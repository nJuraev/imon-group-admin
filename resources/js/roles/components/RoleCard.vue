<script setup>
const props = defineProps({
  role: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['edit', 'delete'])

// Обработчики событий
const handleEdit = () => {
  emit('edit', props.role)
}

const handleDelete = () => {
  emit('delete', props.role.id)
}

// Цвета для разных типов ролей
const getRoleColor = (roleName) => {
  const colorMap = {
    'admin': 'error',
    'director': 'primary',
    'sales_manager': 'success',
  }
  return colorMap[roleName] || 'default'
}

// Отображение имени роли на русском
const getRoleDisplayName = (roleName) => {
  const nameMap = {
    'admin': 'Администратор',
    'director': 'Директор',
    'sales_manager': 'Менеджер по продажам',
  }
  return nameMap[roleName] || roleName
}
</script>

<template>
  <VCard class="role-card">
    <!-- Заголовок карточки с информацией о пользователях -->
    <VCardText class="pb-4">
      <div class="d-flex align-center justify-space-between mb-4">
        <div class="text-body-2 text-medium-emphasis">
          {{ role.users_count }} пользователей
        </div>
        
        <!-- Аватары пользователей -->
        <div 
          v-if="role.users && role.users.length > 0"
          class="v-avatar-group"
        >
          <VAvatar
            v-for="(user, index) in role.users.slice(0, 3)"
            :key="user.id"
            size="32"
            :image="user.avatar"
            :color="!user.avatar ? 'primary' : undefined"
          >
            <span v-if="!user.avatar">
              {{ user.name.charAt(0).toUpperCase() }}
            </span>
          </VAvatar>
          
          <VAvatar
            v-if="role.users_count > 3"
            size="32"
            color="surface-variant"
          >
            <span class="text-sm">
              +{{ role.users_count - 3 }}
            </span>
          </VAvatar>
        </div>
      </div>

      <!-- Название роли -->
      <div class="d-flex align-center justify-space-between">
        <div>
          <h5 class="text-h5 mb-1">
            {{ getRoleDisplayName(role.name) }}
          </h5>
          <VChip
            :color="getRoleColor(role.name)"
            size="small"
            variant="tonal"
          >
            {{ role.name }}
          </VChip>
        </div>

        <!-- Меню действий -->
        <VMenu>
          <template #activator="{ props: menuProps }">
            <VBtn
              variant="text"
              size="small"
              icon="tabler-dots-vertical"
              v-bind="menuProps"
            />
          </template>
          
          <VList>
            <VListItem @click="handleEdit">
              <template #prepend>
                <VIcon icon="tabler-edit" />
              </template>
              <VListItemTitle>Редактировать</VListItemTitle>
            </VListItem>
            
            <VListItem 
              @click="handleDelete"
              class="text-error"
            >
              <template #prepend>
                <VIcon icon="tabler-trash" />
              </template>
              <VListItemTitle>Удалить</VListItemTitle>
            </VListItem>
          </VList>
        </VMenu>
      </div>
    </VCardText>

    <!-- Разрешения роли -->
    <VCardText class="pt-0">
      <VDivider class="mb-4" />
      
      <div class="text-sm text-medium-emphasis mb-2">
        Разрешения ({{ role.permissions ? role.permissions.length : 0 }})
      </div>
      
      <div 
        v-if="role.permissions && role.permissions.length > 0"
        class="d-flex flex-wrap gap-1"
      >
        <VChip
          v-for="permission in role.permissions.slice(0, 3)"
          :key="permission"
          size="x-small"
          variant="outlined"
          color="primary"
        >
          {{ permission.split('.').pop() }}
        </VChip>
        
        <VChip
          v-if="role.permissions.length > 3"
          size="x-small"
          variant="outlined"
        >
          +{{ role.permissions.length - 3 }}
        </VChip>
      </div>
      
      <div 
        v-else
        class="text-body-2 text-medium-emphasis"
      >
        Нет разрешений
      </div>
    </VCardText>
  </VCard>
</template>

<style scoped>
.role-card {
  transition: all 0.2s ease-in-out;
}

.role-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.v-avatar-group .v-avatar:not(:first-child) {
  margin-left: -8px;
}
</style>
