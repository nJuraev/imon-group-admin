<template>
  <div>
    <!-- Loading state -->
    <TableLoader 
      loading-text="Загрузка справочников..."
    />
  </div>
</template>

<script setup>
definePage({
  meta: {
    action: 'view',
    subject: 'Directories',
  },
})
</script>
