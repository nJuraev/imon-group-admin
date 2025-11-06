<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\Exceptions;

use Symfony\Component\HttpFoundation\Response;

/**
 * Exception thrown during Marzipano tour import process (file operations, extraction, etc.)
 */
final class MarzipanoImportException extends \Exception
{
    public static function invalidZipFile(): self
    {
        return new self(
            message: 'Uploaded file is not a valid ZIP archive',
            code: Response::HTTP_BAD_REQUEST
        );
    }

    public static function zipExtractionFailed(string $error): self
    {
        return new self(
            message: "Failed to extract ZIP archive: {$error}",
            code: Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    public static function fileOperationFailed(string $operation, string $path, string $error): self
    {
        return new self(
            message: "File operation failed ({$operation} on {$path}): {$error}",
            code: Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    public static function directoryCreationFailed(string $path): self
    {
        return new self(
            message: "Failed to create directory: {$path}",
            code: Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    public static function fileCopyFailed(string $source, string $destination): self
    {
        return new self(
            message: "Failed to copy file from {$source} to {$destination}",
            code: Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    public static function projectNotFound(int $projectId): self
    {
        return new self(
            message: "Project with ID {$projectId} not found",
            code: Response::HTTP_NOT_FOUND
        );
    }

    public static function databaseOperationFailed(string $error): self
    {
        return new self(
            message: "Database operation failed: {$error}",
            code: Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }

    public static function tourAlreadyExists(int $projectId): self
    {
        return new self(
            message: "Project already has a virtual tour. Please delete it first before importing a new one.",
            code: Response::HTTP_CONFLICT
        );
    }
}


