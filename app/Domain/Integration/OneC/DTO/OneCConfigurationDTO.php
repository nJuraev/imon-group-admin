<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\DTO;

readonly class OneCConfigurationDTO
{
    public function __construct(
        public string $baseUrl,
        public string $username,
        public string $password,
        public int $timeout = 30
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            baseUrl: config('services.oneC.url', 'http://localhost:8080'),
            username: config('services.oneC.username', 'admin'),
            password: config('services.oneC.password', 'password'),
            timeout: config('services.oneC.timeout', 30)
        );
    }
}
