import { createMongoAbility } from '@casl/ability'
import { abilitiesPlugin } from '@casl/vue'

export default function (app) {
  // Загружаем abilities из localStorage вместо cookies
  let initialRules = []
  
  try {
    const stored = localStorage.getItem('userAbilityRules')
    if (stored) {
      initialRules = JSON.parse(stored)
    }
  } catch (error) {
    initialRules = []
  }

  const initialAbility = createMongoAbility(initialRules)

  app.use(abilitiesPlugin, initialAbility, {
    useGlobalProperties: true,
  })
}
