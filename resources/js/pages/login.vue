<!-- ❗Errors in the form are set on line 60 -->
<script setup>
import { VForm } from 'vuetify/components/VForm'
import AuthProvider from '@/views/pages/authentication/AuthProvider.vue'
import { useGenerateImageVariant } from '@core/composable/useGenerateImageVariant'
import { useAbility } from '@/plugins/casl/composables/useAbility'
import { useUserAbilities } from '@/composables/useUserAbilities'
import authV2LoginIllustrationBorderedDark from '@images/pages/auth-v2-login-illustration-bordered-dark.png'
import authV2LoginIllustrationBorderedLight from '@images/pages/auth-v2-login-illustration-bordered-light.png'
import authV2LoginIllustrationDark from '@images/pages/auth-v2-login-illustration-dark.png'
import authV2LoginIllustrationLight from '@images/pages/auth-v2-login-illustration-light.png'
import authV2MaskDark from '@images/pages/misc-mask-dark.png'
import authV2MaskLight from '@images/pages/misc-mask-light.png'
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'
import { themeConfig } from '@themeConfig'

const authThemeImg = useGenerateImageVariant(authV2LoginIllustrationLight, authV2LoginIllustrationDark, authV2LoginIllustrationBorderedLight, authV2LoginIllustrationBorderedDark, true)
const authThemeMask = useGenerateImageVariant(authV2MaskLight, authV2MaskDark)

definePage({
  meta: {
    layout: 'blank',
    unauthenticatedOnly: true,
  },
})

// Очищаем некорректные cookies при загрузке страницы логина
onMounted(() => {
  const cookiesToClear = ['userData', 'accessToken', 'tokenExpiresAt']
  
  cookiesToClear.forEach(cookieName => {
    const cookie = useCookie(cookieName)
    if (cookie.value) {
      // Проверяем валидность данных, если не валидные - очищаем
      try {
        if (cookieName === 'userData' && (!cookie.value.id || !cookie.value.role)) {
          cookie.value = null
        }
      } catch (error) {
        cookie.value = null
      }
    }
  })
  
  // Очищаем abilities из localStorage
  clearAbilities()
})

const isPasswordVisible = ref(false)
const route = useRoute()
const router = useRouter()
const ability = useAbility()
const { saveAbilities, clearAbilities } = useUserAbilities()

const errors = ref({
  email: undefined,
  password: undefined,
})

const refVForm = ref()

const credentials = ref({
  email: '',
  password: '',
})

const rememberMe = ref(false)

const isLoading = ref(false)

const login = async () => {
  if (isLoading.value) return // Предотвращаем двойные клики
  
  try {
    isLoading.value = true
    errors.value = { email: undefined, password: undefined } // Очищаем предыдущие ошибки
    
    const res = await $api('/admin/login', {
      method: 'POST',
      body: {
        email: credentials.value.email,
        password: credentials.value.password,
      },
      onResponseError({ response }) {
        if (response.status === 422 && response._data.errors) {
          // Ошибки валидации
          errors.value = response._data.errors
        } else {
          // Другие ошибки (включая 500)
          const errorMessage = response._data?.message || 'Произошла ошибка при входе в систему'
          $toast.error(errorMessage)
        }
        throw new Error('Login failed') // Прерываем выполнение
      },
    })

    const { accessToken, userData, userAbilityRules, tokenExpiresAt } = res

    // Сохраняем abilities в localStorage вместо cookies
    const abilitiesSaved = saveAbilities(userAbilityRules)
    
    // Обновляем CASL ability с новыми правилами
    ability.update(userAbilityRules)
    
    useCookie('userData').value = userData
    useCookie('accessToken').value = accessToken
    useCookie('tokenExpiresAt').value = tokenExpiresAt

    // Добавим небольшую задержку чтобы cookies успели сохраниться
    await new Promise(resolve => setTimeout(resolve, 100))

    // Redirect to `to` query if exist or redirect to index route
    const redirectTo = route.query.to ? String(route.query.to) : '/'

    // ❗ nextTick is required to wait for DOM updates and later redirect
    await nextTick()
    router.replace(redirectTo)
  } catch (err) {
    // Показываем общее уведомление об ошибке, если это не ошибка валидации
    if (!err.message?.includes('Login failed')) {
      $toast.error('Произошла ошибка при входе в систему. Попробуйте еще раз.')
    }
  } finally {
    // Убираем индикатор загрузки в любом случае
    isLoading.value = false
  }
}

