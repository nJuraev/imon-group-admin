<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Contracts\Body\HasBody;
use Saloon\Traits\Body\HasJsonBody;

class SubmitBookingRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $propertyId,
        private readonly array $data
    ) {}

    public function resolveEndpoint(): string
    {
        return "/room/{$this->propertyId}/booking";
    }

    protected function defaultBody(): array
    {
        return $this->data;
    }
}
