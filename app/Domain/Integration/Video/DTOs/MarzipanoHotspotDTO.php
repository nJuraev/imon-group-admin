<?php

declare(strict_types=1);

namespace App\Domain\Integration\Video\DTOs;

/**
 * Data Transfer Object for Marzipano hotspot data
 * Represents either a navigation link or information point in a scene
 */
final class MarzipanoHotspotDTO
{
    public function __construct(
        public readonly float $yaw,
        public readonly float $pitch,
        public readonly float $rotation,
        public readonly string $type, // 'NAVIGATION' or 'INFO'
        public readonly ?string $title = null,
        public readonly ?string $text = null,
        public readonly ?string $targetSceneId = null,
    ) {
    }

    /**
     * Create navigation hotspot DTO from Marzipano linkHotspot
     */
    public static function fromLinkHotspot(array $data): self
    {
        return new self(
            yaw: (float) ($data['yaw'] ?? 0),
            pitch: (float) ($data['pitch'] ?? 0),
            rotation: (float) ($data['rotation'] ?? 0),
            type: 'NAVIGATION',
            targetSceneId: (string) ($data['target'] ?? null),
        );
    }

    /**
     * Create info hotspot DTO from Marzipano infoHotspot
     */
    public static function fromInfoHotspot(array $data): self
    {
        return new self(
            yaw: (float) ($data['yaw'] ?? 0),
            pitch: (float) ($data['pitch'] ?? 0),
            rotation: (float) ($data['rotation'] ?? 0),
            type: 'INFO',
            title: (string) ($data['title'] ?? null),
            text: (string) ($data['text'] ?? null),
        );
    }

    /**
     * Check if hotspot is navigation type (has target scene)
     */
    public function isNavigation(): bool
    {
        return $this->type === 'NAVIGATION' && !empty($this->targetSceneId);
    }

    /**
     * Check if hotspot is info type (has title/text)
     */
    public function isInfo(): bool
    {
        return $this->type === 'INFO' && !empty($this->title);
    }
}