const onSubmit = () => {
  refVForm.value?.validate().then(({ valid: isValid }) => {
    if (isValid)
      login()
  })
}
</script>

<template>
  <RouterLink to="/">
    <div class="auth-logo d-flex align-center gap-x-3">
      <VNodeRenderer :nodes="themeConfig.app.logo" />
      <h1 class="auth-title">
        {{ themeConfig.app.title }}
      </h1>
    </div>
  </RouterLink>

  <VRow
    no-gutters
    class="auth-wrapper bg-surface"
  >
    <VCol
      md="8"
      class="d-none d-md-flex"
    >
      <div class="position-relative bg-background w-100 me-0">
        <div
          class="d-flex align-center justify-center w-100 h-100"
          style="padding-inline: 6.25rem;"
        >
          <VImg
            max-width="613"
            :src="authThemeImg"
            class="auth-illustration mt-16 mb-2"
          />
        </div>

        <img
          class="auth-footer-mask"
          :src="authThemeMask"
          alt="auth-footer-mask"
          height="280"
          width="100"
        >
      </div>
    </VCol>

    <VCol
      cols="12"
      md="4"
      class="auth-card-v2 d-flex align-center justify-center"
    >
      <VCard
        flat
        :max-width="500"
        class="mt-12 mt-sm-0 pa-4"
      >
        <VCardText>
          <h4 class="text-h4 mb-1">
            Welcome to <span class="text-capitalize"> {{ themeConfig.app.title }} </span>! 👋🏻
          </h4>
          <p class="mb-0">
            Please sign-in to your account and start the adventure
          </p>
        </VCardText>
        <VCardText>
          <VForm
            ref="refVForm"
            @submit.prevent="onSubmit"
          >
            <VRow>
              <!-- email -->
              <VCol cols="12">
                <AppTextField
                  v-model="credentials.email"
                  label="Email"
                  placeholder="johndoe@email.com"
                  type="email"
                  autofocus
                  :rules="[requiredValidator, emailValidator]"
                  :error-messages="errors.email"
                />
              </VCol>

              <!-- password -->
              <VCol cols="12">
                <AppTextField
                  v-model="credentials.password"
                  label="Password"
                  placeholder="············"
                  :rules="[requiredValidator]"
                  :type="isPasswordVisible ? 'text' : 'password'"
                  autocomplete="password"
                  :error-messages="errors.password"
                  :append-inner-icon="isPasswordVisible ? 'tabler-eye-off' : 'tabler-eye'"
                  @click:append-inner="isPasswordVisible = !isPasswordVisible"
                />

                <div class="d-flex align-center flex-wrap justify-space-between my-6">
                  <VCheckbox
                    v-model="rememberMe"
                    label="Remember me"
                  />
                  <RouterLink
                    class="text-primary ms-2 mb-1"
                    :to="{ name: 'forgot-password' }"
                  >
                    Forgot Password?
                  </RouterLink>
                </div>

                <VBtn
                  block
                  type="submit"
                  :loading="isLoading"
                  :disabled="isLoading"
                  color="primary"
                  size="large"
                >
                  <template v-if="!isLoading">
                    <VIcon
                      icon="tabler-login"
                      start
                    />
                    Войти в систему
                  </template>
                  <template v-else>
                    Авторизация...
                  </template>
                </VBtn>
              </VCol>

              <!-- create account -->
              <VCol
                cols="12"
                class="text-center"
              >
                <span>New on our platform?</span>
                <RouterLink
                  class="text-primary ms-1"
                  :to="{ name: 'register' }"
                >
                  Create an account
                </RouterLink>
              </VCol>
              <VCol
                cols="12"
                class="d-flex align-center"
              >
                <VDivider />
                <span class="mx-4">or</span>
                <VDivider />
              </VCol>

              <!-- auth providers -->
              <VCol
                cols="12"
                class="text-center"
              >
                <AuthProvider />
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style lang="scss">
@use "@core-scss/template/pages/page-auth";
</style>
