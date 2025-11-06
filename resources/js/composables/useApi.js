import { ref, unref, watch, isRef, nextTick } from 'vue'

// Кастомный API клиент для простых запросов
export function useApiClient() {
  const baseURL = '/api'
  
  // Получаем токен из cookies
  const getAuthToken = () => {
    const accessToken = useCookie('accessToken')
    return accessToken.value
  }

  // Создаем заголовки для запросов
  const getHeaders = () => {
    const token = getAuthToken()
    const headers = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
    }
    
    if (token) {
      headers['Authorization'] = `Bearer ${token}`
    }
    
    return headers
  }

  // Базовая функция для выполнения запросов
  const apiRequest = async (url, options = {}) => {
    const fullURL = `${baseURL}${url}`
    const headers = getHeaders()
    
    // Если отправляем FormData, не устанавливаем Content-Type
    // браузер установит правильный multipart/form-data
    if (options.body instanceof FormData) {
      delete headers['Content-Type']
    }
    
    const config = {
      headers,
      ...options,
    }

    try {
      const response = await fetch(fullURL, config)
      
      // Если получили 401 ошибку - токен истек
      if (response.status === 401) {
        console.warn('API returned 401 - clearing user data and redirecting to login')
        
        // Очищаем все токены и данные пользователя
        const cookiesToClear = ['userData', 'accessToken', 'tokenExpiresAt']
        cookiesToClear.forEach(cookieName => {
          const cookie = useCookie(cookieName)
          cookie.value = null
        })
        
        // Очищаем abilities из localStorage
        const { useUserAbilities } = await import('@/composables/useUserAbilities')
        const { clearAbilities } = useUserAbilities()
        clearAbilities()
        
        // Перенаправляем на страницу логина через глобальный роутер
        const { router } = await import('@/plugins/1.router')
        await router.push({ name: 'login' })
        return
      }
      
      // Проверяем статус ответа
      if (!response.ok) {
        const errorData = await response.json().catch(() => ({}))
        throw new Error(errorData.message || `HTTP Error: ${response.status}`)
      }
      
      // Возвращаем JSON данные
      return await response.json()
    } catch (error) {
      console.error(`API Error (${options.method || 'GET'} ${url}):`, error)
      throw error
    }
  }

  // GET запрос
  const apiGet = (url, params = {}) => {
    const searchParams = new URLSearchParams(params)
    const queryString = searchParams.toString()
    const fullUrl = queryString ? `${url}?${queryString}` : url
    
    return apiRequest(fullUrl, {
      method: 'GET',
    })
  }

  // POST запрос
  const apiPost = (url, data = {}) => {
    return apiRequest(url, {
      method: 'POST',
      body: JSON.stringify(data),
    })
  }

  // PUT запрос
  const apiPut = (url, data = {}) => {
    return apiRequest(url, {
      method: 'PUT',
      body: JSON.stringify(data),
    })
  }

  // PATCH запрос
  const apiPatch = (url, data = {}) => {
    return apiRequest(url, {
      method: 'PATCH',
      body: JSON.stringify(data),
    })
  }

  // DELETE запрос
  const apiDelete = (url) => {
    return apiRequest(url, {
      method: 'DELETE',
    })
  }

  return {
    apiGet,
    apiPost,
    apiPut,
    apiPatch,
    apiDelete,
    apiRequest,
  }
}

// Реактивный API composable с поддержкой data и execute (аналог useFetch)
export function useApi(url, options = {}) {
  const baseURL = '/api'
  
  // Получаем токен из cookies
  const getAuthToken = () => {
    const accessToken = useCookie('accessToken')
    return accessToken.value
  }

  // Создаем заголовки для запросов
  const getHeaders = () => {
    const token = getAuthToken()
    const headers = {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
    }
    
    if (token) {
      headers['Authorization'] = `Bearer ${token}`
    }
    
    return headers
  }

  // Реактивные данные
  const data = ref(null)
  const error = ref(null)
  const pending = ref(false)

  // Функция выполнения запроса
  const execute = async () => {
    try {
      pending.value = true
      error.value = null
      
      // Получаем актуальный URL (может быть computed или строкой)
      const actualUrl = unref(url)
      
      console.log('🌐 useApi execute called with URL:', actualUrl)
      
      // Проверяем что URL валидный
      if (!actualUrl || actualUrl === 'undefined') {
        console.warn('❌ Invalid URL:', actualUrl)
        return
      }
      
      const fullURL = `${baseURL}${actualUrl}`
      const headers = getHeaders()
      
      console.log('🌐 Making API request to:', fullURL)
      console.log('🌐 Headers:', headers)
      
      const config = {
        headers,
        ...options,
      }

      const response = await fetch(fullURL, config)
      console.log('🌐 API response status:', response.status)
      
      // Если получили 401 ошибку - токен истек
      if (response.status === 401) {
        console.warn('API returned 401 - clearing user data and redirecting to login')
        
        // Очищаем все токены и данные пользователя
        const cookiesToClear = ['userData', 'accessToken', 'tokenExpiresAt']
        cookiesToClear.forEach(cookieName => {
          const cookie = useCookie(cookieName)
          cookie.value = null
        })
        
        // Очищаем abilities из localStorage
        const { useUserAbilities } = await import('@/composables/useUserAbilities')
        const { clearAbilities } = useUserAbilities()
        clearAbilities()
        
        // Перенаправляем на страницу логина через глобальный роутер
        const { router } = await import('@/plugins/1.router')
        await router.push({ name: 'login' })
        return
      }
      
      if (!response.ok) {
        const errorData = await response.json().catch(() => ({}))
        throw new Error(errorData.message || `HTTP Error: ${response.status}`)
      }
      
      data.value = await response.json()
      console.log('🌐 API response data:', data.value)
    } catch (err) {
      error.value = err
      console.error(`❌ API Error (${options.method || 'GET'} ${unref(url)}):`, err)
    } finally {
      pending.value = false
    }
  }

  // Автоматически выполняем запрос при создании только если URL валидный
  if (unref(url) && unref(url) !== 'undefined') {
    console.log('🚀 useApi: Auto-executing request for URL:', unref(url))
    // Используем nextTick чтобы убедиться что компонент полностью инициализирован
    nextTick(() => {
      console.log('🚀 useApi: Executing in nextTick...')
      execute()
    })
  } else {
    console.log('⚠️ useApi: URL is invalid, not auto-executing:', unref(url))
  }

  // Следим за изменениями URL и перевыполняем запрос с дебаунсом
  if (isRef(url)) {
    watch(url, (newUrl) => {
      if (newUrl && newUrl !== 'undefined') {
        // Добавляем небольшую задержку чтобы избежать множественных запросов
        setTimeout(() => {
          execute()
        }, 10)
      }
    }, { deep: true })
  }

  return {
    data,
    error,
    pending,
    execute,
  }
}