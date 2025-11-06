<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetPropertyRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $propertyId
    ) {}

    public function resolveEndpoint(): string
    {
        return "/room/{$this->propertyId}";
    }
}
