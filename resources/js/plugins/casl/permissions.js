/**
 * Система разрешений для ImonGroup
 * 
 * Структура разрешений основана на действии (action) и сущности (subject)
 * Интегрируется с Laravel Permission (Spatie)
 */

// 👉 Доступные действия (Actions)
export const ACTIONS = {
  // Основные CRUD действия
  VIEW: 'view',
  CREATE: 'create', 
  EDIT: 'edit',
  DELETE: 'delete',
  
  // Административные действия
  MANAGE: 'manage', // Полный доступ к сущности
  ADMIN: 'admin',   // Административный доступ
  
  // Специальные действия
  EXPORT: 'export',
  IMPORT: 'import',
  PUBLISH: 'publish',
  APPROVE: 'approve',
}

// 👉 Доступные сущности (Subjects)
export const SUBJECTS = {
  // Основные сущности
  PROJECTS: 'Projects',
  APPLICATIONS: 'Applications', 
  USERS: 'Users',
  ROLES: 'Roles',
  PERMISSIONS: 'Permissions',
  NEWS: 'News',
  SALES_OFFICES: 'SalesOffices',
  DIRECTORIES: 'Directories',
  
  // Дополнительные сущности
  DASHBOARD: 'Dashboard',
  REPORTs: 'Reports',
  SETTINGS: 'Settings',
  
  // Специальная сущность для супер-админа
  ALL: 'all',
}

// 👉 Роли системы (синхронизированы с UserRole enum)
export const ROLES = {
  ADMIN: 'admin',
  DIRECTOR: 'director',
  SALES_MANAGER: 'sales_manager',
  //CLIENT: 'client',
  // Закомментированные роли (не используются пока)
  // MANAGER: 'manager',
  // PROJECT_MANAGER: 'project_manager',
  // ACCOUNTANT: 'accountant',
  // USER: 'user',
}

// 👉 Описания ролей (для UI и документации)
export const ROLE_DESCRIPTIONS = {
  [ROLES.ADMIN]: {
    name: 'Администратор', 
    description: 'Полный доступ к системе управления',
    level: 90,
  },
  [ROLES.DIRECTOR]: {
    name: 'Директор',
    description: 'Доступ к аналитике и управлению бизнес-процессами',
    level: 80,
  },
  [ROLES.SALES_MANAGER]: {
    name: 'Менеджер по продажам',
    description: 'Управление заявками и работа с клиентами',
    level: 70,
  },
}

// 👉 Матрица разрешений по ролям
export const ROLE_PERMISSIONS = {
  [ROLES.ADMIN]: [
    // Полный доступ к системе управления
    { action: ACTIONS.MANAGE, subject: SUBJECTS.USERS },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.ROLES },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.PERMISSIONS },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.PROJECTS },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.APPLICATIONS },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.NEWS },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.SALES_OFFICES },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.DIRECTORIES },
    { action: ACTIONS.VIEW, subject: SUBJECTS.DASHBOARD },
  ],
  
  [ROLES.DIRECTOR]: [
    // Доступ к аналитике и управлению бизнес-процессами
    { action: ACTIONS.VIEW, subject: SUBJECTS.DASHBOARD },
    { action: ACTIONS.VIEW, subject: SUBJECTS.USERS },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.PROJECTS },
    { action: ACTIONS.VIEW, subject: SUBJECTS.APPLICATIONS },
    { action: ACTIONS.VIEW, subject: SUBJECTS.NEWS },
    { action: ACTIONS.VIEW, subject: SUBJECTS.SALES_OFFICES },
    { action: ACTIONS.VIEW, subject: SUBJECTS.DIRECTORIES },
  ],
  
  [ROLES.SALES_MANAGER]: [
    // Работа с продажами и клиентами
    { action: ACTIONS.VIEW, subject: SUBJECTS.PROJECTS },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.APPLICATIONS },
    { action: ACTIONS.MANAGE, subject: SUBJECTS.SALES_OFFICES },
    { action: ACTIONS.VIEW, subject: SUBJECTS.USERS },
    { action: ACTIONS.VIEW, subject: SUBJECTS.DIRECTORIES },
    { action: ACTIONS.VIEW, subject: SUBJECTS.NEWS },
    { action: ACTIONS.VIEW, subject: SUBJECTS.DASHBOARD },
  ],
}

// 👉 Вспомогательные функции
export const getRolePermissions = (role) => {
  return ROLE_PERMISSIONS[role] || []
}

export const getAllPermissions = () => {
  const permissions = new Set()
  
  Object.values(ROLE_PERMISSIONS).forEach(rolePerms => {
    rolePerms.forEach(perm => {
      permissions.add(`${perm.action}:${perm.subject}`)
    })
  })
  
  return Array.from(permissions).map(perm => {
    const [action, subject] = perm.split(':')
    return { action, subject }
  })
}

export const canUserPerform = (userRole, action, subject) => {
  const permissions = getRolePermissions(userRole)
  
  return permissions.some(perm => {
    // Проверка на полный доступ
    if (perm.action === ACTIONS.MANAGE && perm.subject === SUBJECTS.ALL) {
      return true
    }
    
    // Проверка на manage для конкретной сущности
    if (perm.action === ACTIONS.MANAGE && perm.subject === subject) {
      return true  
    }
    
    // Точное совпадение
    return perm.action === action && perm.subject === subject
  })
}
