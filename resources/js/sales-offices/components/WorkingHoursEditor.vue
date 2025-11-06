<template>
  <VCard>
    <VCardText>
      <VTable>
        <thead>
          <tr>
            <th>День недели</th>
            <th>Время открытия</th>
            <th>Время закрытия</th>
            <th>Действия</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="day in daysOfWeek" :key="day.value">
            <td class="font-weight-medium">{{ day.label }}</td>
            <td>
              <AppTextField
                :model-value="getOpenTime(day.value)"
                type="time"
                placeholder="HH:MM"
                @update:model-value="updateTime(day.value, $event, 'open')"
              />
            </td>
            <td>
              <AppTextField
                :model-value="getCloseTime(day.value)"
                type="time"
                placeholder="HH:MM"
                @update:model-value="updateTime(day.value, $event, 'close')"
              />
            </td>
            <td>
              <VBtn
                size="x-small"
                color="error"
                variant="text"
                @click="toggleDay(day.value)"
              >
                {{ isWorkingDay(day.value) ? 'Выходной' : 'Рабочий' }}
              </VBtn>
            </td>
          </tr>
        </tbody>
      </VTable>
    </VCardText>
  </VCard>
</template>

<script setup>
const props = defineProps({
  modelValue: {
    type: Object,
    default: null,
  },
})

const emit = defineEmits(['update:modelValue'])

const daysOfWeek = [
  { value: 'mon', label: 'Понедельник' },
  { value: 'tue', label: 'Вторник' },
  { value: 'wed', label: 'Среда' },
  { value: 'thu', label: 'Четверг' },
  { value: 'fri', label: 'Пятница' },
  { value: 'sat', label: 'Суббота' },
  { value: 'sun', label: 'Воскресенье' },
]

const workingHours = ref(props.modelValue || {
  mon: '08:00-17:00',
  tue: '08:00-17:00',
  wed: '08:00-17:00',
  thu: '08:00-17:00',
  fri: '08:00-17:00',
  sat: '08:00-17:00',
  // sun: null - выходной
})

const getOpenTime = (day) => {
  const hours = workingHours.value[day]
  if (!hours) return ''
  const [open] = hours.split('-')
  return open || ''
}

const getCloseTime = (day) => {
  const hours = workingHours.value[day]
  if (!hours) return ''
  const [, close] = hours.split('-')
  return close || ''
}

const isWorkingDay = (day) => {
  return !!workingHours.value[day]
}

const updateTime = (day, time, type) => {
  if (!time) {
    delete workingHours.value[day]
  } else {
    const current = workingHours.value[day] || '09:00-18:00'
    const [openTime, closeTime] = current.split('-')

    if (type === 'open') {
      workingHours.value[day] = `${time}-${closeTime || '18:00'}`
    } else {
      workingHours.value[day] = `${openTime || '09:00'}-${time}`
    }
  }

  emit('update:modelValue', { ...workingHours.value })
}

const toggleDay = (day) => {
  if (isWorkingDay(day)) {
    delete workingHours.value[day]
  } else {
    workingHours.value[day] = '09:00-18:00'
  }

  emit('update:modelValue', { ...workingHours.value })
}

watch(
  () => props.modelValue,
  (newValue) => {
    workingHours.value = newValue || {}
  },
  { deep: true }
)
</script>
