<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Interfaces;

use Illuminate\Support\Collection;

interface OneCProjectClientInterface
{
    /**
     * Проверка аутентификации в 1С для конкретного проекта
     */
    public function authenticateUser(string $projectCode): bool;

    /**
     * Получение списка проектов из конкретной 1С
     */
    public function getProjects(string $projectCode): Collection;

    /**
     * Получение проекта по ID из конкретной 1С
     */
    public function getProject(string $projectCode, string $projectId): ?array;

    /**
     * Получение блока в проекте
     */
    public function getProjectBlock(string $projectCode, string $projectId, string $blockId): ?array;

    /**
     * Получение информации о помещении/квартире
     */
    public function getProperty(string $projectCode, string $propertyId): ?array;

    /**
     * Создание контрагента в конкретной 1С
     */
    public function createCounterparty(string $projectCode, array $data): array;

    /**
     * Получение контрагента по номеру паспорта
     */
    public function getCounterpartyByPassport(string $projectCode, string $passport): ?array;

    /**
     * Получить список всех доступных проектов (коды)
     */
    public function getAvailableProjects(): array;

    /**
     * Проверить подключение к конкретному проекту
     */
    public function testConnection(string $projectCode): bool;

    /**
     * Проверить подключение с передачей параметров напрямую
     */
    public function testConnectionWithParams(string $baseUrl, string $username, string $password, int $timeout = 30): bool;
}
