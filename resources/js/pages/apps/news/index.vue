<template>
  <div>
    <!-- Loading state -->
    <TableLoader 
      loading-text="Загрузка новостей..."
    />
  </div>
</template>

<script setup>
definePage({
  meta: {
    action: 'view',
    subject: 'News',
  },
})
</script>
