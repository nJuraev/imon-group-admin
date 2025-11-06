<?php

declare(strict_types=1);

namespace App\Domain\User\Interfaces;

use App\Domain\User\Models\User;

interface AbilityServiceInterface
{
    /**
     * Формирует права доступа для пользователя в формате CASL
     * 
     * @param User $user
     * @return array
     */
    public function getUserAbilities(User $user): array;

    /**
     * Проверяет, имеет ли пользователь определенное право
     * 
     * @param User $user
     * @param string $action
     * @param string $subject
     * @return bool
     */
    public function userCan(User $user, string $action, string $subject): bool;

    /**
     * Возвращает список всех доступных субъектов для пользователя
     * 
     * @param User $user
     * @return array
     */
    public function getUserSubjects(User $user): array;

    /**
     * Возвращает список всех доступных действий для пользователя и субъекта
     * 
     * @param User $user
     * @param string $subject
     * @return array
     */
    public function getUserActionsForSubject(User $user, string $subject): array;
}
