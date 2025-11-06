<script setup>
const props = defineProps({
  modelValue: {
    type: Object,
    required: true,
  },
})

const emit = defineEmits(['update:modelValue'])

const connectionData = computed({
  get: () => props.modelValue,
  set: (value) => emit('update:modelValue', value),
})

const showPassword = ref(false)
</script>

<template>
  <VCard>
    <VCardTitle class="text-h5 mb-6">
      Настройки подключения к 1С
    </VCardTitle>

    <VCardText>
      <VRow>
        <!-- 👉 Project Code -->
        <VCol
          cols="12"
          md="6"
        >
          <AppTextField
            v-model="connectionData.project_code"
            label="Код проекта"
            placeholder="Введите код проекта"
            :rules="[requiredValidator]"
          />
        </VCol>

        <!-- 👉 Project Name -->
        <VCol
          cols="12"
          md="6"
        >
          <AppTextField
            v-model="connectionData.project_name"
            label="Название проекта"
            placeholder="Введите название проекта"
            :rules="[requiredValidator]"
          />
        </VCol>

        <!-- 👉 Base URL -->
        <VCol
          cols="12"
          md="6"
        >
          <AppTextField
            v-model="connectionData.base_url"
            label="URL сервера 1С"
            placeholder="http://server:port/base"
            :rules="[requiredValidator, urlValidator]"
          />
        </VCol>

        <!-- 👉 Username -->
        <VCol
          cols="12"
          md="6"
        >
          <AppTextField
            v-model="connectionData.user_login_field"
            label="Имя пользователя"
            placeholder="Введите имя пользователя"
            :rules="[requiredValidator]"
            autocomplete="off"
            name="user_login_field"
          />
        </VCol>

        <!-- 👉 Password -->
        <VCol
          cols="12"
          md="6"
        >
          <AppTextField
            v-model="connectionData.user_password_field"
            :type="showPassword ? 'text' : 'password'"
            label="Пароль"
            placeholder="Введите пароль"
            :rules="[requiredValidator]"
            :append-inner-icon="showPassword ? 'tabler-eye-off' : 'tabler-eye'"
            autocomplete="new-password"
            name="user_password_field"
            @click:append-inner="showPassword = !showPassword"
          />
        </VCol>

        <!-- 👉 Timeout -->
        <VCol
          cols="12"
          md="6"
        >
          <AppTextField
            v-model.number="connectionData.timeout"
            label="Таймаут (секунды)"
            type="number"
            min="5"
            max="300"
            placeholder="30"
            :rules="[requiredValidator]"
          />
        </VCol>

        <!-- 👉 Active Status -->
        <VCol
          cols="12"
          md="6"
        >
          <div class="d-flex align-center justify-space-between">
            <VLabel for="is-active">
              Активное подключение
            </VLabel>
            <div>
              <VSwitch
                id="is-active"
                v-model="connectionData.is_active"
              />
            </div>
          </div>
        </VCol>
      </VRow>

      <!-- 👉 Additional Information -->
      <VRow class="mt-6">
        <VCol cols="12">
          <VAlert
            type="info"
            variant="tonal"
            class="mb-4"
          >
            <VAlertTitle>Информация о подключении</VAlertTitle>
            <p class="mb-0">
              Убедитесь, что URL сервера 1С корректный и доступен. 
              Таймаут определяет максимальное время ожидания ответа от сервера.
              Активное подключение будет использоваться для автоматической синхронизации данных.
            </p>
          </VAlert>
        </VCol>
      </VRow>
    </VCardText>
  </VCard>
</template>
