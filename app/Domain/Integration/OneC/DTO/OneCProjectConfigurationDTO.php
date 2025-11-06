<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\DTO;

use App\Domain\Integration\OneC\Models\OneCConnection;

class OneCProjectConfigurationDTO
{
    public function __construct(
        public string $projectCode,
        public string $projectName,
        public string $baseUrl,
        public string $username,
        public string $password,
        public int $timeout = 30
    ) {}

    /**
     * Создать DTO из модели подключения
     */
    public static function fromModel(OneCConnection $connection): self
    {
        return new self(
            projectCode: $connection->project_code,
            projectName: $connection->project_name,
            baseUrl: $connection->base_url,
            username: $connection->username,
            password: $connection->password_encrypted,
            timeout: $connection->timeout
        );
    }

    /**
     * Создать DTO из массива конфигурации
     */
    public static function fromArray(string $projectCode, array $config): self
    {
        return new self(
            projectCode: $projectCode,
            projectName: $config['name'] ?? $projectCode,
            baseUrl: $config['base_url'],
            username: $config['username'],
            password: $config['password'],
            timeout: $config['timeout'] ?? 30
        );
    }

    /**
     * Получить конфигурацию по коду проекта из БД
     */
    public static function forProject(string $projectCode): ?self
    {
        $connection = OneCConnection::getActiveByProjectCode($projectCode);
        
        return $connection ? self::fromModel($connection) : null;
    }

    /**
     * Получить все активные конфигурации проектов
     */
    public static function getAllActive(): array
    {
        return OneCConnection::getAllActive()
            ->map(fn(OneCConnection $connection) => self::fromModel($connection))
            ->toArray();
    }
}
