<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\DTOs;

/**
 * Data Transfer Object for Marzipano scene data
 * Represents a single panoramic scene from Marzipano export
 */
final class MarzipanoSceneDTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly int $faceSize,
        public readonly array $levels,
        public readonly array $initialViewParameters,
        public readonly array $linkHotspots,
        public readonly array $infoHotspots,
    ) {
    }

    /**
     * Create DTO from Marzipano JSON scene data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            faceSize: (int) ($data['faceSize'] ?? 2048),
            levels: (array) ($data['levels'] ?? []),
            initialViewParameters: (array) ($data['initialViewParameters'] ?? []),
            linkHotspots: (array) ($data['linkHotspots'] ?? []),
            infoHotspots: (array) ($data['infoHotspots'] ?? []),
        );
    }

    /**
     * Get total number of hotspots (navigation + info)
     */
    public function getHotspotsCount(): int
    {
        return count($this->linkHotspots) + count($this->infoHotspots);
    }

    /**
     * Get number of zoom levels
     */
    public function getLevelCount(): int
    {
        return count($this->levels);
    }

    /**
     * Get tile size for deepest zoom level
     */
    public function getTileSize(): int
    {
        if (empty($this->levels)) {
            return 512;
        }

        $lastKey = array_key_last($this->levels);
        if ($lastKey === null) {
            return 512;
        }
        
        $lastLevel = $this->levels[$lastKey];
        return (int) ($lastLevel['tileSize'] ?? 512);
    }

    /**
     * Get initial view as array with yaw, pitch, fov
     */
    public function getInitialView(): array
    {
        return [
            'yaw' => (float) ($this->initialViewParameters['yaw'] ?? 0),
            'pitch' => (float) ($this->initialViewParameters['pitch'] ?? 0),
            'fov' => (float) ($this->initialViewParameters['fov'] ?? 1.5707963267948966),
        ];
    }
}
