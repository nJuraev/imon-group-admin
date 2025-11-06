<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useApiClient } from '@/composables/useApi'

const router = useRouter()
const route = useRoute()
const { apiGet, apiPost, apiPut } = useApiClient()

// State
const isLoading = ref(false)
const isSaving = ref(false)
const isEditMode = computed(() => !!route.params.id)

// Form data
const form = ref({
  name: '',
  phone: '',
  email: '',
  interest_type: 'apartment',
  project_id: null,
  property_id: null,
  budget_range: {
    min: null,
    max: null
  },
  message: '',
  source: 'website',
  status: 'new',
  manager_id: null,
  follow_up_date: null,
  notes: ''
})

// Options
const interestTypeOptions = [
  { value: 'apartment', title: 'Квартира' },
  { value: 'commercial', title: 'Коммерческая недвижимость' },
  { value: 'parking', title: 'Парковочное место' },
  { value: 'storage', title: 'Кладовая' },
  { value: 'penthouse', title: 'Пентхаус' }
]

const sourceOptions = [
  { value: 'website', title: 'Сайт' },
  { value: 'phone', title: 'Телефонный звонок' },
  { value: 'email', title: 'Email' },
  { value: 'social_media', title: 'Социальные сети' },
  { value: 'advertising', title: 'Реклама' },
  { value: 'referral', title: 'Рекомендация' },
  { value: 'walk_in', title: 'Личное посещение' },
  { value: 'event', title: 'Мероприятие' },
  { value: 'partner', title: 'Партнер' },
  { value: 'other', title: 'Другое' }
]

const statusOptions = [
  { value: 'new', title: 'Новая' },
  { value: 'in_progress', title: 'В обработке' },
  { value: 'on_hold', title: 'На паузе' },
  { value: 'qualified', title: 'Готов к продаже' },
  { value: 'sold', title: 'Продана' },
  { value: 'rejected', title: 'Отклонена' }
]

// Projects and managers
const projects = ref([])
const managers = ref([])

// Load lead data (for edit mode)
const loadLead = async () => {
  if (!isEditMode.value) return

  isLoading.value = true
  try {
    const result = await apiGet(`/admin/leads/${route.params.id}`)
    if (result?.success) {
      form.value = {
        ...result.data,
        budget_range: result.data.budget_range || { min: null, max: null }
      }
    }
  } catch (error) {
    console.error('Error loading lead:', error)
    alert('Не удалось загрузить данные заявки')
    router.push('/leads')
  } finally {
    isLoading.value = false
  }
}

// Load projects
const loadProjects = async () => {
  try {
    const result = await apiGet('/admin/projects', { per_page: 100 })
    console.log('Projects API response:', result)
    // API может вернуть либо { success: true, data: [...] } либо { projects: [...] }
    const projectsList = result?.projects || result?.data || []
    console.log('Projects list:', projectsList)
    projects.value = projectsList.map(p => ({
      value: p.id,
      title: p.name || p.title
    }))
    console.log('Mapped projects:', projects.value)
  } catch (error) {
    console.error('Error loading projects:', error)
  }
}

// Save lead
const saveLead = async () => {
  isSaving.value = true
  try {
    const data = {
      ...form.value,
      budget_range: (form.value.budget_range.min || form.value.budget_range.max) 
        ? form.value.budget_range 
        : null
    }

    const result = isEditMode.value
      ? await apiPut(`/admin/leads/${route.params.id}`, data)
      : await apiPost('/admin/leads', data)

    if (result?.success) {
      alert(isEditMode.value ? 'Заявка успешно обновлена' : 'Заявка успешно создана')
      router.push('/leads')
    }
  } catch (error) {
    console.error('Error saving lead:', error)
    alert('Не удалось сохранить заявку')
  } finally {
    isSaving.value = false
  }
}

// Cancel and go back
const cancel = () => {
  router.push('/leads')
}

// Initialize
onMounted(() => {
  loadProjects()
  if (isEditMode.value) {
    loadLead()
  }
})
</script>

