<script setup>
import pages401 from '@images/pages/401.png'
import miscMaskDark from '@images/pages/misc-mask-dark.png'
import miscMaskLight from '@images/pages/misc-mask-light.png'
import { useGenerateImageVariant } from '@core/composable/useGenerateImageVariant'

definePage({
  alias: '/pages/misc/not-authorized',
  meta: {
    layout: 'blank',
    public: true,
  },
})

const authThemeMask = useGenerateImageVariant(miscMaskLight, miscMaskDark)
const router = useRouter()

// Функция очистки данных авторизации и перехода на страницу входа
const goToLogin = () => {
  // Очищаем все cookies связанные с авторизацией
  const cookiesToClear = ['userData', 'accessToken', 'userAbilityRules']
  
  cookiesToClear.forEach(cookieName => {
    const cookie = useCookie(cookieName)
    cookie.value = null
    
    // Дополнительная очистка через document.cookie для полной гарантии
    if (process.client) {
      document.cookie = `${cookieName}=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=${window.location.hostname};`
      document.cookie = `${cookieName}=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;`
    }
  })
  
  // Очищаем localStorage если используется
  if (process.client) {
    localStorage.clear()
    sessionStorage.clear()
  }
  
  console.log('Auth data cleared, redirecting to login')
  
  // Переходим на страницу входа (относительно базового URL /admin/)
  router.push('login')
}
</script>

<template>
  <div class="misc-wrapper">
    <ErrorHeader
      status-code="401"
      title="У вас нет доступа! 🔐"
      description="У вас недостаточно прав для доступа к этой странице. Войдите в систему заново."
    />

    <VBtn
      class="mb-11"
      color="primary"
      @click="goToLogin"
    >
      На страницу входа
    </VBtn>

    <!-- 👉 Image -->
    <div class="misc-avatar w-100 text-center">
      <VImg
        :src="pages401"
        alt="not autorized"
        :max-height="$vuetify.display.smAndDown ? 350 : 500"
        class="mx-auto"
      />
    </div>

    <img
      class="misc-footer-img d-none d-md-block"
      :src="authThemeMask"
      alt="misc-footer-img"
      height="320"
    >
  </div>
</template>

<style lang="scss">
@use "@core-scss/template/pages/misc.scss";
</style>
