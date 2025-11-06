// 🐛 Скрипт для отладки в консоли браузера
// Скопируйте и вставьте в консоль браузера после логина

console.log('🔍 ACL Debug Info:')
console.log('================')

// 1. Проверяем localStorage
const userData = JSON.parse(localStorage.getItem('userData') || '{}')
const userAbilityRules = JSON.parse(localStorage.getItem('userAbilityRules') || '[]')
const accessToken = localStorage.getItem('accessToken')

console.log('1. 📦 LocalStorage данные:')
console.log('   userData:', userData)
console.log('   userAbilityRules:', userAbilityRules) 
console.log('   accessToken:', accessToken ? 'exists' : 'missing')

// 2. Проверяем ability
console.log('\n2. 🎯 CASL Ability:')
if (typeof ability !== 'undefined') {
  console.log('   ability object:', ability)
  console.log('   ability.rules:', ability.rules)
  console.log('   ability.rules length:', ability.rules.length)
} else {
  console.log('   ❌ ability object not found')
}

// 3. Тестируем конкретные разрешения
console.log('\n3. ✅ Разрешения:')
if (typeof ability !== 'undefined') {
  const tests = [
    { action: 'view', subject: 'Dashboard' },
    { action: 'view', subject: 'Project' },
    { action: 'view', subject: 'User' },
    { action: 'view', subject: 'Role' },
  ]
  
  tests.forEach(test => {
    const result = ability.can(test.action, test.subject)
    console.log(`   ${result ? '✅' : '❌'} ${test.action} ${test.subject}: ${result}`)
  })
} else {
  console.log('   ❌ Cannot test - ability not available')
}

// 4. Проверяем навигацию
console.log('\n4. 🧭 Навигация:')
const navItems = document.querySelectorAll('nav [data-no-link]') // Vue nav items
console.log('   Navigation items found:', navItems.length)

// 5. Проверяем ошибки
console.log('\n5. 🚨 Ошибки:')
if (userData.role) {
  console.log(`   ✅ Роль пользователя: ${userData.role}`)
} else {
  console.log('   ❌ Роль пользователя не найдена')
}

if (userAbilityRules.length > 0) {
  console.log(`   ✅ Разрешения загружены: ${userAbilityRules.length} правил`)
} else {
  console.log('   ❌ Разрешения не загружены')
}

console.log('\n================')
console.log('🏁 Debug completed!')
