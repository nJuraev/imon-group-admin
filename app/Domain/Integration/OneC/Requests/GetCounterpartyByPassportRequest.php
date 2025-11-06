<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetCounterpartyByPassportRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $passport
    ) {}

    public function resolveEndpoint(): string
    {
        return "/counterparty/{$this->passport}";
    }
}