<template>
  <div>
    <!-- Header -->
    <div class="mb-6">
      <div class="d-flex align-center mb-2">
        <VBtn
          icon="mdi-arrow-left"
          variant="text"
          @click="cancel"
        />
        <h1 class="text-h4 ml-2">
          {{ isEditMode ? 'Редактирование заявки' : 'Создание заявки' }}
        </h1>
      </div>
    </div>

    <!-- Form -->
    <VCard :loading="isLoading">
      <VCardText>
        <VForm @submit.prevent="saveLead">
          <VRow>
            <!-- Basic Info -->
            <VCol cols="12">
              <h3 class="text-h6 mb-4">Основная информация</h3>
            </VCol>

            <VCol cols="12" md="6">
              <VTextField
                v-model="form.name"
                label="Имя *"
                placeholder="Введите имя клиента"
                :rules="[v => !!v || 'Имя обязательно']"
                required
              />
            </VCol>

            <VCol cols="12" md="6">
              <VTextField
                v-model="form.phone"
                label="Телефон *"
                placeholder="+992 XX XXX XXXX"
                :rules="[v => !!v || 'Телефон обязателен']"
                required
              />
            </VCol>

            <VCol cols="12" md="6">
              <VTextField
                v-model="form.email"
                label="Email"
                type="email"
                placeholder="email@example.com"
              />
            </VCol>

            <VCol cols="12" md="6">
              <VSelect
                v-model="form.interest_type"
                label="Тип интереса *"
                :items="interestTypeOptions"
                :rules="[v => !!v || 'Тип интереса обязателен']"
                required
              />
            </VCol>

            <!-- Project Info -->
            <VCol cols="12">
              <h3 class="text-h6 mb-4 mt-4">Информация о проекте</h3>
            </VCol>

            <VCol cols="12" md="6">
              <VSelect
                v-model="form.project_id"
                label="Проект"
                :items="projects"
                clearable
              />
            </VCol>

            <!-- Budget -->
            <VCol cols="12">
              <h3 class="text-h6 mb-4 mt-4">Бюджет</h3>
            </VCol>

            <VCol cols="12" md="6">
              <VTextField
                v-model.number="form.budget_range.min"
                label="Минимальный бюджет"
                type="number"
                suffix="сомони"
                placeholder="500000"
              />
            </VCol>

            <VCol cols="12" md="6">
              <VTextField
                v-model.number="form.budget_range.max"
                label="Максимальный бюджет"
                type="number"
                suffix="сомони"
                placeholder="1000000"
              />
            </VCol>

            <!-- Message -->
            <VCol cols="12">
              <VTextarea
                v-model="form.message"
                label="Сообщение"
                placeholder="Дополнительная информация от клиента"
                rows="3"
              />
            </VCol>

            <!-- Lead Management -->
            <VCol cols="12">
              <h3 class="text-h6 mb-4 mt-4">Управление заявкой</h3>
            </VCol>

            <VCol cols="12" md="4">
              <VSelect
                v-model="form.source"
                label="Источник *"
                :items="sourceOptions"
                :rules="[v => !!v || 'Источник обязателен']"
                required
              />
            </VCol>

            <VCol cols="12" md="4">
              <VSelect
                v-model="form.status"
                label="Статус *"
                :items="statusOptions"
                :rules="[v => !!v || 'Статус обязателен']"
                required
              />
            </VCol>

            <VCol cols="12" md="4">
              <VTextField
                v-model="form.follow_up_date"
                label="Дата следующего контакта"
                type="date"
              />
            </VCol>

            <!-- Notes -->
            <VCol cols="12">
              <VTextarea
                v-model="form.notes"
                label="Примечания"
                placeholder="Внутренние примечания для менеджеров"
                rows="3"
              />
            </VCol>
          </VRow>

          <!-- Actions -->
          <VRow class="mt-4">
            <VCol cols="12" class="d-flex gap-4">
              <VBtn
                type="submit"
                color="primary"
                :loading="isSaving"
                :disabled="isLoading"
              >
                {{ isEditMode ? 'Сохранить изменения' : 'Создать заявку' }}
              </VBtn>
              <VBtn
                variant="outlined"
                @click="cancel"
                :disabled="isSaving"
              >
                Отмена
              </VBtn>
            </VCol>
          </VRow>
        </VForm>
      </VCardText>
    </VCard>
  </div>
</template>



