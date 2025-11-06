<template>
  <div>
    <!-- Loading state -->
    <TableLoader 
      loading-text="Загрузка проектов..."
    />
  </div>
</template>

<script setup>
definePage({
  meta: {
    action: 'view',
    subject: 'Projects',
  },
})
</script>
