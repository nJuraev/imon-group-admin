import { ofetch } from 'ofetch'
import { useUserAbilities } from '@/composables/useUserAbilities'
import { router } from '@/plugins/1.router'

export const $api = ofetch.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
  headers: {
    'Accept': 'application/json',
  },
  async onRequest({ options }) {
    const accessToken = useCookie('accessToken').value
    if (accessToken)
      options.headers.append('Authorization', `Bearer ${accessToken}`)
    
    // Устанавливаем Content-Type только для JSON, для FormData браузер сам установит правильный заголовок
    if (!(options.body instanceof FormData)) {
      options.headers.set('Content-Type', 'application/json')
    }
  },
  async onResponseError({ response }) {
    // Если получили 401 ошибку - токен истек
    if (response.status === 401) {
      console.log('🔒 Token expired, redirecting to login...')
      
      // Очищаем все токены и данные пользователя
      const cookiesToClear = ['userData', 'accessToken', 'tokenExpiresAt']
      cookiesToClear.forEach(cookieName => {
        const cookie = useCookie(cookieName)
        cookie.value = null
      })
      
      // Очищаем abilities из localStorage
      const { clearAbilities } = useUserAbilities()
      clearAbilities()
      
      // Перенаправляем на страницу логина (используем глобальный router, т.к. здесь нет setup)
      await router.push({ name: 'login' })
    }
  },
})
