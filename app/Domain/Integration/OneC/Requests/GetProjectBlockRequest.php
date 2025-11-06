<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetProjectBlockRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $projectId,
        private readonly string $blockId
    ) {}

    public function resolveEndpoint(): string
    {
        return "/project/{$this->projectId}/block/{$this->blockId}";
    }
}
