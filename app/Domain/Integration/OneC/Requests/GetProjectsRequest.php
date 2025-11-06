<?php

declare(strict_types=1);

namespace App\Domain\Integration\OneC\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetProjectsRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/projects';
    }
}
