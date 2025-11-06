// Утилита для работы с пользовательскими разрешениями
// Использует localStorage вместо cookies из-за большого размера данных

export const useUserAbilities = () => {
  const STORAGE_KEY = 'userAbilityRules'
  
  const saveAbilities = (abilities) => {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(abilities))
      return true
    } catch (error) {
      return false
    }
  }
  
  const getAbilities = () => {
    try {
      const stored = localStorage.getItem(STORAGE_KEY)
      if (!stored) return null
      
      const abilities = JSON.parse(stored)
      return abilities
    } catch (error) {
      return null
    }
  }
  
  const clearAbilities = () => {
    try {
      localStorage.removeItem(STORAGE_KEY)
      return true
    } catch (error) {
      return false
    }
  }
  
  const hasValidAbilities = () => {
    const abilities = getAbilities()
    // Проверяем что abilities это массив, не пустой и содержит валидные объекты
    if (!Array.isArray(abilities) || abilities.length === 0) {
      return false
    }
    
    // Дополнительная проверка - abilities должны содержать объекты с полями action и subject
    return abilities.some(ability => 
      ability && 
      typeof ability === 'object' && 
      ability.action && 
      ability.subject
    )
  }
  
  return {
    saveAbilities,
    getAbilities,
    clearAbilities,
    hasValidAbilities
  }
}
