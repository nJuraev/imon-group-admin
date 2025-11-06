<?php

declare(strict_types=1);

namespace App\Domain\User\Services;

use App\Domain\User\Interfaces\AbilityServiceInterface;
use App\Domain\User\Models\User;
use Illuminate\Support\Facades\Log;

class AbilityService implements AbilityServiceInterface
{
    /**
     * Формирует права доступа для пользователя в формате CASL
     * 
     * @param User $user
     * @return array
     */
    public function getUserAbilities(User $user): array
    {
        try {
             $permissions = $user->getAllPermissions();
            $abilities = [];

            foreach ($permissions as $permission) {
                $ability = $this->convertPermissionToAbility($permission->name);
                if ($ability) {
                    $abilities[] = $ability;
                }
            }

            // Добавляем базовые права для всех авторизованных пользователей
            $abilities = array_merge($abilities, $this->getBaseAbilities());

            Log::debug(__METHOD__ . ' - Generated abilities for user', [
                'user_id' => $user->id,
                'role' => $user->role->value,
                'abilities_count' => count($abilities),
            ]);

            return $abilities;

        } catch (\Exception $e) {
            Log::error(__METHOD__ . ' - Error generating user abilities', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            // Возвращаем минимальные права в случае ошибки
            return $this->getBaseAbilities();
        }
    }

    /**
     * Конвертирует строковое право вида 'subject.action' в формат CASL
     * 
     * @param string $permission
     * @return array|null
     */
    private function convertPermissionToAbility(string $permission): ?array
    {
        if (!str_contains($permission, '.')) {
            Log::warning(__METHOD__ . ' - Invalid permission format', [
                'permission' => $permission,
            ]);
            return null;
        }

        [$subject, $action] = explode('.', $permission, 2);
        
        return [
            'action' => $action,
            'subject' => ucfirst($subject), // Users, Projects, Dashboard, etc.
        ];
    }

    /**
     * Возвращает базовые права доступа для всех авторизованных пользователей
     * 
     * @return array
     */
    private function getBaseAbilities(): array
    {
        return [
            [
                'action' => 'read',
                'subject' => 'Auth', // Для общей навигации в админке
            ],
            [
                'action' => 'read', 
                'subject' => 'AclDemo', // Для демо-страницы access-control
            ],
        ];
    }

    /**
     * Проверяет, имеет ли пользователь определенное право
     * 
     * @param User $user
     * @param string $action
     * @param string $subject
     * @return bool
     */
    public function userCan(User $user, string $action, string $subject): bool
    {
        $abilities = $this->getUserAbilities($user);
        
        foreach ($abilities as $ability) {
            if ($ability['action'] === $action && $ability['subject'] === $subject) {
                return true;
            }
        }

        return false;
    }

    /**
     * Возвращает список всех доступных субъектов для пользователя
     * 
     * @param User $user
     * @return array
     */
    public function getUserSubjects(User $user): array
    {
        $abilities = $this->getUserAbilities($user);
        
        return array_unique(array_column($abilities, 'subject'));
    }

    /**
     * Возвращает список всех доступных действий для пользователя и субъекта
     * 
     * @param User $user
     * @param string $subject
     * @return array
     */
    public function getUserActionsForSubject(User $user, string $subject): array
    {
        $abilities = $this->getUserAbilities($user);
        $actions = [];
        
        foreach ($abilities as $ability) {
            if ($ability['subject'] === $subject) {
                $actions[] = $ability['action'];
            }
        }

        return array_unique($actions);
    }
}
