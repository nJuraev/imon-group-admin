import { canNavigate } from '@layouts/plugins/casl'
import { useUserAbilities } from '@/composables/useUserAbilities'

export const setupGuards = router => {
  // Глобальный индикатор загрузки
  let loadingIndicator = null
  
  // 👉 router.beforeEach
  // Docs: https://router.vuejs.org/guide/advanced/navigation-guards.html#global-before-guards
  router.beforeEach(to => {
    console.log('🛡️ Router guard: Navigating to', to.path, to.name)
    // Показываем индикатор загрузки для всех переходов (кроме первого)
    if (loadingIndicator && typeof loadingIndicator.fallbackHandle === 'function') {
      loadingIndicator.fallbackHandle()
    }
    /*
         * If it's a public route, continue navigation. This kind of pages are allowed to visited by login & non-login users. Basically, without any restrictions.
         * Examples of public routes are, 404, under maintenance, etc.
         */
    if (to.meta.public)
      return

    /**
         * Check if user is logged in by checking if token & user data exists and are valid
         * Feel free to update this logic to suit your needs
         */
    const userData = useCookie('userData')
    const accessToken = useCookie('accessToken')
    const { hasValidAbilities, getAbilities } = useUserAbilities()
    
    // Более строгая проверка авторизации - все данные должны быть валидными
    const isLoggedIn = !!(
      userData.value && 
      accessToken.value && 
      hasValidAbilities() &&
      userData.value.id && // userData должно содержать id
      userData.value.role // и роль
    )
    
    console.log('🛡️ Auth check:', {
      hasUserData: !!userData.value,
      hasAccessToken: !!accessToken.value,
      hasValidAbilities: hasValidAbilities(),
      isLoggedIn
    })

    // Если abilities пустые или невалидные, но есть токен - очищаем все и редиректим на логин
    if (userData.value && accessToken.value && !hasValidAbilities()) {
      console.warn('User has token but no valid abilities - redirecting to login')
      
      // Очищаем все данные пользователя
      const cookiesToClear = ['userData', 'accessToken', 'tokenExpiresAt']
      cookiesToClear.forEach(cookieName => {
        const cookie = useCookie(cookieName)
        cookie.value = null
      })
      
      // Очищаем abilities из localStorage
      const { clearAbilities } = useUserAbilities()
      clearAbilities()
      
      return {
        name: 'login',
        query: {
          ...to.query,
          to: to.fullPath !== '/' ? to.path : undefined,
        },
      }
    }

    /*
          If user is logged in and is trying to access login like page, redirect to home
          else allow visiting the page
          (WARN: Don't allow executing further by return statement because next code will check for permissions)
         */
    if (to.meta.unauthenticatedOnly) {
      if (isLoggedIn) {
        return '/'
      } else {
        return undefined
      }
    }
    
    if (!canNavigate(to) && to.matched.length) {
      console.log('🛡️ Access denied for route:', to.path)
      /* eslint-disable indent */
            return isLoggedIn
                ? { name: 'not-authorized' }
                : {
                    name: 'login',
                    query: {
                        ...to.query,
                        to: to.fullPath !== '/' ? to.path : undefined,
                    },
                }
            /* eslint-enable indent */
    }
    
    console.log('🛡️ Access granted for route:', to.path)
  })

  // 👉 router.afterEach 
  // Скрываем индикатор загрузки после завершения навигации
  router.afterEach(() => {
    // Небольшая задержка для более плавного UX
    setTimeout(() => {
      if (loadingIndicator && typeof loadingIndicator.resolveHandle === 'function') {
        loadingIndicator.resolveHandle()
      }
    }, 200)
  })

  // Функция для регистрации компонента индикатора загрузки
  router.setLoadingIndicator = (indicator) => {
    loadingIndicator = indicator
  }
}
