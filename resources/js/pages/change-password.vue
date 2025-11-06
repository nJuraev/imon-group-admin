<template>
  <VRow>
    <VCol cols="12">
      <VCard title="Смена пароля">
        <VCardText>
          <VForm @submit.prevent="handleSubmit">
            <VRow>
              <VCol cols="12">
                <VTextField
                  v-model="form.currentPassword"
                  label="Текущий пароль"
                  type="password"
                  :rules="[rules.required]"
                  required
                />
              </VCol>
              
              <VCol cols="12">
                <VTextField
                  v-model="form.newPassword"
                  label="Новый пароль"
                  type="password"
                  :rules="[rules.required, rules.minLength]"
                  required
                />
              </VCol>
              
              <VCol cols="12">
                <VTextField
                  v-model="form.confirmPassword"
                  label="Подтвердите новый пароль"
                  type="password"
                  :rules="[rules.required, rules.passwordMatch]"
                  required
                />
              </VCol>
              
              <VCol cols="12">
                <VBtn
                  type="submit"
                  color="primary"
                  :loading="isLoading"
                  :disabled="!isFormValid"
                >
                  Сменить пароль
                </VBtn>
                
                <VBtn
                  variant="outlined"
                  color="secondary"
                  class="ms-3"
                  @click="resetForm"
                >
                  Отмена
                </VBtn>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<script setup>
import { VForm } from 'vuetify/components'

// 👉 Form data
const form = ref({
  currentPassword: '',
  newPassword: '',
  confirmPassword: '',
})

const isLoading = ref(false)

// 👉 Form validation rules
const rules = {
  required: value => !!value || 'Поле обязательно для заполнения',
  minLength: value => (value && value.length >= 8) || 'Пароль должен содержать минимум 8 символов',
  passwordMatch: value => value === form.value.newPassword || 'Пароли не совпадают',
}

// 👉 Form validation
const isFormValid = computed(() => {
  return form.value.currentPassword && 
         form.value.newPassword && 
         form.value.confirmPassword &&
         form.value.newPassword.length >= 8 &&
         form.value.newPassword === form.value.confirmPassword
})

// 👉 Handle form submission
const handleSubmit = async () => {
  if (!isFormValid.value) return
  
  isLoading.value = true
  
  try {
    // TODO: Implement password change API call
    await new Promise(resolve => setTimeout(resolve, 1000)) // Simulated API call
    
    // Show success message
    console.log('Пароль успешно изменен!')
    
    // Reset form
    resetForm()
    
  } catch (error) {
    console.error('Ошибка при смене пароля:', error)
  } finally {
    isLoading.value = false
  }
}

// 👉 Reset form
const resetForm = () => {
  form.value = {
    currentPassword: '',
    newPassword: '',
    confirmPassword: '',
  }
}

// 👉 Page meta
definePageMeta({
  title: 'Смена пароля',
  layout: 'default',
})
</script>
