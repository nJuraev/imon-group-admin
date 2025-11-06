<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Interfaces;

use Illuminate\Support\Collection;

interface OneCClientInterface
{
    /**
     * Проверка аутентификации в 1С
     */
    public function authenticateUser(): bool;

    /**
     * Получение списка проектов из 1С
     */
    public function getProjects(): Collection;

    /**
     * Получение проекта по ID из 1С
     */
    public function getProject(string $projectId): ?array;

    /**
     * Получение блока в проекте по ID проекта и названию блока
     */
    public function getProjectBlock(string $projectId, string $blockId): ?array;

    /**
     * Получение информации о помещении/квартире по ID
     */
    public function getProperty(string $propertyId): ?array;

    /**
     * Создание контрагента в 1С
     */
    public function createCounterparty(array $data): array;

    /**
     * Получение контрагента по номеру паспорта
     */
    public function getCounterpartyByPassport(string $passport): ?array;

    /**
     * Отправка заявки на покупку помещения
     */
    public function submitPurchaseRequest(string $propertyId, array $data): array;

    /**
     * Отправка заявки на бронирование помещения
     */
    public function submitBookingRequest(string $propertyId, array $data): array;

    /**
     * Тестирование подключения к 1С (deprecated, используйте authenticateUser)
     * @deprecated
     */
    public function testConnection(): bool;
}
