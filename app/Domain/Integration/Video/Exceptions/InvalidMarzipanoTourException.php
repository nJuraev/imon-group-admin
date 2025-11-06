<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Exceptions;

use Symfony\Component\HttpFoundation\Response;

/**
 * Exception thrown when Marzipano tour data is invalid or malformed
 */
final class InvalidMarzipanoTourException extends \Exception
{
    public static function missingDataJs(): self
    {
        return new self(
            message: 'Marzipano tour archive must contain a data.js file',
            code: Response::HTTP_BAD_REQUEST
        );
    }

    public static function invalidDataJsFormat(): self
    {
        return new self(
            message: 'Invalid data.js format: cannot find APP_DATA variable',
            code: Response::HTTP_BAD_REQUEST
        );
    }

    public static function missingScenes(): self
    {
        return new self(
            message: 'Marzipano tour must contain at least one scene',
            code: Response::HTTP_BAD_REQUEST
        );
    }

    public static function invalidSceneStructure(string $sceneId): self
    {
        return new self(
            message: "Scene '{$sceneId}' has invalid structure: missing required fields",
            code: Response::HTTP_BAD_REQUEST
        );
    }

    public static function invalidHotspotCoordinates(string $sceneId): self
    {
        return new self(
            message: "Scene '{$sceneId}' contains hotspots with invalid coordinates",
            code: Response::HTTP_BAD_REQUEST
        );
    }

    public static function orphanedHotspot(string $sceneId, string $targetSceneId): self
    {
        return new self(
            message: "Scene '{$sceneId}' contains link to non-existent scene '{$targetSceneId}'",
            code: Response::HTTP_BAD_REQUEST
        );
    }

    public static function invalidTourName(): self
    {
        return new self(
            message: 'Tour must have a valid name',
            code: Response::HTTP_BAD_REQUEST
        );
    }
}


