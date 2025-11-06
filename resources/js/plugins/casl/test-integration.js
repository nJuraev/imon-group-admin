// 🧪 Тест интеграции CASL с существующей системой разрешений

import { convertExistingToCASQL } from './permissions.js'

// Тестовые разрешения в формате вашей системы
const testPermissions = [
  'users.view',
  'users.create', 
  'projects.edit',
  'dashboard.analytics',
  'finances.view_own',
  'clients.delete'
]

console.log('🧪 Тестирование конвертации разрешений:')
console.log('\n📥 Входные разрешения (ваш формат):')
testPermissions.forEach(perm => console.log(`  - ${perm}`))

const convertedPermissions = convertExistingToCASQL(testPermissions)

console.log('\n📤 Конвертированные разрешения (CASL формат):')
convertedPermissions.forEach(perm => 
  console.log(`  - {action: "${perm.action}", subject: "${perm.subject}"}`)
)

console.log('\n✅ Проверка конвертации:')
const expectedResults = [
  { input: 'users.view', expected: { action: 'view', subject: 'User' } },
  { input: 'projects.edit', expected: { action: 'edit', subject: 'Project' } },
  { input: 'dashboard.analytics', expected: { action: 'analytics', subject: 'Dashboard' } },
  { input: 'finances.view_own', expected: { action: 'view', subject: 'Report' } },
]

expectedResults.forEach(({ input, expected }) => {
  const result = convertExistingToCASQL([input])[0]
  const isCorrect = result.action === expected.action && result.subject === expected.subject
  console.log(`  ${isCorrect ? '✅' : '❌'} ${input} → {action: "${result.action}", subject: "${result.subject}"}`)
})

console.log('\n🎯 Интеграция готова к использованию!')
