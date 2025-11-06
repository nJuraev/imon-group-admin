<script setup>
import { useTheme } from 'vuetify'
import ScrollToTop from '@core/components/ScrollToTop.vue'
import AppLoadingIndicator from '@/components/AppLoadingIndicator.vue'
import initCore from '@core/initCore'
import {
  initConfigStore,
  useConfigStore,
} from '@core/stores/config'
import { hexToRgb } from '@core/utils/colorConverter'
import { router } from '@/plugins/1.router'

const { global } = useTheme()

// ℹ️ Sync current theme with initial loader theme
initCore()
initConfigStore()

const configStore = useConfigStore()

// Регистрируем индикатор загрузки в роутере
const loadingIndicatorRef = ref()
onMounted(() => {
  if (loadingIndicatorRef.value && router.setLoadingIndicator) {
    router.setLoadingIndicator(loadingIndicatorRef.value)
  }
})
</script>

<template>
  <VLocaleProvider :rtl="configStore.isAppRTL">
    <!-- ℹ️ This is required to set the background color of active nav link based on currently active global theme's primary -->
    <VApp :style="`--v-global-theme-primary: ${hexToRgb(global.current.value.colors.primary)}`">
      <RouterView />
      <ScrollToTop />
      
      <!-- Глобальный индикатор загрузки для навигации -->
      <AppLoadingIndicator ref="loadingIndicatorRef" />
    </VApp>
  </VLocaleProvider>
</template>
