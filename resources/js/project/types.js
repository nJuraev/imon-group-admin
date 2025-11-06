// Синхронизировано с ProjectStatus enum из бэкенда
export const projectStatuses = [
  'Планирование',    // planning
  'В работе',        // in_progress  
  'Приостановлен',   // on_hold
  'Завершен',        // completed
  'Отменен'          // cancelled
]

// Маппинг для API
export const projectStatusMap = {
  'Планирование': 'planning',
  'В работе': 'in_progress',
  'Приостановлен': 'on_hold', 
  'Завершен': 'completed',
  'Отменен': 'cancelled'
}
